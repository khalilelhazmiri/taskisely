<?php

declare(strict_types=1);

namespace App\Dto;

use App\Enum\TaskStatus;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Kanban drag & drop: move a task to a column (status) at a given index.
 */
final class MoveTaskRequest
{
    public function __construct(
        #[Assert\NotBlank]
        #[Assert\Choice(callback: [TaskStatus::class, 'values'])]
        public readonly string $status = '',

        #[Assert\PositiveOrZero]
        public readonly int $position = 0,
    ) {
    }
}
