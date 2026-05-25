<?php

namespace App\Tests\Controller;

use App\Entity\Product;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Uid\Uuid;

class InventoryCryptoTest extends WebTestCase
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

    private function generateKeysAndUser(): array
    {
        $config = [
            "digest_alg" => "sha256",
            "private_key_bits" => 2048,
            "private_key_type" => OPENSSL_KEYTYPE_EC,
            "curve_name" => "prime256v1"
        ];
        $res = openssl_pkey_new($config);
        openssl_pkey_export($res, $privKey);
        $pubKey = openssl_pkey_get_details($res)["key"];

        $userId = 'test-operator-123';
        $user = new User();
        $user->setId($userId);
        $user->setPublicKey($pubKey);
        $this->em->persist($user);

        $productId = Uuid::v4()->toRfc4122();
        $product = new Product();
        $product->setId($productId);
        $product->setName('Test Ledger Product'); $product->setSku('SKU-TEST-' . rand(1000, 9999));
        $this->em->persist($product);
        $this->em->flush();

        return [$privKey, $userId, $productId];
    }

    private function generateRawSignature(string $payload, string $privKey): string
    {
        openssl_sign($payload, $derSignature, $privKey, OPENSSL_ALGO_SHA256);
        
        // Parse DER to extract r and s
        // Format: 0x30 [1 byte len] 0x02 [1 byte r_len] [r] 0x02 [1 byte s_len] [s]
        $offset = 3; // Skip 0x30, length, 0x02
        $rLength = ord($derSignature[$offset++]);
        $r = substr($derSignature, $offset, $rLength);
        $offset += $rLength;
        
        $offset++; // Skip 0x02
        $sLength = ord($derSignature[$offset++]);
        $s = substr($derSignature, $offset, $sLength);
        
        // Remove leading null bytes and pad to exactly 32 bytes (64 bytes total for P-256)
        $r = str_pad(ltrim($r, "\x00"), 32, "\x00", STR_PAD_LEFT);
        $s = str_pad(ltrim($s, "\x00"), 32, "\x00", STR_PAD_LEFT);
        
        return base64_encode($r . $s);
    }

    public function testMovementWithValidSignature(): void
    {
        list($privKey, $userId, $productId) = $this->generateKeysAndUser();

        $quantity = "100";
        $eventType = "IN_STOCK";
        $expectedPayload = sprintf('producto=%s|cantidad=%s|evento=%s', $productId, $quantity, $eventType);

        $rawSignature = $this->generateRawSignature($expectedPayload, $privKey);

        $this->client->request('POST', '/api/inventory/movement', [], [], ['CONTENT_TYPE' => 'application/json'], json_encode([
            'product_id' => $productId,
            'event_type' => $eventType,
            'quantity' => 100,
            'user_id' => $userId,
            'digital_signature' => $rawSignature
        ]));

        $this->assertResponseIsSuccessful();
        $response = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertArrayHasKey('event_id', $response);
        $this->assertEquals(100, $response['new_stock']);
    }

    public function testMovementRejectedWithTamperedData(): void
    {
        list($privKey, $userId, $productId) = $this->generateKeysAndUser();

        $originalQuantity = "100";
        $eventType = "IN_STOCK";
        $expectedPayload = sprintf('producto=%s|cantidad=%s|evento=%s', $productId, $originalQuantity, $eventType);

        // Sign the original payload (100 units)
        $rawSignature = $this->generateRawSignature($expectedPayload, $privKey);

        // Attack: Try to send 5000 units with the signature for 100
        $this->client->request('POST', '/api/inventory/movement', [], [], ['CONTENT_TYPE' => 'application/json'], json_encode([
            'product_id' => $productId,
            'event_type' => $eventType,
            'quantity' => 5000,
            'user_id' => $userId,
            'digital_signature' => $rawSignature
        ]));

        $this->assertResponseStatusCodeSame(403);
        $response = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertEquals('crypto_invalid_signature', $response['error']);
    }

    public function testMovementRejectedWithMissingWallet(): void
    {
        // User without public key
        $userId = 'no-wallet-user';
        $user = new User();
        $user->setId($userId);
        $this->em->persist($user);

        $productId = Uuid::v4()->toRfc4122();
        $product = new Product();
        $product->setId($productId);
        $product->setName('Test Ledger Product'); $product->setSku('SKU-TEST-' . rand(1000, 9999));
        $this->em->persist($product);
        $this->em->flush();

        $this->client->request('POST', '/api/inventory/movement', [], [], ['CONTENT_TYPE' => 'application/json'], json_encode([
            'product_id' => $productId,
            'event_type' => 'IN_STOCK',
            'quantity' => 100,
            'user_id' => $userId,
            'digital_signature' => 'dummy_signature'
        ]));

        $this->assertResponseStatusCodeSame(403);
        $response = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertEquals('crypto_missing_wallet', $response['error']);
    }
}
