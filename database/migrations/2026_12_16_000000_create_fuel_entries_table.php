<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fuel_entries', function (Blueprint $table) {
            $table->id();
            $table->date('occurred_on');
            // A unit, or a free concept for work without a unit ("Pasto calles", "Poda"): one of the two is required.
            $table->foreignId('unit_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('concept', 120)->nullable();
            $table->string('product', 20);
            $table->decimal('liters', 8, 1);
            // Tank the liters came out of. Null means they were bought at a gas station.
            $table->foreignId('source_unit_id')->nullable()->constrained('units')->restrictOnDelete();
            $table->string('task', 150)->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->index(['occurred_on', 'product']);
            $table->index('unit_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fuel_entries');
    }
};
