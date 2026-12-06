<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\Project;
use App\Entity\Task;
use App\Entity\User;
use App\Enum\TaskStatus;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Lexik\Bundle\JWTAuthenticationBundle\Services\JWTTokenManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * Base class for API tests: fresh SQLite schema per test, helpers to create data and send JSON requests.
 */
abstract class ApiTestCase extends WebTestCase
{
    protected KernelBrowser $client;
    protected EntityManagerInterface $em;
    private ?string $token = null;

    protected function setUp(): void
    {
        parent::setUp();
        $this->client = static::createClient();
        $this->client->disableReboot();
        $this->em = static::getContainer()->get(EntityManagerInterface::class);

        // SQLite ignores foreign keys (and thus ON DELETE CASCADE) unless asked to enforce them
        if ($this->em->getConnection()->getDatabasePlatform() instanceof \Doctrine\DBAL\Platforms\SqlitePlatform) {
            $this->em->getConnection()->executeStatement('PRAGMA foreign_keys = ON');
        }

        $tool = new SchemaTool($this->em);
        $metadata = $this->em->getMetadataFactory()->getAllMetadata();
        $tool->dropSchema($metadata);
        $tool->createSchema($metadata);
    }

    protected function createUser(string $email = 'jane@example.com', string $password = 'password123', string $fullName = 'Jane Doe'): User
    {
        $user = (new User())->setEmail($email)->setFullName($fullName);
        $hasher = static::getContainer()->get(UserPasswordHasherInterface::class);
        $user->setPassword($hasher->hashPassword($user, $password));
        $this->em->persist($user);
        $this->em->flush();

        return $user;
    }

    protected function createProject(User $owner, string $name = 'Project', bool $archived = false): Project
    {
        $project = (new Project())->setOwner($owner)->setName($name)->setArchived($archived);
        $this->em->persist($project);
        $this->em->flush();

        return $project;
    }

    protected function createTask(Project $project, string $title = 'Task', TaskStatus $status = TaskStatus::Todo, int $position = 0, ?string $dueDate = null): Task
    {
        $task = (new Task())->setProject($project)->setTitle($title)->setPosition($position);
        $task->setStatus($status);
        if (null !== $dueDate) {
            $task->setDueDate(new \DateTimeImmutable($dueDate));
        }
        $this->em->persist($task);
        $this->em->flush();

        return $task;
    }

    protected function loginAs(User $user): static
    {
        $this->token = static::getContainer()->get(JWTTokenManagerInterface::class)->create($user);

        return $this;
    }

    protected function logout(): static
    {
        $this->token = null;

        return $this;
    }

    /**
     * @param array<string, mixed>|null $body
     *
     * @return array<mixed> decoded JSON response (empty for 204 No Content)
     */
    protected function request(string $method, string $uri, ?array $body = null): array
    {
        $server = ['CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json'];
        if (null !== $this->token) {
            $server['HTTP_AUTHORIZATION'] = 'Bearer '.$this->token;
        }

        $this->client->request($method, $uri, server: $server, content: null !== $body ? json_encode($body, \JSON_THROW_ON_ERROR) : null);
        $this->em->clear();

        $content = (string) $this->client->getResponse()->getContent();

        if ('' === $content) {
            return [];
        }

        $data = json_decode($content, true, 512, \JSON_THROW_ON_ERROR);
        self::assertIsArray($data);

        return $data;
    }

    protected function assertStatus(int $expected): void
    {
        $response = $this->client->getResponse();
        self::assertSame($expected, $response->getStatusCode(), (string) $response->getContent());
    }
}
