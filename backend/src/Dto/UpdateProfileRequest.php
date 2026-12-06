<?php

declare(strict_types=1);

namespace App\Dto;

use Symfony\Component\Validator\Constraints as Assert;

final class UpdateProfileRequest
{
    public function __construct(
        #[Assert\Length(min: 2, max: 100)]
        public readonly ?string $fullName = null,

        /** Required when changing the password. */
        public readonly ?string $currentPassword = null,

        #[Assert\Length(min: 8, max: 4096, minMessage: 'Password must be at least {{ limit }} characters long.')]
        public readonly ?string $newPassword = null,
    ) {
    }
}
