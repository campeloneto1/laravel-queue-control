<?php

namespace Campelo\QueueControl\Http\Controllers;

use Campelo\QueueControl\Models\JobMetric;
use Campelo\QueueControl\Models\QueueBatch;
use Campelo\QueueControl\Services\QueueControlService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(protected QueueControlService $service)
    {
    }

    /**
     * Show the dashboard.
     */
    public function index(Request $request): View
    {
        $hours = $request->integer('hours', 24);

        $query = JobMetric::lastHours($hours);

        $stats = [
            'period_hours' => $hours,
            'total_jobs' => (clone $query)->count(),
            'completed' => (clone $query)->completed()->count(),
            'failed' => (clone $query)->failed()->count(),
            'cancelled' => (clone $query)->cancelled()->count(),
            'processing' => (clone $query)->processing()->count(),
        ];

        $completed = (clone $query)->completed();
        $stats['avg_duration_ms'] = round($completed->avg('duration_ms') ?? 0, 2);
        $stats['max_duration_ms'] = round($completed->max('duration_ms') ?? 0, 2);

        $total = $stats['total_jobs'];
        $stats['success_rate'] = $total > 0 ? round(($stats['completed'] / $total) * 100, 2) : 0;
        $stats['failure_rate'] = $total > 0 ? round(($stats['failed'] / $total) * 100, 2) : 0;

        // Queues
        $queues = $this->service->getQueues();
        foreach ($queues as &$queue) {
            $queue['paused'] = $this->service->isQueuePaused($queue['name']);
        }

        // Active batches
        $activeBatches = QueueBatch::active()->orderByDesc('created_at')->limit(10)->get();

        // Recent failed jobs
        $recentFailed = JobMetric::failed()
            ->orderByDesc('created_at')
            ->limit(10)
            ->get();

        // Jobs by class (last 24h)
        $jobsByClass = JobMetric::lastHours($hours)
            ->selectRaw('job_class, COUNT(*) as total,
                         SUM(CASE WHEN status = "completed" THEN 1 ELSE 0 END) as completed,
                         SUM(CASE WHEN status = "failed" THEN 1 ELSE 0 END) as failed')
            ->groupBy('job_class')
            ->orderByDesc('total')
            ->limit(10)
            ->get();

        return view('queue-control::dashboard', [
            'stats' => $stats,
            'queues' => $queues,
            'activeBatches' => $activeBatches,
            'recentFailed' => $recentFailed,
            'jobsByClass' => $jobsByClass,
        ]);
    }

    /**
     * Show metrics list.
     */
    public function metrics(Request $request): View
    {
        $query = JobMetric::query();

        if ($status = $request->get('status')) {
            $query->status($status);
        }

        if ($queue = $request->get('queue')) {
            $query->byQueue($queue);
        }

        if ($jobClass = $request->get('job_class')) {
            $query->byJobClass($jobClass);
        }

        if ($hours = $request->integer('hours')) {
            $query->lastHours($hours);
        }

        $metrics = $query->orderByDesc('created_at')->paginate(50);

        $queues = JobMetric::select('queue')->distinct()->pluck('queue')->filter()->values();
        $jobClasses = JobMetric::select('job_class')->distinct()->pluck('job_class')->filter()->values();

        return view('queue-control::metrics', [
            'metrics' => $metrics,
            'queues' => $queues,
            'jobClasses' => $jobClasses,
            'filters' => $request->only(['status', 'queue', 'job_class', 'hours']),
        ]);
    }

    /**
     * Show batches list.
     */
    public function batches(Request $request): View
    {
        $query = QueueBatch::query();

        if ($status = $request->get('status')) {
            $query->status($status);
        }

        if ($request->boolean('active_only')) {
            $query->active();
        }

        $batches = $query->orderByDesc('created_at')->paginate(20);

        return view('queue-control::batches', [
            'batches' => $batches,
            'filters' => $request->only(['status', 'active_only']),
        ]);
    }

    /**
     * Show single batch.
     */
    public function batchShow(string $batchId): View
    {
        $batch = QueueBatch::where('batch_id', $batchId)->firstOrFail();

        $metrics = JobMetric::byBatch($batchId)
            ->orderByDesc('created_at')
            ->paginate(50);

        return view('queue-control::batch-show', [
            'batch' => $batch,
            'metrics' => $metrics,
        ]);
    }

    /**
     * Show queues list.
     */
    public function queues(): View
    {
        $queues = $this->service->getQueues();

        foreach ($queues as &$queue) {
            $queue['paused'] = $this->service->isQueuePaused($queue['name']);
        }

        return view('queue-control::queues', [
            'queues' => $queues,
        ]);
    }

    /**
     * Show jobs list.
     */
    public function jobs(Request $request): View
    {
        $hours = $request->integer('period', 24);

        $query = JobMetric::lastHours($hours);

        if ($status = $request->get('status')) {
            $query->status($status);
        }

        if ($queue = $request->get('queue')) {
            $query->byQueue($queue);
        }

        if ($jobClass = $request->get('job_class')) {
            $query->byJobClass($jobClass);
        }

        $jobs = $query->orderByDesc('created_at')->paginate(50);

        // Stats
        $statsQuery = JobMetric::lastHours($hours);
        if ($jobClass) {
            $statsQuery->byJobClass($jobClass);
        }
        if ($queue) {
            $statsQuery->byQueue($queue);
        }

        $total = (clone $statsQuery)->count();
        $completed = (clone $statsQuery)->completed()->count();
        $failed = (clone $statsQuery)->failed()->count();
        $cancelled = (clone $statsQuery)->cancelled()->count();

        $stats = [
            'total' => $total,
            'completed' => $completed,
            'failed' => $failed,
            'cancelled' => $cancelled,
            'success_rate' => $total > 0 ? round(($completed / $total) * 100, 1) : 0,
        ];

        // Filters options
        $jobClasses = JobMetric::select('job_class')->distinct()->pluck('job_class')->filter()->values();
        $queueNames = JobMetric::select('queue')->distinct()->pluck('queue')->filter()->values();

        return view('queue-control::jobs', [
            'jobs' => $jobs,
            'stats' => $stats,
            'jobClasses' => $jobClasses,
            'queueNames' => $queueNames,
        ]);
    }
}
