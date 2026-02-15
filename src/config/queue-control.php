<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Enable Queue Control
    |--------------------------------------------------------------------------
    |
    | Enable or disable the queue control globally.
    |
    */
    'enabled' => env('QUEUE_CONTROL_ENABLED', true),

    /*
    |--------------------------------------------------------------------------
    | Database Connection
    |--------------------------------------------------------------------------
    |
    | The database connection to use for storing job tracking data.
    | Leave null to use the default connection.
    |
    */
    'connection' => env('QUEUE_CONTROL_CONNECTION', null),

    /*
    |--------------------------------------------------------------------------
    | Table Prefix
    |--------------------------------------------------------------------------
    |
    | Prefix for the queue control tables.
    |
    */
    'table_prefix' => 'queue_control_',

    /*
    |--------------------------------------------------------------------------
    | Queue Connection
    |--------------------------------------------------------------------------
    |
    | The queue connection to monitor. Leave null to monitor all connections.
    |
    */
    'queue_connection' => env('QUEUE_CONTROL_QUEUE_CONNECTION', null),

    /*
    |--------------------------------------------------------------------------
    | Tracked Queues
    |--------------------------------------------------------------------------
    |
    | Specific queues to track. Empty array means track all queues.
    |
    */
    'tracked_queues' => [],

    /*
    |--------------------------------------------------------------------------
    | Cancellable Jobs
    |--------------------------------------------------------------------------
    |
    | Configuration for job cancellation feature.
    |
    */
    'cancellation' => [
        // Enable job cancellation tracking
        'enabled' => env('QUEUE_CONTROL_CANCELLATION_ENABLED', true),

        // How long to keep cancellation records (in hours)
        'retention_hours' => env('QUEUE_CONTROL_CANCELLATION_RETENTION', 24),

        // Check interval in the job (milliseconds) - lower = faster cancellation
        'check_interval_ms' => 0,
    ],

    /*
    |--------------------------------------------------------------------------
    | Batch Control
    |--------------------------------------------------------------------------
    |
    | Configuration for batch job management.
    |
    */
    'batches' => [
        // Enable batch tracking
        'enabled' => env('QUEUE_CONTROL_BATCHES_ENABLED', true),

        // Auto-generate batch ID for jobs dispatched together
        'auto_batch' => env('QUEUE_CONTROL_AUTO_BATCH', false),

        // Retention days for batch records
        'retention_days' => env('QUEUE_CONTROL_BATCH_RETENTION', 7),
    ],

    /*
    |--------------------------------------------------------------------------
    | Metrics & Monitoring
    |--------------------------------------------------------------------------
    |
    | Configuration for metrics collection.
    |
    */
    'metrics' => [
        // Enable metrics collection
        'enabled' => env('QUEUE_CONTROL_METRICS_ENABLED', true),

        // Metrics retention (in days)
        'retention_days' => env('QUEUE_CONTROL_METRICS_RETENTION', 7),

        // Snapshot interval (in seconds)
        'snapshot_interval' => 60,
    ],

    /*
    |--------------------------------------------------------------------------
    | API Routes
    |--------------------------------------------------------------------------
    |
    | Configuration for the built-in API routes.
    |
    */
    'routes_enabled' => env('QUEUE_CONTROL_ROUTES_ENABLED', true),

    'route_prefix' => env('QUEUE_CONTROL_ROUTE_PREFIX', 'api/queue-control'),

    'route_middleware' => ['api', 'auth'],

    /*
    |--------------------------------------------------------------------------
    | Dashboard
    |--------------------------------------------------------------------------
    |
    | Configuration for the web dashboard.
    |
    */
    'dashboard' => [
        'enabled' => env('QUEUE_CONTROL_DASHBOARD_ENABLED', true),

        'path' => env('QUEUE_CONTROL_DASHBOARD_PATH', 'queue-control'),

        'middleware' => ['web', 'auth'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Redis Configuration
    |--------------------------------------------------------------------------
    |
    | Redis-specific configuration for queue inspection.
    |
    */
    'redis' => [
        // Redis connection name
        'connection' => env('QUEUE_CONTROL_REDIS_CONNECTION', 'default'),

        // Cache prefix for control data
        'prefix' => 'queue_control:',
    ],

    /*
    |--------------------------------------------------------------------------
    | Notifications
    |--------------------------------------------------------------------------
    |
    | Send notifications for queue events.
    |
    */
    'notifications' => [
        'enabled' => env('QUEUE_CONTROL_NOTIFICATIONS_ENABLED', false),

        'channels' => explode(',', env('QUEUE_CONTROL_NOTIFY_CHANNELS', 'mail')),

        'mail' => [
            'to' => env('QUEUE_CONTROL_NOTIFY_EMAIL', null),
        ],

        'slack' => [
            'webhook_url' => env('QUEUE_CONTROL_SLACK_WEBHOOK', null),
        ],

        // Events that trigger notifications
        'notify_on' => [
            'queue_paused' => true,
            'batch_cancelled' => true,
            'queue_cleared' => true,
            'worker_stopped' => true,
            'job_failed_threshold' => 10, // Notify after X consecutive failures
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Authorization
    |--------------------------------------------------------------------------
    |
    | User IDs authorized to perform destructive actions.
    | Use allowed_users for simple setup, or permissions for granular control.
    |
    */
    'allowed_users' => env('QUEUE_CONTROL_ALLOWED_USERS')
        ? array_map('intval', explode(',', env('QUEUE_CONTROL_ALLOWED_USERS')))
        : [],

    /*
    |--------------------------------------------------------------------------
    | Granular Permissions
    |--------------------------------------------------------------------------
    |
    | Define fine-grained permissions per action.
    | Values can be:
    |   - User IDs (integers): [1, 2, 3]
    |   - Role names (strings): ['admin', 'ops'] - requires HasRoles trait
    |   - Gate abilities: Define 'queue-control.pause' etc in AuthServiceProvider
    |
    | Available actions: pause, resume, cancel, clear
    |
    | Example:
    |   'permissions' => [
    |       'pause' => ['admin', 'ops'],
    |       'resume' => ['admin', 'ops'],
    |       'cancel' => ['admin', 'ops', 'support'],
    |       'clear' => ['admin'],
    |   ],
    |
    */
    'permissions' => [
        // 'pause' => [],
        // 'resume' => [],
        // 'cancel' => [],
        // 'clear' => [],
    ],

    /*
    |--------------------------------------------------------------------------
    | Console Commands
    |--------------------------------------------------------------------------
    |
    | Allow queue control actions from console commands (artisan).
    |
    */
    'console_allowed' => env('QUEUE_CONTROL_CONSOLE_ALLOWED', true),

    /*
    |--------------------------------------------------------------------------
    | User Model
    |--------------------------------------------------------------------------
    |
    | The user model class for displaying who performed actions.
    |
    */
    'user_model' => env('QUEUE_CONTROL_USER_MODEL', 'App\\Models\\User'),
];
