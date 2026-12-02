<?php

namespace App\Http\Controllers;

use App\Models\Achievement;
use App\Models\InstaPost;
use App\Services\InstagramAchievementExtractor;
use App\Services\InstagramFeedSyncService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Throwable;

class AchievementController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(InstagramFeedSyncService $syncService)
    {
        $achievements = Achievement::latest()->get();
        $instaPosts = InstaPost::latest()->take(12)->get();
        $igSyncConfigured = $syncService->isConfigured();

        return view('admin.tables.achievement.index', compact('achievements', 'instaPosts', 'igSyncConfigured'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(InstagramFeedSyncService $syncService)
    {
        $instaPosts = InstaPost::latest()->take(12)->get();
        $igSyncConfigured = $syncService->isConfigured();

        return view('admin.tables.achievement.create', compact('instaPosts', 'igSyncConfigured'));
    }

    /**
     * Ambil & ekstrak data prestasi dari postingan Instagram (URL atau InstaPost ID).
     */
    public function fetchInstagram(Request $request, InstagramAchievementExtractor $extractor): JsonResponse
    {
        $validated = $request->validate([
            'post_url' => 'nullable|url|max:500|required_without:insta_post_id',
            'insta_post_id' => 'nullable|integer|exists:insta_posts,id|required_without:post_url',
        ], [
            'post_url.url' => 'URL postingan Instagram tidak valid.',
            'post_url.required_without' => 'Masukkan link postingan Instagram atau pilih postingan dari feed.',
            'insta_post_id.exists' => 'Postingan Instagram tidak ditemukan.',
        ]);

        try {
            if (! empty($validated['insta_post_id'])) {
                $post = InstaPost::findOrFail($validated['insta_post_id']);
                $data = $extractor->fetchFromInstaPost($post);
            } else {
                $data = $extractor->fetchFromUrl((string) $validated['post_url']);
            }

            return response()->json([
                'ok' => true,
                'data' => $data,
            ]);
        } catch (Throwable $e) {
            return response()->json([
                'ok' => false,
                'message' => $e->getMessage() ?: 'Gagal mengambil data prestasi dari Instagram.',
            ], 422);
        }
    }

    /**
     * Sinkronkan feed Instagram terbaru melalui Graph API (bila terkonfigurasi).
     */
    public function syncInstagramFeed(InstagramFeedSyncService $syncService): JsonResponse
    {
        if (! $syncService->isConfigured()) {
            return response()->json([
                'ok' => false,
                'message' => 'Instagram Graph API belum dikonfigurasi. Anda tetap bisa menempel link postingan Instagram secara langsung.',
            ], 422);
        }

        try {
            $synced = $syncService->sync();
            $posts = InstaPost::latest()->take(12)->get()->map(fn (InstaPost $p) => [
                'id' => $p->id,
                'caption' => $p->caption,
                'post_url' => $p->post_url,
                'image_url' => $p->path ? asset('storage/' . $p->path) : null,
                'created_at' => $p->created_at?->translatedFormat('d M Y'),
            ]);

            return response()->json([
                'ok' => true,
                'synced' => $synced,
                'posts' => $posts,
            ]);
        } catch (Throwable $e) {
            return response()->json([
                'ok' => false,
                'message' => $e->getMessage() ?: 'Gagal menyinkronkan feed Instagram.',
            ], 422);
        }
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validatedData = $request->validate([
            'category' => 'required|in:Individual,Institutional',
            'title' => 'required|string|max:255',
            'description' => 'required|string',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg,webp|max:5120',
            'instagram_image_path' => 'nullable|string|max:255',
            'level' => 'required|string|max:255',
            'winner' => 'required|string|max:255',
            'date' => 'required|date',
        ], [
            'category.required' => 'Kategori harus dipilih.',
            'category.in' => 'Kategori yang dipilih tidak valid.',
            'title.required' => 'Judul prestasi harus diisi.',
            'description.required' => 'Deskripsi harus diisi.',
            'image.required' => 'Gambar harus diunggah.',
            'image.image' => 'File harus berupa gambar.',
            'image.mimes' => 'Format gambar yang diizinkan adalah jpeg, png, jpg, gif, atau svg.',
            'image.max' => 'Ukuran gambar tidak boleh lebih dari 2MB.',
            'level.required' => 'Tingkat kejuaraan harus diisi.',
            'winner.required' => 'Nama juara harus diisi.',
            'date.required' => 'Tanggal harus diisi.',
            'date.date' => 'Format tanggal tidak valid.',
        ]);

        $validatedData['publisher'] = Auth::user()->name;
        $igImagePath = (string) ($validatedData['instagram_image_path'] ?? '');
        unset($validatedData['instagram_image_path']);

        if ($request->hasFile('image')) {
            $imagePath = $request->file('image')->store('achievement_images', 'public');
            $validatedData['image'] = $imagePath;
        } elseif (
            $igImagePath !== ''
            && str_starts_with($igImagePath, 'achievement_images/')
            && ! str_contains($igImagePath, '..')
            && Storage::disk('public')->exists($igImagePath)
        ) {
            $validatedData['image'] = $igImagePath;
        }

        Achievement::create($validatedData);

        return redirect()->route('admin.achievements.index')->with('success', 'Prestasi berhasil ditambahkan!');
    }

    /**
     * Display the specified resource.
     */
    public function show(Achievement $achievement)
    {
        return view('admin.tables.achievement.show', compact('achievement'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Achievement $achievement)
    {
        return view('admin.tables.achievement.edit', compact('achievement'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Achievement $achievement)
    {
        $validatedData = $request->validate([
            'category' => 'required|in:Individual,Institutional',
            'title' => 'required|string|max:255',
            'description' => 'required|string',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg,webp|max:5120',
            'instagram_image_path' => 'nullable|string|max:255',
            'level' => 'required|string|max:255',
            'winner' => 'required|string|max:255',
            'date' => 'required|date',
        ], [
            'category.required' => 'Kategori harus dipilih.',
            'category.in' => 'Kategori yang dipilih tidak valid.',
            'title.required' => 'Judul prestasi harus diisi.',
            'description.required' => 'Deskripsi harus diisi.',
            'image.image' => 'File harus berupa gambar.',
            'image.mimes' => 'Format gambar yang diizinkan adalah jpeg, png, jpg, gif, atau svg.',
            'image.max' => 'Ukuran gambar tidak boleh lebih dari 2MB.',
            'level.required' => 'Tingkat kejuaraan harus diisi.',
            'winner.required' => 'Nama juara harus diisi.',
            'date.required' => 'Tanggal harus diisi.',
            'date.date' => 'Format tanggal tidak valid.',
        ]);

        $validatedData['publisher'] = Auth::user()->name;

        if ($request->hasFile('image')) {
            if ($achievement->image) {
                Storage::disk('public')->delete($achievement->image);
            }
            $imagePath = $request->file('image')->store('achievement_images', 'public');
            $validatedData['image'] = $imagePath;
        }

        $achievement->update($validatedData);

        return redirect()->route('admin.achievements.index')->with('success', 'Prestasi berhasil diperbarui!');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Achievement $achievement)
    {
        if ($achievement->image) {
            Storage::disk('public')->delete($achievement->image);
        }

        $achievement->delete();

        return redirect()->route('admin.achievements.index')->with('success', 'Prestasi berhasil dihapus!');
    }
}