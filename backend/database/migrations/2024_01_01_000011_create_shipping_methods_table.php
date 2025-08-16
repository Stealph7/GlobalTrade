<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shipping_methods', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('carrier');
            $table->string('service_code')->nullable();
            $table->text('description')->nullable();
            $table->decimal('base_price', 8, 2);
            $table->decimal('price_per_kg', 8, 2)->default(0.00);
            $table->integer('estimated_days_min');
            $table->integer('estimated_days_max');
            $table->boolean('is_active')->default(true);
            $table->boolean('is_express')->default(false);
            $table->json('supported_countries')->nullable();
            $table->json('excluded_countries')->nullable();
            $table->json('weight_limits')->nullable();
            $table->json('dimension_limits')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->softDeletes();
            
            $table->index(['carrier', 'is_active']);
            $table->index(['is_express', 'is_active']);
            $table->index('base_price');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shipping_methods');
    }
};
