<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Task;
use App\Entity\User;
use App\Enum\TaskStatus;
use App\Repository\ProjectRepository;
use App\Repository\TaskRepository;

final class DashboardService
{
    private const ACTIVITY_DAYS = 14;

    public function __construct(
        private readonly TaskRepository $tasks,
        private readonly ProjectRepository $projects,
    ) {
    }

    /**
     * @return array{
     *     totals: array{tasks: int, open: int, done: int, overdue: int, dueToday: int, projects: int, completionRate: int},
     *     byStatus: array<string, int>,
     *     byPriority: array<string, int>,
     *     activity: list<array{date: string, completed: int}>,
     *     upcoming: list<Task>,
     *     projects: list<array{id: int, name: string, color: string, total: int, done: int, overdue: int, progress: int}>
     * }
     */
    public function build(User $user): array
    {
        $byStatus = $this->tasks->countByStatus($user);
        $total = array_sum($byStatus);
        $done = $byStatus[TaskStatus::Done->value];

        $projects = $this->projects->findForOwner($user);
        $stats = $this->projects->getTaskStats($projects);
        $projectRows = [];
        foreach ($projects as $project) {
            $s = $stats[(int) $project->getId()];
            $projectRows[] = [
                'id' => (int) $project->getId(),
                'name' => $project->getName(),
                'color' => $project->getColor(),
                ...$s,
                'progress' => $s['total'] > 0 ? (int) round($s['done'] * 100 / $s['total']) : 0,
            ];
        }

        return [
            'totals' => [
                'tasks' => $total,
                'open' => $total - $done,
                'done' => $done,
                'overdue' => $this->tasks->countOverdue($user),
                'dueToday' => $this->tasks->countDueToday($user),
                'projects' => \count($projects),
                'completionRate' => $total > 0 ? (int) round($done * 100 / $total) : 0,
            ],
            'byStatus' => $byStatus,
            'byPriority' => array_merge(['urgent' => 0, 'high' => 0, 'medium' => 0, 'low' => 0], $this->tasks->countOpenByPriority($user)),
            'activity' => $this->activity($user),
            'upcoming' => $this->tasks->findUpcoming($user),
            'projects' => $projectRows,
        ];
    }

    /**
     * Tasks completed per day over the last ACTIVITY_DAYS days (oldest first, zero-filled).
     *
     * @return list<array{date: string, completed: int}>
     */
    private function activity(User $user): array
    {
        $start = new \DateTimeImmutable(sprintf('today -%d days', self::ACTIVITY_DAYS - 1));
        $buckets = [];
        for ($i = 0; $i < self::ACTIVITY_DAYS; ++$i) {
            $buckets[$start->modify("+$i days")->format('Y-m-d')] = 0;
        }

        foreach ($this->tasks->findCompletionDatesSince($user, $start) as $completedAt) {
            $day = $completedAt->format('Y-m-d');
            if (isset($buckets[$day])) {
                ++$buckets[$day];
            }
        }

        $out = [];
        foreach ($buckets as $date => $count) {
            $out[] = ['date' => $date, 'completed' => $count];
        }

        return $out;
    }
}
