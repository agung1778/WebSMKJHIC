@extends('layouts.public-app')

@section('title', 'Pusat Unduhan — SMK Amaliah 1 & 2')
@section('description', 'Unduh logo sekolah, logo perusahaan mitra industri, contoh laporan PKL, dan berkas umum resmi SMK Amaliah 1 & 2 Ciawi-Bogor.')

@php
    $totalDownloads = count($downloads);
    $countSchool = collect($downloads)->where('category_label', 'Logo Sekolah')->count();
    $countPartner = collect($downloads)->where('category_label', 'Logo Perusahaan')->count();
    $countPkl = collect($downloads)->where('category_label', 'Laporan PKL')->count();
    $countFile = collect($downloads)->where('category_label', 'Berkas Umum')->count();
    $activeCategory = $category === null ? 'Semua Berkas' : ($categories[$category] ?? 'Semua Berkas');
    $stats = [
        ['icon' => 'fa-folder-open', 'value' => $totalDownloads, 'label' => 'Berkas Ditampilkan'],
        ['icon' => 'fa-school', 'value' => $countSchool, 'label' => 'Logo Sekolah'],
        ['icon' => 'fa-handshake', 'value' => $countPartner, 'label' => 'Logo Perusahaan'],
        ['icon' => 'fa-file-lines', 'value' => $countPkl, 'label' => 'Laporan PKL'],
        ['icon' => 'fa-folder', 'value' => $countFile, 'label' => 'Berkas Umum'],
    ];
@endphp

@section('content')
    <style>
        .download-page { color: #282829; overflow-wrap: anywhere; }
        .download-page *, .download-page *::before, .download-page *::after { box-sizing: border-box; }
        .download-hero { position: relative; overflow: hidden; background: #282829; color: #fff; }
        .download-hero::before { content: ''; position: absolute; inset: 0; background: radial-gradient(circle at 82% 20%, rgb(118 196 66 / 28%), transparent 34%), linear-gradient(110deg, #202322, #282829 75%); }
        .download-hero-inner { position: relative; min-height: 320px; display: flex; flex-direction: column; align-items: flex-start; justify-content: center; padding-block: 56px; }
        .download-eyebrow { display: inline-flex; align-items: center; gap: 9px; padding: 7px 14px; border: 1px solid rgb(255 255 255 / 20%); border-radius: 999px; background: rgb(0 0 0 / 25%); color: #e3eddf; font-size: 11px; font-weight: 700; letter-spacing: .1em; text-transform: uppercase; }
        .download-eyebrow::before { content: ''; width: 8px; height: 8px; border-radius: 50%; background: #d2eab8; }
        .download-hero h1 { max-width: 780px; margin: 18px 0 12px; font-size: clamp(28px, 5vw, 48px); line-height: 1.2; font-weight: 800; letter-spacing: -.035em; }
        .download-hero h1 span { color: #d2eab8; }
        .download-hero p { max-width: 660px; margin: 0; color: #e0e7df; font-size: clamp(13px, 1.6vw, 16px); line-height: 1.8; }
        .download-hero-link { display: inline-flex; align-items: center; justify-content: center; gap: 10px; min-height: 44px; margin-top: 26px; padding: 10px 20px; border-radius: 999px; background: #76c442; color: #25351b; font-size: 13px; font-weight: 700; text-decoration: none; transition: background .2s ease; }
        .download-hero-link:hover { background: #426f2d; color: #fff; }
        .download-breadcrumb { position: relative; background: #2d2d2d; }
        .download-breadcrumb ol { display: flex; align-items: center; gap: 10px; min-height: 48px; margin: 0; padding: 10px 0; list-style: none; color: #d2eab8; font-size: 12px; }
        .download-breadcrumb a { color: #d1d5db; text-decoration: none; }
        .download-breadcrumb a:hover { color: #fff; }
        .download-breadcrumb i { color: #aeb5ae; font-size: 10px; }
        .download-stats { display: grid; grid-template-columns: repeat(5, minmax(0, 1fr)); gap: 16px; padding-block: 34px; }
        .download-stat { display: flex; align-items: center; gap: 15px; min-width: 0; padding: 18px; border: 1px solid #e5e9e3; border-radius: 16px; background: #f8faf7; }
        .download-stat-icon { display: grid; flex: 0 0 46px; height: 46px; place-items: center; border-radius: 50%; background: #eef7e7; color: #426f2d; font-size: 18px; }
        .download-stat strong { display: block; font-size: clamp(20px, 2.6vw, 29px); line-height: 1.1; font-weight: 800; }
        .download-stat span:last-child { display: block; margin-top: 5px; color: #576456; font-size: 12px; line-height: 1.4; }
        .download-catalog { padding-block: 54px 80px; background: #f7f9f6; border-top: 1px solid #edf0eb; }
        .download-section-label { display: inline-flex; align-items: center; gap: 10px; color: #426f2d; font-size: 12px; font-weight: 700; letter-spacing: .12em; text-transform: uppercase; }
        .download-section-label::before { content: ''; width: 24px; height: 2px; border-radius: 2px; background: currentColor; }
        .download-catalog h2 { margin: 10px 0 6px; font-size: clamp(24px, 3.3vw, 36px); line-height: 1.3; font-weight: 800; letter-spacing: -.025em; }
        .download-intro { max-width: 680px; margin: 0; color: #596359; font-size: 14px; line-height: 1.8; }
        .download-filters { margin-top: 30px; padding: 20px; border: 1px solid #e5e9e3; border-radius: 18px; background: #fff; }
        .download-filters-title { margin: 0 0 14px; font-size: 13px; font-weight: 700; }
        .download-categories { display: flex; flex-wrap: wrap; gap: 9px; }
        .download-categories a { display: inline-flex; align-items: center; min-height: 44px; max-width: 100%; padding: 9px 16px; border: 1px solid #dce5d9; border-radius: 999px; background: #fff; color: #40503c; font-size: 12px; font-weight: 700; text-decoration: none; transition: background .2s ease, border-color .2s ease; }
        .download-categories a:hover { border-color: #76c442; background: #f8fbf4; }
        .download-categories a[aria-current="page"] { border-color: #76c442; background: #76c442; color: #25351b; }
        .download-major-filter { display: flex; flex-wrap: wrap; align-items: end; gap: 12px; margin-top: 18px; padding-top: 18px; border-top: 1px solid #edf0eb; }
        .download-major-field { flex: 1 1 250px; min-width: 0; }
        .download-major-field label { display: block; margin-bottom: 7px; color: #303a2e; font-size: 12px; font-weight: 700; }
        .download-major-field select { display: block; width: 100%; min-height: 44px; padding: 9px 14px; border: 1px solid #d3dfd0; border-radius: 10px; background: #fff; color: #282829; font: inherit; font-size: 13px; }
        .download-action { display: inline-flex; align-items: center; justify-content: center; gap: 8px; min-height: 44px; padding: 10px 16px; border: 1px solid #76c442; border-radius: 10px; background: #76c442; color: #25351b; font: inherit; font-size: 12px; font-weight: 700; text-decoration: none; cursor: pointer; transition: background .2s ease; }
        .download-action:hover { background: #426f2d; color: #fff; }
        .download-action--outline { background: #fff; color: #426f2d; }
        .download-action--outline:hover { background: #f8fbf4; color: #426f2d; }
        .download-results { display: flex; align-items: center; justify-content: space-between; gap: 8px; flex-wrap: wrap; margin: 30px 0 17px; color: #566156; font-size: 13px; }
        .download-results strong { color: #282829; }
        .download-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 20px; }
        .download-card { display: flex; flex-direction: column; min-width: 0; padding: 16px; border: 1px solid #e4e9e1; border-radius: 18px; background: #fff; transition: border-color .2s ease, box-shadow .2s ease; }
        .download-card:hover { border-color: #a7c39a; box-shadow: 0 12px 28px rgb(25 42 23 / 7%); }
        .download-preview { display: grid; place-items: center; min-width: 0; aspect-ratio: 16 / 9; padding: 20px; border-radius: 12px; background: #f8fbf4; }
        .download-preview--dark { background: #282829; }
        .download-preview img { display: block; width: auto; height: auto; max-width: 100%; max-height: 160px; object-fit: contain; }
        .download-file-preview { display: flex; flex-direction: column; align-items: center; gap: 8px; color: #426f2d; font-size: 12px; font-weight: 700; text-align: center; }
        .download-file-preview i { font-size: 44px; }
        .download-preview--dark .download-file-preview { color: #d2eab8; }
        .download-category { display: inline-flex; align-self: flex-start; margin-top: 16px; padding: 5px 11px; border-radius: 999px; background: #eef7e7; color: #426f2d; font-size: 11px; font-weight: 700; }
        .download-major-label { margin: 10px 0 0; color: #596359; font-size: 12px; line-height: 1.5; }
        .download-card h3 { margin: 12px 0 7px; color: #282829; font-size: 17px; font-weight: 800; line-height: 1.45; }
        .download-description { flex: 1; margin: 0 0 14px; color: #596359; font-size: 12px; line-height: 1.75; }
        .download-formats { border-top: 1px solid #edf0eb; }
        .download-format { display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 10px; padding-top: 14px; }
        .download-format + .download-format { margin-top: 12px; border-top: 1px solid #edf0eb; }
        .download-format > div { flex: 1 1 110px; min-width: 0; }
        .download-format strong { display: block; font-size: 12px; }
        .download-format small { display: block; margin-top: 3px; color: #596359; font-size: 11px; line-height: 1.5; }
        .download-link { display: inline-flex; align-items: center; justify-content: center; gap: 8px; min-height: 44px; padding: 9px 14px; border-radius: 10px; background: #eef7e7; color: #426f2d; font-size: 12px; font-weight: 700; text-decoration: none; transition: background .2s ease; }
        .download-link:hover { background: #76c442; color: #25351b; }
        .download-empty { padding: 48px 20px; border: 1px dashed #b5c7ae; border-radius: 18px; background: #fff; text-align: center; }
        .download-empty i { display: grid; width: 54px; height: 54px; margin: 0 auto 14px; place-items: center; border-radius: 50%; background: #eef7e7; color: #426f2d; font-size: 20px; }
        .download-empty h3 { margin: 0 0 7px; font-size: 18px; font-weight: 800; }
        .download-empty p { max-width: 520px; margin: 0 auto 16px; color: #596359; font-size: 13px; line-height: 1.7; }
        .download-note { display: flex; align-items: flex-start; gap: 15px; margin-top: 32px; padding: 22px; border: 1px solid #dce5d9; border-radius: 16px; background: #f0f5ed; }
        .download-note > i { color: #426f2d; font-size: 20px; }
        .download-note h2 { margin: 0 0 6px; font-size: 15px; font-weight: 800; }
        .download-note p { margin: 0; color: #4a5848; font-size: 12px; line-height: 1.8; }
        .download-page a:focus-visible, .download-page button:focus-visible, .download-page select:focus-visible { outline: 3px solid #76c442; outline-offset: 3px; }
        @media (max-width: 1023px) { .download-stats { grid-template-columns: repeat(2, minmax(0, 1fr)); } .download-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
        @media (max-width: 639px) { .download-hero-inner { min-height: 290px; padding-block: 44px; } .download-stats { gap: 10px; padding-block: 24px; } .download-stat { align-items: flex-start; flex-direction: column; gap: 10px; padding: 14px; } .download-stat-icon { flex-basis: auto; width: 42px; height: 42px; } .download-catalog { padding-block: 40px 60px; } .download-filters { padding: 16px; } .download-grid { grid-template-columns: minmax(0, 1fr); } .download-note { padding: 18px; } }
        @media (max-width: 359px) { .download-format { align-items: stretch; } .download-link { width: 100%; } .download-major-filter .download-action { flex: 1 1 100%; } }
    </style>

    <div class="download-page">
        <section class="download-hero" aria-labelledby="download-title">
            <div class="download-hero-inner max-w-screen-xl mx-auto px-4 sm:px-6 lg:px-8">
                <span class="download-eyebrow">Layanan Sekolah</span>
                <h1 id="download-title">Pusat Unduhan <span>SMK Amaliah</span></h1>
                <p>Temukan logo sekolah, logo perusahaan mitra, contoh laporan PKL, dan berkas umum. Unduh berkas resmi dalam kualitas asli tanpa perlu masuk akun.</p>
                <a href="#daftar-unduhan" class="download-hero-link"><i class="fa-solid fa-arrow-down" aria-hidden="true"></i> Jelajahi Berkas</a>
            </div>
            <div class="download-breadcrumb">
                <nav aria-label="Breadcrumb" class="max-w-screen-xl mx-auto px-4 sm:px-6 lg:px-8">
                    <ol>
                        <li><a href="{{ route('home') }}">Home</a></li>
                        <li><i class="fa-solid fa-chevron-right" aria-hidden="true"></i></li>
                        <li aria-current="page">Pusat Unduhan</li>
                    </ol>
                </nav>
            </div>
        </section>

        <section class="bg-white" aria-label="Ringkasan berkas">
            <div class="download-stats max-w-screen-xl mx-auto px-4 sm:px-6 lg:px-8">
                @foreach($stats as $stat)
                    <div class="download-stat">
                        <span class="download-stat-icon"><i class="fa-solid {{ $stat['icon'] }}" aria-hidden="true"></i></span>
                        <div class="min-w-0"><strong>{{ $stat['value'] }}</strong><span>{{ $stat['label'] }}</span></div>
                    </div>
                @endforeach
            </div>
        </section>

        <section id="daftar-unduhan" class="download-catalog" aria-labelledby="download-list-title">
            <div class="max-w-screen-xl mx-auto px-4 sm:px-6 lg:px-8">
                <span class="download-section-label">Koleksi Berkas</span>
                <h2 id="download-list-title">Temukan Berkas yang Dibutuhkan</h2>
                <p class="download-intro">Pilih kategori untuk melihat koleksi, lalu gunakan filter jurusan jika mencari contoh laporan PKL.</p>

                <div class="download-filters">
                    <p class="download-filters-title">Jelajahi kategori</p>
                    <nav class="download-categories" aria-label="Kategori unduhan">
                        <a href="{{ route('public.downloads.index') }}" @if($category === null) aria-current="page" @endif>Semua Berkas</a>
                        @foreach($categories as $key => $label)
                            <a href="{{ route('public.downloads.index', ['kategori' => $key]) }}" @if($category === $key) aria-current="page" @endif>{{ $label }}</a>
                        @endforeach
                    </nav>

                    @if($category === 'pkl')
                        <form action="{{ route('public.downloads.index') }}" method="GET" class="download-major-filter">
                            <input type="hidden" name="kategori" value="pkl">
                            <div class="download-major-field">
                                <label for="public-download-major">Jurusan Laporan PKL</label>
                                <select id="public-download-major" name="jurusan">
                                    <option value="">Semua Jurusan</option>
                                    <option value="umum" @selected($majorFilter === 'umum')>Umum / Lintas Jurusan</option>
                                    @foreach($majors as $major)
                                        <option value="{{ $major->id }}" @selected($majorFilter === (string) $major->id)>{{ $major->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <button type="submit" class="download-action"><i class="fa-solid fa-filter" aria-hidden="true"></i> Terapkan Filter</button>
                            @if($majorFilter !== null)<a href="{{ route('public.downloads.index', ['kategori' => 'pkl']) }}" class="download-action download-action--outline">Reset</a>@endif
                        </form>
                    @endif
                </div>

                <div class="download-results"><span><strong>{{ $totalDownloads }}</strong> berkas ditemukan</span><span>{{ $activeCategory }}</span></div>

                @if($downloads !== [])
                    <div class="download-grid">
                        @foreach($downloads as $logo)
                            <article class="download-card">
                                <div class="download-preview {{ $logo['dark_preview'] ? 'download-preview--dark' : '' }}">
                                    @if($logo['preview'])
                                        <img src="{{ $logo['preview'] }}" alt="{{ $logo['name'] }}" loading="lazy" decoding="async">
                                    @else
                                        <div class="download-file-preview"><i class="fa-solid {{ $logo['document_icon'] }}" aria-hidden="true"></i><span>Dokumen {{ $logo['formats'][0]['label'] }}</span></div>
                                    @endif
                                </div>
                                <span class="download-category">{{ $logo['category_label'] }}</span>
                                @if($logo['major_label'])<p class="download-major-label"><i class="fa-solid fa-graduation-cap" aria-hidden="true"></i> {{ $logo['major_label'] }}</p>@endif
                                <h3>{{ $logo['name'] }}</h3>
                                <p class="download-description">{{ $logo['description'] }}</p>
                                <div class="download-formats">
                                    @foreach($logo['formats'] as $format)
                                        <div class="download-format">
                                            <div><strong>{{ $format['label'] }}</strong><small>{{ $format['size'] }} @if($format['dimensions']) · {{ $format['dimensions'] }} @endif</small></div>
                                            <a href="{{ $format['url'] }}" class="download-link" aria-label="Unduh {{ $logo['name'] }} format {{ $format['label'] }}"><i class="fa-solid fa-download" aria-hidden="true"></i> Unduh {{ $format['label'] }}</a>
                                        </div>
                                    @endforeach
                                </div>
                            </article>
                        @endforeach
                    </div>
                @else
                    <div class="download-empty" role="status">
                        <i class="fa-solid fa-folder-open" aria-hidden="true"></i>
                        <h3>Berkas belum tersedia</h3>
                        <p>{{ $majorFilter !== null ? 'Belum ada laporan PKL yang dipublikasikan untuk jurusan yang dipilih.' : ($category ? 'Belum ada berkas yang dipublikasikan untuk kategori ini.' : 'Pengelola belum menyediakan berkas untuk diunduh.') }} Silakan pilih filter lain atau kunjungi kembali nanti.</p>
                        @if($category !== null)<a href="{{ route('public.downloads.index') }}" class="download-action">Lihat Semua Berkas</a>@endif
                    </div>
                @endif

                <aside class="download-note" aria-labelledby="download-note-title">
                    <i class="fa-solid fa-circle-info" aria-hidden="true"></i>
                    <div>
                        <h2 id="download-note-title">Panduan Penggunaan</h2>
                        <p>Setiap unduhan menggunakan file asli dari pengelola sekolah. Logo sekolah dan perusahaan tersedia sesuai versi yang diunggah. Contoh laporan PKL hanya menjadi panduan; sesuaikan isi dan formatnya dengan arahan sekolah atau pembimbing. Berkas umum seperti PDF, DOCX, XLS, PPT, ZIP, dan TXT diunduh sebagai lampiran.</p>
                    </div>
                </aside>
            </div>
        </section>
    </div>
@endsection
