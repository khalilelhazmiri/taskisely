<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\Task;
use App\Enum\TaskStatus;

final class TaskTest extends ApiTestCase
{
    public function testCreateTask(): void
    {
        $user = $this->createUser();
        $project = $this->createProject($user);
        $this->createTask($project, 'existing', TaskStatus::Todo, 0);

        $data = $this->loginAs($user)->request('POST', '/api/tasks', [
            'projectId' => $project->getId(),
            'title' => 'Write tests',
            'priority' => 'high',
            'dueDate' => '2030-01-15',
            'tags' => ['Backend', 'backend', ' qa '],
        ]);

        $this->assertStatus(201);
        self::assertSame('Write tests', $data['title']);
        self::assertSame('todo', $data['status']);
        self::assertSame('high', $data['priority']);
        self::assertSame('2030-01-15', $data['dueDate']);
        self::assertSame(['backend', 'qa'], $data['tags']);
        self::assertSame(1, $data['position'], 'new tasks are appended to their column');
        self::assertSame($project->getId(), $data['project']['id']);
        self::assertFalse($data['overdue']);
    }

    public function testCreateValidatesPayload(): void
    {
        $user = $this->createUser();
        $project = $this->createProject($user);

        $data = $this->loginAs($user)->request('POST', '/api/tasks', [
            'projectId' => $project->getId(),
            'title' => '',
            'status' => 'nope',
            'dueDate' => 'tomorrow',
        ]);

        $this->assertStatus(422);
        self::assertEqualsCanonicalizing(['title', 'status', 'dueDate'], array_column($data['violations'], 'field'));
    }

    public function testCannotCreateTaskInForeignProject(): void
    {
        $project = $this->createProject($this->createUser('owner@example.com'));

        $this->loginAs($this->createUser('intruder@example.com'))
            ->request('POST', '/api/tasks', ['projectId' => $project->getId(), 'title' => 'x']);

        $this->assertStatus(404);
    }

    public function testCompletingATaskSetsCompletedAt(): void
    {
        $user = $this->createUser();
        $task = $this->createTask($this->createProject($user));

        $data = $this->loginAs($user)->request('PATCH', '/api/tasks/'.$task->getId(), ['status' => 'done']);
        $this->assertStatus(200);
        self::assertNotNull($data['completedAt']);

        $data = $this->request('PATCH', '/api/tasks/'.$task->getId(), ['status' => 'todo']);
        self::assertNull($data['completedAt']);
    }

    public function testPatchOnlyTouchesSentFields(): void
    {
        $user = $this->createUser();
        $task = $this->createTask($this->createProject($user), 'Keep me', dueDate: '2030-01-01');
        $this->loginAs($user);

        $data = $this->request('PATCH', '/api/tasks/'.$task->getId(), ['priority' => 'urgent']);
        self::assertSame('Keep me', $data['title']);
        self::assertSame('urgent', $data['priority']);
        self::assertSame('2030-01-01', $data['dueDate']);

        $data = $this->request('PATCH', '/api/tasks/'.$task->getId(), ['dueDate' => null]);
        self::assertNull($data['dueDate']);
    }

    public function testMoveTaskReordersColumns(): void
    {
        $user = $this->createUser();
        $project = $this->createProject($user);
        $a = $this->createTask($project, 'A', TaskStatus::Todo, 0);
        $b = $this->createTask($project, 'B', TaskStatus::Todo, 1);
        $c = $this->createTask($project, 'C', TaskStatus::Todo, 2);
        $this->createTask($project, 'X', TaskStatus::InProgress, 0);
        $this->loginAs($user);

        // move C to the top of the same column
        $this->request('POST', '/api/tasks/'.$c->getId().'/move', ['status' => 'todo', 'position' => 0]);
        $this->assertStatus(200);
        self::assertSame(['C', 'A', 'B'], $this->column($project->getId(), 'todo'));

        // move A to the end of "in progress"
        $data = $this->request('POST', '/api/tasks/'.$a->getId().'/move', ['status' => 'in_progress', 'position' => 1]);
        self::assertSame('in_progress', $data['status']);
        self::assertSame(['X', 'A'], $this->column($project->getId(), 'in_progress'));
        self::assertSame(['C', 'B'], $this->column($project->getId(), 'todo'));
        self::assertSame([0, 1], $this->positions($project->getId(), 'todo'));

        // out of range positions are clamped
        $this->request('POST', '/api/tasks/'.$b->getId().'/move', ['status' => 'in_progress', 'position' => 99]);
        self::assertSame(['X', 'A', 'B'], $this->column($project->getId(), 'in_progress'));
        self::assertSame([0, 1, 2], $this->positions($project->getId(), 'in_progress'));
    }

    public function testDeleteTaskRenumbersColumn(): void
    {
        $user = $this->createUser();
        $project = $this->createProject($user);
        $this->createTask($project, 'A', TaskStatus::Todo, 0);
        $b = $this->createTask($project, 'B', TaskStatus::Todo, 1);
        $this->createTask($project, 'C', TaskStatus::Todo, 2);

        $this->loginAs($user)->request('DELETE', '/api/tasks/'.$b->getId());

        $this->assertStatus(204);
        self::assertSame(['A', 'C'], $this->column($project->getId(), 'todo'));
        self::assertSame([0, 1], $this->positions($project->getId(), 'todo'));
    }

    public function testListFiltersAndPagination(): void
    {
        $user = $this->createUser();
        $p1 = $this->createProject($user, 'P1');
        $p2 = $this->createProject($user, 'P2');
        $archived = $this->createProject($user, 'Archived', archived: true);
        $this->createTask($p1, 'Fix login bug', TaskStatus::Todo, dueDate: '-2 days');
        $this->createTask($p1, 'Write docs', TaskStatus::Done, dueDate: '-2 days');
        $this->createTask($p2, 'Deploy', TaskStatus::InProgress, dueDate: 'today');
        $this->createTask($p2, 'Refactor login', TaskStatus::Review);
        $this->createTask($archived, 'Hidden login task');
        $this->loginAs($user);

        $titles = fn (string $query): array => array_column($this->request('GET', '/api/tasks?'.$query)['items'], 'title');

        self::assertCount(4, $titles(''));
        self::assertEqualsCanonicalizing(['Fix login bug', 'Write docs'], $titles('project='.$p1->getId()));
        self::assertEqualsCanonicalizing(['Fix login bug', 'Deploy'], $titles('status=todo,in_progress'));
        self::assertEqualsCanonicalizing(['Fix login bug', 'Refactor login'], $titles('q=LOGIN'));
        self::assertSame(['Fix login bug'], $titles('due=overdue'));
        self::assertSame(['Deploy'], $titles('due=today'));
        self::assertSame(['Hidden login task'], $titles('project='.$archived->getId()));
        self::assertSame(['Deploy', 'Fix login bug', 'Refactor login', 'Write docs'], $titles('sort=title'));

        $page = $this->request('GET', '/api/tasks?limit=3&page=2&sort=title');
        self::assertSame(['page' => 2, 'limit' => 3, 'total' => 4, 'pages' => 2], $page['meta']);
        self::assertSame(['Write docs'], array_column($page['items'], 'title'));
    }

    public function testInvalidQueryIsRejected(): void
    {
        $this->loginAs($this->createUser());

        $data = $this->request('GET', '/api/tasks?sort=password');
        $this->assertStatus(422);
        self::assertSame('sort', $data['violations'][0]['field']);
    }

    public function testTagsEndpointAndTagFilter(): void
    {
        $user = $this->createUser();
        $project = $this->createProject($user);
        $this->loginAs($user);
        $this->request('POST', '/api/tasks', ['projectId' => $project->getId(), 'title' => 'a', 'tags' => ['ui', 'bug']]);
        $this->request('POST', '/api/tasks', ['projectId' => $project->getId(), 'title' => 'b', 'tags' => ['api']]);

        self::assertSame(['api', 'bug', 'ui'], $this->request('GET', '/api/tasks/tags'));
        self::assertSame(['a'], array_column($this->request('GET', '/api/tasks?tag=bug')['items'], 'title'));
    }

    public function testCannotTouchSomeoneElsesTask(): void
    {
        $task = $this->createTask($this->createProject($this->createUser('owner@example.com')));
        $this->loginAs($this->createUser('intruder@example.com'));

        $this->request('GET', '/api/tasks/'.$task->getId());
        $this->assertStatus(403);
        $this->request('PATCH', '/api/tasks/'.$task->getId(), ['title' => 'pwned']);
        $this->assertStatus(403);
        $this->request('POST', '/api/tasks/'.$task->getId().'/move', ['status' => 'done', 'position' => 0]);
        $this->assertStatus(403);
        $this->request('DELETE', '/api/tasks/'.$task->getId());
        $this->assertStatus(403);
        self::assertSame(0, $this->request('GET', '/api/tasks')['meta']['total']);
    }

    public function testCannotMoveTaskIntoForeignProject(): void
    {
        $user = $this->createUser();
        $task = $this->createTask($this->createProject($user));
        $foreign = $this->createProject($this->createUser('other@example.com'));

        $this->loginAs($user)->request('PATCH', '/api/tasks/'.$task->getId(), ['projectId' => $foreign->getId()]);

        $this->assertStatus(404);
    }

    /**
     * @return list<string>
     */
    private function column(?int $projectId, string $status): array
    {
        return array_map(static fn (Task $t) => $t->getTitle(), $this->findColumn($projectId, $status));
    }

    /**
     * @return list<int>
     */
    private function positions(?int $projectId, string $status): array
    {
        return array_map(static fn (Task $t) => $t->getPosition(), $this->findColumn($projectId, $status));
    }

    /**
     * @return list<Task>
     */
    private function findColumn(?int $projectId, string $status): array
    {
        $this->em->clear();

        /** @var list<Task> */
        return $this->em->getRepository(Task::class)->findBy(
            ['project' => $projectId, 'status' => TaskStatus::from($status)],
            ['position' => 'ASC'],
        );
    }
}
