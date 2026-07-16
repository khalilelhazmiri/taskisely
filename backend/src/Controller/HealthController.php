<?php

declare(strict_types=1);

namespace App\Controller;

use Doctrine\DBAL\Connection;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;

#[AsController]
final class HealthController
{
    #[Route('/health', name: 'health', methods: ['GET'])]
    public function __invoke(Connection $connection): JsonResponse
    {
        try {
            $connection->executeQuery('SELECT 1');
            $db = 'ok';
        } catch (\Throwable) {
            $db = 'unavailable';
        }

        return new JsonResponse(['status' => 'ok' === $db ? 'ok' : 'degraded', 'database' => $db], 'ok' === $db ? 200 : 503);
    }
}
