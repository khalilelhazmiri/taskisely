<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Enum\TaskStatus;

final class DashboardTest extends ApiTestCase
{
    public function testDashboardAggregatesTheUsersData(): void
    {
        $user = $this->createUser();
        $project = $this->createProject($user, 'Main');
        $this->createTask($project, 'done', TaskStatus::Done);
        $this->createTask($project, 'late', TaskStatus::Todo, dueDate: '-1 day');
        $this->createTask($project, 'today', TaskStatus::InProgress, dueDate: 'today');
        $this->createTask($project, 'later', TaskStatus::Review, dueDate: '+5 days');
        // someone else's data must not leak in
        $this->createTask($this->createProject($this->createUser('other@example.com')), 'foreign');

        $data = $this->loginAs($user)->request('GET', '/api/dashboard');

        $this->assertStatus(200);
        self::assertSame([
            'tasks' => 4, 'open' => 3, 'done' => 1, 'overdue' => 1, 'dueToday' => 1, 'projects' => 1, 'completionRate' => 25,
        ], $data['totals']);
        self::assertSame(['todo' => 1, 'in_progress' => 1, 'review' => 1, 'done' => 1], $data['byStatus']);
        self::assertSame(['urgent' => 0, 'high' => 0, 'medium' => 3, 'low' => 0], $data['byPriority']);
        self::assertSame(['late', 'today', 'later'], array_column($data['upcoming'], 'title'));
        self::assertCount(14, $data['activity']);
        self::assertSame(1, end($data['activity'])['completed']);
        self::assertSame(25, $data['projects'][0]['progress']);
    }
}
