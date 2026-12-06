<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\Dto\ProjectRequest;
use App\Entity\Project;
use App\Entity\User;
use App\Repository\ProjectRepository;
use App\Security\Voter\ProjectVoter;
use Doctrine\ORM\EntityManagerInterface;
use Nelmio\ApiDocBundle\Attribute\Model;
use OpenApi\Attributes as OA;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryParameter;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;

#[Route('/api/projects', name: 'api_projects_')]
#[OA\Tag(name: 'Projects')]
final class ProjectController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly ProjectRepository $projects,
        private readonly NormalizerInterface $normalizer,
    ) {
    }

    #[Route('', name: 'list', methods: ['GET'])]
    #[OA\Parameter(name: 'archived', in: 'query', description: 'Include archived projects', schema: new OA\Schema(type: 'boolean'))]
    #[OA\Response(response: 200, description: 'Projects of the current user, with task counters.', content: new OA\JsonContent(
        type: 'array',
        items: new OA\Items(ref: new Model(type: Project::class, groups: ['project:read'])),
    ))]
    public function list(
        #[CurrentUser] User $user,
        #[MapQueryParameter] bool $archived = false,
    ): JsonResponse {
        $projects = $this->projects->findForOwner($user, $archived);

        return $this->json($this->present($projects));
    }

    #[Route('', name: 'create', methods: ['POST'])]
    #[OA\Response(response: 201, description: 'Project created.', content: new Model(type: Project::class, groups: ['project:read']))]
    public function create(
        #[CurrentUser] User $user,
        #[MapRequestPayload(validationGroups: ['create'])] ProjectRequest $data,
    ): JsonResponse {
        $project = (new Project())
            ->setOwner($user)
            ->setName((string) $data->name)
            ->setDescription($data->description)
            ->setColor($data->color ?? Project::DEFAULT_COLOR);

        $this->em->persist($project);
        $this->em->flush();

        return $this->json($this->present([$project])[0], Response::HTTP_CREATED);
    }

    #[Route('/{id}', name: 'show', requirements: ['id' => Requirement::DIGITS], methods: ['GET'])]
    #[IsGranted(ProjectVoter::VIEW, 'project')]
    #[OA\Response(response: 200, description: 'A project.', content: new Model(type: Project::class, groups: ['project:read']))]
    public function show(Project $project): JsonResponse
    {
        return $this->json($this->present([$project])[0]);
    }

    #[Route('/{id}', name: 'update', requirements: ['id' => Requirement::DIGITS], methods: ['PATCH'])]
    #[IsGranted(ProjectVoter::EDIT, 'project')]
    #[OA\Response(response: 200, description: 'Project updated.', content: new Model(type: Project::class, groups: ['project:read']))]
    public function update(Project $project, #[MapRequestPayload] ProjectRequest $data): JsonResponse
    {
        if (null !== $data->name) {
            $project->setName($data->name);
        }
        if (null !== $data->description) {
            $project->setDescription($data->description);
        }
        if (null !== $data->color) {
            $project->setColor($data->color);
        }
        if (null !== $data->archived) {
            $project->setArchived($data->archived);
        }

        $this->em->flush();

        return $this->json($this->present([$project])[0]);
    }

    #[Route('/{id}', name: 'delete', requirements: ['id' => Requirement::DIGITS], methods: ['DELETE'])]
    #[IsGranted(ProjectVoter::DELETE, 'project')]
    #[OA\Response(response: 204, description: 'Project and all its tasks deleted.')]
    public function delete(Project $project): Response
    {
        $this->em->remove($project);
        $this->em->flush();

        return new Response(status: Response::HTTP_NO_CONTENT);
    }

    /**
     * Normalizes projects and attaches their task counters.
     *
     * @param list<Project> $projects
     *
     * @return list<array<string, mixed>>
     */
    private function present(array $projects): array
    {
        $stats = $this->projects->getTaskStats($projects);

        return array_map(function (Project $project) use ($stats): array {
            /** @var array<string, mixed> $data */
            $data = $this->normalizer->normalize($project, 'json', ['groups' => ['project:read']]);
            $s = $stats[(int) $project->getId()] ?? ['total' => 0, 'done' => 0, 'overdue' => 0];
            $data['stats'] = [
                ...$s,
                'progress' => $s['total'] > 0 ? (int) round($s['done'] * 100 / $s['total']) : 0,
            ];

            return $data;
        }, $projects);
    }
}
