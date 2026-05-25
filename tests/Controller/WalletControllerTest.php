<?php

namespace App\Tests\Controller;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;

class WalletControllerTest extends WebTestCase
{
    private $client;
    private $entityManager;
    private $testUserId = 'TEST-USER-123';
    private $hackerUserId = 'TEST-USER-123';

    private $privateKey1;
    private $publicKey1;
    
    private $privateKey2;
    private $publicKey2;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->entityManager = static::getContainer()->get(EntityManagerInterface::class);

        // Limpiar usuario de prueba si existe
        $user = $this->entityManager->getRepository(User::class)->find($this->testUserId);
        if ($user) {
            $this->entityManager->remove($user);
            $this->entityManager->flush();
        }

        // Generar Par de Llaves 1 (Usuario Legítimo)
        $config = [
            "private_key_type" => OPENSSL_KEYTYPE_EC,
            "curve_name" => "prime256v1"
        ];
        
        $res = openssl_pkey_new($config);
        openssl_pkey_export($res, $this->privateKey1);
        $keyDetails = openssl_pkey_get_details($res);
        $this->publicKey1 = $keyDetails["key"];

        // Generar Par de Llaves 2 (Hacker / Dispositivo 2)
        $res2 = openssl_pkey_new($config);
        openssl_pkey_export($res2, $this->privateKey2);
        $keyDetails2 = openssl_pkey_get_details($res2);
        $this->publicKey2 = $keyDetails2["key"];
    }

    public function testWalletRegistrationSuccess(): void
    {
        $this->client->request(
            'POST',
            '/api/wallet/connect',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode([
                'user_id' => $this->testUserId,
                'public_key' => $this->publicKey1
            ])
        );

        $this->assertResponseIsSuccessful();
        $responseContent = json_decode($this->client->getResponse()->getContent(), true);
        
        $this->assertEquals('wallet_connected_success', $responseContent['message']);
        $this->assertArrayHasKey('token', $responseContent);

        // Verificar que se guardó en BD
        $user = $this->entityManager->getRepository(User::class)->find($this->testUserId);
        $this->assertNotNull($user);
        $this->assertEquals($this->publicKey1, $user->getPublicKey());
    }

    public function testIdentityHijackPrevention(): void
    {
        // 1. Registrar usuario legítimo
        $user = new User();
        $user->setId($this->testUserId);
        $user->setPublicKey($this->publicKey1);
        $this->entityManager->persist($user);
        $this->entityManager->flush();

        // 2. Intentar secuestrar cuenta con la Llave 2
        $this->client->request(
            'POST',
            '/api/wallet/connect',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode([
                'user_id' => $this->testUserId,
                'public_key' => $this->publicKey2 // Hacker key
            ])
        );

        $this->assertResponseStatusCodeSame(403);
        $responseContent = json_decode($this->client->getResponse()->getContent(), true);
        
        $this->assertEquals('identity_hijack_prevented', $responseContent['error']);
        
        // 3. Verificar que la base de datos no fue alterada
        $this->entityManager->clear();
        $dbUser = $this->entityManager->getRepository(User::class)->find($this->testUserId);
        $this->assertEquals($this->publicKey1, $dbUser->getPublicKey());
    }

    public function testLoginChallengeSuccess(): void
    {
        // 1. Preparar usuario en BD
        $user = new User();
        $user->setId($this->testUserId);
        $user->setPublicKey($this->publicKey1);
        $this->entityManager->persist($user);
        $this->entityManager->flush();

        // 2. Firmar desafío simulando el frontend Web3
        $expectedPayload = 'ONUS_LOGIN_' . $this->testUserId;
        openssl_sign($expectedPayload, $signature, $this->privateKey1, OPENSSL_ALGO_SHA256);
        
        // Extraer R y S del ASN.1 DER (lo que envía el frontend crudo de 64 bytes)
        // Por practicidad en este test, convertiremos el DER a raw (64 bytes) que espera el backend
        // Pero dado que openssl_sign produce DER y el backend espera RAW Base64, construimos la trama raw
        // Para pruebas exactas del flujo actual, necesitamos simular el parseo inverso
        // O más fácil, usar raw y codificar en base64.
        
        // Convert DER signature to r, s raw format (64 bytes)
        $asn = $signature;
        $pos = 0;
        // seq header
        $pos += 2; 
        // int 1 header
        $pos += 1;
        $lenR = ord($asn[$pos]);
        $pos += 1;
        $r = substr($asn, $pos, $lenR);
        $pos += $lenR;
        // int 2 header
        $pos += 1;
        $lenS = ord($asn[$pos]);
        $pos += 1;
        $s = substr($asn, $pos, $lenS);
        
        if (strlen($r) == 33 && ord($r[0]) == 0x00) $r = substr($r, 1);
        if (strlen($s) == 33 && ord($s[0]) == 0x00) $s = substr($s, 1);
        $r = str_pad($r, 32, "\x00", STR_PAD_LEFT);
        $s = str_pad($s, 32, "\x00", STR_PAD_LEFT);
        
        $rawSignature = $r . $s;
        $signatureBase64 = base64_encode($rawSignature);

        // 3. Enviar al endpoint de login
        $this->client->request(
            'POST',
            '/api/wallet/login',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode([
                'user_id' => $this->testUserId,
                'signature' => $signatureBase64
            ])
        );

        $this->assertResponseIsSuccessful();
        $responseContent = json_decode($this->client->getResponse()->getContent(), true);
        
        $this->assertEquals('Login exitoso', $responseContent['message']);
        $this->assertArrayHasKey('token', $responseContent);
    }

    public function testLoginChallengeInvalidSignature(): void
    {
        // 1. Preparar usuario en BD
        $user = new User();
        $user->setId($this->testUserId);
        $user->setPublicKey($this->publicKey1);
        $this->entityManager->persist($user);
        $this->entityManager->flush();

        // 2. Firmar desafío con Llave INCORRECTA (Llave 2)
        $expectedPayload = 'ONUS_LOGIN_' . $this->testUserId;
        openssl_sign($expectedPayload, $signature, $this->privateKey2, OPENSSL_ALGO_SHA256);
        
        // Convert to raw format (64 bytes)
        $asn = $signature;
        $pos = 3;
        $lenR = ord($asn[$pos]);
        $r = substr($asn, $pos + 1, $lenR);
        $pos += $lenR + 1;
        $lenS = ord($asn[$pos + 1]);
        $s = substr($asn, $pos + 2, $lenS);
        
        if (strlen($r) == 33 && ord($r[0]) == 0x00) $r = substr($r, 1);
        if (strlen($s) == 33 && ord($s[0]) == 0x00) $s = substr($s, 1);
        $r = str_pad($r, 32, "\x00", STR_PAD_LEFT);
        $s = str_pad($s, 32, "\x00", STR_PAD_LEFT);
        
        $rawSignature = $r . $s;
        $signatureBase64 = base64_encode($rawSignature);

        // 3. Intentar Login
        $this->client->request(
            'POST',
            '/api/wallet/login',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode([
                'user_id' => $this->testUserId,
                'signature' => $signatureBase64
            ])
        );

        $this->assertResponseStatusCodeSame(403);
        $responseContent = json_decode($this->client->getResponse()->getContent(), true);
        
        $this->assertEquals('Firma no válida', $responseContent['error']);
    }
}
