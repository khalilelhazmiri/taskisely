<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\Dto\RegisterRequest;
use App\Dto\UpdateProfileRequest;
use App\Entity\User;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Lexik\Bundle\JWTAuthenticationBundle\Services\JWTTokenManagerInterface;
use Nelmio\ApiDocBundle\Attribute\Model;
use OpenApi\Attributes as OA;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Validator\ConstraintViolation;
use Symfony\Component\Validator\ConstraintViolationList;
use Symfony\Component\Validator\Exception\ValidationFailedException;

#[OA\Tag(name: 'Auth')]
final class AuthController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly UserPasswordHasherInterface $hasher,
    ) {
    }

    #[Route('/api/auth/register', name: 'api_auth_register', methods: ['POST'])]
    #[OA\Response(response: 201, description: 'Account created, returns a JWT and the user.')]
    #[OA\Response(response: 409, description: 'Email already registered.')]
    #[OA\Response(response: 422, description: 'Validation failed.')]
    public function register(
        #[MapRequestPayload] RegisterRequest $data,
        UserRepository $users,
        JWTTokenManagerInterface $jwt,
    ): JsonResponse {
        if (null !== $users->findOneByEmail($data->email)) {
            throw new ConflictHttpException('An account with this email already exists.');
        }

        $user = (new User())
            ->setEmail($data->email)
            ->setFullName($data->fullName);
        $user->setPassword($this->hasher->hashPassword($user, $data->password));

        $this->em->persist($user);
        $this->em->flush();

        return $this->json(
            ['token' => $jwt->create($user), 'user' => $user],
            Response::HTTP_CREATED,
            context: ['groups' => ['user:read']],
        );
    }

    /**
     * Handled by the `json_login` authenticator of the "login" firewall (see security.yaml);
     * this method only exists to document the endpoint and is never executed.
     */
    #[Route('/api/auth/login', name: 'api_auth_login', methods: ['POST'])]
    #[OA\RequestBody(content: new OA\JsonContent(
        required: ['email', 'password'],
        properties: [
            new OA\Property(property: 'email', type: 'string', example: 'demo@taskisely.dev'),
            new OA\Property(property: 'password', type: 'string', example: 'demo1234'),
        ],
    ))]
    #[OA\Response(response: 200, description: 'Returns a JWT.', content: new OA\JsonContent(
        properties: [new OA\Property(property: 'token', type: 'string')],
    ))]
    #[OA\Response(response: 401, description: 'Invalid credentials.')]
    public function login(): never
    {
        throw new \LogicException('This code should never be reached: the json_login authenticator handles this route.');
    }

    #[Route('/api/me', name: 'api_me', methods: ['GET'])]
    #[OA\Tag(name: 'Profile')]
    #[OA\Response(response: 200, description: 'The authenticated user.', content: new Model(type: User::class, groups: ['user:read']))]
    public function me(#[CurrentUser] User $user): JsonResponse
    {
        return $this->json($user, context: ['groups' => ['user:read']]);
    }

    #[Route('/api/me', name: 'api_me_update', methods: ['PATCH'])]
    #[OA\Tag(name: 'Profile')]
    #[OA\Response(response: 200, description: 'The updated user.', content: new Model(type: User::class, groups: ['user:read']))]
    public function updateProfile(
        #[CurrentUser] User $user,
        #[MapRequestPayload] UpdateProfileRequest $data,
    ): JsonResponse {
        if (null !== $data->fullName) {
            $user->setFullName($data->fullName);
        }

        if (null !== $data->newPassword) {
            if (null === $data->currentPassword || !$this->hasher->isPasswordValid($user, $data->currentPassword)) {
                $violations = new ConstraintViolationList([
                    new ConstraintViolation('Current password is incorrect.', null, [], $data, 'currentPassword', $data->currentPassword),
                ]);
                throw new UnprocessableEntityHttpException('Validation failed.', new ValidationFailedException($data, $violations));
            }
            $user->setPassword($this->hasher->hashPassword($user, $data->newPassword));
        }

        $this->em->flush();

        return $this->json($user, context: ['groups' => ['user:read']]);
    }
}
