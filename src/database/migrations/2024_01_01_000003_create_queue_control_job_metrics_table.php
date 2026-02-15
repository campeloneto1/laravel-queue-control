<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('queue_control_job_metrics', function (Blueprint $table) {
            $table->id();
            $table->string('uuid')->nullable()->index();
            $table->string('job_class')->index();
            $table->string('queue')->index();
            $table->string('connection')->nullable();
            $table->string('batch_id')->nullable()->index();
            $table->string('status')->default('pending')->index();
            $table->unsignedInteger('attempts')->default(0);
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->decimal('duration_ms', 12, 2)->nullable()->index();
            $table->unsignedBigInteger('memory_usage')->nullable();
            $table->unsignedBigInteger('peak_memory')->nullable();
            $table->string('exception_class')->nullable();
            $table->text('exception_message')->nullable();
            $table->json('payload')->nullable();
            $table->timestamps();

            // Composite indexes for statistics queries
            $table->index(['job_class', 'status', 'created_at']);
            $table->index(['queue', 'status', 'created_at']);
            $table->index(['status', 'created_at']);
            $table->index(['batch_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('queue_control_job_metrics');
    }
};
