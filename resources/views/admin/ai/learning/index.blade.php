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
                <form action="{{ route('admin.ai.learning.clear-ignored') }}" method="POST" onsubmit="return confirm('Bersihkan semua pertanyaan yang diabaikan?')">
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
        <div class="p-4 rounded-xl bg-emerald-500/10 border border-emerald-500/20 text-emerald-700 dark:text-emerald-300 flex items-center gap-3">
            <i class="fa-solid fa-circle-check text-lg"></i>
            <div>{{ session('success') }}</div>
        </div>
    @endif

    @if (session('error'))
        <div class="p-4 rounded-xl bg-rose-500/10 border border-rose-500/20 text-rose-700 dark:text-rose-300 flex items-center gap-3">
            <i class="fa-solid fa-circle-exclamation text-lg"></i>
            <div>{{ session('error') }}</div>
        </div>
    @endif

    <div class="grid grid-cols-2 gap-3 sm:grid-cols-2 xl:grid-cols-4 stat-grid-2">
        <x-admin-components::stat-card label="Total Pertanyaan Pengunjung" :value="$stats['total']" icon="fa-solid fa-comments" tone="brand" />
        <x-admin-components::stat-card label="Perlu Pelatihan / Kurang Akurat" :value="$stats['needs_attention']" icon="fa-solid fa-triangle-exclamation" tone="amber" />
        <x-admin-components::stat-card label="Berhasil Dipelajari AI" :value="$stats['approved']" icon="fa-solid fa-circle-check" tone="green" />
        <x-admin-components::stat-card label="Pertanyaan Diabaikan" :value="$stats['ignored']" icon="fa-solid fa-ban" tone="blue" />
    </div>

    <!-- Tab Navigasi & Filter -->
    <div class="flex flex-wrap items-center justify-between gap-3 p-4 rounded-2xl bg-[var(--card-bg)] border border-[var(--border)] shadow-sm">
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('admin.ai.learning.index', ['status' => 'all', 'sort' => request('sort')]) }}"
               class="px-3.5 py-1.5 text-xs font-semibold rounded-lg transition {{ $status === 'all' ? 'bg-[var(--brand)] text-white' : 'bg-gray-100 dark:bg-gray-800 text-gray-600 dark:text-gray-300 hover:bg-gray-200' }}">
                Semua ({{ $stats['total'] }})
            </a>
            <a href="{{ route('admin.ai.learning.index', ['status' => 'needs_attention', 'sort' => request('sort')]) }}"
               class="px-3.5 py-1.5 text-xs font-semibold rounded-lg transition {{ $status === 'needs_attention' ? 'bg-amber-500 text-white' : 'bg-amber-500/10 text-amber-700 dark:text-amber-400 hover:bg-amber-500/20' }}">
                <i class="fa-solid fa-triangle-exclamation"></i> Perlu Pelatihan ({{ $stats['needs_attention'] }})
            </a>
            <a href="{{ route('admin.ai.learning.index', ['status' => 'pending', 'sort' => request('sort')]) }}"
               class="px-3.5 py-1.5 text-xs font-semibold rounded-lg transition {{ $status === 'pending' ? 'bg-blue-600 text-white' : 'bg-blue-600/10 text-blue-700 dark:text-blue-400 hover:bg-blue-600/20' }}">
                Pending
            </a>
            <a href="{{ route('admin.ai.learning.index', ['status' => 'approved', 'sort' => request('sort')]) }}"
               class="px-3.5 py-1.5 text-xs font-semibold rounded-lg transition {{ $status === 'approved' ? 'bg-emerald-600 text-white' : 'bg-emerald-600/10 text-emerald-700 dark:text-emerald-400 hover:bg-emerald-600/20' }}">
                <i class="fa-solid fa-check"></i> Sudah Dipelajari ({{ $stats['approved'] }})
            </a>
            <a href="{{ route('admin.ai.learning.index', ['status' => 'ignored', 'sort' => request('sort')]) }}"
               class="px-3.5 py-1.5 text-xs font-semibold rounded-lg transition {{ $status === 'ignored' ? 'bg-gray-600 text-white' : 'bg-gray-100 dark:bg-gray-800 text-gray-500 hover:bg-gray-200' }}">
                Diabaikan ({{ $stats['ignored'] }})
            </a>
        </div>

        <form method="GET" action="{{ route('admin.ai.learning.index') }}" class="flex items-center gap-2">
            <input type="hidden" name="status" value="{{ $status }}">
            <div class="relative w-48 sm:w-64">
                <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-xs"></i>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari pertanyaan..."
                    class="w-full pl-8 pr-3 py-1.5 text-xs rounded-lg border border-[var(--border)] bg-transparent focus:ring-1 focus:ring-[var(--brand)] focus:outline-none">
            </div>
            <select name="sort" onchange="this.form.submit()" class="px-2.5 py-1.5 text-xs rounded-lg border border-[var(--border)] bg-[var(--card-bg)] focus:outline-none">
                <option value="frequency" {{ request('sort') === 'frequency' ? 'selected' : '' }}>Paling Sering</option>
                <option value="latest" {{ request('sort') === 'latest' ? 'selected' : '' }}>Terbaru</option>
            </select>
        </form>
    </div>

    <!-- Daftar Log Belajar -->
    <div class="space-y-4">
        @forelse ($logs as $log)
            <div class="p-5 rounded-2xl bg-[var(--card-bg)] border border-[var(--border)] shadow-sm transition hover:border-[var(--brand)]/50">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="space-y-1 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="text-xs px-2 py-0.5 rounded-full font-bold bg-blue-100 dark:bg-blue-900/40 text-blue-700 dark:text-blue-300">
                                <i class="fa-solid fa-repeat"></i> {{ $log->frequency }}x ditanyakan
                            </span>

                            @if ($log->status === 'approved')
                                <span class="badge badge-published text-xs"><i class="fa-solid fa-circle-check"></i> Sudah Dipelajari</span>
                            @elseif ($log->status === 'ignored')
                                <span class="badge badge-archived text-xs"><i class="fa-solid fa-ban"></i> Diabaikan</span>
                            @elseif (! $log->answered || $log->confidence < 0.65)
                                <span class="badge badge-error text-xs"><i class="fa-solid fa-triangle-exclamation"></i> Perlu Pelatihan (Confidence: {{ round($log->confidence * 100) }}%)</span>
                            @else
                                <span class="badge badge-info text-xs"><i class="fa-solid fa-circle-info"></i> Terjawab (Confidence: {{ round($log->confidence * 100) }}%)</span>
                            @endif

                            <span class="text-xs text-gray-400">
                                <i class="fa-regular fa-clock"></i> {{ $log->updated_at->diffForHumans() }}
                            </span>
                        </div>

                        <h3 class="text-base font-semibold text-[var(--text-main)] pt-1">
                            "{{ $log->question }}"
                        </h3>
                    </div>

                    <div class="flex items-center gap-1.5">
                        @if ($log->status !== 'approved')
                            <!-- Tombol Minta AI Berpikir -->
                            <form action="{{ route('admin.ai.learning.suggest', $log) }}" method="POST" class="inline">
                                @csrf
                                <button type="submit" class="app-btn app-btn-secondary text-xs px-3 py-1.5" title="Minta AI berpikir dan merumuskan jawaban terbaik">
                                    <i class="fa-solid fa-wand-magic-sparkles text-amber-500"></i> AI Pikirkan Jawaban
                                </button>
                            </form>
                        @endif

                        @if ($log->status === 'pending')
                            <form action="{{ route('admin.ai.learning.ignore', $log) }}" method="POST" class="inline">
                                @csrf
                                <button type="submit" class="app-btn app-btn-ghost text-xs text-gray-500 hover:text-gray-700 px-2 py-1.5" title="Abaikan pertanyaan ini">
                                    <i class="fa-solid fa-ban"></i> Abaikan
                                </button>
                            </form>
                        @endif

                        <form action="{{ route('admin.ai.learning.destroy', $log) }}" method="POST" onsubmit="return confirm('Hapus riwayat pertanyaan ini?')" class="inline">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="app-btn app-btn-ghost text-xs text-rose-500 hover:text-rose-700 px-2 py-1.5" title="Hapus log">
                                <i class="fa-solid fa-trash"></i>
                            </button>
                        </form>
                    </div>
                </div>

                <!-- Bagian Jawaban Saat Ditanyakan vs Saran Pemikiran AI -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mt-4 pt-3 border-t border-[var(--border)] text-sm">
                    <div class="p-3 rounded-xl bg-gray-50 dark:bg-gray-800/50 border border-[var(--border)]">
                        <div class="font-semibold text-xs text-gray-500 uppercase tracking-wider mb-1">
                            <i class="fa-solid fa-comment-dots"></i> Jawaban Bot Saat Ini:
                        </div>
                        <div class="text-gray-700 dark:text-gray-300 text-xs leading-relaxed line-clamp-4">
                            {{ $log->given_answer ?: 'Belum ada jawaban / tidak ditemukan data.' }}
                        </div>
                    </div>

                    <div class="p-3 rounded-xl bg-amber-500/5 border border-amber-500/20">
                        <div class="font-semibold text-xs text-amber-700 dark:text-amber-400 uppercase tracking-wider mb-1 flex items-center justify-between">
                            <span><i class="fa-solid fa-lightbulb"></i> Pikiran & Rekomendasi Jawaban AI:</span>
                            @if (!empty($log->suggested_answer))
                                <span class="text-[10px] text-emerald-600 font-bold"><i class="fa-solid fa-check"></i> Siap Disetujui</span>
                            @endif
                        </div>
                        <div class="text-gray-800 dark:text-gray-200 text-xs leading-relaxed line-clamp-4">
                            @if (!empty($log->suggested_answer))
                                {{ $log->suggested_answer }}
                            @else
                                <span class="text-gray-400 italic">Belum dirumuskan. Klik tombol "AI Pikirkan Jawaban" di atas untuk menganalisis secara otomatis.</span>
                            @endif
                        </div>
                    </div>
                </div>

                <!-- Form 1-Klik Setujui & Simpan ke Otak AI -->
                @if ($log->status !== 'approved')
                    <div class="mt-4 pt-3 border-t border-[var(--border)] flex flex-wrap items-center justify-between gap-3">
                        <div class="text-xs text-gray-500">
                            Setujui untuk memasukkan jawaban ini ke basis data AI permanen.
                        </div>

                        <button type="button" onclick="document.getElementById('approve-modal-{{ $log->id }}').classList.remove('hidden')"
                            class="app-btn app-btn-primary text-xs px-4 py-1.5">
                            <i class="fa-solid fa-check"></i> Setujui & Simpan ke Otak AI
                        </button>
                    </div>

                    <!-- Modal Review & Persetujuan -->
                    <div id="approve-modal-{{ $log->id }}" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50 backdrop-blur-sm">
                        <div class="w-full max-w-2xl bg-[var(--card-bg)] rounded-2xl border border-[var(--border)] shadow-xl p-6 space-y-4">
                            <div class="flex items-center justify-between border-b border-[var(--border)] pb-3">
                                <h4 class="text-base font-bold text-[var(--text-main)] flex items-center gap-2">
                                    <i class="fa-solid fa-graduation-cap text-[var(--brand)]"></i>
                                    Setujui Pembelajaran Mandiri AI
                                </h4>
                                <button type="button" onclick="document.getElementById('approve-modal-{{ $log->id }}').classList.add('hidden')" class="text-gray-400 hover:text-gray-600">
                                    <i class="fa-solid fa-xmark text-lg"></i>
                                </button>
                            </div>

                            <form action="{{ route('admin.ai.learning.approve', $log) }}" method="POST" class="space-y-4">
                                @csrf

                                <div>
                                    <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Pertanyaan Pengguna:</label>
                                    <input type="text" name="question" value="{{ $log->question }}" required
                                        class="w-full px-3 py-2 text-sm rounded-xl border border-[var(--border)] bg-transparent focus:ring-2 focus:ring-[var(--brand)] focus:outline-none">
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    <div>
                                        <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Kategori:</label>
                                        <select name="category" required class="w-full px-3 py-2 text-sm rounded-xl border border-[var(--border)] bg-[var(--card-bg)] focus:ring-2 focus:ring-[var(--brand)] focus:outline-none">
                                            @foreach ($categories as $catKey => $catName)
                                                <option value="{{ $catKey }}" {{ ($log->intent === $catKey || ($catKey === 'umum')) ? 'selected' : '' }}>{{ $catName }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Frekuensi Ditanyakan:</label>
                                        <div class="px-3 py-2 text-sm rounded-xl bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-300 font-semibold">
                                            {{ $log->frequency }} Kali oleh Pengunjung
                                        </div>
                                    </div>
                                </div>

                                <div>
                                    <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Jawaban yang Akan Diingat AI (Bisa Anda Sesuaikan):</label>
                                    <textarea name="answer" rows="5" required
                                        class="w-full px-3 py-2 text-sm rounded-xl border border-[var(--border)] bg-transparent focus:ring-2 focus:ring-[var(--brand)] focus:outline-none leading-relaxed">{{ $log->suggested_answer ?: $log->given_answer }}</textarea>
                                </div>

                                <div class="flex items-center justify-end gap-2 pt-2 border-t border-[var(--border)]">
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
            </div>
        @empty
            <div class="p-8 text-center rounded-2xl bg-[var(--card-bg)] border border-[var(--border)] text-gray-500">
                <i class="fa-solid fa-graduation-cap text-4xl text-gray-300 mb-2"></i>
                <p>Belum ada riwayat pertanyaan pengunjung yang masuk pada filter ini.</p>
            </div>
        @endforelse
    </div>

    <div class="mt-4">
        {{ $logs->links() }}
    </div>

</div>
@endsection
