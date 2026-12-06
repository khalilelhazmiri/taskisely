<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\Entity\User;
use App\Service\DashboardService;
use OpenApi\Attributes as OA;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

#[OA\Tag(name: 'Dashboard')]
final class DashboardController extends AbstractController
{
    #[Route('/api/dashboard', name: 'api_dashboard', methods: ['GET'])]
    #[OA\Response(response: 200, description: 'Aggregated statistics for the current user: totals, status/priority breakdown, 14-day completion activity, upcoming deadlines and per-project progress.')]
    public function __invoke(#[CurrentUser] User $user, DashboardService $dashboard): JsonResponse
    {
        return $this->json($dashboard->build($user), context: ['groups' => ['task:read']]);
    }
}
