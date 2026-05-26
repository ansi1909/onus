<?php

namespace App\Tests\Controller;

use App\Entity\InventoryEvent;
use App\Entity\Product;
use App\Service\AiConsultantService;
use App\Service\CryptoLedgerService;
use Doctrine\ORM\EntityManagerInterface;

use Lexik\Bundle\JWTAuthenticationBundle\Services\JWTTokenManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Uid\Uuid;
use App\Entity\User;

class InventoryAuditTest extends WebTestCase
{
    private $client;
    private EntityManagerInterface $em;

    protected function setUp(): void
    {
        static::ensureKernelShutdown();
        $this->client = static::createClient();
        $this->em = static::getContainer()->get(EntityManagerInterface::class);
        $this->em->beginTransaction();
    }

    protected function tearDown(): void
    {
        if ($this->em->getConnection()->isTransactionActive()) {
            $this->em->rollback();
        }
        parent::tearDown();
    }

    public function testPredictDetectsTamperedHash()
    {
        // 1. Setup mock AiConsultantService to avoid real API calls
        $aiMock = $this->createMock(AiConsultantService::class);
        $aiMock->method('consultarPrediccion')->willReturn(json_encode([
            'anomalias_detectadas' => [],
            'alertas_criticas' => [],
            'prediccion_demanda' => []
        ]));
        
        static::getContainer()->set(AiConsultantService::class, $aiMock);

        // 2. Clear previous events for a clean slate
        $this->em->createQuery('DELETE FROM App\Entity\InventoryEvent')->execute();

        // 3. Create a User and Product
        $user = new User();
        $user->setId('USR-TEST');
        $this->em->persist($user);

        $productId = Uuid::v4()->toRfc4122();
        $product = new Product();
        $product->setId($productId);
        $product->setName('Test Ledger Product');
        $product->setSku('SKU-TEST-' . rand(1000, 9999));
        $this->em->persist($product);
        $this->em->flush();

        $tokenManager = static::getContainer()->get(JWTTokenManagerInterface::class);
        $token = $tokenManager->create($user);

        // 4. Create an Inventory Event (Blockchain)
        $cryptoService = static::getContainer()->get(CryptoLedgerService::class);
        
        $previousHash = hash('sha256', 'GENESIS_HASH_' . $productId);
        
        $event1 = new InventoryEvent();
        $event1->setId(Uuid::v4()->toRfc4122());
        $event1->setProduct($product);
        $event1->setQuantity('100');
        $event1->setEventType('IN_STOCK');
        $event1->setUserId('USR-TEST');
        $event1->setPreviousHash($previousHash);
        
        // Generate proper hash
        $currentHash1 = $cryptoService->generarHashActual($previousHash, $productId, 'IN_STOCK', 100.0);
        $event1->setCurrentHash($currentHash1);
        
        $this->em->persist($event1);
        $this->em->flush();

        // Simulate Attack: Modify the quantity in DB without updating the hash
        // We use query builder to avoid Doctrine's listeners/hash recalculations if any existed
        $this->em->getConnection()->executeQuery(
            'UPDATE inventory_events SET quantity = ? WHERE id = ?',
            ['500', $event1->getId()]
        );
        $this->em->clear();

        // 5. Call the API
        $this->client->request('GET', '/api/inventory/predict', [], [], ['HTTP_AUTHORIZATION' => 'Bearer ' . $token]);

        $this->assertResponseIsSuccessful();
        $response = json_decode($this->client->getResponse()->getContent(), true);

        // 6. Assertions
        $this->assertArrayHasKey('estado_integridad', $response);
        $this->assertEquals('ALTERADO', $response['estado_integridad']);
        
        $this->assertArrayHasKey('anomalias_detectadas', $response);
        $this->assertNotEmpty($response['anomalias_detectadas']);
        
        // Ensure the error message mentions the manipulated block ID
        $foundTamperedMsg = false;
        foreach ($response['anomalias_detectadas'] as $anomaly) {
            if (strpos($anomaly, 'Manipulación de datos detectada') !== false && strpos($anomaly, $event1->getId()) !== false) {
                $foundTamperedMsg = true;
                break;
            }
        }
        $this->assertTrue($foundTamperedMsg, 'The anomaly message should contain the tampered block ID.');
        
        // Ensure the block ID is listed in bloques_alterados
        $this->assertArrayHasKey('bloques_alterados', $response);
        $this->assertContains($event1->getId(), $response['bloques_alterados']);
    }

    public function testPredictValidChain()
    {
        // 1. Setup mock AiConsultantService
        $aiMock = $this->createMock(AiConsultantService::class);
        $aiMock->method('consultarPrediccion')->willReturn(json_encode([
            'anomalias_detectadas' => [],
            'alertas_criticas' => [],
            'prediccion_demanda' => []
        ]));
        
        static::getContainer()->set(AiConsultantService::class, $aiMock);

        // 2. Clear previous events
        $this->em->createQuery('DELETE FROM App\Entity\InventoryEvent')->execute();

        // 3. Create a User and Product
        $user = new User();
        $user->setId('USR-TEST');
        $this->em->persist($user);

        $productId = Uuid::v4()->toRfc4122();
        $product = new Product();
        $product->setId($productId);
        $product->setName('Test Ledger Product');
        $product->setSku('SKU-TEST-' . rand(1000, 9999));
        $this->em->persist($product);
        $this->em->flush();

        $tokenManager = static::getContainer()->get(JWTTokenManagerInterface::class);
        $token = $tokenManager->create($user);

        // 4. Create an Inventory Event (Blockchain)
        $cryptoService = static::getContainer()->get(CryptoLedgerService::class);
        
        $previousHash = hash('sha256', 'GENESIS_HASH_' . $productId);
        
        $event1 = new InventoryEvent();
        $event1->setId(Uuid::v4()->toRfc4122());
        $event1->setProduct($product);
        $event1->setQuantity('100');
        $event1->setEventType('IN_STOCK');
        $event1->setUserId('USR-TEST');
        $event1->setPreviousHash($previousHash);
        
        $currentHash1 = $cryptoService->generarHashActual($previousHash, $productId, 'IN_STOCK', 100.0);
        $event1->setCurrentHash($currentHash1);
        
        $this->em->persist($event1);
        $this->em->flush();

        // 5. Call the API
        $this->client->request('GET', '/api/inventory/predict', [], [], ['HTTP_AUTHORIZATION' => 'Bearer ' . $token]);

        $this->assertResponseIsSuccessful();
        $response = json_decode($this->client->getResponse()->getContent(), true);

        // 6. Assertions
        $this->assertArrayHasKey('estado_integridad', $response);
        $this->assertEquals('OK', $response['estado_integridad']);
        $this->assertArrayNotHasKey('bloques_alterados', $response);
    }
}
