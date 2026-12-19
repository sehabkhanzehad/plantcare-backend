<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('listings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title');
            $table->text('description');
            $table->unsignedInteger('price');
            $table->char('currency', 3)->default('BDT');
            $table->string('category', 32);
            $table->string('condition', 32);
            $table->unsignedSmallInteger('quantity')->default(1);
            $table->string('status', 16)->default('active');
            $table->boolean('is_official_store')->default(false);
            $table->string('seller_type', 16)->default('user');
            $table->string('seller_name');
            $table->string('plant_id')->nullable();
            $table->timestamps();

            $table->index(['status', 'category', 'created_at']);
            $table->index(['is_official_store', 'status']);
        });

        Schema::create('listing_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('listing_id')->constrained()->cascadeOnDelete();
            $table->text('url');
            $table->unsignedTinyInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('listing_id')->constrained()->cascadeOnDelete();
            $table->foreignId('buyer_user_id')->constrained('users')->cascadeOnDelete();
            $table->string('title');
            $table->unsignedInteger('price');
            $table->char('currency', 3)->default('BDT');
            $table->text('image_url')->nullable();
            $table->string('seller_name');
            $table->string('status', 16)->default('placed');
            $table->timestamp('placed_at');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
        Schema::dropIfExists('listing_images');
        Schema::dropIfExists('listings');
    }
};
