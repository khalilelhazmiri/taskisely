<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\Dto\MoveTaskRequest;
use App\Dto\TaskFilter;
use App\Dto\TaskRequest;
use App\Entity\Project;
use App\Entity\Task;
use App\Entity\User;
use App\Enum\TaskStatus;
use App\Repository\ProjectRepository;
use App\Repository\TaskRepository;
use App\Security\Voter\ProjectVoter;
use App\Security\Voter\TaskVoter;
use App\Service\TaskService;
use Nelmio\ApiDocBundle\Attribute\Model;
use OpenApi\Attributes as OA;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryString;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/api/tasks', name: 'api_tasks_')]
#[OA\Tag(name: 'Tasks')]
final class TaskController extends AbstractController
{
    private const CONTEXT = ['groups' => ['task:read']];

    public function __construct(
        private readonly TaskService $service,
        private readonly ProjectRepository $projects,
    ) {
    }

    #[Route('', name: 'list', methods: ['GET'])]
    #[OA\Response(response: 200, description: 'Paginated list of tasks.', content: new OA\JsonContent(properties: [
        new OA\Property(property: 'items', type: 'array', items: new OA\Items(ref: new Model(type: Task::class, groups: ['task:read']))),
        new OA\Property(property: 'meta', properties: [
            new OA\Property(property: 'page', type: 'integer'),
            new OA\Property(property: 'limit', type: 'integer'),
            new OA\Property(property: 'total', type: 'integer'),
            new OA\Property(property: 'pages', type: 'integer'),
        ], type: 'object'),
    ]))]
    public function list(
        #[CurrentUser] User $user,
        TaskRepository $tasks,
        #[MapQueryString] TaskFilter $filter = new TaskFilter(),
    ): JsonResponse {
        $result = $tasks->search($user, $filter);

        return $this->json([
            'items' => $result['items'],
            'meta' => [
                'page' => $filter->page,
                'limit' => $filter->limit,
                'total' => $result['total'],
                'pages' => (int) max(1, ceil($result['total'] / $filter->limit)),
            ],
        ], context: self::CONTEXT);
    }

    #[Route('/tags', name: 'tags', methods: ['GET'])]
    #[OA\Response(response: 200, description: 'All tags used by the current user.', content: new OA\JsonContent(type: 'array', items: new OA\Items(type: 'string')))]
    public function tags(#[CurrentUser] User $user, TaskRepository $tasks): JsonResponse
    {
        return $this->json($tasks->findDistinctTags($user));
    }

    #[Route('', name: 'create', methods: ['POST'])]
    #[OA\Response(response: 201, description: 'Task created.', content: new Model(type: Task::class, groups: ['task:read']))]
    public function create(#[MapRequestPayload(validationGroups: ['create'])] TaskRequest $data): JsonResponse
    {
        $project = $this->findEditableProject((int) $data->projectId);
        $task = $this->service->create($project, $data);

        return $this->json($task, Response::HTTP_CREATED, context: self::CONTEXT);
    }

    #[Route('/{id}', name: 'show', requirements: ['id' => Requirement::DIGITS], methods: ['GET'])]
    #[IsGranted(TaskVoter::VIEW, 'task')]
    #[OA\Response(response: 200, description: 'A task.', content: new Model(type: Task::class, groups: ['task:read']))]
    public function show(Task $task): JsonResponse
    {
        return $this->json($task, context: self::CONTEXT);
    }

    #[Route('/{id}', name: 'update', requirements: ['id' => Requirement::DIGITS], methods: ['PATCH'])]
    #[IsGranted(TaskVoter::EDIT, 'task')]
    #[OA\Response(response: 200, description: 'Task updated.', content: new Model(type: Task::class, groups: ['task:read']))]
    public function update(Task $task, Request $request, #[MapRequestPayload] TaskRequest $data): JsonResponse
    {
        $newProject = null;
        if (null !== $data->projectId && $data->projectId !== $task->getProject()?->getId()) {
            $newProject = $this->findEditableProject($data->projectId);
        }

        $dueDateProvided = \array_key_exists('dueDate', $request->toArray());
        $this->service->update($task, $data, $dueDateProvided, $newProject);

        return $this->json($task, context: self::CONTEXT);
    }

    #[Route('/{id}/move', name: 'move', requirements: ['id' => Requirement::DIGITS], methods: ['POST'])]
    #[IsGranted(TaskVoter::EDIT, 'task')]
    #[OA\Response(response: 200, description: 'Task moved (kanban drag & drop).', content: new Model(type: Task::class, groups: ['task:read']))]
    public function move(Task $task, #[MapRequestPayload] MoveTaskRequest $data): JsonResponse
    {
        $this->service->move($task, TaskStatus::from($data->status), $data->position);

        return $this->json($task, context: self::CONTEXT);
    }

    #[Route('/{id}', name: 'delete', requirements: ['id' => Requirement::DIGITS], methods: ['DELETE'])]
    #[IsGranted(TaskVoter::DELETE, 'task')]
    #[OA\Response(response: 204, description: 'Task deleted.')]
    public function delete(Task $task): Response
    {
        $this->service->delete($task);

        return new Response(status: Response::HTTP_NO_CONTENT);
    }

    /**
     * Unknown and foreign projects both answer 404, so ids of other users' projects are not leaked.
     */
    private function findEditableProject(int $id): Project
    {
        $project = $this->projects->find($id);
        if (null === $project || !$this->isGranted(ProjectVoter::EDIT, $project)) {
            throw new NotFoundHttpException('Project not found.');
        }

        return $project;
    }
}
