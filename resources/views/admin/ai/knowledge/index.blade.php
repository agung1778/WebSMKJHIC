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
                <i class="fa-solid fa-plus"></i><span>Tambah Tanya-Jawab</span>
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
        <x-admin-components::stat-card label="Total Tanya-Jawab" :value="$stats['total']" icon="fa-solid fa-brain" tone="brand" />
        <x-admin-components::stat-card label="Aktif di Ingatan AI" :value="$stats['active']" icon="fa-solid fa-circle-check" tone="green" />
        <x-admin-components::stat-card label="Kategori PPDB & Biaya" :value="$stats['ppdb']" icon="fa-solid fa-money-bill-wave" tone="blue" />
        <x-admin-components::stat-card label="Kategori Jurusan" :value="$stats['jurusan']" icon="fa-solid fa-layer-group" tone="amber" />
    </div>

    <!-- Filter Kategori & Pencarian -->
    <div class="app-card p-4">
        <form method="GET" action="{{ route('admin.ai.knowledge.index') }}" class="flex flex-col sm:flex-row sm:flex-wrap sm:items-center gap-2.5">
            <div class="relative w-full sm:w-72">
                <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-xs" style="color:var(--text-3)"></i>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari pertanyaan/jawaban..."
                    class="app-input w-full pl-9 text-sm">
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <select name="category" onchange="this.form.submit()" class="app-select text-sm w-full sm:w-auto">
                    <option value="">Semua Kategori</option>
                    @foreach ($categories as $key => $name)
                        <option value="{{ $key }}" {{ request('category') === $key ? 'selected' : '' }}>{{ $name }}</option>
                    @endforeach
                </select>

                <button type="submit" class="app-btn app-btn-secondary px-3.5 py-2 text-sm">
                    <i class="fa-solid fa-filter"></i> Filter
                </button>
                @if(request('search') || request('category'))
                    <a href="{{ route('admin.ai.knowledge.index') }}" class="app-btn app-btn-ghost px-3 py-2 text-sm" style="color:var(--text-2)">
                        Reset
                    </a>
                @endif
            </div>
        </form>
    </div>

    <x-admin-components::table
        :search="false"
        :head="[['label' => 'ID', 'class' => 'w-16 hide-mob'], 'Pertanyaan', ['label' => 'Jawaban Resmi', 'class' => 'hide-mob'], 'Kategori', ['label' => 'Status', 'class' => 'hide-mob'], ['label' => 'Aksi', 'right' => true, 'class' => 'has-2-actions']]">
        <x-slot:body>
            @forelse ($knowledges as $item)
                <tr data-row>
                    <td data-label="ID" class="hide-mob">
                        <span class="badge badge-info font-mono">#{{ $item->id }}</span>
                    </td>
                    <td data-label="Pertanyaan" style="max-width:340px">
                        <div class="font-semibold text-sm leading-snug" style="color:var(--text)">{{ $item->question }}</div>
                        <div class="sm:hidden text-xs mt-1 line-clamp-2" style="color:var(--text-2)">
                            {{ $item->answer }}
                        </div>
                        @if (!empty($item->keywords))
                            <div class="flex flex-wrap gap-1 mt-1.5">
                                @foreach (array_slice((array) $item->keywords, 0, 4) as $kw)
                                    <span class="text-[10px] px-1.5 py-0.5 rounded" style="background:var(--surface-2);color:var(--text-2);border:1px solid var(--border)">#{{ $kw }}</span>
                                @endforeach
                            </div>
                        @endif
                    </td>
                    <td data-label="Jawaban Resmi" class="hide-mob" style="max-width:380px">
                        <div class="text-xs sm:text-sm line-clamp-3 leading-relaxed" style="color:var(--text-2)">
                            {{ $item->answer }}
                        </div>
                    </td>
                    <td data-label="Kategori">
                        <span class="badge badge-info text-xs whitespace-nowrap">{{ $categories[$item->category] ?? ucfirst($item->category) }}</span>
                    </td>
                    <td data-label="Status" class="hide-mob">
                        <form action="{{ route('admin.ai.knowledge.toggle', $item) }}" method="POST" class="inline-block">
                            @csrf
                            <button type="submit" class="cursor-pointer" title="Klik untuk ubah status" style="background:transparent;border:0;padding:0">
                                @if ($item->is_active)
                                    <span class="badge badge-published"><i class="fa-solid fa-circle-check"></i> Aktif</span>
                                @else
                                    <span class="badge badge-archived"><i class="fa-solid fa-circle-xmark"></i> Nonaktif</span>
                                @endif
                            </button>
                        </form>
                    </td>
                    <td data-label="Aksi" class="has-2-actions text-right">
                        <div class="table-actions">
                            <a href="{{ route('admin.ai.knowledge.edit', $item) }}" class="act-btn edit" title="Edit">
                                <i class="fa-solid fa-pen"></i>
                            </a>
                            <form action="{{ route('admin.ai.knowledge.destroy', $item) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus data pengetahuan ini dari ingatan AI?')" class="inline-block">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="act-btn delete" title="Hapus">
                                    <i class="fa-solid fa-trash"></i>
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr data-row data-empty>
                    <td colspan="6">
                        <x-admin-components::empty-state
                            icon="fa-solid fa-brain"
                            title="Belum ada pengetahuan kustom"
                            description="Tambahkan pertanyaan & jawaban pertama Anda agar AI semakin akurat."
                            action-label="Tambah Sekarang"
                            action-url="{{ route('admin.ai.knowledge.create') }}" />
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
