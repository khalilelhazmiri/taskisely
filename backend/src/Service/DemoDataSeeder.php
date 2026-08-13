<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Project;
use App\Entity\Task;
use App\Entity\User;
use App\Enum\TaskPriority;
use App\Enum\TaskStatus;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * Creates the demo account and realistic sample data.
 * Used by the Doctrine fixtures (dev) and by `app:demo:seed` (any environment, e.g. Docker).
 * Log in with demo@taskisely.dev / demo1234.
 */
final class DemoDataSeeder
{
    public const DEMO_EMAIL = 'demo@taskisely.dev';
    public const DEMO_PASSWORD = 'demo1234';

    private const PROJECTS = [
        [
            'name' => 'Website redesign',
            'color' => '#6366f1',
            'description' => 'New marketing site: design system, landing pages and blog migration.',
            'tasks' => [
                ['Audit current site analytics', 'done', 'medium', -20, ['research']],
                ['Define the design tokens', 'done', 'high', -12, ['design']],
                ['Build hero section', 'review', 'high', 1, ['frontend']],
                ['Migrate blog posts to the new CMS', 'in_progress', 'medium', 4, ['content', 'backend']],
                ['Set up image CDN', 'todo', 'low', 9, ['devops']],
                ['Accessibility pass (WCAG AA)', 'todo', 'high', 6, ['frontend', 'a11y']],
                ['Write launch announcement', 'todo', 'medium', null, ['content']],
            ],
        ],
        [
            'name' => 'Mobile app v2',
            'color' => '#10b981',
            'description' => 'Offline mode, push notifications and a refreshed onboarding.',
            'tasks' => [
                ['Offline sync strategy RFC', 'done', 'urgent', -8, ['architecture']],
                ['Implement push notifications', 'in_progress', 'high', 2, ['backend', 'mobile']],
                ['Onboarding screens', 'in_progress', 'medium', 0, ['design', 'mobile']],
                ['Fix crash on Android 12 login', 'todo', 'urgent', -2, ['bug', 'mobile']],
                ['Beta release on TestFlight', 'todo', 'high', 14, ['release']],
            ],
        ],
        [
            'name' => 'API platform',
            'color' => '#f59e0b',
            'description' => 'Public REST API with OAuth, rate limiting and docs.',
            'tasks' => [
                ['Rate limiting per API key', 'done', 'high', -5, ['backend', 'security']],
                ['OpenAPI documentation', 'review', 'medium', 3, ['docs']],
                ['Webhooks delivery retries', 'todo', 'medium', 10, ['backend']],
                ['Load test the search endpoint', 'todo', 'low', null, ['performance']],
                ['Rotate signing keys', 'done', 'urgent', -1, ['security']],
            ],
        ],
        [
            'name' => 'Personal',
            'color' => '#ec4899',
            'description' => 'Life admin and learning goals.',
            'tasks' => [
                ['Finish Symfony certification chapter', 'in_progress', 'medium', 5, ['learning']],
                ['Renew passport', 'todo', 'high', -3, ['admin']],
                ['Plan weekend trip', 'todo', 'low', 12, []],
                ['Read "Domain-Driven Design" ch. 4', 'done', 'low', -4, ['learning']],
            ],
        ],
    ];

    public function __construct(
        private readonly EntityManagerInterface $manager,
        private readonly UserPasswordHasherInterface $hasher,
    ) {
    }

    public function seed(): User
    {
        $user = (new User())
            ->setEmail(self::DEMO_EMAIL)
            ->setFullName('Demo User');
        $user->setPassword($this->hasher->hashPassword($user, self::DEMO_PASSWORD));
        $this->manager->persist($user);

        $today = new \DateTimeImmutable('today');

        foreach (self::PROJECTS as $p) {
            $project = (new Project())
                ->setOwner($user)
                ->setName($p['name'])
                ->setColor($p['color'])
                ->setDescription($p['description']);
            $this->manager->persist($project);

            $positions = [];
            foreach ($p['tasks'] as $i => [$title, $status, $priority, $dueOffset, $tags]) {
                $status = TaskStatus::from($status);
                $task = (new Task())
                    ->setProject($project)
                    ->setTitle($title)
                    ->setPriority(TaskPriority::from($priority))
                    ->setTags($tags)
                    ->setDescription(sprintf('Notes for "%s". Add acceptance criteria, links and context here.', $title))
                    ->setDueDate(null !== $dueOffset ? $today->modify(sprintf('%+d days', $dueOffset)) : null)
                    ->setCreatedAt($today->modify(sprintf('-%d days', 25 - $i)));
                $task->setStatus($status);
                $task->setPosition($positions[$status->value] = ($positions[$status->value] ?? -1) + 1);

                if (TaskStatus::Done === $status) {
                    // spread completions over the last two weeks so the activity chart has data
                    $task->setCompletedAt($today->modify(sprintf('-%d days +%d hours', ($i * 3) % 13, 10 + $i)));
                }

                $this->manager->persist($task);
            }
        }

        $this->manager->flush();

        return $user;
    }
}
