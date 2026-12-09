<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Master list of reusable specification attributes (Processor, RAM, ...).
        Schema::create('specification_attributes', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->string('group', 60)->nullable();
            $table->string('placeholder')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_default')->default(false); // pre-filled on new product form
            $table->timestamps();
        });

        // Each product has many specification rows (structured, dynamic).
        Schema::create('product_specifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->foreignId('specification_attribute_id')->nullable()
                ->constrained('specification_attributes')->nullOnDelete();
            $table->string('label', 100);
            $table->string('value', 500);
            $table->boolean('is_highlight')->default(false); // shown as short spec on cards
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['product_id', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_specifications');
        Schema::dropIfExists('specification_attributes');
    }
};
