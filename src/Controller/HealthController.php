<?php

namespace App\Controller;

use Doctrine\DBAL\Connection;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;

/**
 * The health route Cipi's checks (and the CI deploy) ask: 200 when the app and its database answer.
 */
#[AsController]
final class HealthController
{
    #[Route('/up', name: 'health', methods: ['GET', 'HEAD'])]
    public function __invoke(Connection $connection): Response
    {
        try {
            $connection->executeQuery('SELECT 1');
        } catch (\Throwable) {
            return new Response('Database unreachable', Response::HTTP_SERVICE_UNAVAILABLE);
        }

        return new Response('OK');
    }
}
