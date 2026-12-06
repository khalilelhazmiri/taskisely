<?php

declare(strict_types=1);

namespace App\Dto;

use App\Enum\TaskPriority;
use App\Enum\TaskStatus;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Payload for creating (POST) or updating (PATCH) a task.
 * On PATCH, absent fields are left untouched; send "dueDate": null to clear the due date.
 */
final class TaskRequest
{
    /**
     * @param list<string>|null $tags
     */
    public function __construct(
        #[Assert\NotNull(groups: ['create'])]
        #[Assert\Positive(groups: ['Default', 'create'])]
        public readonly ?int $projectId = null,

        #[Assert\NotBlank(groups: ['create'])]
        #[Assert\Length(max: 200, groups: ['Default', 'create'])]
        #[Assert\Regex(pattern: '/\S/', message: 'Title cannot be blank.', groups: ['Default', 'create'])]
        public readonly ?string $title = null,

        #[Assert\Length(max: 10000, groups: ['Default', 'create'])]
        public readonly ?string $description = null,

        #[Assert\Choice(callback: [TaskStatus::class, 'values'], groups: ['Default', 'create'])]
        public readonly ?string $status = null,

        #[Assert\Choice(callback: [TaskPriority::class, 'values'], groups: ['Default', 'create'])]
        public readonly ?string $priority = null,

        #[Assert\Date(groups: ['Default', 'create'])]
        public readonly ?string $dueDate = null,

        #[Assert\Count(max: 10, groups: ['Default', 'create'])]
        #[Assert\All([
            new Assert\Type('string'),
            new Assert\Length(min: 1, max: 30),
        ], groups: ['Default', 'create'])]
        public readonly ?array $tags = null,
    ) {
    }
}
