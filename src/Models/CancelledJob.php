<?php

namespace Campelo\QueueControl\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Prunable;

class CancelledJob extends Model
{
    use Prunable;

    protected $table = 'queue_control_cancelled_jobs';

    protected $fillable = [
        'uuid',
        'job_class',
        'batch_id',
        'campaign_id',
        'queue',
        'reason',
        'cancelled_by',
        'expires_at',
        'is_class_cancellation',
        'is_campaign_cancellation',
    ];

    protected $casts = [
        'cancelled_by' => 'integer',
        'expires_at' => 'datetime',
    ];

    // =========================================================================
    // SCOPES
    // =========================================================================

    /**
     * Scope to get active (non-expired) cancellations.
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where(function ($q) {
            $q->whereNull('expires_at')
              ->orWhere('expires_at', '>', now());
        });
    }

    /**
     * Scope to get cancellations by UUID.
     */
    public function scopeByUuid(Builder $query, string $uuid): Builder
    {
        return $query->where('uuid', $uuid);
    }

    /**
     * Scope to get cancellations by job class.
     */
    public function scopeByClass(Builder $query, string $jobClass): Builder
    {
        return $query->where('job_class', $jobClass);
    }

    /**
     * Scope to get cancellations by batch ID.
     */
    public function scopeByBatch(Builder $query, string $batchId): Builder
    {
        return $query->where('batch_id', $batchId);
    }

    /**
     * Scope to get cancellations by campaign ID.
     */
    public function scopeByCampaign(Builder $query, string $campaignId): Builder
    {
        return $query->where('campaign_id', $campaignId);
    }

    /**
     * Scope to get cancellations by queue.
     */
    public function scopeByQueue(Builder $query, string $queue): Builder
    {
        return $query->where('queue', $queue);
    }

    /**
     * Scope to get cancellations by user.
     */
    public function scopeByCancelledBy(Builder $query, int $userId): Builder
    {
        return $query->where('cancelled_by', $userId);
    }

    /**
     * Scope to get expired cancellations.
     */
    public function scopeExpired(Builder $query): Builder
    {
        return $query->whereNotNull('expires_at')
            ->where('expires_at', '<=', now());
    }

    // =========================================================================
    // PRUNABLE
    // =========================================================================

    /**
     * Get the prunable model query.
     */
    public function prunable(): Builder
    {
        $retentionHours = config('queue-control.cancellation.retention_hours', 24);

        return static::where('created_at', '<=', now()->subHours($retentionHours));
    }

    // =========================================================================
    // HELPERS
    // =========================================================================

    /**
     * Check if cancellation is still active.
     */
    public function isActive(): bool
    {
        return $this->expires_at === null || $this->expires_at->isFuture();
    }

    /**
     * Check if this cancellation matches a job.
     */
    public function matchesJob(?string $uuid, ?string $jobClass, ?string $batchId, ?string $campaignId = null): bool
    {
        if (!$this->isActive()) {
            return false;
        }

        // Check UUID match
        if ($this->uuid && $uuid && $this->uuid === $uuid) {
            return true;
        }

        // Check batch match
        if ($this->batch_id && $batchId && $this->batch_id === $batchId) {
            return true;
        }

        // Check campaign match
        if ($this->campaign_id && $campaignId && $this->campaign_id === $campaignId) {
            return true;
        }

        // Check class match (without specific UUID, batch, or campaign)
        if ($this->job_class && $jobClass && !$this->uuid && !$this->batch_id && !$this->campaign_id) {
            return $this->job_class === $jobClass;
        }

        return false;
    }

    /**
     * Get the user who cancelled this job.
     */
    public function cancelledByUser()
    {
        $userModel = config('queue-control.user_model', 'App\\Models\\User');

        if (!$this->cancelled_by) {
            return null;
        }

        return $userModel::find($this->cancelled_by);
    }
}
