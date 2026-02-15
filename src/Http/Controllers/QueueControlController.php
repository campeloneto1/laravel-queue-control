<?php

namespace Campelo\QueueControl\Http\Controllers;

use Campelo\QueueControl\Models\CancelledJob;
use Campelo\QueueControl\Models\JobMetric;
use Campelo\QueueControl\Models\QueueBatch;
use Campelo\QueueControl\Services\QueueControlService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class QueueControlController extends Controller
{
    public function __construct(protected QueueControlService $service)
    {
    }

    // =========================================================================
    // DASHBOARD / STATS
    // =========================================================================

    /**
     * Get overall dashboard statistics.
     */
    public function dashboard(Request $request): JsonResponse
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
        $stats['avg_memory_bytes'] = round($completed->avg('peak_memory') ?? 0);
        $stats['max_memory_bytes'] = round($completed->max('peak_memory') ?? 0);

        $total = $stats['total_jobs'];
        $stats['success_rate'] = $total > 0 ? round(($stats['completed'] / $total) * 100, 2) : 0;
        $stats['failure_rate'] = $total > 0 ? round(($stats['failed'] / $total) * 100, 2) : 0;

        // Active batches
        $stats['active_batches'] = QueueBatch::active()->count();

        // Paused queues
        $stats['paused_queues'] = $this->service->getPausedQueues();

        return response()->json([
            'success' => true,
            'data' => $stats,
        ]);
    }

    /**
     * Get queue list with sizes.
     */
    public function queues(Request $request): JsonResponse
    {
        $connection = $request->get('connection');
        $queues = $this->service->getQueues($connection);

        // Add paused status
        foreach ($queues as &$queue) {
            $queue['paused'] = $this->service->isQueuePaused($queue['name']);
        }

        return response()->json([
            'success' => true,
            'data' => $queues,
        ]);
    }

    /**
     * Get stats by queue.
     */
    public function queueStats(Request $request, string $queue): JsonResponse
    {
        $hours = $request->integer('hours', 24);
        $stats = JobMetric::getQueueStats($queue, $hours);

        $stats['paused'] = $this->service->isQueuePaused($queue);
        $stats['size'] = $this->service->getQueueSize($queue);

        return response()->json([
            'success' => true,
            'data' => $stats,
        ]);
    }

    /**
     * Get stats by job class.
     */
    public function jobClassStats(Request $request): JsonResponse
    {
        $jobClass = $request->get('job_class');
        $hours = $request->integer('hours', 24);

        if (!$jobClass) {
            return response()->json([
                'success' => false,
                'message' => 'job_class parameter is required.',
            ], 400);
        }

        $stats = JobMetric::getJobClassStats($jobClass, $hours);

        return response()->json([
            'success' => true,
            'data' => $stats,
        ]);
    }

    // =========================================================================
    // JOB METRICS
    // =========================================================================

    /**
     * List job metrics with filters.
     */
    public function metrics(Request $request): JsonResponse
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

        if ($batchId = $request->get('batch_id')) {
            $query->byBatch($batchId);
        }

        if ($hours = $request->integer('hours')) {
            $query->lastHours($hours);
        }

        if ($request->boolean('slow_only')) {
            $query->slow();
        }

        if ($request->boolean('failed_only')) {
            $query->failed();
        }

        $perPage = $request->integer('per_page', 50);
        $metrics = $query->orderByDesc('created_at')->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $metrics->items(),
            'meta' => [
                'current_page' => $metrics->currentPage(),
                'last_page' => $metrics->lastPage(),
                'per_page' => $metrics->perPage(),
                'total' => $metrics->total(),
            ],
        ]);
    }

    /**
     * Get a specific job metric.
     */
    public function metricShow(int $id): JsonResponse
    {
        $metric = JobMetric::find($id);

        if (!$metric) {
            return response()->json([
                'success' => false,
                'message' => 'Metric not found.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $metric,
        ]);
    }

    // =========================================================================
    // BATCHES
    // =========================================================================

    /**
     * List batches with filters.
     */
    public function batches(Request $request): JsonResponse
    {
        $query = QueueBatch::query();

        if ($status = $request->get('status')) {
            $query->status($status);
        }

        if ($queue = $request->get('queue')) {
            $query->byQueue($queue);
        }

        if ($jobClass = $request->get('job_class')) {
            $query->byJobClass($jobClass);
        }

        if ($request->boolean('active_only')) {
            $query->active();
        }

        $perPage = $request->integer('per_page', 20);
        $batches = $query->orderByDesc('created_at')->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $batches->items(),
            'meta' => [
                'current_page' => $batches->currentPage(),
                'last_page' => $batches->lastPage(),
                'per_page' => $batches->perPage(),
                'total' => $batches->total(),
            ],
        ]);
    }

    /**
     * Get a specific batch.
     */
    public function batchShow(string $batchId): JsonResponse
    {
        $batch = $this->service->getBatch($batchId);

        if (!$batch) {
            return response()->json([
                'success' => false,
                'message' => 'Batch not found.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $batch,
        ]);
    }

    /**
     * Cancel a batch.
     */
    public function batchCancel(Request $request, string $batchId): JsonResponse
    {
        $reason = $request->get('reason');
        $result = $this->service->cancelBatch($batchId, $reason);

        if ($result['success']) {
            return response()->json([
                'success' => true,
                'message' => "Batch cancelled. {$result['cancelled']} jobs affected.",
                'data' => $result,
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => $result['error'] ?? 'Failed to cancel batch.',
        ], 400);
    }

    // =========================================================================
    // QUEUE ACTIONS
    // =========================================================================

    /**
     * Clear a queue.
     */
    public function clearQueue(Request $request, string $queue): JsonResponse
    {
        $connection = $request->get('connection');
        $result = $this->service->clearQueue($queue, $connection);

        if ($result['success']) {
            return response()->json([
                'success' => true,
                'message' => "Queue cleared. {$result['cleared']} jobs removed.",
                'data' => $result,
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => $result['error'] ?? 'Failed to clear queue.',
        ], 400);
    }

    /**
     * Pause a queue.
     */
    public function pauseQueue(Request $request, string $queue): JsonResponse
    {
        $minutes = $request->integer('minutes');
        $result = $this->service->pauseQueue($queue, $minutes ?: null);

        if ($result) {
            $message = "Queue '{$queue}' paused.";
            if ($minutes) {
                $message .= " Will auto-resume in {$minutes} minutes.";
            }

            return response()->json([
                'success' => true,
                'message' => $message,
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => 'Failed to pause queue.',
        ], 400);
    }

    /**
     * Resume a paused queue.
     */
    public function resumeQueue(string $queue): JsonResponse
    {
        $result = $this->service->resumeQueue($queue);

        if ($result) {
            return response()->json([
                'success' => true,
                'message' => "Queue '{$queue}' resumed.",
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => 'Failed to resume queue.',
        ], 400);
    }

    // =========================================================================
    // JOB CANCELLATION
    // =========================================================================

    /**
     * Cancel a specific job by UUID.
     */
    public function cancelJob(Request $request): JsonResponse
    {
        $uuid = $request->get('uuid');
        $reason = $request->get('reason');

        if (!$uuid) {
            return response()->json([
                'success' => false,
                'message' => 'UUID is required.',
            ], 400);
        }

        $result = $this->service->cancelJob($uuid, $reason);

        return response()->json([
            'success' => $result,
            'message' => $result ? 'Job cancellation registered.' : 'Failed to register cancellation.',
        ]);
    }

    /**
     * Cancel all jobs of a specific class.
     */
    public function cancelJobsByClass(Request $request): JsonResponse
    {
        $jobClass = $request->get('job_class');
        $reason = $request->get('reason');
        $queue = $request->get('queue');

        if (!$jobClass) {
            return response()->json([
                'success' => false,
                'message' => 'job_class is required.',
            ], 400);
        }

        $result = $this->service->cancelJobsByClass($jobClass, $reason, $queue);

        return response()->json([
            'success' => true,
            'message' => 'Cancellation registered for job class.',
            'data' => [
                'job_class' => $jobClass,
                'queue' => $queue,
            ],
        ]);
    }

    /**
     * List cancelled jobs.
     */
    public function cancelledJobs(Request $request): JsonResponse
    {
        $query = CancelledJob::active();

        if ($jobClass = $request->get('job_class')) {
            $query->byClass($jobClass);
        }

        if ($queue = $request->get('queue')) {
            $query->byQueue($queue);
        }

        if ($batchId = $request->get('batch_id')) {
            $query->byBatch($batchId);
        }

        $perPage = $request->integer('per_page', 50);
        $cancelled = $query->orderByDesc('created_at')->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $cancelled->items(),
            'meta' => [
                'current_page' => $cancelled->currentPage(),
                'last_page' => $cancelled->lastPage(),
                'per_page' => $cancelled->perPage(),
                'total' => $cancelled->total(),
            ],
        ]);
    }

    // =========================================================================
    // FILTER OPTIONS
    // =========================================================================

    /**
     * Get available filter options.
     */
    public function filters(): JsonResponse
    {
        $queues = JobMetric::select('queue')
            ->distinct()
            ->pluck('queue')
            ->filter()
            ->values();

        $jobClasses = JobMetric::select('job_class')
            ->distinct()
            ->pluck('job_class')
            ->filter()
            ->values();

        $statuses = [
            JobMetric::STATUS_PENDING,
            JobMetric::STATUS_PROCESSING,
            JobMetric::STATUS_COMPLETED,
            JobMetric::STATUS_FAILED,
            JobMetric::STATUS_CANCELLED,
            JobMetric::STATUS_RELEASED,
        ];

        return response()->json([
            'success' => true,
            'data' => [
                'queues' => $queues,
                'job_classes' => $jobClasses,
                'statuses' => $statuses,
            ],
        ]);
    }
}
