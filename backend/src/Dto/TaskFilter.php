<?php

declare(strict_types=1);

namespace App\Dto;

use App\Enum\TaskPriority;
use App\Enum\TaskStatus;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Query string filters for GET /api/tasks.
 */
final class TaskFilter
{
    public const SORTABLE = ['createdAt', 'updatedAt', 'dueDate', 'priority', 'title', 'position'];

    public function __construct(
        #[Assert\Positive]
        public readonly ?int $project = null,

        /** One status or a comma separated list, e.g. "todo,in_progress". */
        #[Assert\Regex(pattern: '/^(todo|in_progress|review|done)(,(todo|in_progress|review|done))*$/')]
        public readonly ?string $status = null,

        #[Assert\Choice(callback: [TaskPriority::class, 'values'])]
        public readonly ?string $priority = null,

        #[Assert\Choice(choices: ['overdue', 'today', 'week', 'none'])]
        public readonly ?string $due = null,

        #[Assert\Length(max: 100)]
        public readonly ?string $q = null,

        #[Assert\Length(max: 30)]
        public readonly ?string $tag = null,

        /** Field name, prefix with "-" for descending order, e.g. "-createdAt". */
        #[Assert\Choice(callback: 'sortChoices')]
        public readonly string $sort = '-createdAt',

        #[Assert\Positive]
        public readonly int $page = 1,

        #[Assert\Range(min: 1, max: 100)]
        public readonly int $limit = 20,
    ) {
    }

    /**
     * @return list<string>
     */
    public static function sortChoices(): array
    {
        return [...self::SORTABLE, ...array_map(static fn (string $f) => '-'.$f, self::SORTABLE)];
    }

    /**
     * @return list<string>
     */
    public function statuses(): array
    {
        if (null === $this->status || '' === $this->status) {
            return [];
        }

        return array_values(array_filter(
            array_unique(explode(',', $this->status)),
            static fn (string $s) => null !== TaskStatus::tryFrom($s),
        ));
    }

    /**
     * @return array{0: string, 1: 'ASC'|'DESC'}
     */
    public function sorting(): array
    {
        return str_starts_with($this->sort, '-')
            ? [substr($this->sort, 1), 'DESC']
            : [$this->sort, 'ASC'];
    }
}
