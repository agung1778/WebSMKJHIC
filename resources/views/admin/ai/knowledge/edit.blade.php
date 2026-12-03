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
        <div class="p-4 rounded-xl space-y-1"
             style="background:rgba(244,63,94,0.12);border:1px solid rgba(244,63,94,0.3);color:var(--text)">
            <div class="font-semibold flex items-center gap-2 text-sm" style="color:#e11d48">
                <i class="fa-solid fa-circle-exclamation"></i> Terdapat kesalahan pengisian:
            </div>
            <ul class="list-disc list-inside text-xs sm:text-sm" style="color:var(--text-2)">
                @foreach ($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="form-section">
        <form action="{{ route('admin.ai.knowledge.update', $knowledge) }}" method="POST" class="space-y-5">
            @csrf
            @method('PUT')

            <div>
                <label class="block text-sm font-semibold mb-1.5" style="color:var(--text)">
                    Pertanyaan Pengguna <span class="text-rose-500">*</span>
                </label>
                <input type="text" name="question" value="{{ old('question', $knowledge->question) }}" required
                    class="app-input w-full text-sm">
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-semibold mb-1.5" style="color:var(--text)">
                        Kategori <span class="text-rose-500">*</span>
                    </label>
                    <select name="category" required class="app-select w-full text-sm">
                        @foreach ($categories as $key => $name)
                            <option value="{{ $key }}" {{ old('category', $knowledge->category) === $key ? 'selected' : '' }}>{{ $name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-semibold mb-1.5" style="color:var(--text)">
                        Prioritas Pengenalan (Boost)
                    </label>
                    <select name="confidence_boost" class="app-select w-full text-sm">
                        <option value="1.0" {{ old('confidence_boost', $knowledge->confidence_boost) == '1.0' ? 'selected' : '' }}>Standar (1.0x)</option>
                        <option value="1.2" {{ old('confidence_boost', $knowledge->confidence_boost) == '1.2' ? 'selected' : '' }}>Tinggi (1.2x - Disarankan)</option>
                        <option value="1.5" {{ old('confidence_boost', $knowledge->confidence_boost) == '1.5' ? 'selected' : '' }}>Sangat Tinggi (1.5x - Prioritas Utama)</option>
                    </select>
                </div>
            </div>

            <div>
                <label class="block text-sm font-semibold mb-1.5" style="color:var(--text)">
                    Jawaban Resmi yang Diinginkan <span class="text-rose-500">*</span>
                </label>
                <textarea name="answer" rows="6" required
                    class="app-textarea w-full text-sm leading-relaxed">{{ old('answer', $knowledge->answer) }}</textarea>
            </div>

            @php
                $kwString = is_array($knowledge->keywords) ? implode(', ', $knowledge->keywords) : $knowledge->keywords;
            @endphp
            <div>
                <label class="block text-sm font-semibold mb-1.5" style="color:var(--text)">
                    Kata Kunci / Sinonim Tambahan (Opsional)
                </label>
                <input type="text" name="keywords_input" value="{{ old('keywords_input', $kwString) }}"
                    class="app-input w-full text-sm">
            </div>

            <div class="flex items-center gap-3 pt-2">
                <input type="checkbox" name="is_active" id="is_active" value="1" {{ old('is_active', $knowledge->is_active) ? 'checked' : '' }}
                    class="w-4 h-4 shrink-0 accent-[var(--brand)]">
                <label for="is_active" class="text-sm font-medium cursor-pointer" style="color:var(--text)">
                    Aktif dan diingat dalam pencarian AI
                </label>
            </div>

            <div class="pt-4 flex flex-wrap items-center justify-end gap-3 border-t" style="border-color:var(--border)">
                <a href="{{ route('admin.ai.knowledge.index') }}" class="app-btn app-btn-secondary">Batal</a>
                <button type="submit" class="app-btn app-btn-primary px-6">
                    <i class="fa-solid fa-save"></i> Perbarui Pengetahuan
                </button>
            </div>
        </form>
    </div>

</div>
@endsection
