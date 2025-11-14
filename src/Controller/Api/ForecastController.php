<?php

namespace App\Controller\Api;

use App\Entity\Forecast;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use OpenApi\Attributes as OA;

#[Route('api/forecasts')]
#[OA\Tag(name: "Forecast", description: "Gestion des prévisions météo")]
final class ForecastController extends AbstractController
{
    // ✅ ROUTE PUBLIQUE : GET /forecasts
    #[Route('', methods: ['GET'])]
    #[OA\Get(
        path: "/forecasts",
        summary: "Récupère toutes les prévisions météo (publique)",
        responses: [
            new OA\Response(response: 200, description: "Liste des prévisions météo")
        ]
    )]
    public function index(EntityManagerInterface $em): JsonResponse
    {
        $forecasts = $em->getRepository(Forecast::class)->findAll();

        $data = array_map(fn(Forecast $f) => [
            'id' => $f->getId(),
            'city' => $f->getCity(),
            'temperature' => $f->getTemperature(),
            'weatherCondition' => $f->getWeatherCondition(),
            'date' => $f->getDate()->format('Y-m-d'),
        ], $forecasts);

        return $this->json($data);
    }

    // 🔐 ROUTE PROTÉGÉE : GET /forecasts/{id}
    #[Route('/{id}', methods: ['GET'])]
    #[OA\Get(
        path: "/forecasts/{id}",
        summary: "Récupère une prévision météo par ID (protégée par clé API)",
        security: [["ApiKeyAuth" => []]],
        parameters: [
            new OA\Parameter(
                name: "id",
                in: "path",
                required: true,
                description: "Identifiant unique de la prévision",
                schema: new OA\Schema(type: "integer")
            )
        ],
        responses: [
            new OA\Response(response: 200, description: "Prévision trouvée"),
            new OA\Response(response: 401, description: "Clé API manquante ou invalide"),
            new OA\Response(response: 404, description: "Prévision non trouvée")
        ]
    )]
    public function show(Forecast $forecast = null, Request $request): JsonResponse
    {
        if (!$this->isValidApiKey($request)) {
            return $this->json(['error' => 'Invalid or missing API key'], 401);
        }

        if (!$forecast) {
            return $this->json(['error' => 'Forecast not found'], 404);
        }

        return $this->json([
            'id' => $forecast->getId(),
            'city' => $forecast->getCity(),
            'temperature' => $forecast->getTemperature(),
            'weatherCondition' => $forecast->getWeatherCondition(),
            'date' => $forecast->getDate()->format('Y-m-d'),
        ]);
    }

    // 🔐 ROUTE PROTÉGÉE : POST /forecasts
    #[Route('', methods: ['POST'])]
    #[OA\Post(
        path: "/forecasts",
        summary: "Crée une nouvelle prévision météo (protégée par clé API)",
        security: [["ApiKeyAuth" => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: "city", type: "string", example: "Paris"),
                    new OA\Property(property: "temperature", type: "number", example: 22.5),
                    new OA\Property(property: "weatherCondition", type: "string", example: "Ensoleillé"),
                    new OA\Property(property: "date", type: "string", example: "2025-10-24"),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 201, description: "Prévision créée avec succès"),
            new OA\Response(response: 400, description: "Données invalides"),
            new OA\Response(response: 401, description: "Clé API manquante ou invalide")
        ]
    )]
    public function create(Request $request, EntityManagerInterface $em): JsonResponse
    {
        if (!$this->isValidApiKey($request)) {
            return $this->json(['error' => 'Invalid or missing API key'], 401);
        }

        $data = json_decode($request->getContent(), true);
        if (!$data || !isset($data['city'], $data['temperature'], $data['weatherCondition'], $data['date'])) {
            return $this->json(['error' => 'Invalid or missing fields'], 400);
        }

        $forecast = (new Forecast())
            ->setCity($data['city'])
            ->setTemperature($data['temperature'])
            ->setWeatherCondition($data['weatherCondition'])
            ->setDate(new \DateTime($data['date']));

        $em->persist($forecast);
        $em->flush();

        return $this->json([
            'message' => 'Forecast created successfully',
            'id' => $forecast->getId(),
        ], 201);
    }

    // 🔐 ROUTE PROTÉGÉE : DELETE /forecasts/{id}
    #[Route('/{id}', methods: ['DELETE'])]
    #[OA\Delete(
        path: "/forecasts/{id}",
        summary: "Supprime une prévision météo (protégée par clé API)",
        security: [["ApiKeyAuth" => []]],
        parameters: [
            new OA\Parameter(
                name: "id",
                in: "path",
                required: true,
                description: "Identifiant de la prévision à supprimer",
                schema: new OA\Schema(type: "integer")
            )
        ],
        responses: [
            new OA\Response(response: 200, description: "Prévision supprimée"),
            new OA\Response(response: 401, description: "Clé API manquante ou invalide"),
            new OA\Response(response: 404, description: "Prévision non trouvée")
        ]
    )]
    public function delete(Forecast $forecast = null, EntityManagerInterface $em, Request $request): JsonResponse
    {
        if (!$this->isValidApiKey($request)) {
            return $this->json(['error' => 'Invalid or missing API key'], 401);
        }

        if (!$forecast) {
            return $this->json(['error' => 'Forecast not found'], 404);
        }

        $em->remove($forecast);
        $em->flush();

        return $this->json(['message' => 'Forecast deleted successfully']);
    }

    // 🟢 BONUS : Vérification rapide de la clé API
    #[Route('/auth/check', methods: ['GET'])]
    public function checkKey(Request $request): JsonResponse
    {
        if ($this->isValidApiKey($request)) {
            return $this->json(['status' => 200, 'message' => 'API key valid']);
        }
        return $this->json(['status' => 401, 'message' => 'Invalid API key'], 401);
    }

    // 🧩 Méthode utilitaire interne
    private function isValidApiKey(Request $request): bool
    {
        $apiKey = $request->headers->get('X-API-KEY');
        $validKey = $_ENV['API_KEY'] ?? null;
        return $apiKey === $validKey;
    }
}
