<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\Project;
use App\Entity\Task;
use App\Entity\User;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Tester\CommandTester;

final class SeedDemoCommandTest extends ApiTestCase
{
    public function testSeedsOnceAndCanLogIn(): void
    {
        $kernel = $this->client->getKernel();
        $tester = new CommandTester((new Application($kernel))->find('app:demo:seed'));

        $tester->execute([]);
        $tester->assertCommandIsSuccessful();
        self::assertSame(1, $this->em->getRepository(User::class)->count([]));
        self::assertSame(4, $this->em->getRepository(Project::class)->count([]));
        self::assertGreaterThan(15, $this->em->getRepository(Task::class)->count([]));

        // idempotent
        $tester->execute([]);
        $tester->assertCommandIsSuccessful();
        self::assertStringContainsString('already exists', $tester->getDisplay());
        self::assertSame(1, $this->em->getRepository(User::class)->count([]));

        $data = $this->request('POST', '/api/auth/login', ['email' => 'demo@taskisely.dev', 'password' => 'demo1234']);
        $this->assertStatus(200);
        self::assertArrayHasKey('token', $data);
    }
}
