<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Pengaturan AI (API Key gratisan Gemini/Groq, model, mode auto-learn)
        if (! Schema::hasTable('ai_settings')) {
            Schema::create('ai_settings', function (Blueprint $table) {
                $table->id();
                $table->string('provider', 32)->default('gemini'); // gemini, groq, local
                $table->string('api_key', 255)->nullable();
                $table->string('model', 64)->default('gemini-1.5-flash');
                $table->boolean('is_enabled')->default(true);
                $table->boolean('auto_learn_enabled')->default(true); // Belajar otomatis bila jawaban LLM akurat
                $table->float('temperature')->default(0.4);
                $table->unsignedSmallInteger('max_tokens')->default(800);
                $table->text('system_prompt')->nullable();
                $table->text('disclaimer')->nullable();
                $table->timestamps();
            });
        }

        // 2. Basis Pengetahuan Kustom / Tanya-Jawab Resmi yang diinput Admin
        if (! Schema::hasTable('ai_custom_knowledges')) {
            Schema::create('ai_custom_knowledges', function (Blueprint $table) {
                $table->id();
                $table->string('question', 300);
                $table->text('answer');
                $table->string('category', 64)->default('umum'); // ppdb, jurusan, biaya, fasilitas, ekskul, pimpinan, umum
                $table->json('keywords')->nullable();
                $table->boolean('is_active')->default(true);
                $table->float('confidence_boost')->default(1.2); // Prioritas tinggi agar mengalahkan tebakan umum
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();

                $table->index(['category', 'is_active']);
            });
        }

        // 3. Log Pembelajaran Mandiri AI (Pertanyaan dari Pengunjung & Analisis Jawaban AI)
        if (! Schema::hasTable('ai_learning_logs')) {
            Schema::create('ai_learning_logs', function (Blueprint $table) {
                $table->id();
                $table->string('question', 500);
                $table->string('normalized_question', 500)->nullable();
                $table->text('given_answer')->nullable();
                $table->text('suggested_answer')->nullable(); // Pikiran / draft jawaban yang dirumuskan AI
                $table->string('intent', 64)->nullable();
                $table->float('confidence')->default(0.0);
                $table->boolean('answered')->default(false);
                $table->unsignedInteger('frequency')->default(1); // Berapa kali ditanyakan pengunjung
                $table->string('status', 32)->default('pending'); // pending, approved, ignored
                $table->unsignedBigInteger('learned_knowledge_id')->nullable();
                $table->string('session_id', 100)->nullable();
                $table->string('user_ip', 64)->nullable();
                $table->timestamps();

                $table->index(['status', 'answered']);
                $table->index('confidence');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_learning_logs');
        Schema::dropIfExists('ai_custom_knowledges');
        Schema::dropIfExists('ai_settings');
    }
};
