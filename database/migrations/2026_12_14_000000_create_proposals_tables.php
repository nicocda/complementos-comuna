<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('proposals', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('number')->unique();
            $table->string('status', 30)->default('presentada')->index();
            // Status to resume when the proposal leaves "on hold".
            $table->string('held_from', 30)->nullable();

            $table->string('title', 150);
            $table->text('description');
            $table->string('area', 30)->index();
            $table->string('location', 150)->nullable();
            $table->string('origin', 150)->nullable();
            $table->string('priority', 10);
            $table->foreignId('responsible_id')->nullable()->constrained('users')->nullOnDelete();
            $table->date('target_date')->nullable();
            $table->decimal('estimated_budget', 14, 2)->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();

            $table->timestamps();
        });

        Schema::create('proposal_actions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proposal_id')->constrained()->cascadeOnDelete();
            $table->string('description', 255);
            $table->foreignId('responsible_id')->nullable()->constrained('users')->nullOnDelete();
            $table->date('due_date')->nullable();
            $table->string('status', 20)->default('pendiente')->index();
            $table->date('completed_on')->nullable();
            $table->timestamps();
        });

        // Logbook written by people: what was done, with whom and what was decided.
        Schema::create('proposal_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proposal_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('kind', 20);
            $table->date('happened_on');
            $table->string('contacts', 255)->nullable();
            $table->text('detail');
            $table->text('decision')->nullable();
            $table->timestamps();
        });

        Schema::create('proposal_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proposal_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            // Equal from/to means an edit rather than a status change.
            $table->string('from_status', 30)->nullable();
            $table->string('to_status', 30);
            $table->text('comment')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('proposal_events');
        Schema::dropIfExists('proposal_entries');
        Schema::dropIfExists('proposal_actions');
        Schema::dropIfExists('proposals');
    }
};
