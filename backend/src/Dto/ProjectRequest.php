<?php

declare(strict_types=1);

namespace App\Dto;

use Symfony\Component\Validator\Constraints as Assert;

/**
 * Payload for creating (POST) or updating (PATCH) a project.
 * On PATCH, null fields are left untouched.
 */
final class ProjectRequest
{
    public function __construct(
        #[Assert\NotBlank(groups: ['create'])]
        #[Assert\Length(max: 120, groups: ['Default', 'create'])]
        #[Assert\Regex(pattern: '/\S/', message: 'Name cannot be blank.', groups: ['Default', 'create'])]
        public readonly ?string $name = null,

        #[Assert\Length(max: 5000, groups: ['Default', 'create'])]
        public readonly ?string $description = null,

        #[Assert\CssColor(formats: Assert\CssColor::HEX_LONG, groups: ['Default', 'create'])]
        public readonly ?string $color = null,

        public readonly ?bool $archived = null,
    ) {
    }
}
