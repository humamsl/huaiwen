<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('serial_numbers', function (Blueprint $table) {
            $table->id();
            // Stored normalised (trimmed, uppercase). Unique: one SN = one unit.
            $table->string('serial_number', 64)->unique();
            $table->foreignId('product_id')->constrained('products')->restrictOnDelete();
            $table->string('customer_name', 150)->nullable(); // private, never public
            $table->date('purchase_date')->nullable();
            $table->text('notes')->nullable(); // internal, never public
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('product_id');
        });

        // One warranty record per serial number (1:1).
        Schema::create('warranty_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('serial_number_id')->unique()->constrained('serial_numbers')->cascadeOnDelete();
            $table->date('start_date');
            $table->unsignedSmallInteger('duration_months');
            $table->date('end_date');
            $table->string('coverage', 150)->nullable(); // e.g. "Standard Warranty - Parts & Labor"
            $table->timestamps();

            $table->index('start_date');
            $table->index('end_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('warranty_records');
        Schema::dropIfExists('serial_numbers');
    }
};
