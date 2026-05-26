<?php

namespace App\Controller;

use App\Entity\InventoryEvent;
use App\Entity\CurrentStockSnapshot;
use App\Entity\Product;
use App\Entity\User;
use App\Service\CryptoLedgerService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Uid\Uuid;
use App\Service\AiConsultantService;
use Psr\Log\LoggerInterface;

class InventoryController extends AbstractController
{
    #[Route('/api/inventory/movement', name: 'api_inventory_movement', methods: ['POST'])]
    public function registerMovement(
        Request $request,
        EntityManagerInterface $em,
        CryptoLedgerService $cryptoService,
        LoggerInterface $logger
    ): JsonResponse {
        // 1. Receive and decode the JSON from the frontend (Vue)
        $data = json_decode($request->getContent(), true);

        // Basic validation of mandatory data
        if (!isset($data['product_id'], $data['event_type'], $data['quantity'], $data['user_id'])) {
            return $this->json(['error' => 'Faltan datos obligatorios'], 400);
        }

        $productId = $data['product_id'];
        $eventType = $data['event_type'];
        $quantity = (float) $data['quantity'];
        $userId = $data['user_id'];
        $referenceDoc = $data['reference_doc'] ?? null;
        $digitalSignature = $data['digital_signature'] ?? null;

        // 2. Start Transaction (If anything fails, no partial data is saved)
        $em->getConnection()->beginTransaction();

        try {
            // 3. Search for the product in the catalog
            $product = $em->getRepository(Product::class)->find($productId);
            if (!$product) {
                throw new \Exception('El producto no existe en el catálogo.');
            }

            $user = $em->getRepository(User::class)->find($userId);
            if (!$user || !$user->getPublicKey()) {
                throw new \Exception('crypto_missing_wallet', 403);
            }

            $digitalSignature = $data['digital_signature'] ?? null;
            if (!$digitalSignature) {
                throw new \Exception('crypto_missing_signature', 403);
            }

            $rawQuantity = $data['quantity'];
            $expectedPayload = sprintf('producto=%s|cantidad=%s|evento=%s', $productId, $rawQuantity, $eventType);

            $rawSignature = base64_decode($digitalSignature);
            if (strlen($rawSignature) !== 64) {
                throw new \Exception('crypto_invalid_length', 403);
            }
            
            $r = ltrim(substr($rawSignature, 0, 32), "\x00");
            $s = ltrim(substr($rawSignature, 32, 32), "\x00");
            if (ord($r[0]) & 0x80) $r = "\x00" . $r;
            if (ord($s[0]) & 0x80) $s = "\x00" . $s;
            
            $derSignature = "\x30" . chr(4 + strlen($r) + strlen($s)) 
                          . "\x02" . chr(strlen($r)) . $r 
                          . "\x02" . chr(strlen($s)) . $s;

            $isValid = openssl_verify(
                $expectedPayload,
                $derSignature,
                $user->getPublicKey(),
                OPENSSL_ALGO_SHA256
            );

            if ($isValid !== 1) {
                // Registrar el ataque
                $logger->alert('🚨 ALERTA DE SEGURIDAD: Intento de manipulación de inventario detectado.', [
                    'user_id' => $userId,
                    'product_id' => $productId,
                    'tampered_quantity' => $rawQuantity,
                    'event_type' => $eventType,
                    'ip_address' => $request->getClientIp(),
                    'expected_payload' => $expectedPayload
                ]);
                throw new \Exception('crypto_invalid_signature', 403);
            }

            // 4. Get the hash of the LAST event (The blockchain)
            $lastEvent = $em->getRepository(InventoryEvent::class)
                ->findOneBy(['product' => $product], ['eventTimestamp' => 'DESC']);

            // If it is the first movement, we create a "Genesis Hash"
            $previousHash = $lastEvent ? $lastEvent->getCurrentHash() : hash('sha256', 'GENESIS_HASH_' . $productId);

            // 5. Generate the new immutable hash using our TDD-validated service
            $currentHash = $cryptoService->generarHashActual($previousHash, $productId, $eventType, $quantity);

            // 6. Create the Immutable Event (Ledger)
            $event = new InventoryEvent();
            $event->setId(Uuid::v4()->toRfc4122()); // Generate a secure 36-character UUID
            $event->setProduct($product);
            $event->setEventType($eventType);
            $event->setQuantity((string)$quantity);
            $event->setReferenceDoc($referenceDoc);
            $event->setUserId($userId);
            $event->setPreviousHash($previousHash);
            $event->setCurrentHash($currentHash);
            if ($digitalSignature) {
                $event->setDigitalSignature($digitalSignature);
            }

            $em->persist($event);

            // 7. Update the "Stock Snapshot" (Snapshot for quick queries)
            $snapshot = $em->getRepository(CurrentStockSnapshot::class)->findOneBy(['product' => $product]);
            
            if (!$snapshot) {
                $snapshot = new CurrentStockSnapshot();
                $snapshot->setProduct($product);
                $currentQuantity = 0;
            } else {
                $currentQuantity = (float) $snapshot->getCurrentQuantity();
            }

            // Inventory logic (Addition or Subtraction)
            if ($eventType === 'IN_STOCK') {
                $currentQuantity += $quantity;
            } elseif (in_array($eventType, ['OUT_DISPATCH', 'LOSS_DAMAGE'])) {
                $currentQuantity -= $quantity;
            }

            $snapshot->setCurrentQuantity((string)$currentQuantity);
            $snapshot->setLastEvent($event);
            
            $em->persist($snapshot);

            // 8. Save to MariaDB and commit the transaction
            $em->flush();
            $em->getConnection()->commit();

            return $this->json([
                'message' => 'Movimiento registrado con éxito y validado criptográficamente.',
                'event_id' => $event->getId(),
                'current_hash' => $currentHash,
                'new_stock' => $currentQuantity
            ], 201);

        } catch (\Exception $e) {
            // If there is any error (e.g. database down), rollback the changes
            $em->getConnection()->rollBack();
            $statusCode = $e->getCode() === 403 ? 403 : 500;
            return $this->json(['error' => $e->getMessage()], $statusCode);
        }
    }

    #[Route('/api/products', name: 'api_products_list', methods: ['GET'])]
    public function listProducts(EntityManagerInterface $em): JsonResponse
    {
        $products = $em->getRepository(Product::class)->findAll();
        $data = [];
        foreach ($products as $product) {
            $data[] = [
                'id' => $product->getId(),
                'sku' => $product->getSku(),
                'name' => $product->getName(),
                'description' => $product->getDescription(),
                'unit_measure' => $product->getUnitMeasure(),
            ];
        }
        return $this->json($data);
    }

    #[Route('/api/inventory/events', name: 'api_inventory_events_list', methods: ['GET'])]
    public function listEvents(EntityManagerInterface $em): JsonResponse
    {
        $events = $em->getRepository(InventoryEvent::class)->findBy([], ['eventTimestamp' => 'ASC']);
        $data = [];
        foreach ($events as $event) {
            $data[] = [
                'id' => $event->getId(),
                'product_id' => $event->getProduct() ? $event->getProduct()->getId() : null,
                'event_type' => $event->getEventType(),
                'quantity' => (float) $event->getQuantity(),
                'reference_doc' => $event->getReferenceDoc(),
                'user_id' => $event->getUserId(),
                'previous_hash' => $event->getPreviousHash(),
                'current_hash' => $event->getCurrentHash(),
                'timestamp' => $event->getEventTimestamp()->format(\DateTimeInterface::ATOM),
            ];
        }
        return $this->json($data);
    }

    #[Route('/api/inventory/predict', name: 'api_inventory_predict', methods: ['GET'])]
    public function predict(AiConsultantService $aiService, CryptoLedgerService $cryptoService, EntityManagerInterface $em): JsonResponse
    {
        // 1. Retrieve all Ledger event history sorted chronologically
        $events = $em->getRepository(InventoryEvent::class)->findBy([], ['eventTimestamp' => 'ASC']);
        
        $ledgerData = [];
        $estadoIntegridad = 'OK';
        $detallesIntegridad = [];
        $lastHashByProduct = [];
        $alteredBlockIds = [];
        $blockNumber = 1;

        foreach ($events as $event) {
            $prodId = $event->getProduct() ? (string)$event->getProduct()->getId() : null;
            $qty = (float) $event->getQuantity();
            $tipoEvento = $event->getEventType();
            
            // Verificación matemática de la cadena por producto
            $expectedPrevHash = isset($lastHashByProduct[$prodId]) 
                ? $lastHashByProduct[$prodId] 
                : hash('sha256', 'GENESIS_HASH_' . $prodId);
                
            if ($event->getPreviousHash() !== $expectedPrevHash) {
                $estadoIntegridad = 'ALTERADO';
                $detallesIntegridad[] = "Cadena rota en el Bloque #{$blockNumber} (ID {$event->getId()}) para producto {$prodId}.";
                if (!in_array($event->getId(), $alteredBlockIds)) {
                    $alteredBlockIds[] = $event->getId();
                }
            }
            
            // Verificación matemática estricta del hash actual (detecta cambios de cantidad retroactivos)
            $calculatedHash = $cryptoService->generarHashActual($event->getPreviousHash(), $prodId, $tipoEvento, $qty);
            
            if ($event->getCurrentHash() !== $calculatedHash) {
                $estadoIntegridad = 'ALTERADO';
                $detallesIntegridad[] = "Manipulación de datos detectada en el Bloque #{$blockNumber} (ID {$event->getId()}). El hash matemático SHA-256 no coincide con los datos guardados.";
                if (!in_array($event->getId(), $alteredBlockIds)) {
                    $alteredBlockIds[] = $event->getId();
                }
            }
            
            $lastHashByProduct[$prodId] = $event->getCurrentHash();

            $ledgerData[] = [
                'id' => $event->getId(),
                'product_id' => $prodId,
                'event_type' => $tipoEvento,
                'quantity' => $qty,
                'reference_doc' => $event->getReferenceDoc(),
                'user_id' => $event->getUserId(),
                'previous_hash' => $event->getPreviousHash(),
                'current_hash' => $event->getCurrentHash(),
                'timestamp' => $event->getEventTimestamp()->format(\DateTimeInterface::ATOM),
            ];
            
            $blockNumber++;
        }

        $ledgerJson = json_encode($ledgerData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

        // 2. Define the prompt using Heredoc syntax to avoid manual escaping and to structure the query
        $prompt = <<<PROMPT
Actúa como un Auditor Senior de Sistemas Logísticos y Científico de Datos. 
Analiza el siguiente historial inmutable de transacciones de inventario (Ledger). 
Tu objetivo es:
1. Identificar cualquier anomalía en los flujos de inventario (ej: despachos sin entrada previa, cantidades ilógicas, o posibles manipulaciones operativas).
2. Detectar patrones de rotación para predecir la demanda de los próximos 15 días, estableciendo la tendencia general y el nivel de riesgo de quiebre de stock.
3. Generar alertas críticas si el inventario actual proyectado es peligrosamente bajo o hay exceso.

Historial de transacciones (Ledger):
{$ledgerJson}

Responde ÚNICAMENTE en formato JSON estructurado. No agregues bloques de código markdown, texto explicativo ni formato adicional. El JSON debe cumplir exactamente con la siguiente estructura:
{
  "anomalias_detectadas": ["descripción de anomalías si existen, o arreglo vacío"],
  "alertas_criticas": ["alertas sobre quiebre de stock inminente, exceso de inventario o movimientos sospechosos"],
  "prediccion_demanda": [
     {
        "producto_id": "id_del_producto",
        "proyeccion_15_dias": "cantidad estimada",
        "nivel_confianza": "porcentaje",
        "tendencia": "ALZA, BAJA o ESTABLE",
        "nivel_riesgo": "BAJO, MEDIO o ALTO"
     }
  ]
}
PROMPT;

        // 3. Query the AI service passing the dynamic prompt
        $respuesta = $aiService->consultarPrediccion($prompt);
        
        // 4. Clean up potential markdown code blocks (```json ... ```) if included by the AI
        $cleanResponse = trim($respuesta);
        if (str_starts_with($cleanResponse, '```')) {
            $cleanResponse = preg_replace('/^```(?:json)?|```$/m', '', $cleanResponse);
            $cleanResponse = trim($cleanResponse);
        }

        $decodedData = json_decode($cleanResponse, true);

        if ($decodedData === null) {
            return $this->json([
                'error' => 'La respuesta de la IA no pudo ser interpretada como un JSON válido.',
                'raw_response' => $respuesta
            ], 500);
        }
        
        // 5. Inyectamos los resultados de la validación matemática estricta hecha en PHP
        $decodedData['estado_integridad'] = $estadoIntegridad;
        if ($estadoIntegridad === 'ALTERADO') {
            // Unimos las alertas de seguridad matemáticas con las anomalías operativas de la IA
            $decodedData['anomalias_detectadas'] = array_merge($detallesIntegridad, $decodedData['anomalias_detectadas'] ?? []);
            $decodedData['bloques_alterados'] = $alteredBlockIds;
        }

        return $this->json($decodedData);
    }
}