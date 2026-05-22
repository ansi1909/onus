<?php

namespace App\Controller;

use App\Entity\InventoryEvent;
use App\Entity\CurrentStockSnapshot;
use App\Entity\Product;
use App\Service\CryptoLedgerService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Uid\Uuid;

class InventoryController extends AbstractController
{
    #[Route('/api/inventory/movement', name: 'api_inventory_movement', methods: ['POST'])]
    public function registerMovement(
        Request $request,
        EntityManagerInterface $em,
        CryptoLedgerService $cryptoService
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

        // 2. Start Transaction (If anything fails, no partial data is saved)
        $em->getConnection()->beginTransaction();

        try {
            // 3. Search for the product in the catalog
            $product = $em->getRepository(Product::class)->find($productId);
            if (!$product) {
                throw new \Exception('El producto no existe en el catálogo.');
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
            return $this->json(['error' => $e->getMessage()], 500);
        }
    }
}