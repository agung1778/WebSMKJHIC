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
        <div class="p-4 rounded-xl flex items-center gap-3"
             style="background:rgba(16,185,129,0.12);border:1px solid rgba(16,185,129,0.3);color:var(--text)">
            <i class="fa-solid fa-circle-check text-lg" style="color:#10b981"></i>
            <div class="text-sm font-medium">{{ session('success') }}</div>
        </div>
    @endif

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

    <!-- Card Panduan AI Gratisan -->
    <div class="app-card p-4 sm:p-5 space-y-3"
         style="border-color:rgba(59,130,246,0.28);background:linear-gradient(135deg,rgba(59,130,246,0.06),rgba(16,185,129,0.05))">
        <div class="flex items-center gap-2 font-bold text-sm" style="color:var(--text)">
            <i class="fa-solid fa-gift text-lg" style="color:#3b82f6"></i>
            <span>Dukungan AI 100% Gratis Tanpa Kartu Kredit:</span>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
            <div class="p-3.5 rounded-xl border" style="background:var(--surface);border-color:var(--border)">
                <div class="font-bold mb-1 flex items-center justify-between gap-2" style="color:#2563eb">
                    <span>1. Google Gemini (Gratis)</span>
                    <a href="https://aistudio.google.com/app/apikey" target="_blank" class="underline text-[11px] shrink-0" style="color:#3b82f6">
                        Ambil API Key <i class="fa-solid fa-arrow-up-right-from-square text-[9px]"></i>
                    </a>
                </div>
                <p style="color:var(--text-2);margin:0;line-height:1.5">Gratis 15 permintaan/menit dari Google AI Studio. Sangat cerdas dalam memahami konteks Bahasa Indonesia & membaca poster IG.</p>
            </div>
            <div class="p-3.5 rounded-xl border" style="background:var(--surface);border-color:var(--border)">
                <div class="font-bold mb-1 flex items-center justify-between gap-2" style="color:#059669">
                    <span>2. Groq Cloud Llama 3 (Gratis)</span>
                    <a href="https://console.groq.com/keys" target="_blank" class="underline text-[11px] shrink-0" style="color:#10b981">
                        Ambil API Key <i class="fa-solid fa-arrow-up-right-from-square text-[9px]"></i>
                    </a>
                </div>
                <p style="color:var(--text-2);margin:0;line-height:1.5">Inference AI tercepat di dunia dengan Llama 3.3 70B dari Meta. Gratis kuota harian besar.</p>
            </div>
        </div>
    </div>

    <!-- Form Pengaturan AI -->
    <div class="form-section">
        <form action="{{ route('admin.ai.settings.update') }}" method="POST" id="ai-settings-form" class="space-y-6">
            @csrf
            @method('PUT')

            <!-- Provider Selection -->
            <div>
                <label class="block text-sm font-semibold mb-2.5" style="color:var(--text)">
                    Pilih Penyedia AI (AI Provider) <span class="text-rose-500">*</span>
                </label>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    @foreach ($providers as $provKey => $provInfo)
                        @php $isSelected = old('provider', $setting->provider) === $provKey; @endphp
                        <label class="relative flex flex-col p-4 rounded-xl border cursor-pointer transition select-none"
                            style="background:{{ $isSelected ? 'rgba(118,196,66,0.08)' : 'var(--surface)' }};border-color:{{ $isSelected ? 'var(--brand)' : 'var(--border)' }};box-shadow:{{ $isSelected ? '0 0 0 1px var(--brand)' : 'none' }}">
                            <div class="flex items-center justify-between gap-2 mb-1.5">
                                <input type="radio" name="provider" value="{{ $provKey }}"
                                    {{ $isSelected ? 'checked' : '' }}
                                    onchange="handleProviderChange('{{ $provKey }}')"
                                    class="accent-[var(--brand)]">
                                <span class="badge badge-info text-[10px]">{{ $provInfo['badge'] }}</span>
                            </div>
                            <span class="font-bold text-sm" style="color:var(--text)">{{ $provInfo['name'] }}</span>
                            <span class="text-xs mt-1 leading-relaxed" style="color:var(--text-2)">{{ $provInfo['description'] }}</span>
                        </label>
                    @endforeach
                </div>
            </div>

            <!-- API Key Input & Test Connection -->
            <div id="api-key-container" class="{{ old('provider', $setting->provider) === 'local' ? 'hidden' : '' }}">
                <div class="flex flex-wrap items-center justify-between gap-2 mb-1.5">
                    <label class="block text-sm font-semibold" style="color:var(--text)">
                        API Key <span class="text-rose-500">*</span>
                    </label>
                    <span id="api-key-help-link" class="text-xs"></span>
                </div>
                <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5">
                    <div class="relative flex-1 min-w-0">
                        <input type="password" name="api_key" id="api_key_input"
                            value="{{ old('api_key', $setting->api_key) }}"
                            placeholder="Tempelkan API Key gratis Anda di sini (AIzaSy... atau gsk_...)"
                            class="app-input w-full pr-10 font-mono text-sm">
                        <button type="button" onclick="toggleApiKeyVisibility()"
                            aria-label="Tampilkan atau sembunyikan API Key"
                            class="absolute right-3 top-1/2 -translate-y-1/2 bg-transparent border-0 cursor-pointer"
                            style="color:var(--text-3)">
                            <i id="eye-icon" class="fa-solid fa-eye text-xs"></i>
                        </button>
                    </div>
                    <button type="button" onclick="testAIConnection()" id="test-connection-btn"
                        class="app-btn app-btn-secondary whitespace-nowrap text-xs px-4 py-2.5 justify-center">
                        <i class="fa-solid fa-satellite-dish"></i> Tes Koneksi AI
                    </button>
                </div>
                <!-- Alert Hasil Test Koneksi -->
                <div id="test-result-box" class="hidden mt-2.5 p-3 rounded-xl text-xs flex items-center gap-2"></div>
            </div>

            <!-- Model Selection -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-semibold mb-1.5" style="color:var(--text)">
                        Model Bahasa (LLM Model) <span class="text-rose-500">*</span>
                    </label>
                    <select name="model" id="model_select" required class="app-select w-full text-sm">
                        <!-- Populated by JS based on selected provider -->
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-semibold mb-1.5" style="color:var(--text)">
                        Maksimal Output Tokens
                    </label>
                    <input type="number" name="max_tokens" value="{{ old('max_tokens', $setting->max_tokens) }}" min="100" max="4000"
                        class="app-input w-full text-sm">
                </div>
            </div>

            <!-- Fitur Belajar Mandiri Otomatis -->
            <div class="p-4 rounded-xl border space-y-2.5" style="background:var(--surface-2);border-color:var(--border)">
                <div class="flex items-start sm:items-center gap-3">
                    <input type="checkbox" name="auto_learn_enabled" id="auto_learn_enabled" value="1"
                        {{ old('auto_learn_enabled', $setting->auto_learn_enabled) ? 'checked' : '' }}
                        class="w-4 h-4 mt-0.5 sm:mt-0 shrink-0 accent-[var(--brand)]">
                    <label for="auto_learn_enabled" class="text-sm font-bold cursor-pointer" style="color:var(--text)">
                        Aktifkan Pembelajaran Mandiri Otomatis (Auto-Learning)
                    </label>
                </div>
                <p class="text-xs leading-relaxed pl-7" style="color:var(--text-2);margin:0">
                    Bila dicentang, ketika pengunjung website menanyakan hal baru dan AI LLM memberikan jawaban yang sangat yakin & terverifikasi (> 85% confidence), sistem akan <strong>otomatis menyimpan jawaban tersebut ke basis pengetahuan sekolah</strong>, sehingga pertanyaan berikutnya dijawab instan dalam hitungan milidetik tanpa memakan kuota API eksternal lagi!
                </p>
            </div>

            <!-- Status Aktif -->
            <div class="flex items-center gap-3">
                <input type="checkbox" name="is_enabled" id="is_enabled" value="1"
                    {{ old('is_enabled', $setting->is_enabled) ? 'checked' : '' }}
                    class="w-4 h-4 shrink-0 accent-[var(--brand)]">
                <label for="is_enabled" class="text-sm font-medium cursor-pointer" style="color:var(--text)">
                    Aktifkan Integrasi AI LLM Eksternal
                </label>
            </div>

            <!-- Temperatur Kreativitas -->
            <div>
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-1 mb-2">
                    <label class="block text-sm font-semibold" style="color:var(--text)">
                        Kreativitas Respon (Temperature: <span id="temp-val">{{ old('temperature', $setting->temperature) }}</span>)
                    </label>
                    <span class="text-xs" style="color:var(--text-3)">Rekomendasi: 0.3 - 0.5 (Faktual & Akurat)</span>
                </div>
                <input type="range" name="temperature" min="0" max="1" step="0.05"
                    value="{{ old('temperature', $setting->temperature) }}"
                    oninput="document.getElementById('temp-val').textContent = this.value"
                    class="w-full accent-[var(--brand)] cursor-pointer">
            </div>

            <!-- Custom System Prompt -->
            <div>
                <label class="block text-sm font-semibold mb-1.5" style="color:var(--text)">
                    Instruksi Sistem Tambahan / Custom System Prompt (Opsional)
                </label>
                <textarea name="system_prompt" rows="4"
                    placeholder="Kosongkan untuk menggunakan prompt sistem resmi default SMK Amaliah 1 & 2."
                    class="app-textarea w-full text-sm leading-relaxed">{{ old('system_prompt', $setting->system_prompt) }}</textarea>
            </div>

            <div class="pt-4 flex flex-wrap items-center justify-end gap-3 border-t" style="border-color:var(--border)">
                <button type="submit" class="app-btn app-btn-primary px-6 w-full sm:w-auto justify-center">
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
            if (provider === 'gemini') {
                helpLink.innerHTML = '<a href="https://aistudio.google.com/app/apikey" target="_blank" class="underline" style="color:#3b82f6">Dapatkan API Key Gemini Gratis &rarr;</a>';
            } else {
                helpLink.innerHTML = '<a href="https://console.groq.com/keys" target="_blank" class="underline" style="color:#10b981">Dapatkan API Key Groq Gratis &rarr;</a>';
            }
        }

        // Update card highlight
        document.querySelectorAll('input[name="provider"]').forEach((radio) => {
            const card = radio.closest('label');
            if (!card) return;
            if (radio.value === provider) {
                card.style.background = 'rgba(118,196,66,0.08)';
                card.style.borderColor = 'var(--brand)';
                card.style.boxShadow = '0 0 0 1px var(--brand)';
            } else {
                card.style.background = 'var(--surface)';
                card.style.borderColor = 'var(--border)';
                card.style.boxShadow = 'none';
            }
        });

        modelSelect.innerHTML = '';
        const models = providerModels[provider] || providerModels['local'];
        for (const [val, label] of Object.entries(models)) {
            const opt = document.createElement('option');
            opt.value = val;
            opt.textContent = label;
            if (val === currentModel) {
                opt.selected = true;
            }
            modelSelect.appendChild(opt);
        }
    }

    function toggleApiKeyVisibility() {
        const inp = document.getElementById('api_key_input');
        const icon = document.getElementById('eye-icon');
        if (inp.type === 'password') {
            inp.type = 'text';
            icon.classList.replace('fa-eye', 'fa-eye-slash');
        } else {
            inp.type = 'password';
            icon.classList.replace('fa-eye-slash', 'fa-eye');
        }
    }

    async function testAIConnection() {
        const provider = document.querySelector('input[name="provider"]:checked')?.value || 'local';
        const apiKey = document.getElementById('api_key_input').value.trim();
        const model = document.getElementById('model_select').value;
        const btn = document.getElementById('test-connection-btn');
        const resultBox = document.getElementById('test-result-box');

        if (provider !== 'local' && !apiKey) {
            resultBox.className = 'mt-2.5 p-3 rounded-xl text-xs flex items-center gap-2';
            resultBox.style.background = 'rgba(244,63,94,0.12)';
            resultBox.style.color = '#e11d48';
            resultBox.style.border = '1px solid rgba(244,63,94,0.3)';
            resultBox.innerHTML = '<i class="fa-solid fa-triangle-exclamation"></i> Silakan masukkan API Key terlebih dahulu.';
            resultBox.classList.remove('hidden');
            return;
        }

        btn.disabled = true;
        btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Menghubungi Server AI...';
        resultBox.classList.add('hidden');

        try {
            const response = await fetch("{{ route('admin.ai.settings.test') }}", {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({ provider, api_key: apiKey, model })
            });

            const data = await response.json();

            resultBox.className = 'mt-2.5 p-3 rounded-xl text-xs flex items-start sm:items-center gap-2';
            if (data.ok) {
                resultBox.style.background = 'rgba(16,185,129,0.12)';
                resultBox.style.color = '#059669';
                resultBox.style.border = '1px solid rgba(16,185,129,0.3)';
                resultBox.innerHTML = `<i class="fa-solid fa-circle-check text-sm shrink-0"></i> <span>${data.message}</span>`;
            } else {
                resultBox.style.background = 'rgba(244,63,94,0.12)';
                resultBox.style.color = '#e11d48';
                resultBox.style.border = '1px solid rgba(244,63,94,0.3)';
                resultBox.innerHTML = `<i class="fa-solid fa-circle-xmark text-sm shrink-0"></i> <span>${data.message || 'Gagal terhubung ke AI.'}</span>`;
            }
            resultBox.classList.remove('hidden');
        } catch (err) {
            resultBox.className = 'mt-2.5 p-3 rounded-xl text-xs flex items-center gap-2';
            resultBox.style.background = 'rgba(244,63,94,0.12)';
            resultBox.style.color = '#e11d48';
            resultBox.style.border = '1px solid rgba(244,63,94,0.3)';
            resultBox.innerHTML = '<i class="fa-solid fa-triangle-exclamation"></i> Terjadi kesalahan jaringan saat mencoba tes koneksi.';
            resultBox.classList.remove('hidden');
        } finally {
            btn.disabled = false;
            btn.innerHTML = '<i class="fa-solid fa-satellite-dish"></i> Tes Koneksi AI';
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        const checked = document.querySelector('input[name="provider"]:checked');
        if (checked) {
            handleProviderChange(checked.value);
        }
    });
</script>
@endsection
