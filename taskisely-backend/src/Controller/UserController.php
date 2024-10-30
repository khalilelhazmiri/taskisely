<?php

namespace App\Controller;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;

class UserController extends AbstractController
{
    #[Route('/api/register', name: 'user_register', methods: ['POST'])]
    public function register(EntityMAnagerInterface $entityMAnager, Request $request, UserPasswordHasherInterface $passwordHasher): JsonResponse
    {
        $data = json_decode($request->getContent(), true);

        $user = $entityMAnager->getRepository(User::class)->findOneBy(['email' => $data['email']]);

        if($user) {
            return new JsonResponse(['message' => 'this email is used by another account, please choose another email address'], RESPONSE::HTTP_CONFLICT);
        } else {
            $user = new User();

            $plaintextPassword = $data['password'];
            $hashedPassword = $passwordHasher->hashPassword($user, $plaintextPassword);
            $email = $data['email'];
            $username = substr($email, 0, strpos($email, '@'));
            $user->setEmail($email);
            $user->setPassword($hashedPassword);
            $user->setRoles(['ROLE_USER']);
            $user->setFirstName($data['firstName']);
            $user->setLastName($data['lastName']);
            $user->setUsername($username);
            $user->setCreatedAt(new \DateTimeImmutable('now'));
            $user->setUpdatedAt(new \DateTimeImmutable('now'));
            $user->setActive(true);
            $entityMAnager->persist($user);
            $entityMAnager->flush();

            return new JsonResponse(['message' => 'User created successfully'], RESPONSE::HTTP_OK);
        }

    }
}
