<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\NewsController;
use App\Http\Controllers\MajorController;
use App\Http\Controllers\PartnerController; // Mengimpor PartnerController
use App\Http\Controllers\TestimonialController;
use App\Http\Controllers\FacilityController; // Mengimpor FacilityController
use App\Http\Controllers\SchoolProgramController;
use App\Http\Controllers\TeacherController;
use App\Http\Controllers\AchievementController; // Mengimpor AchievementController
use App\Http\Controllers\ExtracurricularController; // Mengimpor ExtracurricularController
use App\Http\Controllers\ImageController; // Mengimpor ImageController
use App\Http\Controllers\WritingController; // Mengimpor WritingController
use App\Http\Controllers\SpmbSettingController;
use App\Http\Controllers\SchoolSettingController;
use App\Http\Controllers\PkkProjectController;
use App\Http\Controllers\NavigationController;
use App\Http\Controllers\InstaPostController;
use App\Http\Controllers\TiktokPostController;
use App\Http\Controllers\SchoolLeaderController;
use App\Http\Controllers\AdminThemeController;

use App\Models\SchoolProgram;
use App\Http\Controllers\SearchController;

use App\Http\Controllers\ForgotPasswordController;

use App\Http\Controllers\PublicPage\HomeController;
use App\Http\Controllers\PublicPage\PublicMajorsController;
use App\Http\Controllers\PublicPage\PublicNewsController;
use App\Http\Controllers\PublicPage\PublicPartnersController;
use App\Http\Controllers\PublicPage\PublicFacilityController;
use App\Http\Controllers\PublicPage\PublicTestimonialController;
use App\Http\Controllers\PublicPage\PublicTeacherController;
use App\Http\Controllers\PublicPage\PublicAboutController;
use App\Http\Controllers\PublicPage\PublicFoundationController;
use App\Http\Controllers\PublicPage\PublicAchievementController;
use App\Http\Controllers\PublicPage\PublicProgramController;
use App\Http\Controllers\PublicPage\PublicExtracurricularController;
use App\Http\Controllers\PublicPage\PublicHelpcenterController;
use App\Http\Controllers\PublicPage\OptimizedImageController;

use App\Http\Controllers\TrafficController;
use App\Http\Controllers\PublicPage\PublicTrafficController;
use App\Http\Controllers\PublicPage\InfoSPMBController;
use App\Http\Controllers\PublicPage\AIChatbotController;
use App\Http\Controllers\PublicPage\PublicDownloadController;
use App\Http\Controllers\PublicPage\PublicPkkController;
use App\Http\Controllers\DownloadController;
use App\Http\Controllers\AiCustomKnowledgeController;
use App\Http\Controllers\AiLearningController;
use App\Http\Controllers\AiSettingController;


Route::get('/', [HomeController::class, 'index'])->name('home');

// Route Keep-Alive & Auto-Refresh CSRF Token (mencegah Halaman Expire 419)
Route::get('/csrf-keepalive', function () {
    return response()->json([
        'status' => 'ok',
        'csrf_token' => csrf_token(),
        'timestamp' => now()->timestamp,
    ]);
})->name('csrf.keepalive');

// Serve the admin theme from the application when a separate document root
// has not yet received the static file during deployment.
Route::get('/admin/admin-theme.css', AdminThemeController::class)->name('admin.theme');


// Rute Chatbot AI lokal (Tanya Amaliah AI)
Route::post('/public/ai/ask', [AIChatbotController::class, 'ask'])
    ->name('public.ai.ask');


// Rute Gambar Teroptimasi (resize + WebP + cache)
Route::get('/img/{path}', [OptimizedImageController::class, 'show'])
    ->where('path', '.*')
    ->name('public.image.optimized');


// Rute Halaman Publik Jurusan
Route::get('/majors', [PublicMajorsController::class, 'index'])->name('public.majors.index');
Route::get('/majors/{major}', [PublicMajorsController::class, 'show'])->name('public.majors.show');


Route::get('/news', [PublicNewsController::class, 'index'])->name('public.news.index');
Route::get('/news/{news}', [PublicNewsController::class, 'show'])->name('public.news.show');

Route::get('/partners', [PublicPartnersController::class, 'index'])->name('public.partners.index');
Route::get('/partners/{partner}', [PublicPartnersController::class, 'show'])->name('public.partners.show');
Route::get('/partners/{partner}/download-logo', [PublicPartnersController::class, 'downloadLogo'])->name('public.partners.download-logo');

Route::get('/facilities', [PublicFacilityController::class, 'index'])->name('public.facilities.index');
Route::get('/facilities/{facility}', [PublicFacilityController::class, 'show'])->name('public.facilities.show');


// Route untuk halaman testimoni publik
Route::get('/testimonials', [PublicTestimonialController::class, 'index'])->name('public.testimonials.index');
Route::get('/testimonials/{testimonial}', [PublicTestimonialController::class, 'show'])->name('public.testimonials.show');

Route::get('/teachers', [PublicTeacherController::class, 'index'])->name('public.teachers.index');
Route::get('/teachers/{teacher}', [PublicTeacherController::class, 'show'])->name('public.teachers.show');

Route::get('/about', [PublicAboutController::class, 'index'])->name('public.about.index');
Route::get('/about/vision', [PublicAboutController::class, 'vision'])->name('public.about.vision');
Route::get('/about/history', [PublicAboutController::class, 'history'])->name('public.about.history');
Route::get('/about/foundation', [PublicAboutController::class, 'foundation'])->name('public.about.foundation');

Route::get('/achievements', [PublicAchievementController::class, 'index'])->name('public.achievement.index');
Route::get('/achievements/{achievement}', [PublicAchievementController::class, 'show'])->name('public.achievement.show');

Route::get('/programs', [PublicProgramController::class, 'index'])->name('public.program.index');
Route::get('/programs/{program}', [PublicProgramController::class, 'show'])->name('public.program.show');

Route::get('/extracurriculars', [PublicExtracurricularController::class, 'index'])->name('public.extracurricular.index');
Route::get('/extracurriculars/{extracurricular}', [PublicExtracurricularController::class, 'show'])->name('public.extracurricular.show');

// Rute Halaman Publik Projek Kreatif & Kewirausahaan (Karya Siswa)
Route::get('/karya-siswa', [PublicPkkController::class, 'index'])->name('public.pkk.index');
Route::get('/karya-siswa/{id}', [PublicPkkController::class, 'show'])->name('public.pkk.detail');
Route::get('/pkk', fn () => redirect()->route('public.pkk.index'));

Route::get('/help/faq', [PublicHelpcenterController::class, 'faq'])->name('public.help.faq');
Route::get('/help/feedback', [PublicHelpcenterController::class, 'feedback'])->name('public.help.feedback');

// Public catalog: only active, admin-uploaded files can be downloaded.
Route::get('/unduhan', [PublicDownloadController::class, 'index'])->name('public.downloads.index');
Route::get('/unduhan/berkas/{download}/download', [PublicDownloadController::class, 'download'])
    ->whereNumber('download')->name('public.downloads.file');
Route::get('/unduhan/berkas/{download}/preview', [PublicDownloadController::class, 'preview'])
    ->whereNumber('download')->name('public.downloads.preview');
// Preserve existing logo URLs; new links use the general-purpose file endpoint.
Route::get('/unduhan/logo/{download}/download', [PublicDownloadController::class, 'download'])
    ->whereNumber('download')
    ->name('public.downloads.logo');
Route::get('/unduhan/logo/{download}/preview', [PublicDownloadController::class, 'preview'])
    ->whereNumber('download')->name('public.downloads.legacy-preview');

Route::get('/search', [SearchController::class, 'index'])->name('search');

// Halaman traffic publik (rekap bulanan agregat)
Route::get('/traffic', [PublicTrafficController::class, 'index'])->name('public.traffic.index');

// Halaman detail Info SPMB / PPDB (sumber data popup pengumuman)
Route::get('/infospmb', [InfoSPMBController::class, 'index'])->name('public.spmb.index');

// Halaman legal publik
Route::view('/kebijakan-privasi', 'PublicSide.legal.privacy')->name('public.legal.privacy');
Route::view('/syarat-ketentuan', 'PublicSide.legal.terms')->name('public.legal.terms');

// Authentication Routes
// Tambahkan rute untuk menampilkan form login dan beri nama 'login'
Route::get('/developer', [AuthController::class, 'showLoginForm'])->name('login');
Route::post('/developer', [AuthController::class, 'login'])->name('login.process');
Route::post('/developer/logout', [AuthController::class, 'logout'])->name('logout');


// 1. Menampilkan form permintaan link reset
Route::get('lupa-password', [ForgotPasswordController::class, 'showLinkRequestForm'])->name('password.request');
// 2. Mengirim link reset ke email
Route::post('lupa-password', [ForgotPasswordController::class, 'sendResetLinkEmail'])->name('password.email');
// 3. Menampilkan form untuk memasukkan password baru (diakses dari link email)
Route::get('reset-password/{token}', [ForgotPasswordController::class, 'showResetForm'])->name('password.reset');
// 4. Memproses dan menyimpan password baru
Route::post('reset-password', [ForgotPasswordController::class, 'reset'])->name('password.update');

// Rute yang dilindungi oleh middleware 'auth' & 'role'
// Semua rute di dalam grup ini hanya bisa diakses setelah login dengan role admin/superadmin
Route::middleware(['auth', 'role:admin,superadmin'])->group(function () {
    // Jika pengguna mengakses '/admin', arahkan ke '/admin/dashboard'
    Route::get('/admin', function () {
        return redirect()->route('admin.dashboard');
    });

    // Rute untuk dashboard admin yang hanya bisa diakses setelah login
    Route::get('/admin/dashboard', [AdminController::class, 'dashboard'])->name('admin.dashboard');

    // Ekspor data tabel ke CSV
    Route::get('/admin/export/{resource}', [App\Http\Controllers\ExportController::class, 'export'])->name('admin.export');

    // Manajemen user & role HANYA untuk superadmin
    Route::middleware('role:superadmin')->group(function () {
        Route::get('/admin/users', [AdminController::class, 'user'])->name('admin.users');
        Route::get('/admin/users/{user}/edit', [AdminController::class, 'editUser'])->name('admin.users.edit');
        Route::put('/admin/users/{user}', [AdminController::class, 'updateUser'])->name('admin.users.update');
        Route::post('/admin/users/{user}/role', [AdminController::class, 'updateRole'])->name('admin.users.updateRole');
    });

    // Grup rute untuk manajemen konten di dashboard admin
    Route::prefix('admin')->name('admin.')->group(function () {
        Route::get('downloads/{download}/preview', [DownloadController::class, 'preview'])->name('downloads.preview');
        Route::get('downloads/{download}/download', [DownloadController::class, 'download'])->name('downloads.download');
        Route::resource('downloads', DownloadController::class)->parameters(['downloads' => 'download'])->except('show');
        Route::get('logo-downloads/{download}/preview', [DownloadController::class, 'preview'])->name('logo-downloads.preview');
        Route::get('logo-downloads/{download}/download', [DownloadController::class, 'download'])->name('logo-downloads.download');
        Route::resource('logo-downloads', DownloadController::class)
            ->parameters(['logo-downloads' => 'download'])->except('show');

        // Rute untuk Berita
        Route::resource('news', NewsController::class);

        // Rute untuk Jurusan
        Route::resource('majors', MajorController::class);

        // Rute untuk Mitra Industri
        Route::resource('partners', PartnerController::class);

        // Rute untuk Testimoni
        Route::resource('testimonials', TestimonialController::class);

        // Rute untuk Fasilitas
        Route::resource('facilities', FacilityController::class);

        // Rute untuk Fasilitas 
        Route::resource('programs', SchoolProgramController::class);

        // Rute untuk Guru & Staf (termasuk impor & ekspor massal)
        Route::get('/teachers/import/template', [TeacherController::class, 'downloadTemplate'])->name('teachers.template');
        Route::get('/teachers/export', [TeacherController::class, 'export'])->name('teachers.export');
        Route::post('/teachers/import', [TeacherController::class, 'import'])->name('teachers.import');
        Route::post('/teachers/deduplicate', [TeacherController::class, 'deduplicate'])->name('teachers.deduplicate');
        Route::resource('teachers', TeacherController::class);

        Route::post('/teachers/{teacher}/upload-photo', [App\Http\Controllers\TeacherController::class, 'uploadPhoto'])->name('teachers.uploadPhoto');

        // Rute untuk Pemimpin Sekolah (Get To Know Our School Leaders)
        Route::resource('leaders', SchoolLeaderController::class);

        // Rute untuk Prestasi
        Route::post('/achievements/import-instagram/fetch', [AchievementController::class, 'fetchInstagram'])->name('achievements.instagram.fetch');
        Route::post('/achievements/import-instagram/sync', [AchievementController::class, 'syncInstagramFeed'])->name('achievements.instagram.sync');
        Route::resource('achievements', AchievementController::class);

        // Rute untuk Ekstrakurikuler
        Route::resource('extracurriculars', ExtracurricularController::class);

        // Rute untuk Galeri Media (menggunakan nama singular 'image')
        Route::resource('image', ImageController::class)->except(['create']);

        Route::resource('writings', WritingController::class);

        // Rute untuk Traffic Website (dashboard + export CSV)
        Route::get('/traffic', [TrafficController::class, 'index'])->name('traffic.index');
        Route::get('/traffic/export', [TrafficController::class, 'export'])->name('traffic.export');

        // Aksi program: ubah status, duplikat, dan aksi massal (additif, tidak mengubah CRUD lama)
        Route::post('/programs/{program}/status', [SchoolProgramController::class, 'updateStatus'])->name('programs.updateStatus');
        Route::post('/programs/{program}/duplicate', [SchoolProgramController::class, 'duplicate'])->name('programs.duplicate');
        Route::post('/programs/bulk', [SchoolProgramController::class, 'bulkAction'])->name('programs.bulk');

        // Info SPMB (daftar, tambah, edit, hapus)
        Route::resource('spmb-settings', SpmbSettingController::class)
            ->parameters(['spmb-settings' => 'spmb_setting'])
            ->names('spmb_settings')
            ->except(['show']);
        Route::get('/school-settings', [SchoolSettingController::class, 'edit'])->name('school_settings.edit');
        Route::match(['post', 'put'], '/school-settings', [SchoolSettingController::class, 'update'])->name('school_settings.update');

        // Projek P5/PKK & Menu Navigasi (controller & view sudah ada, tinggal route)
        Route::resource('pkk', PkkProjectController::class);
        Route::resource('navigations', NavigationController::class);

        // Galeri Media Instagram (controller & view sudah ada, tinggal route)
        Route::get('/insta-posts', [InstaPostController::class, 'index'])->name('insta-posts.index');
        Route::post('/insta-posts', [InstaPostController::class, 'store'])->name('insta-posts.store');
        Route::put('/insta-posts/{instaPost}', [InstaPostController::class, 'update'])->name('insta-posts.update');
        Route::post('/insta-posts/{instaPost}/toggle', [InstaPostController::class, 'toggle'])->name('insta-posts.toggle');
        Route::delete('/insta-posts/{instaPost}', [InstaPostController::class, 'destroy'])->name('insta-posts.destroy');

        // Galeri Media TikTok (CRUD Video & Cover Feed)
        Route::get('/tiktok-posts', [TiktokPostController::class, 'index'])->name('tiktok-posts.index');
        Route::post('/tiktok-posts', [TiktokPostController::class, 'store'])->name('tiktok-posts.store');
        Route::put('/tiktok-posts/{tiktokPost}', [TiktokPostController::class, 'update'])->name('tiktok-posts.update');
        Route::post('/tiktok-posts/{tiktokPost}/toggle', [TiktokPostController::class, 'toggle'])->name('tiktok-posts.toggle');
        Route::delete('/tiktok-posts/{tiktokPost}', [TiktokPostController::class, 'destroy'])->name('tiktok-posts.destroy');

        // AI Chatbot & Knowledge Hub Management
        Route::prefix('ai')->name('ai.')->group(function () {
            // Basis Pengetahuan Kustom / Tanya-Jawab
            Route::post('knowledge/reindex', [AiCustomKnowledgeController::class, 'reindex'])->name('knowledge.reindex');
            Route::post('knowledge/{knowledge}/toggle', [AiCustomKnowledgeController::class, 'toggleStatus'])->name('knowledge.toggle');
            Route::resource('knowledge', AiCustomKnowledgeController::class);

            // Belajar Mandiri AI & Pertanyaan Pengunjung
            Route::get('learning', [AiLearningController::class, 'index'])->name('learning.index');
            Route::post('learning/{log}/suggest', [AiLearningController::class, 'suggest'])->name('learning.suggest');
            Route::post('learning/{log}/approve', [AiLearningController::class, 'approve'])->name('learning.approve');
            Route::post('learning/{log}/ignore', [AiLearningController::class, 'ignore'])->name('learning.ignore');
            Route::delete('learning/{log}', [AiLearningController::class, 'destroy'])->name('learning.destroy');
            Route::post('learning/clear-ignored', [AiLearningController::class, 'clearIgnored'])->name('learning.clear-ignored');

            // Pengaturan AI (Gemini / Groq / Model)
            Route::get('settings', [AiSettingController::class, 'index'])->name('settings.index');
            Route::put('settings', [AiSettingController::class, 'update'])->name('settings.update');
            Route::post('settings/test', [AiSettingController::class, 'testConnection'])->name('settings.test');
        });
    });
});
