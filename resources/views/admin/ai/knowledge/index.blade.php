@extends('layouts.admin-app')

@section('title', 'Basis Pengetahuan AI (Q&A)')

@section('content')
<div class="fade-up space-y-6">

    <x-admin-components::page-header
        icon="fa-solid fa-brain"
        kicker="AI & Chatbot"
        title="Basis Pengetahuan AI (Q&A)"
        subtitle="Kelola tanya-jawab resmi dan informasi khusus agar chatbot AI selalu memberikan jawaban akurat sesuai arahan sekolah.">
        <x-slot:actions>
            <form action="{{ route('admin.ai.knowledge.reindex') }}" method="POST" class="inline">
                @csrf
                <button type="submit" class="app-btn app-btn-secondary" title="Bangun ulang index agar AI mengingat semua data terbaru">
                    <i class="fa-solid fa-rotate"></i> Re-index Otak AI
                </button>
            </form>
            <a class="app-btn app-btn-primary app-btn-lg" href="{{ route('admin.ai.knowledge.create') }}">
                <i class="fa-solid fa-plus"></i><span class="hide-mob">Tambah Tanya-Jawab</span>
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
        <x-admin-components::stat-card label="Total Tanya-Jawab" :value="$stats['total']" icon="fa-solid fa-brain" tone="brand" />
        <x-admin-components::stat-card label="Aktif di Ingatan AI" :value="$stats['active']" icon="fa-solid fa-circle-check" tone="green" />
        <x-admin-components::stat-card label="Kategori PPDB & Biaya" :value="$stats['ppdb']" icon="fa-solid fa-money-bill-wave" tone="blue" />
        <x-admin-components::stat-card label="Kategori Jurusan" :value="$stats['jurusan']" icon="fa-solid fa-layer-group" tone="amber" />
    </div>

    <!-- Filter Kategori & Pencarian -->
    <div class="flex flex-wrap items-center justify-between gap-3 p-4 rounded-2xl bg-[var(--card-bg)] border border-[var(--border)] shadow-sm">
        <form method="GET" action="{{ route('admin.ai.knowledge.index') }}" class="flex flex-wrap items-center gap-2.5 w-full sm:w-auto">
            <div class="relative w-full sm:w-64">
                <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-gray-400"></i>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari pertanyaan/jawaban..."
                    class="w-full pl-9 pr-3 py-2 text-sm rounded-xl border border-[var(--border)] bg-transparent focus:ring-2 focus:ring-[var(--brand)] focus:outline-none">
            </div>

            <select name="category" onchange="this.form.submit()" class="px-3 py-2 text-sm rounded-xl border border-[var(--border)] bg-[var(--card-bg)] focus:ring-2 focus:ring-[var(--brand)] focus:outline-none">
                <option value="">Semua Kategori</option>
                @foreach ($categories as $key => $name)
                    <option value="{{ $key }}" {{ request('category') === $key ? 'selected' : '' }}>{{ $name }}</option>
                @endforeach
            </select>

            <button type="submit" class="app-btn app-btn-secondary px-3 py-2 text-sm">
                <i class="fa-solid fa-filter"></i> Filter
            </button>
            @if(request('search') || request('category'))
                <a href="{{ route('admin.ai.knowledge.index') }}" class="app-btn app-btn-ghost px-2 py-2 text-sm text-gray-500 hover:text-gray-700">
                    Reset
                </a>
            @endif
        </form>
    </div>

    <x-admin-components::table
        :head="[['label' => 'ID', 'class' => 'w-16 hide-mob'], 'Pertanyaan Pengguna', 'Jawaban Resmi Sekolah', 'Kategori', ['label' => 'Status', 'class' => 'hide-mob'], ['label' => 'Aksi', 'right' => true]]"
        search-hint="Cari dalam tabel...">
        <x-slot:body>
            @forelse ($knowledges as $item)
                <tr data-row>
                    <td data-label="ID" class="hide-mob">
                        <span class="badge badge-info font-mono">#{{ $item->id }}</span>
                    </td>
                    <td data-label="Pertanyaan Pengguna" class="max-w-xs">
                        <div class="font-semibold text-[var(--text-main)]">{{ $item->question }}</div>
                        @if (!empty($item->keywords))
                            <div class="flex flex-wrap gap-1 mt-1">
                                @foreach (array_slice((array) $item->keywords, 0, 4) as $kw)
                                    <span class="text-[10px] px-1.5 py-0.5 rounded bg-gray-100 dark:bg-gray-800 text-gray-600 dark:text-gray-400">#{{ $kw }}</span>
                                @endforeach
                            </div>
                        @endif
                    </td>
                    <td data-label="Jawaban Resmi Sekolah" class="max-w-md">
                        <div class="text-sm text-gray-700 dark:text-gray-300 line-clamp-3">
                            {{ $item->answer }}
                        </div>
                    </td>
                    <td data-label="Kategori">
                        <span class="badge badge-primary text-xs">{{ $categories[$item->category] ?? ucfirst($item->category) }}</span>
                    </td>
                    <td data-label="Status" class="hide-mob">
                        <form action="{{ route('admin.ai.knowledge.toggle', $item) }}" method="POST">
                            @csrf
                            <button type="submit" class="cursor-pointer" title="Klik untuk ubah status">
                                @if ($item->is_active)
                                    <span class="badge badge-published"><i class="fa-solid fa-circle-check"></i> Aktif</span>
                                @else
                                    <span class="badge badge-archived"><i class="fa-solid fa-circle-xmark"></i> Nonaktif</span>
                                @endif
                            </button>
                        </form>
                    </td>
                    <td data-label="Aksi" class="text-right whitespace-nowrap">
                        <div class="flex items-center justify-end gap-1.5">
                            <a href="{{ route('admin.ai.knowledge.edit', $item) }}" class="app-btn app-btn-ghost text-blue-600 hover:bg-blue-50" title="Edit">
                                <i class="fa-solid fa-pen-to-square"></i>
                            </a>
                            <form action="{{ route('admin.ai.knowledge.destroy', $item) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus data pengetahuan ini dari ingatan AI?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="app-btn app-btn-ghost text-rose-600 hover:bg-rose-50" title="Hapus">
                                    <i class="fa-solid fa-trash"></i>
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="text-center py-8 text-gray-500">
                        <div class="flex flex-col items-center justify-center gap-2">
                            <i class="fa-solid fa-brain text-4xl text-gray-300"></i>
                            <span>Belum ada pengetahuan kustom. Tambahkan pertanyaan & jawaban pertama Anda!</span>
                            <a href="{{ route('admin.ai.knowledge.create') }}" class="app-btn app-btn-primary mt-2">
                                <i class="fa-solid fa-plus"></i> Tambah Sekarang
                            </a>
                        </div>
                    </td>
                </tr>
            @endforelse
        </x-slot:body>
    </x-admin-components::table>

    <div class="mt-4">
        {{ $knowledges->links() }}
    </div>

</div>
@endsection
