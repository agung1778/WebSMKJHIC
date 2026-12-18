{{-- ============================================================== --}}
{{-- FLOATING TOOLS (aksi langsung terlihat)                        --}}
{{-- Warna solid 2D tanpa gradient, glow, atau efek timbul         --}}
{{-- ============================================================== --}}
<style>
    .fl-float-wrap {
        position: fixed;
        bottom: calc(145px + env(safe-area-inset-bottom, 0px));
        right: 14px;
        z-index: 45;
        display: flex;
        flex-direction: column;
        align-items: flex-end;
        gap: 10px;
    }

    .fl-float-wrap--modal-open { z-index: 1000; }

    @media (min-width: 640px) {
        .fl-float-wrap { bottom: 22px; right: 20px; gap: 12px; }
    }

    @media (min-width: 1024px) {
        .fl-float-wrap { bottom: 26px; right: 24px; gap: 14px; }
    }

    .fl-sub-item {
        position: relative;
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 0;
        border: 0;
        background: none;
        font: inherit;
        text-decoration: none;
        cursor: pointer;
        -webkit-tap-highlight-color: transparent;
    }

    .fl-sub-item:focus-visible {
        outline: 3px solid #76c442;
        outline-offset: 3px;
        border-radius: 8px;
    }

    .fl-sub-label {
        position: absolute;
        right: calc(100% + 10px);
        opacity: 0;
        visibility: hidden;
        transform: translateX(4px);
        transition: opacity 0.15s ease, transform 0.15s ease, visibility 0.15s ease;
        background: rgba(28, 28, 30, 0.92);
        color: #ffffff;
        font-size: 11px;
        font-weight: 600;
        padding: 4px 10px;
        border-radius: 8px;
        box-shadow: none;
        border: 1px solid rgba(255, 255, 255, 0.12);
        white-space: nowrap;
        pointer-events: none;
    }

    @media (hover: hover) {
        .fl-sub-item:hover .fl-sub-label {
            opacity: 1;
            visibility: visible;
            transform: translateX(0);
        }
    }

    .fl-sub-item:focus-visible .fl-sub-label {
        opacity: 1;
        visibility: visible;
        transform: translateX(0);
    }

    @media (prefers-reduced-motion: reduce) {
        .fl-sub-label { transition: none; }
    }

    @media (min-width: 640px) {
        .fl-sub-label { font-size: 12px; padding: 5px 12px; }
    }

    .fl-sub-btn {
        width: 44px;
        height: 44px;
        border-radius: 9999px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #ffffff;
        border: 1.5px solid rgba(255, 255, 255, 0.9);
        box-shadow: none;
        filter: none;
        transition: transform 0.2s ease, background-color 0.2s ease;
        flex-shrink: 0;
    }

    .fl-sub-btn:hover {
        transform: scale(1.08);
    }

    @media (min-width: 640px) {
        .fl-sub-btn { width: 48px; height: 48px; }
    }

    .fl-float-btn--ai,
    .fl-btn--ai {
        background: #f2f8ee;
    }

    .fl-btn--ai img {
        display: block;
        width: 100%;
        height: 100%;
        border-radius: 50%;
        object-fit: contain;
    }

    @media (max-width: 639px) {
        /* Semua aksi tersedia di bottom bar ponsel dan menu Help Center. */
        .fl-float-wrap { display: none; }
    }

    .fl-float-btn--whatsapp,
    .fl-btn--wa {
        background: #25D366;
    }

    .fl-btn--traffic {
        background: #282829;
    }
</style>

<div x-data="{ waModal: false }" :class="{ 'fl-float-wrap--modal-open': waModal }"
    @keydown.escape.window="waModal = false"
    class="fl-float-wrap">

    {{-- Modal Pilihan Kontak WhatsApp Terarah --}}
    <div x-show="waModal" x-cloak
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
        x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
        x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
        id="floating-whatsapp-dialog" role="dialog" aria-modal="true" aria-labelledby="floating-whatsapp-title"
        class="fixed inset-0 z-50 flex items-end sm:items-center justify-center p-4 bg-black/60 backdrop-blur-xs"
        @click.self="waModal = false">
        
        <div class="w-full max-w-md bg-white rounded-3xl p-5 sm:p-6 shadow-2xl border border-gray-100 text-left relative overflow-hidden"
            @click.stop>
            <div class="absolute top-0 left-0 right-0 h-2 bg-[#25D366]"></div>

            <div class="flex items-center justify-between mb-4">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-2xl bg-emerald-50 text-[#25D366] flex items-center justify-center text-xl shadow-xs">
                        <i class="fab fa-whatsapp"></i>
                    </div>
                    <div>
                        <h3 id="floating-whatsapp-title" class="text-base font-bold text-gray-900 leading-tight">Hubungi Kami via WhatsApp</h3>
                        <p class="text-xs text-gray-500">Pilih sekolah untuk pendaftaran atau hubungi tata usaha untuk layanan umum.</p>
                    </div>
                </div>
                <button type="button" @click="waModal = false" aria-label="Tutup pilihan kontak" class="text-gray-400 hover:text-gray-600 p-1.5 rounded-lg">
                    <i class="fa-solid fa-times text-base"></i>
                </button>
            </div>

            <div class="space-y-2.5">
                {{-- Satu layanan pendaftaran, dengan nomor tujuan tetap sesuai sekolah. --}}
                <div class="p-3.5 rounded-2xl bg-gray-50 border border-gray-200/80">
                    <div class="flex items-start gap-3 min-w-0">
                        <div class="w-9 h-9 rounded-xl bg-white border border-gray-200 text-[#3f8600] flex items-center justify-center flex-shrink-0">
                            <i class="fa-solid fa-school text-sm" aria-hidden="true"></i>
                        </div>
                        <div class="min-w-0">
                            <p class="text-xs font-bold text-gray-900">Pendaftaran SMK Amaliah 1 &amp; 2</p>
                            <p class="text-[11px] text-gray-600 mt-1 leading-relaxed">Tanya syarat, jurusan, jadwal, dan biaya pendaftaran. Pilih sekolah tujuan di bawah ini.</p>
                        </div>
                    </div>
                    <div class="flex flex-wrap gap-2 mt-3 sm:pl-12">
                        <a href="https://wa.me/628561922827?text={{ urlencode('Halo Panitia SPMB SMK Amaliah 1, saya ingin bertanya tentang pendaftaran siswa baru.') }}"
                            target="_blank" rel="noopener noreferrer" @click="waModal = false"
                            aria-label="Chat SPMB SMK Amaliah 1"
                            class="inline-flex flex-1 min-w-[110px] items-center justify-center gap-1.5 rounded-xl border border-emerald-200 bg-white px-3 py-2.5 text-xs font-semibold text-emerald-800 hover:bg-emerald-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-emerald-600">
                            <i class="fab fa-whatsapp" aria-hidden="true"></i> Amaliah 1
                        </a>
                        <a href="https://wa.me/6285649011449?text={{ urlencode('Halo Panitia SPMB SMK Amaliah 2, saya ingin bertanya tentang pendaftaran siswa baru.') }}"
                            target="_blank" rel="noopener noreferrer" @click="waModal = false"
                            aria-label="Chat SPMB SMK Amaliah 2"
                            class="inline-flex flex-1 min-w-[110px] items-center justify-center gap-1.5 rounded-xl border border-emerald-200 bg-white px-3 py-2.5 text-xs font-semibold text-emerald-800 hover:bg-emerald-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-emerald-600">
                            <i class="fab fa-whatsapp" aria-hidden="true"></i> Amaliah 2
                        </a>
                    </div>
                </div>

                {{-- Layanan Administrasi & Tata Usaha --}}
                <a href="https://wa.me/6285649011449?text={{ urlencode('Halo Bagian Tata Usaha SMK Amaliah, saya ingin berkonsultasi mengenai informasi umum sekolah...') }}"
                    target="_blank" rel="noopener noreferrer"
                    @click="waModal = false"
                    class="group flex items-center justify-between p-3.5 rounded-2xl bg-gray-50 hover:bg-emerald-50/60 border border-gray-200/80 hover:border-emerald-300 transition-all duration-200">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="w-9 h-9 rounded-xl bg-white border border-gray-200 text-gray-700 flex items-center justify-center flex-shrink-0 group-hover:scale-105 transition">
                            <i class="fa-solid fa-users-gear text-sm"></i>
                        </div>
                        <div class="min-w-0">
                            <p class="text-xs font-bold text-gray-900 group-hover:text-emerald-800 transition">Tata Usaha & Informasi Umum</p>
                            <p class="text-[11px] text-gray-500">Untuk administrasi, legalisir, dan pertanyaan umum sekolah.</p>
                        </div>
                    </div>
                    <span class="text-xs font-semibold text-emerald-600 group-hover:translate-x-0.5 transition flex items-center gap-1">
                        Chat <i class="fa-solid fa-arrow-right text-[10px]"></i>
                    </span>
                </a>
            </div>

            <div class="mt-4 pt-3.5 border-t border-gray-100 flex items-center justify-between text-[11px] text-gray-400">
                <span>Jam Pelayanan: Senin - Jumat (07.30 - 15.30 WIB)</span>
                <button type="button" @click="waModal = false" class="text-gray-500 hover:text-gray-700 font-medium">Tutup</button>
            </div>
        </div>
    </div>

    {{-- Aksi bantuan selalu terlihat, tanpa tombol pembuka tambahan. --}}
    <div class="flex flex-col items-end gap-2.5 sm:gap-3">

        {{-- 1. Tombol Chatbot AI --}}
        <button type="button" class="fl-sub-item fl-sub-item--ai"
            onclick="window.dispatchEvent(new CustomEvent('open-ai-chat'))"
            aria-label="Tanya Asisten AI">
            <span class="fl-sub-label">Tanya AI</span>
            <span class="fl-sub-btn fl-btn--ai fl-float-btn--ai" aria-hidden="true">
                <img src="{{ asset('assets/image/chatbot-mascot.svg') }}" alt="" width="48" height="48">
            </span>
        </button>

        {{-- 2. Tombol WhatsApp Terarah --}}
        <a href="https://wa.me/{{ $whatsappNumber ?? '6285649011449' }}?text={{ urlencode($whatsappMessage ?? 'Halo sekolah') }}"
            @click.prevent="waModal = true"
            aria-haspopup="dialog" aria-controls="floating-whatsapp-dialog" :aria-expanded="waModal.toString()"
            class="fl-sub-item"
            aria-label="Hubungi via WhatsApp">
            <span class="fl-sub-label">WhatsApp</span>
            <span class="fl-sub-btn fl-btn--wa fl-float-btn--whatsapp" aria-hidden="true">
                <i class="fab fa-whatsapp text-base sm:text-lg"></i>
            </span>
        </a>

        {{-- 3. Tombol Traffic Website --}}
        <a href="{{ route('public.traffic.index') }}" target="_blank" rel="noopener noreferrer"
            class="fl-sub-item"
            aria-label="Statistik Kunjungan">
            <span class="fl-sub-label">Traffic Web</span>
            <span class="fl-sub-btn fl-btn--traffic" aria-hidden="true">
                <i class="fa-solid fa-chart-line text-sm sm:text-base"></i>
            </span>
        </a>

    </div>

</div>
