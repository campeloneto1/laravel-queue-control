<?php

namespace Campelo\QueueControl\Traits;

use Campelo\QueueControl\Models\JobMetric;
use Campelo\QueueControl\Services\QueueControlService;
use Illuminate\Support\Str;

/**
 * Add this trait to your jobs to enable metrics tracking.
 *
 * Usage:
 * class SendEmailJob implements ShouldQueue
 * {
 *     use Dispatchable, InteractsWithQueue, Queueable, SerializesModels, Trackable;
 *
 *     public function handle()
 *     {
 *         // Job is automatically tracked
 *     }
 * }
 */
trait Trackable
{
    /**
     * The unique identifier for tracking this job.
     */
    public ?string $trackingUuid = null;

    /**
     * Whether to store the job payload in metrics.
     */
    public bool $trackPayload = false;

    /**
     * Initialize the Trackable trait.
     */
    public function initializeTrackable(): void
    {
        if (!$this->trackingUuid) {
            $this->trackingUuid = (string) Str::uuid();
        }
    }

    /**
     * Get the tracking UUID for this job.
     */
    public function getTrackingUuid(): ?string
    {
        return $this->trackingUuid;
    }

    /**
     * Enable payload tracking for this job.
     */
    public function withPayloadTracking(): self
    {
        $this->trackPayload = true;

        return $this;
    }

    /**
     * Get the payload data to store (override in job if needed).
     */
    public function getTrackablePayload(): ?array
    {
        if (!$this->trackPayload) {
            return null;
        }

        // Get public properties as payload
        $reflection = new \ReflectionObject($this);
        $payload = [];

        foreach ($reflection->getProperties(\ReflectionProperty::IS_PUBLIC) as $property) {
            $name = $property->getName();

            // Skip trait properties
            if (in_array($name, ['trackingUuid', 'trackPayload', 'queueControlUuid', 'queueControlBatchId'])) {
                continue;
            }

            $value = $property->getValue($this);

            // Only include scalar values and arrays
            if (is_scalar($value) || is_array($value) || is_null($value)) {
                $payload[$name] = $value;
            } elseif (is_object($value)) {
                // For models, store the class and ID
                if (method_exists($value, 'getKey')) {
                    $payload[$name] = [
                        '_class' => get_class($value),
                        '_id' => $value->getKey(),
                    ];
                }
            }
        }

        return $payload;
    }

    /**
     * Get the metric record for this job.
     */
    public function getMetric(): ?JobMetric
    {
        if (!$this->trackingUuid) {
            return null;
        }

        return JobMetric::where('uuid', $this->trackingUuid)->first();
    }

    /**
     * Get metrics for this job class.
     */
    public static function metrics(): \Illuminate\Database\Eloquent\Builder
    {
        return JobMetric::byJobClass(static::class);
    }

    /**
     * Get statistics for this job class.
     */
    public static function statistics(?int $lastHours = null): array
    {
        return JobMetric::getJobClassStats(static::class, $lastHours);
    }
}
