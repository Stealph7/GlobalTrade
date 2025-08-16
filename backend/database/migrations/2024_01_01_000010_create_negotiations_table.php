<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('negotiations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('buyer_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('seller_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('product_id')->constrained()->onDelete('cascade');
            $table->foreignId('store_id')->constrained()->onDelete('cascade');
            $table->decimal('original_price', 10, 2);
            $table->decimal('proposed_price', 10, 2);
            $table->decimal('final_price', 10, 2)->nullable();
            $table->enum('status', ['pending', 'accepted', 'rejected', 'counter_offered', 'expired'])->default('pending');
            $table->text('buyer_message_en');
            $table->text('buyer_message_fr')->nullable();
            $table->text('buyer_message_es')->nullable();
            $table->text('seller_message_en')->nullable();
            $table->text('seller_message_fr')->nullable();
            $table->text('seller_message_es')->nullable();
            $table->string('original_language', 5)->default('en');
            $table->boolean('is_translated')->default(false);
            $table->timestamp('expires_at');
            $table->timestamp('accepted_at')->nullable();
            $table->timestamp('rejected_at')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->softDeletes();
            
            $table->index(['buyer_id', 'status']);
            $table->index(['seller_id', 'status']);
            $table->index(['product_id', 'status']);
            $table->index(['status', 'expires_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('negotiations');
    }
};
