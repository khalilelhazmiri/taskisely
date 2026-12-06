<?php

declare(strict_types=1);

namespace App\Dto;

use Symfony\Component\Validator\Constraints as Assert;

final class RegisterRequest
{
    public function __construct(
        #[Assert\NotBlank]
        #[Assert\Email]
        #[Assert\Length(max: 180)]
        public readonly string $email = '',

        #[Assert\NotBlank]
        #[Assert\Length(min: 8, max: 4096, minMessage: 'Password must be at least {{ limit }} characters long.')]
        public readonly string $password = '',

        #[Assert\NotBlank]
        #[Assert\Length(min: 2, max: 100)]
        public readonly string $fullName = '',
    ) {
    }
}
