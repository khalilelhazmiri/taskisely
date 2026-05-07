<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Project;
use App\Entity\User;
use App\Enum\TaskStatus;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Project>
 */
class ProjectRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Project::class);
    }

    /**
     * @return list<Project>
     */
    public function findForOwner(User $owner, bool $includeArchived = false): array
    {
        $qb = $this->createQueryBuilder('p')
            ->andWhere('p.owner = :owner')
            ->setParameter('owner', $owner)
            ->orderBy('p.archived', 'ASC')
            ->addOrderBy('p.createdAt', 'DESC')
            ->addOrderBy('p.id', 'DESC');

        if (!$includeArchived) {
            $qb->andWhere('p.archived = false');
        }

        /** @var list<Project> */
        return $qb->getQuery()->getResult();
    }

    /**
     * Task counters per project, computed in a single grouped query to avoid N+1.
     *
     * @param list<Project> $projects
     *
     * @return array<int, array{total: int, done: int, overdue: int}>
     */
    public function getTaskStats(array $projects): array
    {
        if ([] === $projects) {
            return [];
        }

        $rows = $this->getEntityManager()->createQueryBuilder()
            ->select('IDENTITY(t.project) AS projectId')
            ->addSelect('COUNT(t.id) AS total')
            ->addSelect('SUM(CASE WHEN t.status = :done THEN 1 ELSE 0 END) AS done')
            ->addSelect('SUM(CASE WHEN t.status != :done AND t.dueDate < :today THEN 1 ELSE 0 END) AS overdue')
            ->from('App\Entity\Task', 't')
            ->where('t.project IN (:projects)')
            ->groupBy('t.project')
            ->setParameter('projects', $projects)
            ->setParameter('done', TaskStatus::Done->value)
            ->setParameter('today', new \DateTimeImmutable('today'), 'date_immutable')
            ->getQuery()
            ->getArrayResult();

        $stats = [];
        foreach ($projects as $project) {
            $stats[(int) $project->getId()] = ['total' => 0, 'done' => 0, 'overdue' => 0];
        }
        foreach ($rows as $row) {
            $stats[(int) $row['projectId']] = [
                'total' => (int) $row['total'],
                'done' => (int) $row['done'],
                'overdue' => (int) $row['overdue'],
            ];
        }

        return $stats;
    }
}
