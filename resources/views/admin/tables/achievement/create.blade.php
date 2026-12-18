@extends('layouts.admin-app')

@section('title', 'Tambah Prestasi')

@section('content')
    <div class="fade-up mx-auto space-y-6 max-w-4xl">
        <x-admin-components::page-header
            icon="fa-solid fa-trophy"
            kicker="Akademik"
            title="Tambah Prestasi"
            subtitle="Tambahkan pencapaian siswa atau sekolah secara manual atau ambil langsung dari Instagram." />

        {{-- Panel Ambil Otomatis dari Instagram --}}
        <div class="form-section space-y-4" id="ig-importer-card"
             style="border:1px solid rgba(225,48,108,0.28);background:linear-gradient(135deg,rgba(225,48,108,0.04),rgba(118,196,66,0.03))">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-3">
                    <span class="flex h-10 w-10 items-center justify-center rounded-xl text-white shadow-sm"
                          style="background:linear-gradient(135deg,#833AB4,#E1306C,#F77737)">
                        <i class="fa-brands fa-instagram text-lg"></i>
                    </span>
                    <div>
                        <h4 class="font-bold text-sm sm:text-base" style="color:var(--text);margin:0">
                            Ambil Otomatis dari Instagram
                        </h4>
                        <p class="text-xs" style="color:var(--text-2);margin:2px 0 0">
                            Tempel link postingan IG atau pilih dari Feed Instagram untuk mengisi gambar, nama prestasi, kategori, tingkat, pemenang & deskripsi otomatis.
                        </p>
                    </div>
                </div>
                @if(!empty($igSyncConfigured))
                    <button type="button" id="btn-sync-ig-feed" class="app-btn app-btn-sm">
                        <i class="fa-solid fa-rotate"></i> Sinkronkan Feed IG
                    </button>
                @endif
            </div>

            <div class="flex flex-col sm:flex-row gap-2.5">
                <div class="flex-1">
                    <input type="url" id="ig-post-url" class="app-input w-full"
                           placeholder="https://www.instagram.com/p/XXXXXXXXX/ atau /reel/..." />
                </div>
                <button type="button" id="btn-fetch-ig-url" class="app-btn app-btn-primary shrink-0">
                    <i class="fa-solid fa-wand-magic-sparkles"></i> Ambil &amp; Ekstrak
                </button>
            </div>

            <div id="ig-fetch-status" class="hidden rounded-xl px-3.5 py-2.5 text-xs font-medium"></div>

            @if(isset($instaPosts) && $instaPosts->isNotEmpty())
                <div class="pt-1">
                    <div class="text-xs font-semibold mb-2 flex items-center justify-between" style="color:var(--text-2)">
                        <span><i class="fa-regular fa-images mr-1" style="color:#E1306C"></i> Atau klik salah satu postingan Feed Instagram tersimpan:</span>
                    </div>
                    <div id="ig-feed-grid" class="grid grid-cols-3 sm:grid-cols-6 gap-2.5">
                        @foreach($instaPosts as $post)
                            @php
                                $igThumb = \Illuminate\Support\Str::startsWith((string) $post->path, 'assets/')
                                    ? asset($post->path)
                                    : asset('storage/' . $post->path);
                            @endphp
                            <button type="button"
                                    class="ig-feed-pick group relative overflow-hidden rounded-xl border text-left transition hover:scale-[1.02] focus:outline-none"
                                    style="border-color:var(--border);background:var(--surface)"
                                    data-insta-id="{{ $post->id }}"
                                    title="{{ $post->caption ?: 'Postingan Instagram' }}">
                                <div class="aspect-square w-full overflow-hidden bg-slate-100">
                                    <img src="{{ $igThumb }}"
                                         alt="IG Post"
                                         class="h-full w-full object-cover"
                                         onerror="this.src='https://placehold.co/200x200/1e293b/94a3b8?text=IG'"
                                         loading="lazy" />
                                </div>
                                <div class="p-1.5">
                                    <span class="block text-[10px] leading-tight line-clamp-2" style="color:var(--text-2)">
                                        {{ \Illuminate\Support\Str::limit($post->caption ?: 'Tanpa caption', 42) }}
                                    </span>
                                </div>
                            </button>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>

        <form id="achievement-create-form" action="{{ route('admin.achievements.store') }}" method="POST" enctype="multipart/form-data">
            @csrf
            @include('admin.tables.achievement._form', ['achievement' => null])
        </form>
    </div>

    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const fetchUrl = @json(route('admin.achievements.instagram.fetch'));
                const syncUrl = @json(route('admin.achievements.instagram.sync'));
                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

                const urlInput = document.getElementById('ig-post-url');
                const btnFetch = document.getElementById('btn-fetch-ig-url');
                const btnSync = document.getElementById('btn-sync-ig-feed');
                const statusEl = document.getElementById('ig-fetch-status');

                function showStatus(message, isError = false) {
                    statusEl.textContent = message;
                    statusEl.classList.remove('hidden');
                    statusEl.style.background = isError ? 'rgba(239,68,68,0.12)' : 'rgba(118,196,66,0.14)';
                    statusEl.style.color = isError ? '#dc2626' : '#15803d';
                    statusEl.style.border = isError ? '1px solid rgba(239,68,68,0.3)' : '1px solid rgba(118,196,66,0.35)';
                }

                function setField(name, value) {
                    const el = document.querySelector(`#achievement-create-form [name="${name}"]`);
                    if (!el || value === undefined || value === null) return;
                    el.value = value;
                    el.dispatchEvent(new Event('input', { bubbles: true }));
                    el.dispatchEvent(new Event('change', { bubbles: true }));
                }

                function setDescription(text) {
                    const hidden = document.querySelector('#achievement-create-form input[name="description"]');
                    const trix = document.querySelector('#achievement-create-form trix-editor');
                    const html = (text || '').replace(/\n/g, '<br>');
                    if (hidden) hidden.value = html;
                    if (trix && trix.editor) {
                        trix.editor.loadHTML(html);
                    }
                }

                function setImagePreview(imagePath, imageUrl) {
                    const hiddenPath = document.getElementById('instagram-image-path');
                    if (hiddenPath) hiddenPath.value = imagePath || '';

                    const previewWrap = document.getElementById('preview-image');
                    const previewImg = previewWrap?.querySelector('img[data-role="img"]');
                    if (previewImg && imageUrl) {
                        previewImg.src = imageUrl;
                        previewWrap.classList.add('visible');
                    }

                    const fileLabel = document.querySelector('[data-file-label="dz-image-input"]');
                    if (fileLabel) {
                        fileLabel.textContent = 'foto diambil dari Instagram';
                    }
                }

                async function extractFromPayload(payload, triggerBtn = null) {
                    const originalHtml = triggerBtn ? triggerBtn.innerHTML : null;
                    if (triggerBtn) {
                        triggerBtn.disabled = true;
                        triggerBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Memproses...';
                    }
                    showStatus('Sedang mengambil gambar & menganalisis caption Instagram...', false);

                    try {
                        const res = await fetch(fetchUrl, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': csrfToken,
                            },
                            body: JSON.stringify(payload),
                        });

                        const json = await res.json();
                        if (!res.ok || !json.ok) {
                            throw new Error(json.message || 'Gagal mengambil data dari Instagram.');
                        }

                        const d = json.data;
                        setField('title', d.title);
                        setField('category', d.category);
                        setField('level', d.level);
                        setField('winner', d.winner);
                        setField('date', d.date);
                        setDescription(d.description);
                        setImagePreview(d.image_path, d.image_url);

                        const mode = d.extracted_by || '';
                        let statusMsg = 'Berhasil diambil dari Instagram! Silakan periksa kembali detail di bawah lalu klik Simpan Prestasi.';
                        if (mode.startsWith('ai_vision_')) {
                            statusMsg = 'Berhasil diambil dari Instagram (AI Vision: Gambar Poster + Caption)! Silakan periksa kembali detail di bawah lalu klik Simpan Prestasi.';
                        } else if (mode.startsWith('ai_')) {
                            statusMsg = 'Berhasil diambil dari Instagram (AI Ekstraktor)! Silakan periksa kembali detail di bawah lalu klik Simpan Prestasi.';
                        } else {
                            statusMsg = 'Berhasil diambil dari Instagram (Smart Parser Caption). Tips: Pasang API Key Gemini/Groq gratis di menu Pengaturan AI Gratis agar AI dapat membaca teks juara langsung dari gambar poster.';
                        }
                        showStatus(statusMsg, false);
                    } catch (err) {
                        showStatus(err.message || 'Terjadi kesalahan saat mengambil postingan Instagram.', true);
                    } finally {
                        if (triggerBtn && originalHtml !== null) {
                            triggerBtn.disabled = false;
                            triggerBtn.innerHTML = originalHtml;
                        }
                    }
                }

                btnFetch?.addEventListener('click', () => {
                    const url = (urlInput?.value || '').trim();
                    if (!url) {
                        showStatus('Tempelkan link postingan Instagram terlebih dahulu.', true);
                        urlInput?.focus();
                        return;
                    }
                    extractFromPayload({ post_url: url }, btnFetch);
                });

                document.querySelectorAll('.ig-feed-pick').forEach((btn) => {
                    btn.addEventListener('click', () => {
                        const id = btn.getAttribute('data-insta-id');
                        if (id) {
                            extractFromPayload({ insta_post_id: Number(id) });
                        }
                    });
                });

                btnSync?.addEventListener('click', async () => {
                    const orig = btnSync.innerHTML;
                    btnSync.disabled = true;
                    btnSync.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Sinkron...';
                    try {
                        const res = await fetch(syncUrl, {
                            method: 'POST',
                            headers: {
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': csrfToken,
                            },
                        });
                        const json = await res.json();
                        if (!res.ok || !json.ok) {
                            throw new Error(json.message || 'Gagal sinkronisasi feed IG.');
                        }
                        showStatus(`Berhasil menyinkronkan ${json.synced} postingan Instagram. Memuat ulang...`, false);
                        window.location.reload();
                    } catch (err) {
                        showStatus(err.message, true);
                    } finally {
                        btnSync.disabled = false;
                        btnSync.innerHTML = orig;
                    }
                });

                if (new URLSearchParams(window.location.search).get('instagram') === '1') {
                    urlInput?.focus();
                }
            });
        </script>
    @endpush
@endsection
