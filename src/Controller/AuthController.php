<?php

namespace App\Controller;

use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

class AuthController extends AbstractController
{
    #[Route('/auth/check', methods: ['GET'])]
    public function check(): JsonResponse
    {
        return $this->json([
            'status' => 200,
            'message' => 'API key valid'
        ]);
    }
}
