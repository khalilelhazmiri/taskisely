<?php

declare(strict_types=1);

namespace App\Repository;

use App\Dto\TaskFilter;
use App\Entity\Project;
use App\Entity\Task;
use App\Entity\User;
use App\Enum\TaskStatus;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Task>
 */
class TaskRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Task::class);
    }

    /**
     * Filtered, sorted and paginated list of the user's tasks.
     *
     * @return array{items: list<Task>, total: int}
     */
    public function search(User $owner, TaskFilter $filter): array
    {
        $qb = $this->ownedBy($owner);

        if (null !== $filter->project) {
            $qb->andWhere('t.project = :project')->setParameter('project', $filter->project);
        } else {
            $qb->andWhere('p.archived = false');
        }
        if ([] !== $filter->statuses()) {
            $qb->andWhere('t.status IN (:statuses)')->setParameter('statuses', $filter->statuses());
        }
        if (null !== $filter->priority) {
            $qb->andWhere('t.priority = :priority')->setParameter('priority', $filter->priority);
        }
        if (null !== $filter->q && '' !== trim($filter->q)) {
            $qb->andWhere('LOWER(t.title) LIKE :q OR LOWER(t.description) LIKE :q')
                ->setParameter('q', '%'.addcslashes(mb_strtolower(trim($filter->q)), '%_').'%');
        }
        if (null !== $filter->tag && '' !== trim($filter->tag)) {
            // tags are stored as a JSON array of strings: match the quoted value
            $qb->andWhere('t.tags LIKE :tag')
                ->setParameter('tag', '%"'.addcslashes(mb_strtolower(trim($filter->tag)), '%_"').'"%');
        }

        $today = new \DateTimeImmutable('today');
        switch ($filter->due) {
            case 'overdue':
                $qb->andWhere('t.dueDate < :today AND t.status != :done')
                    ->setParameter('today', $today, 'date_immutable')
                    ->setParameter('done', TaskStatus::Done->value);
                break;
            case 'today':
                $qb->andWhere('t.dueDate = :today')->setParameter('today', $today, 'date_immutable');
                break;
            case 'week':
                $qb->andWhere('t.dueDate BETWEEN :today AND :weekEnd')
                    ->setParameter('today', $today, 'date_immutable')
                    ->setParameter('weekEnd', $today->modify('+7 days'), 'date_immutable');
                break;
            case 'none':
                $qb->andWhere('t.dueDate IS NULL');
                break;
        }

        [$field, $direction] = $filter->sorting();
        match ($field) {
            'priority' => $qb->addSelect(
                "CASE t.priority WHEN 'urgent' THEN 4 WHEN 'high' THEN 3 WHEN 'medium' THEN 2 ELSE 1 END AS HIDDEN priorityWeight"
            )->orderBy('priorityWeight', $direction),
            // nulls last for due dates, whatever the direction
            'dueDate' => $qb->addSelect('CASE WHEN t.dueDate IS NULL THEN 1 ELSE 0 END AS HIDDEN dueIsNull')
                ->orderBy('dueIsNull', 'ASC')
                ->addOrderBy('t.dueDate', $direction),
            'title' => $qb->orderBy('t.title', $direction),
            'position' => $qb->orderBy('t.position', $direction),
            default => $qb->orderBy('t.'.$field, $direction),
        };
        $qb->addOrderBy('t.id', 'DESC');

        $qb->setFirstResult(($filter->page - 1) * $filter->limit)->setMaxResults($filter->limit);
        $paginator = new Paginator($qb->getQuery(), fetchJoinCollection: false);

        /** @var list<Task> $items */
        $items = iterator_to_array($paginator->getIterator(), false);

        return ['items' => $items, 'total' => \count($paginator)];
    }

    /**
     * Tasks of one kanban column, ordered by position.
     *
     * @return list<Task>
     */
    public function findColumn(Project $project, TaskStatus $status): array
    {
        /** @var list<Task> */
        return $this->createQueryBuilder('t')
            ->andWhere('t.project = :project')
            ->andWhere('t.status = :status')
            ->setParameter('project', $project)
            ->setParameter('status', $status->value)
            ->orderBy('t.position', 'ASC')
            ->addOrderBy('t.id', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function nextPosition(Project $project, TaskStatus $status): int
    {
        $max = $this->createQueryBuilder('t')
            ->select('MAX(t.position)')
            ->andWhere('t.project = :project')
            ->andWhere('t.status = :status')
            ->setParameter('project', $project)
            ->setParameter('status', $status->value)
            ->getQuery()
            ->getSingleScalarResult();

        return null === $max ? 0 : (int) $max + 1;
    }

    /**
     * @return array<string, int> status => count
     */
    public function countByStatus(User $owner): array
    {
        $rows = $this->ownedBy($owner)
            ->select('t.status AS status, COUNT(t.id) AS total')
            ->andWhere('p.archived = false')
            ->groupBy('t.status')
            ->getQuery()
            ->getArrayResult();

        $counts = array_fill_keys(TaskStatus::values(), 0);
        foreach ($rows as $row) {
            $status = $row['status'] instanceof TaskStatus ? $row['status']->value : (string) $row['status'];
            $counts[$status] = (int) $row['total'];
        }

        return $counts;
    }

    /**
     * @return array<string, int> priority => count of open tasks
     */
    public function countOpenByPriority(User $owner): array
    {
        $rows = $this->ownedBy($owner)
            ->select('t.priority AS priority, COUNT(t.id) AS total')
            ->andWhere('p.archived = false')
            ->andWhere('t.status != :done')
            ->setParameter('done', TaskStatus::Done->value)
            ->groupBy('t.priority')
            ->getQuery()
            ->getArrayResult();

        $counts = [];
        foreach ($rows as $row) {
            $priority = $row['priority'] instanceof \BackedEnum ? (string) $row['priority']->value : (string) $row['priority'];
            $counts[$priority] = (int) $row['total'];
        }

        return $counts;
    }

    public function countOverdue(User $owner): int
    {
        return (int) $this->ownedBy($owner)
            ->select('COUNT(t.id)')
            ->andWhere('p.archived = false')
            ->andWhere('t.status != :done')
            ->andWhere('t.dueDate < :today')
            ->setParameter('done', TaskStatus::Done->value)
            ->setParameter('today', new \DateTimeImmutable('today'), 'date_immutable')
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function countDueToday(User $owner): int
    {
        return (int) $this->ownedBy($owner)
            ->select('COUNT(t.id)')
            ->andWhere('p.archived = false')
            ->andWhere('t.status != :done')
            ->andWhere('t.dueDate = :today')
            ->setParameter('done', TaskStatus::Done->value)
            ->setParameter('today', new \DateTimeImmutable('today'), 'date_immutable')
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * Completion dates of tasks finished since $since (grouping happens in PHP to stay DB-agnostic).
     *
     * @return list<\DateTimeImmutable>
     */
    public function findCompletionDatesSince(User $owner, \DateTimeImmutable $since): array
    {
        $rows = $this->ownedBy($owner)
            ->select('t.completedAt AS completedAt')
            ->andWhere('t.completedAt >= :since')
            ->setParameter('since', $since)
            ->getQuery()
            ->getArrayResult();

        return array_values(array_filter(array_map(
            static fn (array $row) => $row['completedAt'] instanceof \DateTimeImmutable ? $row['completedAt'] : null,
            $rows,
        )));
    }

    /**
     * Next open tasks with a due date, soonest first.
     *
     * @return list<Task>
     */
    public function findUpcoming(User $owner, int $limit = 5): array
    {
        /** @var list<Task> */
        return $this->ownedBy($owner)
            ->addSelect('p')
            ->andWhere('p.archived = false')
            ->andWhere('t.status != :done')
            ->andWhere('t.dueDate IS NOT NULL')
            ->setParameter('done', TaskStatus::Done->value)
            ->orderBy('t.dueDate', 'ASC')
            ->addOrderBy('t.id', 'ASC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /**
     * @return list<string>
     */
    public function findDistinctTags(User $owner): array
    {
        $rows = $this->ownedBy($owner)
            ->select('t.tags AS tags')
            ->getQuery()
            ->getArrayResult();

        $tags = [];
        foreach ($rows as $row) {
            foreach ((array) $row['tags'] as $tag) {
                $tags[(string) $tag] = true;
            }
        }
        $tags = array_keys($tags);
        sort($tags);

        return array_map('strval', $tags);
    }

    private function ownedBy(User $owner): QueryBuilder
    {
        return $this->createQueryBuilder('t')
            ->innerJoin('t.project', 'p')
            ->andWhere('p.owner = :owner')
            ->setParameter('owner', $owner);
    }
}
