<?php

use App\Modules\Complaints\Domain\ComplaintStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('districts', function (Blueprint $table) {
            $table->id();
            $table->string('code', 32)->unique();
            $table->string('name', 120);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('complaints', function (Blueprint $table) {
            $table->id();
            $table->ulid('reference')->unique();
            $table->foreignId('customer_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('district_id')->constrained()->restrictOnDelete();
            $table->string('disturbance_type', 100);
            $table->string('location', 255);
            $table->text('description');
            $table->enum('status', array_column(ComplaintStatus::cases(), 'value'))->default(ComplaintStatus::Waiting->value);
            $table->uuid('submission_token');
            $table->foreignId('verified_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->dateTime('verified_at')->nullable();
            $table->dateTime('completed_at')->nullable();
            $table->timestamps();
            $table->unique(['customer_id', 'submission_token']);
            $table->index(['customer_id', 'created_at', 'id']);
            $table->index(['status', 'created_at', 'id']);
            $table->index(['district_id', 'created_at', 'id']);
        });

        Schema::create('complaint_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('complaint_id')->unique()->constrained()->restrictOnDelete();
            $table->foreignId('officer_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('assigned_by')->constrained('users')->restrictOnDelete();
            $table->dateTime('assigned_at');
            $table->index(['officer_id', 'assigned_at', 'id']);
        });

        Schema::create('handling_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assignment_id')->unique()->constrained('complaint_assignments')->restrictOnDelete();
            $table->text('action_taken');
            $table->text('result');
            $table->unsignedInteger('version')->default(1);
            $table->dateTime('submitted_at');
            $table->dateTime('updated_at');
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->dateTime('reviewed_at')->nullable();
        });

        Schema::create('complaint_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('complaint_id')->constrained()->restrictOnDelete();
            $table->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $table->string('event_type', 40);
            $table->string('from_status', 16)->nullable();
            $table->string('to_status', 16)->nullable();
            $table->unsignedInteger('report_version')->nullable();
            $table->dateTime('occurred_at', 6);
            $table->index(['complaint_id', 'occurred_at', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('complaint_events');
        Schema::dropIfExists('handling_reports');
        Schema::dropIfExists('complaint_assignments');
        Schema::dropIfExists('complaints');
        Schema::dropIfExists('districts');
    }
};
