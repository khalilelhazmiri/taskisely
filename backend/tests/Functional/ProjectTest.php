<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\Task;
use App\Enum\TaskStatus;

final class ProjectTest extends ApiTestCase
{
    public function testCreateAndListProjects(): void
    {
        $user = $this->createUser();
        $this->loginAs($user);

        $created = $this->request('POST', '/api/projects', ['name' => '  Launch  ', 'color' => '#FF0000', 'description' => 'Go live']);
        $this->assertStatus(201);
        self::assertSame('Launch', $created['name']);
        self::assertSame('#ff0000', $created['color']);
        self::assertSame(['total' => 0, 'done' => 0, 'overdue' => 0, 'progress' => 0], $created['stats']);

        $list = $this->request('GET', '/api/projects');
        $this->assertStatus(200);
        self::assertCount(1, $list);
        self::assertSame($created['id'], $list[0]['id']);
    }

    public function testCreateRequiresName(): void
    {
        $this->loginAs($this->createUser());

        $data = $this->request('POST', '/api/projects', ['name' => '   ', 'color' => 'red']);

        $this->assertStatus(422);
        $fields = array_column($data['violations'], 'field');
        self::assertContains('name', $fields);
        self::assertContains('color', $fields);
    }

    public function testStatsAreComputed(): void
    {
        $user = $this->createUser();
        $project = $this->createProject($user);
        $this->createTask($project, 'a', TaskStatus::Done);
        $this->createTask($project, 'b', TaskStatus::Todo, dueDate: '-3 days');
        $this->createTask($project, 'c', TaskStatus::InProgress);
        $this->createTask($project, 'd', TaskStatus::Done, dueDate: '-3 days');

        $data = $this->loginAs($user)->request('GET', '/api/projects/'.$project->getId());

        $this->assertStatus(200);
        self::assertSame(['total' => 4, 'done' => 2, 'overdue' => 1, 'progress' => 50], $data['stats']);
    }

    public function testArchivedProjectsAreHiddenByDefault(): void
    {
        $user = $this->createUser();
        $this->createProject($user, 'Active');
        $this->createProject($user, 'Old', archived: true);
        $this->loginAs($user);

        self::assertCount(1, $this->request('GET', '/api/projects'));
        self::assertCount(2, $this->request('GET', '/api/projects?archived=1'));
    }

    public function testUpdateProject(): void
    {
        $user = $this->createUser();
        $project = $this->createProject($user, 'Before');

        $data = $this->loginAs($user)->request('PATCH', '/api/projects/'.$project->getId(), ['name' => 'After', 'archived' => true]);

        $this->assertStatus(200);
        self::assertSame('After', $data['name']);
        self::assertTrue($data['archived']);
    }

    public function testDeleteProjectCascadesToTasks(): void
    {
        $user = $this->createUser();
        $project = $this->createProject($user);
        $this->createTask($project);

        $this->loginAs($user)->request('DELETE', '/api/projects/'.$project->getId());

        $this->assertStatus(204);
        self::assertSame(0, $this->em->getRepository(Task::class)->count([]));
    }

    public function testCannotAccessSomeoneElsesProject(): void
    {
        $owner = $this->createUser('owner@example.com');
        $project = $this->createProject($owner, 'Secret');
        $this->loginAs($this->createUser('intruder@example.com'));

        $this->request('GET', '/api/projects/'.$project->getId());
        $this->assertStatus(403);
        $this->request('PATCH', '/api/projects/'.$project->getId(), ['name' => 'Hacked']);
        $this->assertStatus(403);
        $this->request('DELETE', '/api/projects/'.$project->getId());
        $this->assertStatus(403);
        self::assertSame([], $this->request('GET', '/api/projects'));
    }

    public function testUnknownProjectReturns404(): void
    {
        $data = $this->loginAs($this->createUser())->request('GET', '/api/projects/999');

        $this->assertStatus(404);
        self::assertSame('Resource not found.', $data['message']);
    }
}
