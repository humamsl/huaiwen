<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained('product_categories')->restrictOnDelete();
            $table->string('name', 160);
            $table->string('slug', 180)->unique();
            $table->string('model_number', 60)->unique();
            $table->string('short_description', 300)->nullable();
            $table->longText('description')->nullable();
            $table->json('features')->nullable(); // ordered list of highlight strings
            $table->string('image_path')->nullable();
            $table->string('thumbnail_path')->nullable();
            $table->string('image_alt')->nullable();
            $table->text('warranty_info')->nullable(); // general warranty terms shown on product page
            $table->unsignedSmallInteger('default_warranty_months')->default(24);
            $table->string('status', 20)->default('draft'); // draft | published
            $table->boolean('is_featured')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamp('published_at')->nullable();
            $table->string('meta_title')->nullable();
            $table->string('meta_description', 320)->nullable();
            $table->timestamps();

            $table->index(['status', 'is_featured']);
            $table->index(['status', 'category_id']);
            $table->index('name');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
