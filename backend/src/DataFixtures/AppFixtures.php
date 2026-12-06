<?php

declare(strict_types=1);

namespace App\DataFixtures;

use App\Service\DemoDataSeeder;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

/**
 * php bin/console doctrine:fixtures:load
 * Log in with demo@taskisely.dev / demo1234.
 */
final class AppFixtures extends Fixture
{
    public function __construct(private readonly DemoDataSeeder $seeder)
    {
    }

    public function load(ObjectManager $manager): void
    {
        $this->seeder->seed();
    }
}
