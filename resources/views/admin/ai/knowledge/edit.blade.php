@extends('layouts.admin-app')

@section('title', 'Edit Pengetahuan AI (Q&A)')

@section('content')
<div class="fade-up max-w-4xl mx-auto space-y-6">

    <x-admin-components::page-header
        icon="fa-solid fa-pen-to-square"
        kicker="Basis Pengetahuan AI"
        title="Edit Tanya-Jawab #{{ $knowledge->id }}"
        subtitle="Perbarui data jawaban resmi atau sesuaikan kata kunci pencocokan.">
        <x-slot:actions>
            <a class="app-btn app-btn-secondary" href="{{ route('admin.ai.knowledge.index') }}">
                <i class="fa-solid fa-arrow-left"></i> Kembali
            </a>
        </x-slot:actions>
    </x-admin-components::page-header>

    @if ($errors->any())
        <div class="p-4 rounded-xl bg-rose-500/10 border border-rose-500/20 text-rose-700 dark:text-rose-300 space-y-1">
            <div class="font-semibold flex items-center gap-2">
                <i class="fa-solid fa-circle-exclamation"></i> Terdapat kesalahan pengisian:
            </div>
            <ul class="list-disc list-inside text-sm">
                @foreach ($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="p-6 rounded-2xl bg-[var(--card-bg)] border border-[var(--border)] shadow-sm">
        <form action="{{ route('admin.ai.knowledge.update', $knowledge) }}" method="POST" class="space-y-5">
            @csrf
            @method('PUT')

            <div>
                <label class="block text-sm font-semibold mb-1.5 text-[var(--text-main)]">
                    Pertanyaan Pengguna <span class="text-rose-500">*</span>
                </label>
                <input type="text" name="question" value="{{ old('question', $knowledge->question) }}" required
                    class="w-full px-4 py-2.5 rounded-xl border border-[var(--border)] bg-transparent text-sm focus:ring-2 focus:ring-[var(--brand)] focus:outline-none">
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-semibold mb-1.5 text-[var(--text-main)]">
                        Kategori <span class="text-rose-500">*</span>
                    </label>
                    <select name="category" required class="w-full px-4 py-2.5 rounded-xl border border-[var(--border)] bg-[var(--card-bg)] text-sm focus:ring-2 focus:ring-[var(--brand)] focus:outline-none">
                        @foreach ($categories as $key => $name)
                            <option value="{{ $key }}" {{ old('category', $knowledge->category) === $key ? 'selected' : '' }}>{{ $name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-semibold mb-1.5 text-[var(--text-main)]">
                        Prioritas Pengenalan (Boost)
                    </label>
                    <select name="confidence_boost" class="w-full px-4 py-2.5 rounded-xl border border-[var(--border)] bg-[var(--card-bg)] text-sm focus:ring-2 focus:ring-[var(--brand)] focus:outline-none">
                        <option value="1.0" {{ old('confidence_boost', $knowledge->confidence_boost) == '1.0' ? 'selected' : '' }}>Standar (1.0x)</option>
                        <option value="1.2" {{ old('confidence_boost', $knowledge->confidence_boost) == '1.2' ? 'selected' : '' }}>Tinggi (1.2x - Disarankan)</option>
                        <option value="1.5" {{ old('confidence_boost', $knowledge->confidence_boost) == '1.5' ? 'selected' : '' }}>Sangat Tinggi (1.5x - Prioritas Utama)</option>
                    </select>
                </div>
            </div>

            <div>
                <label class="block text-sm font-semibold mb-1.5 text-[var(--text-main)]">
                    Jawaban Resmi yang Diinginkan <span class="text-rose-500">*</span>
                </label>
                <textarea name="answer" rows="6" required
                    class="w-full px-4 py-2.5 rounded-xl border border-[var(--border)] bg-transparent text-sm focus:ring-2 focus:ring-[var(--brand)] focus:outline-none leading-relaxed">{{ old('answer', $knowledge->answer) }}</textarea>
            </div>

            @php
                $kwString = is_array($knowledge->keywords) ? implode(', ', $knowledge->keywords) : $knowledge->keywords;
            @endphp
            <div>
                <label class="block text-sm font-semibold mb-1.5 text-[var(--text-main)]">
                    Kata Kunci / Sinonim Tambahan (Opsional)
                </label>
                <input type="text" name="keywords_input" value="{{ old('keywords_input', $kwString) }}"
                    class="w-full px-4 py-2.5 rounded-xl border border-[var(--border)] bg-transparent text-sm focus:ring-2 focus:ring-[var(--brand)] focus:outline-none">
            </div>

            <div class="flex items-center gap-3 pt-2">
                <input type="checkbox" name="is_active" id="is_active" value="1" {{ old('is_active', $knowledge->is_active) ? 'checked' : '' }}
                    class="w-4 h-4 rounded text-[var(--brand)] focus:ring-[var(--brand)]">
                <label for="is_active" class="text-sm font-medium text-[var(--text-main)]">
                    Aktif dan diingat dalam pencarian AI
                </label>
            </div>

            <div class="pt-4 flex items-center justify-end gap-3 border-t border-[var(--border)]">
                <a href="{{ route('admin.ai.knowledge.index') }}" class="app-btn app-btn-secondary">Batal</a>
                <button type="submit" class="app-btn app-btn-primary px-6">
                    <i class="fa-solid fa-save"></i> Perbarui Pengetahuan
                </button>
            </div>
        </form>
    </div>

</div>
@endsection
