<?php

namespace Tests\Feature;

use App\AI\Core\AIEngine;
use App\Models\AiCustomKnowledge;
use App\Models\AiLearningLog;
use App\Models\AiSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AiCustomKnowledgeAndLearningTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        // Pastikan setting AI default tersedia
        AiSetting::current();
    }

    protected function tearDown(): void
    {
        AiSetting::current()->update(['api_key' => '', 'provider' => 'local']);
        parent::tearDown();
    }

    public function test_guest_cannot_access_ai_admin_pages(): void
    {
        $this->get(route('admin.ai.knowledge.index'))->assertRedirect(route('login'));
        $this->get(route('admin.ai.learning.index'))->assertRedirect(route('login'));
        $this->get(route('admin.ai.settings.index'))->assertRedirect(route('login'));
    }

    public function test_admin_can_view_ai_knowledge_and_create_qa(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin)->get(route('admin.ai.knowledge.index'));
        $response->assertOk();
        $response->assertSee('Basis Pengetahuan AI (Q&A)');

        $createResponse = $this->actingAs($admin)->post(route('admin.ai.knowledge.store'), [
            'question' => 'Apakah SMK Amaliah menyediakan asrama atau pesantren?',
            'answer' => 'SMK Amaliah bekerja sama dengan lingkungan pesantren YPSPIAI / UNIDA menyediakan fasilitas asrama bagi santri/siswa yang berminat mukim.',
            'category' => 'fasilitas',
            'keywords_input' => 'asrama, pesantren, pondok, mukim, kos',
            'is_active' => '1',
            'confidence_boost' => '1.5',
        ]);

        $createResponse->assertRedirect(route('admin.ai.knowledge.index'));

        $this->assertDatabaseHas('ai_custom_knowledges', [
            'question' => 'Apakah SMK Amaliah menyediakan asrama atau pesantren?',
            'category' => 'fasilitas',
        ]);
    }

    public function test_ai_chatbot_answers_from_custom_knowledge(): void
    {
        AiCustomKnowledge::create([
            'question' => 'Apakah ada beasiswa tahfidz di SMK Amaliah?',
            'answer' => 'Ya, SMK Amaliah memiliki Beasiswa Khusus Tahfidz Al-Qur’an dan beasiswa prestasi akademik hingga bebas SPP penuh.',
            'category' => 'ppdb',
            'keywords' => ['beasiswa', 'tahfidz', 'quran', 'hafidz', 'hafalan', 'spp'],
            'is_active' => true,
            'confidence_boost' => 1.5,
        ]);

        /** @var AIEngine $engine */
        $engine = app(AIEngine::class);
        $result = $engine->chat('Apakah ada beasiswa tahfidz di SMK Amaliah?');

        $this->assertTrue($result['answered']);
        $this->assertStringContainsString('Beasiswa Khusus Tahfidz', $result['answer']);
    }

    public function test_visitor_questions_are_tracked_in_learning_logs(): void
    {
        AiLearningLog::truncate();

        /** @var AIEngine $engine */
        $engine = app(AIEngine::class);
        $result = $engine->chat('Berapa biaya seragam sekolah tahun ini?');

        $this->assertDatabaseHas('ai_learning_logs', [
            'question' => 'Berapa biaya seragam sekolah tahun ini?',
        ]);

        $log = AiLearningLog::first();
        $this->assertEquals(1, $log->frequency);

        // Jika ditanyakan lagi, frequency bertambah
        $engine->chat('Berapa biaya seragam sekolah tahun ini?');
        $log->refresh();
        $this->assertEquals(2, $log->frequency);
    }

    public function test_admin_can_approve_learning_log_into_permanent_knowledge(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $log = AiLearningLog::create([
            'question' => 'Apakah boleh membawa laptop sendiri untuk jurusan PPLG?',
            'given_answer' => 'Siswa sangat dianjurkan membawa laptop untuk praktik.',
            'suggested_answer' => 'Siswa PPLG sangat dianjurkan membawa laptop pribadi untuk kemudahan belajar pemrograman, namun sekolah juga menyediakan 4 lab komputer modern.',
            'intent' => 'jurusan',
            'confidence' => 0.60,
            'answered' => true,
            'frequency' => 3,
            'status' => 'pending',
        ]);

        $response = $this->actingAs($admin)->post(route('admin.ai.learning.approve', $log), [
            'question' => $log->question,
            'answer' => $log->suggested_answer,
            'category' => 'jurusan',
        ]);

        $response->assertSessionHas('success');

        $log->refresh();
        $this->assertEquals('approved', $log->status);
        $this->assertNotNull($log->learned_knowledge_id);

        $this->assertDatabaseHas('ai_custom_knowledges', [
            'question' => 'Apakah boleh membawa laptop sendiri untuk jurusan PPLG?',
            'category' => 'jurusan',
        ]);
    }

    public function test_admin_can_update_ai_settings_and_test_connection(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin)->put(route('admin.ai.settings.update'), [
            'provider' => 'gemini',
            'api_key' => 'AIzaSyTestMockKey123456789',
            'model' => 'gemini-1.5-flash',
            'is_enabled' => '1',
            'auto_learn_enabled' => '1',
            'temperature' => '0.35',
            'max_tokens' => '900',
            'system_prompt' => 'Instruksi khusus sekolah.',
        ]);

        $response->assertRedirect(route('admin.ai.settings.index'));

        $setting = AiSetting::current();
        $this->assertEquals('gemini', $setting->provider);
        $this->assertEquals('AIzaSyTestMockKey123456789', $setting->api_key);
        $this->assertEquals(0.35, $setting->temperature);
        $this->assertTrue($setting->auto_learn_enabled);

        // Test endpoint ajax test connection
        $testResponse = $this->actingAs($admin)->postJson(route('admin.ai.settings.test'), [
            'provider' => 'local',
        ]);

        $testResponse->assertOk();
        $testResponse->assertJson(['success' => true]);
    }
}
