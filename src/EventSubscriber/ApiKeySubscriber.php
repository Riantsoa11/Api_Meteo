<?php

namespace App\EventSubscriber;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\Exception\UnauthorizedHttpException;

class ApiKeySubscriber implements EventSubscriberInterface
{
    public function onKernelRequest(RequestEvent $event): void
    {
        $request = $event->getRequest();

        // On protège uniquement les routes commençant par /api/forecasts
        if (str_starts_with($request->getPathInfo(), '/api/forecasts')) {
            $method = $request->getMethod();

            // GET /api/forecasts (public)
            if ($method === 'GET' && $request->getPathInfo() === '/api/forecasts') {
                return;
            }

            // Autres routes → nécessitent une clé
            $apiKey = $request->headers->get('X-API-KEY');
            $expectedKey = $_ENV['API_KEY'] ?? null;

            if (!$apiKey || $apiKey !== $expectedKey) {
                throw new UnauthorizedHttpException('', 'Invalid or missing API key');
            }
        }
    }

    public static function getSubscribedEvents(): array
    {
        return [
            'kernel.request' => 'onKernelRequest',
        ];
    }
}
