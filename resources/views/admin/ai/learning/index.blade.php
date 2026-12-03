@extends('layouts.admin-app')

@section('title', 'Belajar Mandiri AI (Learning Hub)')

@section('content')
<div class="fade-up space-y-6">

    <x-admin-components::page-header
        icon="fa-solid fa-graduation-cap"
        kicker="AI & Chatbot"
        title="Pusat Pembelajaran Mandiri AI"
        subtitle="Pantau semua pertanyaan pengunjung web. Minta AI berpikir merumuskan jawaban yang cocok, lalu setujui dengan 1-klik agar AI semakin pintar dan mandiri.">
        <x-slot:actions>
            @if ($stats['ignored'] > 0)
                <form action="{{ route('admin.ai.learning.clear-ignored') }}" method="POST" onsubmit="return confirm('Bersihkan semua pertanyaan yang diabaikan?')" class="inline">
                    @csrf
                    <button type="submit" class="app-btn app-btn-secondary text-sm">
                        <i class="fa-solid fa-broom"></i> Bersihkan Diabaikan
                    </button>
                </form>
            @endif
            <a class="app-btn app-btn-primary" href="{{ route('admin.ai.knowledge.index') }}">
                <i class="fa-solid fa-brain"></i> Basis Pengetahuan
            </a>
        </x-slot:actions>
    </x-admin-components::page-header>

    @if (session('success'))
        <div class="p-4 rounded-xl flex items-center gap-3"
             style="background:rgba(16,185,129,0.12);border:1px solid rgba(16,185,129,0.3);color:var(--text)">
            <i class="fa-solid fa-circle-check text-lg" style="color:#10b981"></i>
            <div class="text-sm font-medium">{{ session('success') }}</div>
        </div>
    @endif

    @if (session('error'))
        <div class="p-4 rounded-xl flex items-center gap-3"
             style="background:rgba(244,63,94,0.12);border:1px solid rgba(244,63,94,0.3);color:var(--text)">
            <i class="fa-solid fa-circle-exclamation text-lg" style="color:#e11d48"></i>
            <div class="text-sm font-medium">{{ session('error') }}</div>
        </div>
    @endif

    <div class="grid grid-cols-2 gap-3 sm:grid-cols-2 xl:grid-cols-4 stat-grid-2">
        <x-admin-components::stat-card label="Total Pertanyaan Pengunjung" :value="$stats['total']" icon="fa-solid fa-comments" tone="brand" />
        <x-admin-components::stat-card label="Perlu Pelatihan / Kurang Akurat" :value="$stats['needs_attention']" icon="fa-solid fa-triangle-exclamation" tone="amber" />
        <x-admin-components::stat-card label="Berhasil Dipelajari AI" :value="$stats['approved']" icon="fa-solid fa-circle-check" tone="green" />
        <x-admin-components::stat-card label="Pertanyaan Diabaikan" :value="$stats['ignored']" icon="fa-solid fa-ban" tone="blue" />
    </div>

    <!-- Tab Navigasi & Filter -->
    <div class="app-card p-4 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('admin.ai.learning.index', ['status' => 'all', 'sort' => request('sort')]) }}"
               class="px-3.5 py-1.5 text-xs font-semibold rounded-lg transition"
               style="{{ $status === 'all' ? 'background:var(--brand);color:#09200e' : 'background:var(--surface-2);color:var(--text-2);border:1px solid var(--border)' }}">
                Semua ({{ $stats['total'] }})
            </a>
            <a href="{{ route('admin.ai.learning.index', ['status' => 'needs_attention', 'sort' => request('sort')]) }}"
               class="px-3.5 py-1.5 text-xs font-semibold rounded-lg transition"
               style="{{ $status === 'needs_attention' ? 'background:#f59e0b;color:#fff' : 'background:rgba(245,158,11,0.12);color:#d97706;border:1px solid rgba(245,158,11,0.25)' }}">
                <i class="fa-solid fa-triangle-exclamation"></i> Perlu Pelatihan ({{ $stats['needs_attention'] }})
            </a>
            <a href="{{ route('admin.ai.learning.index', ['status' => 'pending', 'sort' => request('sort')]) }}"
               class="px-3.5 py-1.5 text-xs font-semibold rounded-lg transition"
               style="{{ $status === 'pending' ? 'background:#2563eb;color:#fff' : 'background:rgba(37,99,235,0.12);color:#2563eb;border:1px solid rgba(37,99,235,0.25)' }}">
                Pending
            </a>
            <a href="{{ route('admin.ai.learning.index', ['status' => 'approved', 'sort' => request('sort')]) }}"
               class="px-3.5 py-1.5 text-xs font-semibold rounded-lg transition"
               style="{{ $status === 'approved' ? 'background:#059669;color:#fff' : 'background:rgba(5,150,105,0.12);color:#059669;border:1px solid rgba(5,150,105,0.25)' }}">
                <i class="fa-solid fa-check"></i> Sudah Dipelajari ({{ $stats['approved'] }})
            </a>
            <a href="{{ route('admin.ai.learning.index', ['status' => 'ignored', 'sort' => request('sort')]) }}"
               class="px-3.5 py-1.5 text-xs font-semibold rounded-lg transition"
               style="{{ $status === 'ignored' ? 'background:#4b5563;color:#fff' : 'background:var(--surface-2);color:var(--text-3);border:1px solid var(--border)' }}">
                Diabaikan ({{ $stats['ignored'] }})
            </a>
        </div>

        <form method="GET" action="{{ route('admin.ai.learning.index') }}" class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2 w-full lg:w-auto">
            <input type="hidden" name="status" value="{{ $status }}">
            <div class="relative flex-1 sm:w-56">
                <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-xs" style="color:var(--text-3)"></i>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari pertanyaan..."
                    class="app-input w-full pl-8 text-xs py-2">
            </div>
            <select name="sort" onchange="this.form.submit()" class="app-select text-xs py-2 w-full sm:w-auto">
                <option value="frequency" {{ request('sort') === 'frequency' ? 'selected' : '' }}>Paling Sering</option>
                <option value="latest" {{ request('sort') === 'latest' ? 'selected' : '' }}>Terbaru</option>
            </select>
        </form>
    </div>

    <!-- Daftar Log Belajar -->
    <div class="space-y-4">
        @forelse ($logs as $log)
            <div class="app-card p-4 sm:p-5 transition">
                <div class="flex flex-col lg:flex-row lg:items-start lg:justify-between gap-3">
                    <div class="space-y-1.5 min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="text-xs px-2.5 py-0.5 rounded-full font-bold"
                                  style="background:rgba(59,130,246,0.14);color:#2563eb;border:1px solid rgba(59,130,246,0.25)">
                                <i class="fa-solid fa-repeat"></i> {{ $log->frequency }}x ditanyakan
                            </span>

                            @if ($log->status === 'approved')
                                <span class="badge badge-published text-xs"><i class="fa-solid fa-circle-check"></i> Sudah Dipelajari</span>
                            @elseif ($log->status === 'ignored')
                                <span class="badge badge-archived text-xs"><i class="fa-solid fa-ban"></i> Diabaikan</span>
                            @elseif (! $log->answered || $log->confidence < 0.65)
                                <span class="badge badge-error text-xs"><i class="fa-solid fa-triangle-exclamation"></i> Perlu Pelatihan ({{ round($log->confidence * 100) }}%)</span>
                            @else
                                <span class="badge badge-info text-xs"><i class="fa-solid fa-circle-info"></i> Terjawab ({{ round($log->confidence * 100) }}%)</span>
                            @endif

                            <span class="text-xs" style="color:var(--text-3)">
                                <i class="fa-regular fa-clock"></i> {{ $log->updated_at->diffForHumans() }}
                            </span>
                        </div>

                        <h3 class="text-base font-semibold pt-1 break-words" style="color:var(--text);margin:0">
                            "{{ $log->question }}"
                        </h3>
                    </div>

                    <div class="flex flex-wrap items-center gap-1.5 shrink-0">
                        @if ($log->status !== 'approved')
                            <form action="{{ route('admin.ai.learning.suggest', $log) }}" method="POST" class="inline">
                                @csrf
                                <button type="submit" class="app-btn app-btn-secondary text-xs px-3 py-1.5" title="Minta AI berpikir dan merumuskan jawaban terbaik">
                                    <i class="fa-solid fa-wand-magic-sparkles" style="color:#f59e0b"></i> AI Pikirkan Jawaban
                                </button>
                            </form>
                        @endif

                        @if ($log->status === 'pending')
                            <form action="{{ route('admin.ai.learning.ignore', $log) }}" method="POST" class="inline">
                                @csrf
                                <button type="submit" class="app-btn app-btn-ghost text-xs px-2.5 py-1.5" style="color:var(--text-2)" title="Abaikan pertanyaan ini">
                                    <i class="fa-solid fa-ban"></i> Abaikan
                                </button>
                            </form>
                        @endif

                        <form action="{{ route('admin.ai.learning.destroy', $log) }}" method="POST" onsubmit="return confirm('Hapus riwayat pertanyaan ini?')" class="inline">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="act-btn delete" title="Hapus log">
                                <i class="fa-solid fa-trash"></i>
                            </button>
                        </form>
                    </div>
                </div>

                <!-- Bagian Jawaban Saat Ditanyakan vs Saran Pemikiran AI -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5 mt-4 pt-3.5 border-t text-sm" style="border-color:var(--border)">
                    <div class="p-3.5 rounded-xl border" style="background:var(--surface-2);border-color:var(--border)">
                        <div class="font-semibold text-xs uppercase tracking-wider mb-1.5" style="color:var(--text-3)">
                            <i class="fa-solid fa-comment-dots"></i> Jawaban Bot Saat Ini:
                        </div>
                        <div class="text-xs leading-relaxed line-clamp-4" style="color:var(--text-2)">
                            {{ $log->given_answer ?: 'Belum ada jawaban / tidak ditemukan data.' }}
                        </div>
                    </div>

                    <div class="p-3.5 rounded-xl border" style="background:rgba(245,158,11,0.07);border-color:rgba(245,158,11,0.28)">
                        <div class="font-semibold text-xs uppercase tracking-wider mb-1.5 flex items-center justify-between gap-2" style="color:#d97706">
                            <span><i class="fa-solid fa-lightbulb"></i> Pikiran &amp; Rekomendasi AI:</span>
                            @if (!empty($log->suggested_answer))
                                <span class="text-[10px] font-bold shrink-0" style="color:#059669"><i class="fa-solid fa-check"></i> Siap Disetujui</span>
                            @endif
                        </div>
                        <div class="text-xs leading-relaxed line-clamp-4" style="color:var(--text)">
                            @if (!empty($log->suggested_answer))
                                {{ $log->suggested_answer }}
                            @else
                                <span class="italic" style="color:var(--text-3)">Belum dirumuskan. Klik tombol "AI Pikirkan Jawaban" di atas untuk menganalisis secara otomatis.</span>
                            @endif
                        </div>
                    </div>
                </div>

                @if ($log->status !== 'approved')
                    <div class="mt-4 pt-3.5 border-t flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3" style="border-color:var(--border)">
                        <div class="text-xs" style="color:var(--text-3)">
                            Setujui untuk memasukkan jawaban ini ke basis data AI permanen.
                        </div>

                        <button type="button" onclick="document.getElementById('approve-modal-{{ $log->id }}').classList.remove('hidden')"
                            class="app-btn app-btn-primary text-xs px-4 py-2 w-full sm:w-auto justify-center">
                            <i class="fa-solid fa-check"></i> Setujui &amp; Simpan ke Otak AI
                        </button>
                    </div>
                @endif
            </div>
        @empty
            <div class="app-card p-8 text-center" style="color:var(--text-3)">
                <i class="fa-solid fa-graduation-cap text-4xl mb-2 opacity-40"></i>
                <p>Belum ada riwayat pertanyaan pengunjung yang masuk pada filter ini.</p>
            </div>
        @endforelse
    </div>

    <div class="mt-4">
        {{ $logs->links() }}
    </div>

</div>

{{-- Modal Review & Persetujuan diletakkan di luar .fade-up agar position:fixed selalu relatif terhadap viewport --}}
@foreach ($logs as $log)
    @if ($log->status !== 'approved')
        <div id="approve-modal-{{ $log->id }}" class="hidden fixed inset-0 z-[100] flex items-center justify-center p-4 bg-black/60 backdrop-blur-sm">
            <div class="w-full max-w-2xl max-h-[90vh] overflow-y-auto rounded-2xl border shadow-xl p-5 sm:p-6 space-y-4"
                 style="background:var(--surface);border-color:var(--border);color:var(--text)">
                <div class="flex items-center justify-between border-b pb-3" style="border-color:var(--border)">
                    <h4 class="text-base font-bold flex items-center gap-2" style="color:var(--text);margin:0">
                        <i class="fa-solid fa-graduation-cap" style="color:var(--brand)"></i>
                        Setujui Pembelajaran Mandiri AI
                    </h4>
                    <button type="button" onclick="document.getElementById('approve-modal-{{ $log->id }}').classList.add('hidden')"
                        aria-label="Tutup modal"
                        class="w-8 h-8 rounded-lg flex items-center justify-center bg-transparent border-0 cursor-pointer"
                        style="color:var(--text-3)">
                        <i class="fa-solid fa-xmark text-lg"></i>
                    </button>
                </div>

                <form action="{{ route('admin.ai.learning.approve', $log) }}" method="POST" class="space-y-4">
                    @csrf

                    <div>
                        <label class="block text-xs font-semibold mb-1.5" style="color:var(--text-2)">Pertanyaan Pengguna:</label>
                        <input type="text" name="question" value="{{ $log->question }}" required
                            class="app-input w-full text-sm">
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold mb-1.5" style="color:var(--text-2)">Kategori:</label>
                            <select name="category" required class="app-select w-full text-sm">
                                @foreach ($categories as $catKey => $catName)
                                    <option value="{{ $catKey }}" {{ ($log->intent === $catKey || ($catKey === 'umum')) ? 'selected' : '' }}>{{ $catName }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold mb-1.5" style="color:var(--text-2)">Frekuensi Ditanyakan:</label>
                            <div class="px-3.5 py-2.5 text-sm rounded-xl font-semibold border"
                                 style="background:var(--surface-2);border-color:var(--border);color:var(--text)">
                                {{ $log->frequency }} Kali oleh Pengunjung
                            </div>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold mb-1.5" style="color:var(--text-2)">Jawaban yang Akan Diingat AI (Bisa Anda Sesuaikan):</label>
                        <textarea name="answer" rows="5" required
                            class="app-textarea w-full text-sm leading-relaxed">{{ $log->suggested_answer ?: $log->given_answer }}</textarea>
                    </div>

                    <div class="flex flex-wrap items-center justify-end gap-2 pt-3 border-t" style="border-color:var(--border)">
                        <button type="button" onclick="document.getElementById('approve-modal-{{ $log->id }}').classList.add('hidden')" class="app-btn app-btn-secondary text-xs">
                            Batal
                        </button>
                        <button type="submit" class="app-btn app-btn-primary text-xs">
                            <i class="fa-solid fa-save"></i> Simpan ke Otak AI
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
@endforeach
@endsection
