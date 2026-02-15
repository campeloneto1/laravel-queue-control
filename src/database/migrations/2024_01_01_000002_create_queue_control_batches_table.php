<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('queue_control_batches', function (Blueprint $table) {
            $table->id();
            $table->string('batch_id')->unique();
            $table->string('name')->nullable();
            $table->string('job_class')->nullable()->index();
            $table->string('queue')->nullable()->index();
            $table->unsignedInteger('total_jobs')->default(0);
            $table->unsignedInteger('pending_jobs')->default(0);
            $table->unsignedInteger('processed_jobs')->default(0);
            $table->unsignedInteger('failed_jobs')->default(0);
            $table->unsignedInteger('cancelled_jobs')->default(0);
            $table->string('status')->default('pending')->index();
            $table->unsignedBigInteger('created_by')->nullable()->index();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable()->index();
            $table->timestamp('cancelled_at')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();

            // Composite indexes
            $table->index(['status', 'created_at']);
            $table->index(['queue', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('queue_control_batches');
    }
};
