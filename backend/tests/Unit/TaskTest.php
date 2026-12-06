<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Dto\TaskFilter;
use App\Entity\Task;
use App\Entity\User;
use App\Enum\TaskStatus;
use PHPUnit\Framework\TestCase;

final class TaskTest extends TestCase
{
    public function testStatusDrivesCompletedAt(): void
    {
        self::assertNull((new Task())->getCompletedAt());

        $task = (new Task())->setStatus(TaskStatus::Done);
        $completedAt = $task->getCompletedAt();
        self::assertInstanceOf(\DateTimeImmutable::class, $completedAt);

        $completedAgain = $task->setStatus(TaskStatus::Done)->getCompletedAt();
        self::assertSame($completedAt, $completedAgain, 'already done: timestamp is kept');

        $task->setStatus(TaskStatus::InProgress);
        self::assertNull($task->getCompletedAt());
    }

    public function testOverdue(): void
    {
        $task = (new Task())->setDueDate(new \DateTimeImmutable('yesterday 15:00'));
        self::assertTrue($task->isOverdue());

        $task->setStatus(TaskStatus::Done);
        self::assertFalse($task->isOverdue(), 'done tasks are never overdue');

        self::assertFalse((new Task())->setDueDate(new \DateTimeImmutable('today'))->isOverdue());
        self::assertFalse((new Task())->isOverdue());
    }

    public function testTagsAreNormalized(): void
    {
        $task = (new Task())->setTags(['  UI ', 'ui', '', 'Bug']);

        self::assertSame(['ui', 'bug'], $task->getTags());
    }

    public function testFilterSortingAndStatuses(): void
    {
        self::assertSame(['createdAt', 'DESC'], (new TaskFilter())->sorting());
        self::assertSame(['dueDate', 'ASC'], (new TaskFilter(sort: 'dueDate'))->sorting());
        self::assertSame(['priority', 'DESC'], (new TaskFilter(sort: '-priority'))->sorting());
        self::assertSame([], (new TaskFilter())->statuses());
        self::assertSame(['todo', 'done'], (new TaskFilter(status: 'todo,done,todo'))->statuses());
    }

    public function testUserInitials(): void
    {
        self::assertSame('JD', (new User())->setFullName('jane doe')->getInitials());
        self::assertSame('JS', (new User())->setEmail('john.smith@example.com')->getInitials());
    }
}
