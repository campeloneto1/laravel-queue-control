<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('queue_control_cancelled_jobs', function (Blueprint $table) {
            $table->id();
            $table->string('uuid')->nullable()->index();
            $table->string('job_class')->nullable()->index();
            $table->string('batch_id')->nullable()->index();
            $table->string('campaign_id')->nullable()->index();
            $table->string('queue')->nullable()->index();
            $table->text('reason')->nullable();
            $table->unsignedBigInteger('cancelled_by')->nullable()->index();
            $table->timestamp('expires_at')->nullable()->index();
            $table->boolean('is_class_cancellation')->default(false);
            $table->boolean('is_campaign_cancellation')->default(false);
            $table->timestamps();

            // Composite indexes for common queries
            $table->index(['job_class', 'created_at']);
            $table->index(['batch_id', 'created_at']);
            $table->index(['campaign_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('queue_control_cancelled_jobs');
    }
};
