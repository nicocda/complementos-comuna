<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('form_submissions', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('number')->unique();
            $table->string('form', 60);
            $table->string('status', 20);
            $table->json('data');
            $table->json('files');
            $table->string('applicant_name', 170);
            $table->string('applicant_email', 150);
            $table->string('applicant_phone', 30)->nullable();
            $table->string('unique_value', 150)->nullable();
            $table->timestamp('consented_at');
            // Unguessable key of the public permit page (the QR points to it).
            $table->string('token', 40)->unique();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('review_notes')->nullable();
            $table->foreignId('revoked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('revoked_at')->nullable();
            $table->text('revoke_reason')->nullable();
            $table->timestamps();

            $table->index(['form', 'status']);
            $table->index(['form', 'unique_value']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('form_submissions');
    }
};
