<?php

namespace Tests\Feature;

use App\Models\Achievement;
use App\Models\AiSetting;
use App\Models\InstaPost;
use App\Models\User;
use App\Services\InstagramAchievementExtractor;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AchievementInstagramImportTest extends TestCase
{
    /** @var array<int, int> */
    private array $createdUserIds = [];

    /** @var array<int, int> */
    private array $createdPostIds = [];

    /** @var array<int, int> */
    private array $createdAchievementIds = [];

    protected function setUp(): void
    {
        parent::setUp();
        AiSetting::current()->update(['api_key' => '', 'provider' => 'local']);
    }

    protected function tearDown(): void
    {
        if ($this->createdAchievementIds !== []) {
            Achievement::whereIn('id', $this->createdAchievementIds)->delete();
        }
        if ($this->createdPostIds !== []) {
            InstaPost::whereIn('id', $this->createdPostIds)->delete();
        }
        if ($this->createdUserIds !== []) {
            User::whereIn('id', $this->createdUserIds)->delete();
        }

        parent::tearDown();
    }

    private function createAdmin(): User
    {
        $user = User::factory()->create(['role' => 'admin']);
        $this->createdUserIds[] = $user->id;

        return $user;
    }

    public function test_guest_cannot_fetch_instagram_achievement(): void
    {
        $this->post(route('admin.achievements.instagram.fetch'), [
            'post_url' => 'https://www.instagram.com/p/ABC123xyz/',
        ])->assertRedirect(route('login'));
    }

    public function test_heuristic_extractor_parses_individual_and_institutional_captions(): void
    {
        $extractor = app(InstagramAchievementExtractor::class);

        $individualCaption = "Selamat kepada Ananda Budi Santoso kelas XI PPLG 1 yang berhasil meraih Juara 1 LKS Web Technologies tingkat Provinsi Jawa Barat 2026!\nTerus menginspirasi! #smkamaliah #prestasi #jabar";
        $res1 = $extractor->extractFields($individualCaption, '2026-11-20');

        $this->assertSame('Individual', $res1['category']);
        $this->assertSame('Provinsi', $res1['level']);
        $this->assertStringContainsString('Budi Santoso', $res1['winner']);
        $this->assertStringContainsString('Juara 1 LKS Web Technologies', $res1['title']);
        $this->assertSame('2026-11-20', $res1['date']);
        $this->assertStringNotContainsString('#smkamaliah', $res1['description']);

        $instCaption = 'Alhamdulillah SMK Amaliah 1 & 2 dinobatkan sebagai Sekolah Adiwiyata tingkat Nasional tahun 2026 atas komitmen lingkungan hijau.';
        $res2 = $extractor->extractFields($instCaption, '2026-11-21');

        $this->assertSame('Institutional', $res2['category']);
        $this->assertSame('Nasional', $res2['level']);
        $this->assertSame('SMK Amaliah 1 & 2 Ciawi', $res2['winner']);
    }

    public function test_admin_can_fetch_achievement_from_existing_insta_post(): void
    {
        Storage::fake('public');
        $admin = $this->createAdmin();

        $fakeImg = UploadedFile::fake()->image('juara.jpg', 400, 400);
        $storedPath = $fakeImg->store('uploads/instagram', 'public');

        $post = InstaPost::create([
            'caption' => 'Selamat kepada Siti Rahmawati meraih Juara 2 Lomba Desain Poster tingkat Kabupaten Bogor! #amaliah',
            'path' => $storedPath,
            'post_url' => 'https://www.instagram.com/p/TestPost123/',
            'instagram_media_id' => 'TestPost123',
            'is_active' => true,
        ]);
        $this->createdPostIds[] = $post->id;

        $response = $this->actingAs($admin)->postJson(route('admin.achievements.instagram.fetch'), [
            'insta_post_id' => $post->id,
        ]);

        $response->assertOk()->assertJson(['ok' => true]);
        $data = $response->json('data');

        $this->assertSame('Individual', $data['category']);
        $this->assertSame('Kabupaten', $data['level']);
        $this->assertStringContainsString('Siti Rahmawati', $data['winner']);
        $this->assertStringStartsWith('achievement_images/ig-', $data['image_path']);
        Storage::disk('public')->assertExists($data['image_path']);
    }

    public function test_admin_can_fetch_achievement_from_instagram_url_with_http_fake(): void
    {
        Storage::fake('public');
        $admin = $this->createAdmin();

        $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');

        Http::fake([
            'https://www.instagram.com/p/DemoPost99/*' => Http::response(
                '<html><head>'
                . '<meta property="og:image" content="https://scontent.cdninstagram.com/v/t51/demo.png" />'
                . '<meta property="og:description" content="120 likes, 5 comments - smkamaliah on November 15, 2026: &quot;Selamat kepada Ahmad Fauzi meraih Juara 1 Olimpiade Matematika tingkat Nasional!&quot;" />'
                . '</head><body></body></html>',
                200
            ),
            'https://www.instagram.com/p/DemoPost99/' => Http::response(
                '<html><head>'
                . '<meta property="og:image" content="https://scontent.cdninstagram.com/v/t51/demo.png" />'
                . '<meta property="og:description" content="120 likes, 5 comments - smkamaliah on November 15, 2026: &quot;Selamat kepada Ahmad Fauzi meraih Juara 1 Olimpiade Matematika tingkat Nasional!&quot;" />'
                . '</head><body></body></html>',
                200
            ),
            'https://scontent.cdninstagram.com/*' => Http::response($pngBytes, 200, [
                'Content-Type' => 'image/png',
            ]),
        ]);

        $response = $this->actingAs($admin)->postJson(route('admin.achievements.instagram.fetch'), [
            'post_url' => 'https://www.instagram.com/p/DemoPost99/',
        ]);

        $response->assertOk()->assertJson(['ok' => true]);
        $data = $response->json('data');

        $this->assertSame('Individual', $data['category']);
        $this->assertSame('Nasional', $data['level']);
        $this->assertStringContainsString('Ahmad Fauzi', $data['winner']);
        $this->assertSame('2026-11-15', $data['date']);
        $this->assertStringStartsWith('achievement_images/ig-DemoPost99-', $data['image_path']);
        Storage::disk('public')->assertExists($data['image_path']);
    }

    public function test_admin_can_store_achievement_using_instagram_image_path(): void
    {
        Storage::fake('public');
        $admin = $this->createAdmin();

        $fakeImg = UploadedFile::fake()->image('ig-trophy.jpg', 400, 400);
        $igPath = $fakeImg->storeAs('achievement_images', 'ig-sample-store.jpg', 'public');

        $response = $this->actingAs($admin)->post(route('admin.achievements.store'), [
            'title' => 'Juara 1 LKS Web Tech',
            'category' => 'Individual',
            'level' => 'Provinsi',
            'winner' => 'Budi Santoso',
            'date' => '2026-11-20',
            'description' => 'Meraih juara 1 tingkat Provinsi Jawa Barat.',
            'instagram_image_path' => $igPath,
        ]);

        $response->assertRedirect(route('admin.achievements.index'));

        $achievement = Achievement::where('title', 'Juara 1 LKS Web Tech')->latest('id')->first();
        $this->assertNotNull($achievement);
        $this->createdAchievementIds[] = $achievement->id;
        $this->assertSame($igPath, $achievement->image);
    }

    public function test_extractor_reads_achievement_rank_from_image_via_ai_vision(): void
    {
        Storage::fake('public');
        $admin = $this->createAdmin();

        AiSetting::current()->update([
            'provider' => 'gemini',
            'api_key' => 'test-gemini-key',
            'model' => 'gemini-1.5-flash',
            'is_enabled' => true,
        ]);

        $fakeImg = UploadedFile::fake()->image('poster-juara.jpg', 600, 800);
        $storedPath = $fakeImg->store('uploads/instagram', 'public');

        $post = new InstaPost([
            'caption' => 'Selamat ya! Bangga banget sama pencapaian kalian hari ini!',
            'path' => $storedPath,
            'post_url' => 'https://www.instagram.com/p/VisionPost1/',
            'instagram_media_id' => 'VisionPost1',
            'is_active' => true,
        ]);
        $post->created_at = '2026-10-12 09:30:00';
        $post->save();
        $this->createdPostIds[] = $post->id;

        Http::fake([
            'https://generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'content' => [
                        'parts' => [[
                            'text' => json_encode([
                                'title' => 'Juara 1 LKS Cyber Security',
                                'category' => 'Individual',
                                'level' => 'Nasional',
                                'winner' => 'Raka Pratama',
                                'description' => 'Raka Pratama berhasil meraih Juara 1 LKS Cyber Security tingkat Nasional.',
                            ]),
                        ]],
                    ],
                ]],
            ], 200),
        ]);

        $response = $this->actingAs($admin)->postJson(route('admin.achievements.instagram.fetch'), [
            'insta_post_id' => $post->id,
        ]);

        $response->assertOk()->assertJson(['ok' => true]);
        $data = $response->json('data');

        $this->assertSame('Juara 1 LKS Cyber Security', $data['title']);
        $this->assertSame('Individual', $data['category']);
        $this->assertSame('Nasional', $data['level']);
        $this->assertSame('Raka Pratama', $data['winner']);
        $this->assertSame('2026-10-12', $data['date']);
        $this->assertSame('ai_vision_gemini', $data['extracted_by']);
    }

    public function test_extractor_reads_post_date_from_taken_at_timestamp_in_html(): void
    {
        Storage::fake('public');
        $admin = $this->createAdmin();

        $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
        $timestamp = strtotime('2025-08-17 10:00:00 Asia/Jakarta');

        Http::fake([
            'https://www.instagram.com/p/DatePost88/*' => Http::response(
                '<html><head>'
                . '<meta property="og:image" content="https://scontent.cdninstagram.com/v/t51/date.png" />'
                . '<meta property="og:description" content="Selamat kepada Tim Paskibra meraih Juara 1 tingkat Kabupaten" />'
                . '<script>{"taken_at_timestamp":' . $timestamp . '}</script>'
                . '</head><body></body></html>',
                200
            ),
            'https://www.instagram.com/p/DatePost88/' => Http::response(
                '<html><head>'
                . '<meta property="og:image" content="https://scontent.cdninstagram.com/v/t51/date.png" />'
                . '<meta property="og:description" content="Selamat kepada Tim Paskibra meraih Juara 1 tingkat Kabupaten" />'
                . '<script>{"taken_at_timestamp":' . $timestamp . '}</script>'
                . '</head><body></body></html>',
                200
            ),
            'https://scontent.cdninstagram.com/*' => Http::response($pngBytes, 200, [
                'Content-Type' => 'image/png',
            ]),
        ]);

        $response = $this->actingAs($admin)->postJson(route('admin.achievements.instagram.fetch'), [
            'post_url' => 'https://www.instagram.com/p/DatePost88/',
        ]);

        $response->assertOk()->assertJson(['ok' => true]);
        $this->assertSame('2025-08-17', $response->json('data.date'));
    }
}
