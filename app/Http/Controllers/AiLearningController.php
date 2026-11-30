<?php

namespace App\Http\Controllers;

use App\AI\Data\StaticSource;
use App\AI\Knowledge\KnowledgeIndexer;
use App\AI\LLM\GeminiClient;
use App\AI\NLP\Tokenizer;
use App\Models\AiCustomKnowledge;
use App\Models\AiLearningLog;
use Illuminate\Http\Request;

class AiLearningController extends Controller
{
    public function index(Request $request)
    {
        $query = AiLearningLog::query();

        $status = $request->get('status', 'all');
        if ($status === 'pending') {
            $query->where('status', 'pending');
        } elseif ($status === 'needs_attention') {
            $query->needsAttention();
        } elseif ($status === 'approved') {
            $query->where('status', 'approved');
        } elseif ($status === 'ignored') {
            $query->where('status', 'ignored');
        }

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('question', 'like', "%{$search}%")
                  ->orWhere('given_answer', 'like', "%{$search}%")
                  ->orWhere('suggested_answer', 'like', "%{$search}%");
            });
        }

        $sort = $request->get('sort', 'frequency');
        if ($sort === 'latest') {
            $query->orderByDesc('updated_at');
        } else {
            $query->orderByDesc('frequency')->orderByDesc('updated_at');
        }

        $logs = $query->paginate(20)->withQueryString();

        $stats = [
            'total' => AiLearningLog::count(),
            'needs_attention' => AiLearningLog::needsAttention()->count(),
            'approved' => AiLearningLog::where('status', 'approved')->count(),
            'ignored' => AiLearningLog::where('status', 'ignored')->count(),
        ];

        $categories = AiCustomKnowledge::categories();

        return view('admin.ai.learning.index', compact('logs', 'stats', 'status', 'categories'));
    }

    /**
     * Minta AI berpikir jawaban yang paling cocok untuk pertanyaan pengunjung.
     */
    public function suggest(AiLearningLog $log)
    {
        $gemini = new GeminiClient();

        if (! $gemini->isAvailable()) {
            return back()->with('error', 'Penyedia AI LLM (Gemini / Groq) belum diaktifkan atau API Key belum diisi pada menu Pengaturan AI.');
        }

        // Ambil ringkasan fakta sekolah sebagai acuan berpikir
        $static = new StaticSource();
        $contextLines = [];
        foreach ($static->fetch() as $record) {
            $contextLines[] = "### {$record->title}\n{$record->content}";
        }
        $schoolContext = implode("\n\n", array_slice($contextLines, 0, 10));

        $suggested = $gemini->reasonAnswer($log->question, $schoolContext);

        if (! empty($suggested)) {
            $log->update([
                'suggested_answer' => $suggested,
            ]);

            return back()->with('success', 'AI berhasil menganalisis pertanyaan dan merumuskan saran jawaban yang cocok!');
        }

        return back()->with('error', 'AI gagal merumuskan jawaban. Pastikan koneksi dan kuota API Anda tersedia.');
    }

    /**
     * Setujui saran jawaban AI (atau jawaban editan admin) dan masukkan ke Basis Pengetahuan permanen.
     */
    public function approve(Request $request, AiLearningLog $log)
    {
        $validated = $request->validate([
            'question' => 'required|string|max:300',
            'answer'   => 'required|string',
            'category' => 'required|string|max:64',
        ]);

        $qa = AiCustomKnowledge::create([
            'question'         => trim($validated['question']),
            'answer'           => trim($validated['answer']),
            'category'         => $validated['category'],
            'keywords'         => array_values(array_unique(Tokenizer::tokensForSearch($validated['question']))),
            'is_active'        => true,
            'confidence_boost' => 1.25,
            'created_by'       => auth()->id(),
        ]);

        $log->update([
            'status'               => 'approved',
            'suggested_answer'     => trim($validated['answer']),
            'learned_knowledge_id' => $qa->id,
        ]);

        // Rebuild index inkremental
        try {
            app(KnowledgeIndexer::class)->rebuild(true);
        } catch (\Throwable) {
        }

        return back()->with('success', 'Jawaban berhasil disetujui! AI sekarang sudah mengingat jawaban ini secara mandiri.');
    }

    /**
     * Abaikan pertanyaan pengunjung (misal: spam atau pertanyaan di luar topik sekolah).
     */
    public function ignore(AiLearningLog $log)
    {
        $log->update(['status' => 'ignored']);

        return back()->with('success', 'Pertanyaan ditandai sebagai diabaikan.');
    }

    /**
     * Hapus satu entri riwayat belajar.
     */
    public function destroy(AiLearningLog $log)
    {
        $log->delete();

        return back()->with('success', 'Data riwayat pertanyaan berhasil dihapus.');
    }

    /**
     * Bersihkan semua pertanyaan yang diabaikan.
     */
    public function clearIgnored()
    {
        AiLearningLog::where('status', 'ignored')->delete();

        return back()->with('success', 'Semua pertanyaan yang diabaikan telah dibersihkan.');
    }
}
