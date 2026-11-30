<?php

namespace App\Http\Controllers;

use App\AI\Knowledge\KnowledgeIndexer;
use App\AI\NLP\Tokenizer;
use App\Models\AiCustomKnowledge;
use Illuminate\Http\Request;

class AiCustomKnowledgeController extends Controller
{
    public function index(Request $request)
    {
        $query = AiCustomKnowledge::query();

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('question', 'like', "%{$search}%")
                  ->orWhere('answer', 'like', "%{$search}%")
                  ->orWhere('keywords', 'like', "%{$search}%");
            });
        }

        if ($request->filled('category')) {
            $query->where('category', $request->category);
        }

        $knowledges = $query->orderByDesc('id')->paginate(15)->withQueryString();
        $categories = AiCustomKnowledge::categories();

        $stats = [
            'total' => AiCustomKnowledge::count(),
            'active' => AiCustomKnowledge::where('is_active', true)->count(),
            'ppdb' => AiCustomKnowledge::where('category', 'ppdb')->count(),
            'jurusan' => AiCustomKnowledge::where('category', 'jurusan')->count(),
        ];

        return view('admin.ai.knowledge.index', compact('knowledges', 'categories', 'stats'));
    }

    public function create()
    {
        $categories = AiCustomKnowledge::categories();

        return view('admin.ai.knowledge.create', compact('categories'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'question'         => 'required|string|max:300',
            'answer'           => 'required|string',
            'category'         => 'required|string|max:64',
            'keywords_input'   => 'nullable|string|max:500',
            'is_active'        => 'nullable|boolean',
            'confidence_boost' => 'nullable|numeric|min:0.5|max:2.0',
        ]);

        $keywords = [];
        if (! empty($validated['keywords_input'])) {
            $keywords = array_values(array_filter(array_map('trim', explode(',', $validated['keywords_input']))));
        } else {
            $keywords = array_values(array_unique(Tokenizer::tokensForSearch($validated['question'])));
        }

        AiCustomKnowledge::create([
            'question'         => trim($validated['question']),
            'answer'           => trim($validated['answer']),
            'category'         => $validated['category'],
            'keywords'         => $keywords,
            'is_active'        => $request->has('is_active'),
            'confidence_boost' => (float) ($validated['confidence_boost'] ?? 1.2),
            'created_by'       => auth()->id(),
        ]);

        // Rebuild index secara inkremental agar langsung dikenali bot
        try {
            app(KnowledgeIndexer::class)->rebuild(true);
        } catch (\Throwable) {
        }

        return redirect()->route('admin.ai.knowledge.index')
            ->with('success', 'Pengetahuan baru berhasil ditambahkan dan AI langsung mengingatnya!');
    }

    public function edit(AiCustomKnowledge $knowledge)
    {
        $categories = AiCustomKnowledge::categories();

        return view('admin.ai.knowledge.edit', compact('knowledge', 'categories'));
    }

    public function update(Request $request, AiCustomKnowledge $knowledge)
    {
        $validated = $request->validate([
            'question'         => 'required|string|max:300',
            'answer'           => 'required|string',
            'category'         => 'required|string|max:64',
            'keywords_input'   => 'nullable|string|max:500',
            'is_active'        => 'nullable|boolean',
            'confidence_boost' => 'nullable|numeric|min:0.5|max:2.0',
        ]);

        $keywords = [];
        if (! empty($validated['keywords_input'])) {
            $keywords = array_values(array_filter(array_map('trim', explode(',', $validated['keywords_input']))));
        } else {
            $keywords = array_values(array_unique(Tokenizer::tokensForSearch($validated['question'])));
        }

        $knowledge->update([
            'question'         => trim($validated['question']),
            'answer'           => trim($validated['answer']),
            'category'         => $validated['category'],
            'keywords'         => $keywords,
            'is_active'        => $request->has('is_active'),
            'confidence_boost' => (float) ($validated['confidence_boost'] ?? 1.2),
        ]);

        try {
            app(KnowledgeIndexer::class)->rebuild(true);
        } catch (\Throwable) {
        }

        return redirect()->route('admin.ai.knowledge.index')
            ->with('success', 'Pengetahuan AI berhasil diperbarui!');
    }

    public function destroy(AiCustomKnowledge $knowledge)
    {
        $knowledge->delete();

        try {
            app(KnowledgeIndexer::class)->rebuild(true);
        } catch (\Throwable) {
        }

        return redirect()->route('admin.ai.knowledge.index')
            ->with('success', 'Data pengetahuan telah dihapus dari otak AI.');
    }

    public function toggleStatus(AiCustomKnowledge $knowledge)
    {
        $knowledge->is_active = ! $knowledge->is_active;
        $knowledge->save();

        try {
            app(KnowledgeIndexer::class)->rebuild(true);
        } catch (\Throwable) {
        }

        return back()->with('success', 'Status aktif pengetahuan berhasil diubah.');
    }

    public function reindex()
    {
        try {
            $stats = app(KnowledgeIndexer::class)->rebuild(false);
            return back()->with('success', "Index AI berhasil disinkronisasi ulang! Durasi: {$stats['duration_ms']} ms.");
        } catch (\Throwable $e) {
            return back()->with('error', 'Gagal re-index: ' . $e->getMessage());
        }
    }
}
