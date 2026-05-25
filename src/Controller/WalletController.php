<?php

namespace App\Controller;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Uid\Uuid;

use Lexik\Bundle\JWTAuthenticationBundle\Services\JWTTokenManagerInterface;

class WalletController extends AbstractController
{
    #[Route('/api/wallet/connect', name: 'api_wallet_connect', methods: ['POST'])]
    public function connect(Request $request, EntityManagerInterface $em, JWTTokenManagerInterface $jwtManager): JsonResponse
    {
        $data = json_decode($request->getContent(), true);
        
        $userId = $data['user_id'] ?? null;
        $publicKey = $data['public_key'] ?? null;

        if (!$userId || !$publicKey) {
            return $this->json(['error' => 'wallet_params_required'], 400);
        }

        $user = $em->getRepository(User::class)->find($userId);

        if (!$user) {
            // Create user if they do not exist
            $user = new User();
            $user->setId($userId);
            $user->setPublicKey($publicKey);
        } else {
            // Si el usuario ya existe y ya tiene una llave pública, NO permitimos sobreescribirla
            // a menos que este endpoint se proteja o se cree un flujo de recuperación real.
            if ($user->getPublicKey() && $user->getPublicKey() !== $publicKey) {
                return $this->json(['error' => 'identity_hijack_prevented', 'message' => 'El usuario ya tiene una billetera vinculada.'], 403);
            }
            // Si por alguna razón no tenía llave (estado inconsistente), la guardamos
            if (!$user->getPublicKey()) {
                $user->setPublicKey($publicKey);
            }
        }

        $em->persist($user);
        $em->flush();

        $token = $jwtManager->create($user);

        return $this->json([
            'message' => 'wallet_connected_success',
            'user_id' => $user->getId(),
            'token' => $token,
        ], 200);
    }

    #[Route('/api/wallet/login', name: 'api_wallet_login', methods: ['POST'])]
    public function login(Request $request, EntityManagerInterface $em, JWTTokenManagerInterface $jwtManager): JsonResponse
    {
        $data = json_decode($request->getContent(), true);
        
        $userId = $data['user_id'] ?? null;
        $signatureBase64 = $data['signature'] ?? null;

        if (!$userId || !$signatureBase64) {
            return $this->json(['error' => 'Parámetros incompletos'], 400);
        }

        $user = $em->getRepository(User::class)->find($userId);
        if (!$user || !$user->getPublicKey()) {
            return $this->json(['error' => 'Usuario no registrado'], 404);
        }

        $expectedPayload = 'ONUS_LOGIN_' . $userId;
        $rawSignature = base64_decode($signatureBase64);
        
        if (strlen($rawSignature) !== 64) {
            return $this->json(['error' => 'Firma criptográfica inválida'], 403);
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
            return $this->json(['error' => 'Firma no válida'], 403);
        }

        $token = $jwtManager->create($user);

        return $this->json([
            'message' => 'Login exitoso',
            'user_id' => $user->getId(),
            'token' => $token,
        ]);
    }
}
