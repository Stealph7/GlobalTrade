<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('translations', function (Blueprint $table) {
            $table->id();
            $table->string('translatable_type');
            $table->unsignedBigInteger('translatable_id');
            $table->string('field');
            $table->string('locale', 5);
            $table->text('value');
            $table->string('source_language', 5)->default('en');
            $table->string('translation_service')->nullable();
            $table->boolean('is_auto_translated')->default(false);
            $table->timestamp('translated_at')->nullable();
            $table->timestamps();
            
            $table->unique(['translatable_type', 'translatable_id', 'field', 'locale']);
            $table->index(['translatable_type', 'translatable_id']);
            $table->index(['locale', 'is_auto_translated']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('translations');
    }
};
