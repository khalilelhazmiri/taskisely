<?php

declare(strict_types=1);

namespace App\Service;

use App\Dto\TaskRequest;
use App\Entity\Project;
use App\Entity\Task;
use App\Enum\TaskPriority;
use App\Enum\TaskStatus;
use App\Repository\TaskRepository;
use Doctrine\ORM\EntityManagerInterface;

final class TaskService
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly TaskRepository $tasks,
    ) {
    }

    public function create(Project $project, TaskRequest $data): Task
    {
        $task = (new Task())
            ->setProject($project)
            ->setTitle((string) $data->title);

        $status = null !== $data->status ? TaskStatus::from($data->status) : TaskStatus::Todo;
        $task->setStatus($status);
        $task->setPosition($this->tasks->nextPosition($project, $status));

        $this->apply($task, $data, dueDateProvided: null !== $data->dueDate);

        $this->em->persist($task);
        $this->em->flush();

        return $task;
    }

    /**
     * @param bool $dueDateProvided whether the client sent the dueDate key (null then means "clear it")
     */
    public function update(Task $task, TaskRequest $data, bool $dueDateProvided, ?Project $newProject = null): Task
    {
        if (null !== $data->title) {
            $task->setTitle($data->title);
        }

        $targetProject = $newProject ?? $task->getProject();
        $targetStatus = null !== $data->status ? TaskStatus::from($data->status) : $task->getStatus();

        // Changing column (status or project) appends the task at the end of the new column.
        if ($targetProject !== $task->getProject() || $targetStatus !== $task->getStatus()) {
            $source = [$task->getProject(), $task->getStatus()];
            \assert($targetProject instanceof Project);
            $task->setProject($targetProject);
            $task->setStatus($targetStatus);
            $task->setPosition($this->tasks->nextPosition($targetProject, $targetStatus));
            $this->em->flush();
            if ($source[0] instanceof Project) {
                $this->renumber($this->tasks->findColumn($source[0], $source[1]));
            }
        }

        $this->apply($task, $data, $dueDateProvided);
        $this->em->flush();

        return $task;
    }

    /**
     * Kanban move: put the task at $position (0-based) in the $status column of its project,
     * then renumber both the source and the target columns so positions stay contiguous.
     */
    public function move(Task $task, TaskStatus $status, int $position): Task
    {
        $project = $task->getProject();
        \assert($project instanceof Project);
        $sourceStatus = $task->getStatus();

        $column = array_values(array_filter(
            $this->tasks->findColumn($project, $status),
            static fn (Task $t) => $t !== $task,
        ));
        $position = max(0, min($position, \count($column)));
        array_splice($column, $position, 0, [$task]);

        $task->setStatus($status);
        $this->renumber($column);

        if ($sourceStatus !== $status) {
            $this->renumber(array_values(array_filter(
                $this->tasks->findColumn($project, $sourceStatus),
                static fn (Task $t) => $t !== $task,
            )));
        }

        $this->em->flush();

        return $task;
    }

    public function delete(Task $task): void
    {
        $project = $task->getProject();
        $status = $task->getStatus();

        $this->em->remove($task);
        $this->em->flush();

        if ($project instanceof Project) {
            $this->renumber($this->tasks->findColumn($project, $status));
            $this->em->flush();
        }
    }

    private function apply(Task $task, TaskRequest $data, bool $dueDateProvided): void
    {
        if (null !== $data->description) {
            $task->setDescription($data->description);
        }
        if (null !== $data->priority) {
            $task->setPriority(TaskPriority::from($data->priority));
        }
        if ($dueDateProvided) {
            $task->setDueDate(null !== $data->dueDate ? new \DateTimeImmutable($data->dueDate) : null);
        }
        if (null !== $data->tags) {
            $task->setTags($data->tags);
        }
    }

    /**
     * @param list<Task> $column
     */
    private function renumber(array $column): void
    {
        foreach ($column as $index => $task) {
            if ($task->getPosition() !== $index) {
                $task->setPosition($index);
            }
        }
    }
}
