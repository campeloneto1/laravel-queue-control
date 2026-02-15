<?php

namespace Campelo\QueueControl\Console\Commands;

use Campelo\QueueControl\Models\JobMetric;
use Campelo\QueueControl\Services\QueueControlService;
use Illuminate\Console\Command;

class QueueStatsCommand extends Command
{
    protected $signature = 'queue-control:stats
                            {--queue= : Filter by queue name}
                            {--job= : Filter by job class}
                            {--hours=24 : Period in hours}';

    protected $description = 'Show queue statistics';

    public function handle(QueueControlService $service): int
    {
        $queue = $this->option('queue');
        $jobClass = $this->option('job');
        $hours = (int) $this->option('hours');

        $this->info("Queue Statistics (last {$hours} hours)");
        $this->newLine();

        if ($queue) {
            $this->showQueueStats($queue, $hours);
        } elseif ($jobClass) {
            $this->showJobClassStats($jobClass, $hours);
        } else {
            $this->showOverallStats($hours);
        }

        return self::SUCCESS;
    }

    protected function showOverallStats(int $hours): void
    {
        $query = JobMetric::lastHours($hours);

        $stats = [
            'Total Jobs' => (clone $query)->count(),
            'Completed' => (clone $query)->completed()->count(),
            'Failed' => (clone $query)->failed()->count(),
            'Cancelled' => (clone $query)->cancelled()->count(),
            'Processing' => (clone $query)->processing()->count(),
        ];

        $completed = (clone $query)->completed();

        if ($completed->count() > 0) {
            $stats['Avg Duration'] = round($completed->avg('duration_ms'), 2) . ' ms';
            $stats['Max Duration'] = round($completed->max('duration_ms'), 2) . ' ms';
            $stats['Avg Memory'] = $this->formatBytes($completed->avg('peak_memory'));
            $stats['Max Memory'] = $this->formatBytes($completed->max('peak_memory'));
        }

        $total = $stats['Total Jobs'];
        if ($total > 0) {
            $stats['Success Rate'] = round(($stats['Completed'] / $total) * 100, 2) . '%';
            $stats['Failure Rate'] = round(($stats['Failed'] / $total) * 100, 2) . '%';
        }

        $rows = [];
        foreach ($stats as $label => $value) {
            $rows[] = [$label, $value];
        }

        $this->table(['Metric', 'Value'], $rows);

        // Show top queues
        $this->newLine();
        $this->info('Jobs by Queue:');

        $byQueue = JobMetric::lastHours($hours)
            ->selectRaw('queue, COUNT(*) as total,
                         SUM(CASE WHEN status = "completed" THEN 1 ELSE 0 END) as completed,
                         SUM(CASE WHEN status = "failed" THEN 1 ELSE 0 END) as failed')
            ->groupBy('queue')
            ->orderByDesc('total')
            ->limit(10)
            ->get();

        $queueRows = $byQueue->map(function ($row) {
            return [
                $row->queue,
                $row->total,
                $row->completed,
                $row->failed,
            ];
        })->toArray();

        $this->table(['Queue', 'Total', 'Completed', 'Failed'], $queueRows);

        // Show top job classes
        $this->newLine();
        $this->info('Jobs by Class:');

        $byClass = JobMetric::lastHours($hours)
            ->selectRaw('job_class, COUNT(*) as total,
                         SUM(CASE WHEN status = "completed" THEN 1 ELSE 0 END) as completed,
                         SUM(CASE WHEN status = "failed" THEN 1 ELSE 0 END) as failed,
                         AVG(CASE WHEN status = "completed" THEN duration_ms ELSE NULL END) as avg_duration')
            ->groupBy('job_class')
            ->orderByDesc('total')
            ->limit(10)
            ->get();

        $classRows = $byClass->map(function ($row) {
            return [
                class_basename($row->job_class),
                $row->total,
                $row->completed,
                $row->failed,
                $row->avg_duration ? round($row->avg_duration, 2) . ' ms' : '-',
            ];
        })->toArray();

        $this->table(['Job Class', 'Total', 'Completed', 'Failed', 'Avg Duration'], $classRows);
    }

    protected function showQueueStats(string $queue, int $hours): void
    {
        $stats = JobMetric::getQueueStats($queue, $hours);

        $this->info("Queue: {$queue}");
        $this->newLine();

        $rows = [
            ['Total Jobs', $stats['total']],
            ['Completed', $stats['completed']],
            ['Failed', $stats['failed']],
            ['Cancelled', $stats['cancelled']],
            ['Processing', $stats['processing']],
            ['Avg Duration', $stats['avg_duration_ms'] ? round($stats['avg_duration_ms'], 2) . ' ms' : '-'],
            ['Max Duration', $stats['max_duration_ms'] ? round($stats['max_duration_ms'], 2) . ' ms' : '-'],
            ['Avg Memory', $stats['avg_memory'] ? $this->formatBytes($stats['avg_memory']) : '-'],
            ['Max Memory', $stats['max_memory'] ? $this->formatBytes($stats['max_memory']) : '-'],
        ];

        $this->table(['Metric', 'Value'], $rows);
    }

    protected function showJobClassStats(string $jobClass, int $hours): void
    {
        $stats = JobMetric::getJobClassStats($jobClass, $hours);

        $this->info("Job Class: {$jobClass}");
        $this->newLine();

        $rows = [
            ['Total Jobs', $stats['total']],
            ['Completed', $stats['completed']],
            ['Failed', $stats['failed']],
            ['Cancelled', $stats['cancelled']],
            ['Avg Duration', $stats['avg_duration_ms'] ? round($stats['avg_duration_ms'], 2) . ' ms' : '-'],
            ['Max Duration', $stats['max_duration_ms'] ? round($stats['max_duration_ms'], 2) . ' ms' : '-'],
            ['Avg Memory', $stats['avg_memory'] ? $this->formatBytes($stats['avg_memory']) : '-'],
            ['Max Memory', $stats['max_memory'] ? $this->formatBytes($stats['max_memory']) : '-'],
            ['Failure Rate', $stats['failure_rate'] . '%'],
        ];

        $this->table(['Metric', 'Value'], $rows);
    }

    protected function formatBytes(?float $bytes): string
    {
        if (!$bytes) {
            return '-';
        }

        if ($bytes < 1024) {
            return $bytes . ' B';
        }

        if ($bytes < 1048576) {
            return round($bytes / 1024, 2) . ' KB';
        }

        return round($bytes / 1048576, 2) . ' MB';
    }
}
