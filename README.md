# Laravel Queue Control

Queue orchestration and job control for Laravel. Cancel jobs, clear queues, pause workers, and manage job batches with ease.

## The Problem

Laravel Horizon is great for monitoring, but it can't help you when you need to:

- **Cancel pending jobs** - You dispatched 15,000 email jobs and realized the content was wrong
- **Clear a specific queue** - A queue is clogged with problematic jobs
- **Pause processing** - Need to stop workers temporarily without killing them
- **Cancel jobs by type** - Cancel all `SendEmailJob` jobs, but keep everything else running

This package solves these problems.

## Requirements

- PHP 8.1+
- Laravel 10.x or 11.x
- Redis or Database queue driver

## Installation

```bash
composer require campelo/laravel-queue-control
```

Publish the configuration and migrations:

```bash
php artisan vendor:publish --provider="Campelo\QueueControl\QueueControlServiceProvider"
php artisan migrate
```

## Configuration

After publishing, configure in `config/queue-control.php`:

```php
return [
    // Which users can perform destructive actions (cancel, clear, pause)
    'allowed_users' => env('QUEUE_CONTROL_ALLOWED_USERS')
        ? array_map('intval', explode(',', env('QUEUE_CONTROL_ALLOWED_USERS')))
        : [],

    // Queues to monitor
    'queues' => ['default', 'emails', 'notifications'],

    // Dashboard settings
    'dashboard' => [
        'enabled' => true,
        'path' => 'queue-control',
        'middleware' => ['web', 'auth'],
    ],
];
```

Add authorized user IDs to your `.env`:

```env
QUEUE_CONTROL_ALLOWED_USERS=1,2,3
```

## Usage

### Web Dashboard

Access the dashboard at `/queue-control` (or your configured path).

The dashboard provides:
- Real-time queue statistics
- Job success/failure rates
- Active batches monitoring
- Queue pause/resume controls
- Job cancellation interface

### Artisan Commands

```bash
# List all queues with job counts
php artisan queue-control:list

# Show queue statistics
php artisan queue-control:stats
php artisan queue-control:stats --queue=emails --hours=24

# Clear a queue
php artisan queue-control:clear emails

# Cancel a specific job by UUID
php artisan queue-control:cancel --uuid=550e8400-e29b-41d4-a716-446655440000

# Cancel all jobs of a specific type
php artisan queue-control:cancel --class="App\Jobs\SendEmailJob"

# Cancel all jobs of a type in a specific queue
php artisan queue-control:cancel --class="App\Jobs\SendEmailJob" --queue=emails

# Pause a queue (jobs will be held, not processed)
php artisan queue-control:pause emails

# Resume a paused queue
php artisan queue-control:resume emails

# Cleanup old records
php artisan queue-control:cleanup
php artisan queue-control:cleanup --dry-run
```

### Using the Facade

```php
use Campelo\QueueControl\Facades\QueueControl;

// Get all queues with sizes
$queues = QueueControl::getQueues();

// Get queue size
$size = QueueControl::getQueueSize('emails');

// Clear a queue
$cleared = QueueControl::clearQueue('emails');

// Cancel a specific job
QueueControl::cancelJob('550e8400-e29b-41d4-a716-446655440000');

// Cancel all jobs of a type
QueueControl::cancelJobsByClass(SendEmailJob::class);

// Cancel jobs of a type in a specific queue
QueueControl::cancelJobsByClass(SendEmailJob::class, 'emails');

// Pause/Resume
QueueControl::pauseQueue('emails');
QueueControl::resumeQueue('emails');

// Check if paused
if (QueueControl::isQueuePaused('emails')) {
    // Queue is paused
}
```

### Tracking Jobs with Traits

Add the `Cancellable` trait to your jobs for UUID-based cancellation:

```php
use Campelo\QueueControl\Traits\Cancellable;

class SendEmailJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;
    use Cancellable;

    public function handle()
    {
        // Your job logic
    }
}
```

Add the `Trackable` trait for metrics tracking:

```php
use Campelo\QueueControl\Traits\Trackable;

class SendEmailJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;
    use Cancellable, Trackable;

    public function handle()
    {
        // Your job logic
    }
}
```

### Batch Management

Create and manage job batches:

```php
use Campelo\QueueControl\Facades\QueueControl;

// Create a batch
$batch = QueueControl::createBatch(
    name: 'Send Newsletter #42',
    totalJobs: 15000,
    jobClass: SendEmailJob::class,
    queue: 'emails'
);

// Use the batch ID in your jobs
foreach ($recipients as $recipient) {
    SendEmailJob::dispatch($recipient)
        ->withBatchId($batch->batch_id);
}

// Later, cancel the entire batch if needed
QueueControl::cancelBatch($batch->batch_id);
```

## API Endpoints

When API routes are enabled, the following endpoints are available:

| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | `/api/queue-control/dashboard` | Get dashboard statistics |
| GET | `/api/queue-control/queues` | List all queues |
| POST | `/api/queue-control/queues/{queue}/clear` | Clear a queue |
| POST | `/api/queue-control/queues/{queue}/pause` | Pause a queue |
| POST | `/api/queue-control/queues/{queue}/resume` | Resume a queue |
| POST | `/api/queue-control/jobs/cancel` | Cancel a job by UUID |
| POST | `/api/queue-control/jobs/cancel-by-class` | Cancel jobs by class |
| GET | `/api/queue-control/metrics` | Get job metrics |
| GET | `/api/queue-control/batches` | List batches |
| POST | `/api/queue-control/batches/{id}/cancel` | Cancel a batch |

## How It Works

### Job Cancellation

When you cancel a job, this package:

1. Records the cancellation in cache (fast lookup) and database (persistence)
2. Before each job processes, the `Queue::before` event checks if it's cancelled
3. If cancelled, the job is deleted without executing

This means already-dispatched jobs can be cancelled before they run.

### Queue Pausing

When you pause a queue:

1. A flag is set in cache marking the queue as paused
2. When a worker picks up a job from a paused queue, it releases the job back with a delay
3. This effectively holds all jobs without losing them
4. Resume removes the flag and processing continues normally

## Cleanup

Schedule the cleanup command to remove old records:

```php
// app/Console/Kernel.php
protected function schedule(Schedule $schedule)
{
    $schedule->command('queue-control:cleanup')->daily();
}
```

Or with Laravel 11:

```php
// bootstrap/app.php or routes/console.php
Schedule::command('queue-control:cleanup')->daily();
```

## License

MIT License. See [LICENSE](LICENSE) for details.
