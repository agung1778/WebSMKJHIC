@extends('layouts.admin-app')

@section('title', 'Pengaturan AI Gratis & Model')

@section('content')
<div class="fade-up max-w-4xl mx-auto space-y-6">

    <x-admin-components::page-header
        icon="fa-solid fa-robot"
        kicker="AI & Chatbot"
        title="Pengaturan AI Gratis & Model"
        subtitle="Pasang API Key AI gratisan (Google Gemini atau Groq Llama), atur model bahasa, dan kelola fitur belajar mandiri.">
        <x-slot:actions>
            <a class="app-btn app-btn-secondary" href="{{ route('admin.ai.knowledge.index') }}">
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

    <!-- Card Panduan AI Gratisan -->
    <div class="p-5 rounded-2xl bg-gradient-to-r from-blue-500/10 via-indigo-500/10 to-emerald-500/10 border border-blue-500/20 space-y-3">
        <div class="flex items-center gap-2 text-blue-700 dark:text-blue-300 font-bold text-sm">
            <i class="fa-solid fa-gift text-lg"></i>
            <span>Dukungan AI 100% Gratis Tanpa Kartu Kredit:</span>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs text-gray-700 dark:text-gray-300">
            <div class="p-3 rounded-xl bg-[var(--card-bg)] border border-[var(--border)]">
                <div class="font-bold text-blue-600 mb-1 flex items-center justify-between">
                    <span>1. Google Gemini (Gratis)</span>
                    <a href="https://aistudio.google.com/app/apikey" target="_blank" class="underline text-[11px] text-blue-500 hover:text-blue-700">
                        Ambil API Key <i class="fa-solid fa-arrow-up-right-from-square text-[9px]"></i>
                    </a>
                </div>
                <p>Gratis 15 permintaan/menit dari Google AI Studio. Sangat cerdas dalam memahami konteks Bahasa Indonesia.</p>
            </div>
            <div class="p-3 rounded-xl bg-[var(--card-bg)] border border-[var(--border)]">
                <div class="font-bold text-emerald-600 mb-1 flex items-center justify-between">
                    <span>2. Groq Cloud Llama 3 (Gratis)</span>
                    <a href="https://console.groq.com/keys" target="_blank" class="underline text-[11px] text-emerald-500 hover:text-emerald-700">
                        Ambil API Key <i class="fa-solid fa-arrow-up-right-from-square text-[9px]"></i>
                    </a>
                </div>
                <p>Inference AI tercepat di dunia dengan Llama 3.3 70B dari Meta. Gratis kuota harian besar.</p>
            </div>
        </div>
    </div>

    <!-- Form Pengaturan AI -->
    <div class="p-6 rounded-2xl bg-[var(--card-bg)] border border-[var(--border)] shadow-sm">
        <form action="{{ route('admin.ai.settings.update') }}" method="POST" id="ai-settings-form" class="space-y-6">
            @csrf
            @method('PUT')

            <!-- Provider Selection -->
            <div>
                <label class="block text-sm font-semibold mb-2 text-[var(--text-main)]">
                    Pilih Penyedia AI (AI Provider) <span class="text-rose-500">*</span>
                </label>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    @foreach ($providers as $provKey => $provInfo)
                        <label class="relative flex flex-col p-4 rounded-xl border cursor-pointer transition select-none
                            {{ old('provider', $setting->provider) === $provKey ? 'border-[var(--brand)] bg-[var(--brand)]/5 ring-1 ring-[var(--brand)]' : 'border-[var(--border)] hover:bg-gray-50 dark:hover:bg-gray-800' }}">
                            <div class="flex items-center justify-between mb-1">
                                <input type="radio" name="provider" value="{{ $provKey }}"
                                    {{ old('provider', $setting->provider) === $provKey ? 'checked' : '' }}
                                    onchange="handleProviderChange('{{ $provKey }}')"
                                    class="text-[var(--brand)] focus:ring-[var(--brand)]">
                                <span class="badge badge-info text-[10px]">{{ $provInfo['badge'] }}</span>
                            </div>
                            <span class="font-bold text-sm text-[var(--text-main)]">{{ $provInfo['name'] }}</span>
                            <span class="text-xs text-gray-500 mt-1 line-clamp-2">{{ $provInfo['description'] }}</span>
                        </label>
                    @endforeach
                </div>
            </div>

            <!-- API Key Input & Test Connection -->
            <div id="api-key-container" class="{{ old('provider', $setting->provider) === 'local' ? 'hidden' : '' }}">
                <div class="flex items-center justify-between mb-1.5">
                    <label class="block text-sm font-semibold text-[var(--text-main)]">
                        API Key <span class="text-rose-500">*</span>
                    </label>
                    <span id="api-key-help-link" class="text-xs text-blue-600"></span>
                </div>
                <div class="flex items-center gap-2">
                    <div class="relative flex-1">
                        <input type="password" name="api_key" id="api_key_input"
                            value="{{ old('api_key', $setting->api_key) }}"
                            placeholder="Tempelkan API Key gratis Anda di sini (AIzaSy... atau gsk_...)"
                            class="w-full pl-4 pr-10 py-2.5 rounded-xl border border-[var(--border)] bg-transparent text-sm font-mono focus:ring-2 focus:ring-[var(--brand)] focus:outline-none">
                        <button type="button" onclick="toggleApiKeyVisibility()" class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600">
                            <i id="eye-icon" class="fa-solid fa-eye text-xs"></i>
                        </button>
                    </div>
                    <button type="button" onclick="testAIConnection()" id="test-connection-btn"
                        class="app-btn app-btn-secondary whitespace-nowrap text-xs px-4 py-2.5">
                        <i class="fa-solid fa-satellite-dish"></i> Tes Koneksi AI
                    </button>
                </div>
                <!-- Alert Hasil Test Koneksi -->
                <div id="test-result-box" class="hidden mt-2 p-3 rounded-xl text-xs flex items-center gap-2"></div>
            </div>

            <!-- Model Selection -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-semibold mb-1.5 text-[var(--text-main)]">
                        Model Bahasa (LLM Model) <span class="text-rose-500">*</span>
                    </label>
                    <select name="model" id="model_select" required class="w-full px-4 py-2.5 rounded-xl border border-[var(--border)] bg-[var(--card-bg)] text-sm focus:ring-2 focus:ring-[var(--brand)] focus:outline-none">
                        <!-- Populated by JS based on selected provider -->
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-semibold mb-1.5 text-[var(--text-main)]">
                        Maksimal Output Tokens
                    </label>
                    <input type="number" name="max_tokens" value="{{ old('max_tokens', $setting->max_tokens) }}" min="100" max="4000"
                        class="w-full px-4 py-2.5 rounded-xl border border-[var(--border)] bg-transparent text-sm focus:ring-2 focus:ring-[var(--brand)] focus:outline-none">
                </div>
            </div>

            <!-- Fitur Belajar Mandiri Otomatis -->
            <div class="p-4 rounded-xl bg-gray-50 dark:bg-gray-800/40 border border-[var(--border)] space-y-3">
                <div class="flex items-center gap-3">
                    <input type="checkbox" name="auto_learn_enabled" id="auto_learn_enabled" value="1"
                        {{ old('auto_learn_enabled', $setting->auto_learn_enabled) ? 'checked' : '' }}
                        class="w-4 h-4 rounded text-[var(--brand)] focus:ring-[var(--brand)]">
                    <label for="auto_learn_enabled" class="text-sm font-bold text-[var(--text-main)]">
                        Aktifkan Pembelajaran Mandiri Otomatis (Auto-Learning)
                    </label>
                </div>
                <p class="text-xs text-gray-500 leading-relaxed pl-7">
                    Bila dicentang, ketika pengunjung website menanyakan hal baru dan AI LLM memberikan jawaban yang sangat yakin & terverifikasi (> 85% confidence), sistem akan <strong>otomatis menyimpan jawaban tersebut ke basis pengetahuan sekolah</strong>, sehingga pertanyaan berikutnya dijawab instan dalam hitungan milidetik tanpa memakan kuota API eksternal lagi!
                </p>
            </div>

            <!-- Status Aktif -->
            <div class="flex items-center gap-3">
                <input type="checkbox" name="is_enabled" id="is_enabled" value="1"
                    {{ old('is_enabled', $setting->is_enabled) ? 'checked' : '' }}
                    class="w-4 h-4 rounded text-[var(--brand)] focus:ring-[var(--brand)]">
                <label for="is_enabled" class="text-sm font-medium text-[var(--text-main)]">
                    Aktifkan Integrasi AI LLM Eksternal
                </label>
            </div>

            <!-- Temperatur Kreativitas -->
            <div>
                <div class="flex items-center justify-between mb-1.5">
                    <label class="block text-sm font-semibold text-[var(--text-main)]">
                        Kreativitas Respon (Temperature: <span id="temp-val">{{ old('temperature', $setting->temperature) }}</span>)
                    </label>
                    <span class="text-xs text-gray-400">Rekomendasi: 0.3 - 0.5 (Faktual & Akurat)</span>
                </div>
                <input type="range" name="temperature" min="0" max="1" step="0.05"
                    value="{{ old('temperature', $setting->temperature) }}"
                    oninput="document.getElementById('temp-val').textContent = this.value"
                    class="w-full accent-[var(--brand)] cursor-pointer">
            </div>

            <!-- Custom System Prompt -->
            <div>
                <label class="block text-sm font-semibold mb-1.5 text-[var(--text-main)]">
                    Instruksi Sistem Tambahan / Custom System Prompt (Opsional)
                </label>
                <textarea name="system_prompt" rows="4"
                    placeholder="Kosongkan untuk menggunakan prompt sistem resmi default SMK Amaliah 1 & 2."
                    class="w-full px-4 py-2.5 rounded-xl border border-[var(--border)] bg-transparent text-sm focus:ring-2 focus:ring-[var(--brand)] focus:outline-none leading-relaxed">{{ old('system_prompt', $setting->system_prompt) }}</textarea>
            </div>

            <div class="pt-4 flex items-center justify-end gap-3 border-t border-[var(--border)]">
                <button type="submit" class="app-btn app-btn-primary px-6">
                    <i class="fa-solid fa-save"></i> Simpan Pengaturan AI
                </button>
            </div>
        </form>
    </div>

</div>

<script>
    const providerModels = {
        gemini: {
            'gemini-1.5-flash': 'Gemini 1.5 Flash (Cepat & Cerdas - Rekomendasi)',
            'gemini-2.0-flash': 'Gemini 2.0 Flash (Generasi Terbaru)',
            'gemini-1.5-pro': 'Gemini 1.5 Pro (Penalaran Kompleks)'
        },
        groq: {
            'llama-3.3-70b-versatile': 'Llama 3.3 70B Versatile (Sangat Pintar & Cepat)',
            'llama-3.1-8b-instant': 'Llama 3.1 8B Instant (Ultra Cepat)',
            'gemma2-9b-it': 'Gemma 2 9B IT (Google Open Weights)'
        },
        local: {
            'local-rag': 'Local Keyword & Semantic Extractive (Offline)'
        }
    };

    const currentModel = "{{ old('model', $setting->model) }}";

    function handleProviderChange(provider) {
        const apiKeyBox = document.getElementById('api-key-container');
        const modelSelect = document.getElementById('model_select');
        const helpLink = document.getElementById('api-key-help-link');

        if (provider === 'local') {
            apiKeyBox.classList.add('hidden');
        } else {
            apiKeyBox.classList.remove('hidden');
        }

        if (provider === 'gemini') {
            helpLink.innerHTML = '<a href="https://aistudio.google.com/app/apikey" target="_blank" class="hover:underline"><i class="fa-solid fa-key"></i> Dapatkan Gemini API Key Gratis</a>';
        } else if (provider === 'groq') {
            helpLink.innerHTML = '<a href="https://console.groq.com/keys" target="_blank" class="hover:underline"><i class="fa-solid fa-key"></i> Dapatkan Groq API Key Gratis</a>';
        } else {
            helpLink.innerHTML = '';
        }

        // Update model options
        modelSelect.innerHTML = '';
        const models = providerModels[provider] || {};
        for (const [key, label] of Object.entries(models)) {
            const opt = document.createElement('option');
            opt.value = key;
            opt.textContent = label;
            if (key === currentModel) {
                opt.selected = true;
            }
            modelSelect.appendChild(opt);
        }
    }

    function toggleApiKeyVisibility() {
        const input = document.getElementById('api_key_input');
        const icon = document.getElementById('eye-icon');
        if (input.type === 'password') {
            input.type = 'text';
            icon.classList.remove('fa-eye');
            icon.classList.add('fa-eye-slash');
        } else {
            input.type = 'password';
            icon.classList.remove('fa-eye-slash');
            icon.classList.add('fa-eye');
        }
    }

    function testAIConnection() {
        const btn = document.getElementById('test-connection-btn');
        const box = document.getElementById('test-result-box');
        const provider = document.querySelector('input[name="provider"]:checked')?.value || 'gemini';
        const apiKey = document.getElementById('api_key_input').value;
        const model = document.getElementById('model_select').value;

        btn.disabled = true;
        btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Menghubungkan...';
        box.classList.add('hidden');

        fetch("{{ route('admin.ai.settings.test') }}", {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            body: JSON.stringify({ provider, api_key: apiKey, model })
        })
        .then(res => res.json())
        .then(data => {
            box.classList.remove('hidden');
            if (data.success) {
                box.className = 'mt-2 p-3 rounded-xl text-xs flex items-center gap-2 bg-emerald-500/10 border border-emerald-500/20 text-emerald-700 dark:text-emerald-300';
                box.innerHTML = '<i class="fa-solid fa-circle-check text-base"></i> <span>' + data.message + '</span>';
            } else {
                box.className = 'mt-2 p-3 rounded-xl text-xs flex items-center gap-2 bg-rose-500/10 border border-rose-500/20 text-rose-700 dark:text-rose-300';
                box.innerHTML = '<i class="fa-solid fa-circle-exclamation text-base"></i> <span>' + data.message + '</span>';
            }
        })
        .catch(err => {
            box.classList.remove('hidden');
            box.className = 'mt-2 p-3 rounded-xl text-xs flex items-center gap-2 bg-rose-500/10 border border-rose-500/20 text-rose-700 dark:text-rose-300';
            box.innerHTML = '<i class="fa-solid fa-circle-exclamation text-base"></i> <span>Terjadi kesalahan jaringan saat tes koneksi.</span>';
        })
        .finally(() => {
            btn.disabled = false;
            btn.innerHTML = '<i class="fa-solid fa-satellite-dish"></i> Tes Koneksi AI';
        });
    }

    // Initialize on load
    document.addEventListener('DOMContentLoaded', function () {
        const selectedProv = document.querySelector('input[name="provider"]:checked')?.value || 'gemini';
        handleProviderChange(selectedProv);
    });
</script>
@endsection
