<?php

namespace App\Controller;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Uid\Uuid;

class WalletController extends AbstractController
{
    #[Route('/api/wallet/connect', name: 'api_wallet_connect', methods: ['POST'])]
    public function connect(Request $request, EntityManagerInterface $em): JsonResponse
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
        }

        // Update their public key
        $user->setPublicKey($publicKey);

        $em->persist($user);
        $em->flush();

        return $this->json([
            'message' => 'wallet_connected_success',
            'user_id' => $user->getId(),
        ], 200);
    }
}
