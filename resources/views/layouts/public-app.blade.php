<!DOCTYPE html>
<html lang="id">


<head>
    <meta charset="utf-8" />
    <meta content="width=device-width, initial-scale=1" name="viewport" />
    <meta name="theme-color" content="#76c442">
    <meta name="description"
        content="@yield('description', 'Situs web resmi SMK Amaliah 1 & 2 Ciawi-Bogor. Temukan informasi tentang jurusan kejuruan, pendaftaran siswa baru (SPMB), fasilitas, guru & staf, serta prestasi sekolah.')">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/webp" href="{{ asset('assets/logo/am.webp') }}">

    {{-- Open Graph / WhatsApp / Facebook Sharing Preview --}}
    <meta property="og:site_name" content="SMK Amaliah 1 & 2 Ciawi">
    <meta property="og:title" content="@yield('title', 'SMK Amaliah 1 & 2 Ciawi-Bogor')">
    <meta property="og:description" content="@yield('description', 'Situs web resmi SMK Amaliah 1 & 2 Ciawi-Bogor. Temukan informasi tentang jurusan kejuruan, pendaftaran siswa baru (SPMB), fasilitas, guru & staf, serta prestasi sekolah.')">
    <meta property="og:image" content="@yield('og_image', asset('assets/logo/am.webp'))">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:type" content="website">

    {{-- Twitter / X Sharing Card --}}
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="@yield('title', 'SMK Amaliah 1 & 2 Ciawi-Bogor')">
    <meta name="twitter:description" content="@yield('description', 'Situs web resmi SMK Amaliah 1 & 2 Ciawi-Bogor. Temukan informasi tentang jurusan kejuruan, pendaftaran siswa baru (SPMB), fasilitas, guru & staf, serta prestasi sekolah.')">
    <meta name="twitter:image" content="@yield('og_image', asset('assets/logo/am.webp'))">

    <title>@yield('title', 'SMK Amaliah 1 & 2')</title>

    {{-- ============================================================ --}}
    {{-- PERFORMANCE: Resource Hints & Preconnects --}}
    {{-- ============================================================ --}}
    {{-- DNS Prefetch for third-party domains --}}
    <link rel="dns-prefetch" href="https://fonts.googleapis.com">
    <link rel="dns-prefetch" href="https://fonts.gstatic.com">
    <link rel="dns-prefetch" href="https://www.youtube-nocookie.com">
    <link rel="dns-prefetch" href="https://www.google.com">
    <link rel="dns-prefetch" href="https://maps.googleapis.com">
    <link rel="dns-prefetch" href="https://cdnjs.cloudflare.com">

    {{-- Preconnect for critical third-party origins --}}
    <link rel="preconnect" href="https://fonts.googleapis.com" crossorigin>
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preconnect" href="https://www.youtube-nocookie.com" crossorigin>
    <link rel="preconnect" href="https://cdnjs.cloudflare.com" crossorigin>

    {{-- ============================================================ --}}
    {{-- FONTS: Google Fonts + FontAwesome with font-display:swap --}}
    {{-- ============================================================ --}}
    <link rel="preload" as="style" href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" onload="this.onload=null;this.rel='stylesheet'">
    <link rel="preload" as="style" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" onload="this.onload=null;this.rel='stylesheet'">
    <noscript>
        <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap">
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    </noscript>

    {{-- Preload ikon font FontAwesome agar paralel dengan CSS (mengurangi flash ikon) --}}
    <link rel="preload" as="font" type="font/woff2" crossorigin href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/webfonts/fa-solid-900.woff2">
    <link rel="preload" as="font" type="font/woff2" crossorigin href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/webfonts/fa-regular-400.woff2">
    <link rel="preload" as="font" type="font/woff2" crossorigin href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/webfonts/fa-brands-400.woff2">



    <style>
        html, body {
            overflow-x: clip;
            max-width: 100vw;
        }

        /* Responsif Breadcrumb Global */
        nav[aria-label="Breadcrumb"] {
            max-width: 100%;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
            scrollbar-width: none;
        }
        nav[aria-label="Breadcrumb"]::-webkit-scrollbar {
            display: none;
        }
        nav[aria-label="Breadcrumb"] ol {
            flex-wrap: nowrap;
            white-space: nowrap;
        }

        body {
            font-family: 'Poppins', sans-serif;
            font-weight: 500;
        }

        .Poppins {
            font-family: 'Poppins', sans-serif;
        }

        .font-times {
            font-family: 'Times New Roman', serif;
        }

        .nav-link {
            @apply relative px-3 py-2 transition-colors duration-300 flex items-center text-[15px];
            color: #fff;
            text-shadow: 0 1px 2px rgb(0 0 0 / 55%);
        }

        .nav-link::after {
            content: '';
            @apply absolute left-0 -bottom-1 w-0 h-[3px] bg-white transition-all duration-300 ease-in-out;
        }

        .nav-link:hover {
            color: #f0f8e8;
        }

        .nav-link:hover::after {
            @apply w-full;
            background-color: #f0f8e8;
        }

        .nav-active {
            @apply font-semibold;
        }

        .nav-active::after {
            @apply w-full bg-white;
        }

        .dropdown-content {
            opacity: 0;
            transform: translateY(-10px);
            visibility: hidden;
            transition: opacity 0.3s ease, transform 0.3s ease, visibility 0.3s;
        }

        .group:hover .dropdown-content {
            opacity: 1;
            transform: translateY(0);
            visibility: visible;
        }

        [x-cloak] {
            display: none !important;
        }

        .top-bar-active {
            @apply text-[#426f2d] font-semibold;
            border-bottom: 2px solid #76c442;
            padding-bottom: 4px;
        }

        .fade-in-section {
            transition: opacity 0.6s ease-out, transform 0.6s ease-out;
        }

        /* Animasi fade-in hanya aktif jika JS tersedia; tanpa JS konten langsung tampil */
        html.js .fade-in-section {
            opacity: 0;
            transform: translateY(20px);
        }

        html.js .fade-in-section.is-visible {
            opacity: 1;
            transform: translateY(0);
        }

        .public-header-row { flex-wrap: wrap; gap: 8px 16px; }
        .public-brand { display: flex; align-items: center; gap: 8px; flex: 0 1 auto; min-width: 0; }
        @media (min-width: 640px) {
            .public-header-row { gap: 12px 20px; }
            .public-brand { gap: 12px; }
        }
        .public-brand img { flex-shrink: 0; }
        .public-brand-text { min-width: 0; }
        .public-header-tools { flex-wrap: wrap; justify-content: flex-end; gap: 12px 20px; min-width: 0; }
        .public-quick-links { flex-wrap: wrap; gap: 12px 20px; }
        .public-main-nav { flex-wrap: wrap; gap: 4px clamp(16px, 3vw, 48px); min-height: 48px; padding-block: 4px; }
        .public-main-nav > a, .public-main-nav > div > button { min-height: 44px; display: inline-flex; align-items: center; }
        .public-main-nav .dropdown-content { max-width: calc(100vw - 32px); }
        .public-main-nav > .group:last-child .dropdown-content { right: 0; left: auto; }
        .public-main-nav .group:focus-within .dropdown-content { opacity: 1; transform: translateY(0); visibility: visible; }
        .public-mobile-download { display: flex; align-items: center; gap: 10px; min-height: 44px; }
        @media (max-width: 639px) {
            header .public-mobile-menu-scroll {
                max-height: calc(100dvh - 150px - env(safe-area-inset-bottom, 0px));
            }
        }
        .public-back-to-top { background: #237c2b; border: 1px solid #fff; box-shadow: none; }
        .public-back-to-top:hover { background: #196322; }
        .public-back-to-top:focus-visible { outline: 3px solid #76c442; outline-offset: 3px; }
        .public-back-to-top-wrap { bottom: 24px; }
        @media (max-width: 639px) {
            .public-back-to-top-wrap {
                bottom: calc(106px + env(safe-area-inset-bottom, 0px));
                right: 16px;
                left: auto;
                transform: none;
            }
            .public-back-to-top { width: 36px; height: 36px; }
        }
        .navbar-spacer {
            height: 72px;
            width: 100%;
            pointer-events: none;
        }
        /* Fallback sebelum JS mengukur tinggi navbar pada halaman selain Home. */
        .navbar-spacer--inner { height: 61px; }
        @media (min-width: 640px) {
            .navbar-spacer {
                height: 80px;
            }
            .navbar-spacer--inner { height: 73px; }
        }
        @media (min-width: 1024px) {
            .navbar-spacer {
                height: 135px;
            }
            .navbar-spacer--inner { height: 121px; }
        }
        @media (max-width: 1023px) {
            .public-brand { flex: 1 1 0; }
        }
    </style>

    {{-- ============================================================ --}}
    {{-- VITE ASSETS: CSS & JS with versioning --}}
    {{-- ============================================================ --}}
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ @filemtime(public_path('css/app.css')) }}">
    <script type="module" src="{{ asset('js/app.js') }}?v={{ @filemtime(public_path('js/app.js')) }}"></script>

    {{-- ============================================================ --}}
    {{-- PERFORMANCE: Defer non-critical third-party scripts --}}
    {{-- ============================================================ --}}
</head>

<script>
    // Tandai JS aktif agar animasi fade-in aktif; tanpa JS konten langsung tampil
    document.documentElement.classList.add('js');

    document.addEventListener("DOMContentLoaded", function () {

        // Pilih semua section yang ingin dianimasikan
        const sections = document.querySelectorAll('.fade-in-section');

        // Opsi untuk IntersectionObserver
        const options = {
            root: null, // 'null' berarti viewport browser
            rootMargin: '0px',
            threshold: 0.1 // Memicu saat 10% section terlihat
        };

        // Callback function yang akan dijalankan saat section terlihat
        const callback = (entries, observer) => {
            entries.forEach(entry => {
                // Jika elemen masuk ke viewport
                if (entry.isIntersecting) {
                    // Tambahkan kelas .is-visible
                    entry.target.classList.add('is-visible');

                    // (Opsional) Berhenti mengamati elemen ini setelah animasinya berjalan
                    observer.unobserve(entry.target);
                }
            });
        };

        // Buat observer baru
        const observer = new IntersectionObserver(callback, options);

        // Minta observer untuk mengamati setiap section
        sections.forEach(section => {
            observer.observe(section);
        });

    });
</script>

<body class="bg-gray-50 Poppins">
    @php
        $amaliahGreen = '#76c442';
        $amaliahDark = '#282829';
        $amaliahBlue = '#E0E7FF';
        $hasImages = isset($mainImages) && $mainImages->isNotEmpty();
    @endphp

    {{-- WRAPPER UNTUK MODAL SEARCH --}}
    <div class="relative z-[999]" x-data="{ searchModalOpen: false }" @keydown.escape.window="searchModalOpen = false">

        <header id="public-site-header" x-data="{ mobileMenuOpen: false }" class="fixed top-0 inset-x-0 bg-white shadow-md" style="z-index: 99999 !important; transform: translate3d(0,0,0); -webkit-transform: translate3d(0,0,0);">
            {{-- TOP BAR --}}
            <div class="border-b border-gray-200">
                <div class="public-header-row max-w-screen-xl mx-auto flex items-center justify-between px-4 sm:px-6 lg:px-8 py-3">

                    {{-- Grup 1: Logo & Nama (Kiri) - Tautan ke Beranda --}}
                    <a href="{{ route('home') }}" class="public-brand group cursor-pointer no-underline transition-opacity duration-200 hover:opacity-95" aria-label="Beranda SMK AMALIAH 1&2 CIAWI">
                        <img src="{{ asset('assets/logo/amaliah.webp') }}" alt="Logo SMK Amaliah" class="h-9 w-9 sm:h-12 sm:w-12 flex-shrink-0 transition-transform duration-200 group-hover:scale-105">
                        <div class="public-brand-text flex flex-col min-w-0">
                            <span class="text-gray-900 font-times text-[13px] xs:text-sm sm:text-base font-bold leading-tight whitespace-nowrap group-hover:text-[#426f2d] transition-colors">SMK AMALIAH 1&2 CIAWI</span>
                            <span class="text-[9.5px] xs:text-[10px] sm:text-xs font-times text-gray-600 whitespace-nowrap"><i>Tauhid Is Our Fundament</i></span>
                        </div>
                    </a>

                    <div class="public-header-tools hidden lg:flex items-center">

                        {{-- Grup 2: Tombol Pemicu Search (Style Baru) --}}
                        <button @click="searchModalOpen = true"
                            class="flex items-center space-x-3 bg-gray-100 rounded-full px-6 py-2.5 text-sm text-gray-500 hover:bg-gray-200 transition">
                            <i class="fa-solid fa-magnifying-glass"></i>
                            <span>Find About SMK AMALIAH</span>
                        </button>

                        {{-- Grup 3: Tautan Cepat --}}
                        <div class="public-quick-links flex items-center text-sm text-gray-700">
                            <a href="https://ppdb.smkamaliah.sch.id"
                                class="hover:text-[#426f2d] transition-colors whitespace-nowrap ">Info SPMB</a>
                            <a href="https://www.instagram.com/bkksmkamaliah/"
                                class="hover:text-[#426f2d] transition-colors whitespace-nowrap">Info BKK</a>
                            <a href="https://lms.smkamaliah.sch.id"
                                class="hover:text-[#426f2d] transition-colors whitespace-nowrap">E-Learning</a>
                            <a href="https://nonton.smkamaliah.sch.id/"
                                class="hover:text-[#426f2d] transition-colors whitespace-nowrap">AM Movie</a>
                        </div>

                        {{-- Grup 4: Tombol Contact Us (Style Baru) --}}
                        <a href="https://wa.me/6285649011449"
                            class="bg-[#282829] text-white px-6 py-2.5 rounded-full font-semibold hover:bg-opacity-80 transition-colors whitespace-nowrap text-sm">Contact
                            Us</a>

                    </div>

                    {{-- Tombol Mobile Tools: Search & Hamburger --}}
                    <div class="flex items-center gap-1 lg:hidden">
                        <button @click="searchModalOpen = true" class="text-gray-700 hover:text-[#426f2d] p-2 text-lg transition-colors flex items-center justify-center w-10 h-10 rounded-lg hover:bg-gray-100"
                            aria-label="Cari di website">
                            <i class="fa-solid fa-magnifying-glass"></i>
                        </button>
                        <button @click="mobileMenuOpen = !mobileMenuOpen" class="text-2xl text-gray-700 p-2 flex items-center justify-center w-10 h-10 rounded-lg hover:bg-gray-100 transition-colors"
                            aria-label="Buka menu navigasi" :aria-expanded="mobileMenuOpen.toString()">
                            <i class="fa-solid fa-bars" x-show="!mobileMenuOpen"></i>
                            <i class="fa-solid fa-times" x-show="mobileMenuOpen" x-cloak></i>
                        </button>
                    </div>
                </div>
            </div>

            {{-- MAIN NAV (HIJAU - Desktop) --}}
            <nav class="bg-[#76c442] hidden lg:block text-white">
                <div class="public-main-nav max-w-screen-xl mx-auto flex items-center justify-center px-4">
                    <a href="/" class="nav-link {{ Request::is('/') ? 'nav-active' : '' }}">Home</a>
                    <div class="relative group">
                        <button class="nav-link">Discover Amaliah <i
                                class="fa-solid fa-chevron-down ml-1.5 text-xs"></i></button>
                        <div class="absolute dropdown-content bg-white shadow-lg mt-2 rounded-md py-1 w-48 z-10">
                            <a href="{{ route('public.about.index') }}"
                                class="block px-4 py-2 text-gray-700 hover:bg-gray-100 hover:text-[#426f2d]">About</a>
                            <a href="{{ route('public.partners.index') }}"
                                class="block px-4 py-2 text-gray-700 hover:bg-gray-100 hover:text-[#426f2d]">Industry
                                Partners</a>
                            <a href="{{ route('public.teachers.index') }}"
                                class="block px-4 py-2 text-gray-700 hover:bg-gray-100 hover:text-[#426f2d]">Teacher
                                & Staff</a>
                            <a href="{{ route('public.testimonials.index') }}"
                                class="block px-4 py-2 text-gray-700 hover:bg-gray-100 hover:text-[#426f2d]">Testimonials</a>
                            <a href="{{ route('public.news.index') }}"
                                class="block px-4 py-2 text-gray-700 hover:bg-gray-100 hover:text-[#426f2d]">
                                News</a>
                        </div>
                    </div>
                    <a href="{{ route('public.majors.index') }}"
                        class="nav-link {{ Request::is('majors*') ? 'nav-active' : '' }}">
                        Major Competency
                    </a>
                    <div class="relative group">
                        <button class="nav-link">Education Preview <i
                                class="fa-solid fa-chevron-down ml-1.5 text-xs"></i></button>
                        <div class="absolute dropdown-content bg-white shadow-lg mt-2 rounded-md py-1 w-48 z-10">
                            <a href="{{ route('public.achievement.index') }}"
                                class="block px-4 py-2 text-gray-700 hover:bg-gray-100 hover:text-[#426f2d]">Achievements</a>
                            <a href="{{ route('public.pkk.index') }}"
                                class="block px-4 py-2 text-gray-700 hover:bg-gray-100 hover:text-[#426f2d]">Karya Siswa (PKK)</a>
                            <a href="{{ route('public.program.index') }}"
                                class="block px-4 py-2 text-gray-700 hover:bg-gray-100 hover:text-[#426f2d]">School
                                Programs</a>
                            <a href="{{ route('public.extracurricular.index') }}"
                                class="block px-4 py-2 text-gray-700 hover:bg-gray-100 hover:text-[#426f2d]">Extracurricular</a>
                            <a href="https://elib.smkamaliah.sch.id/"
                                class="block px-4 py-2 text-gray-700 hover:bg-gray-100 hover:text-[#426f2d]">E-Library</a>
                            <a href="https://yourdisc710.itch.io/amaliah-tour"
                                class="block px-4 py-2 text-gray-700 hover:bg-gray-100 hover:text-[#426f2d]">Virtual
                                Tour</a>
                        </div>
                    </div>
                    <a href="{{ route('public.facilities.index') }}"
                        class="nav-link {{ Request::is('facilities*') ? 'nav-active' : '' }}">
                        Facilities
                    </a>
                    <div class="relative group">
                        <button class="nav-link">Help Center<i
                                class="fa-solid fa-chevron-down ml-1.5 text-xs"></i></button>
                        <div class="absolute dropdown-content bg-white shadow-lg mt-2 rounded-md py-1 w-48 z-10">
                            <a href="{{ route('public.help.faq') }}"
                                class="block px-4 py-2 text-gray-700 hover:bg-gray-100 hover:text-[#426f2d]">FAQs</a>
                            <a href="https://forms.gle/sveGZa9nd9uX62YE9"
                                class="block px-4 py-2 text-gray-700 hover:bg-gray-100 hover:text-[#426f2d]">Feedback</a>
                            <a href="https://wa.me/6285649011449"
                                class="block px-4 py-2 text-gray-700 hover:bg-gray-100 hover:text-[#426f2d]">Contact
                                Us</a>
                        </div>
                    </div>
                    <a href="{{ route('public.downloads.index') }}"
                        class="nav-link {{ request()->routeIs('public.downloads.*') ? 'nav-active' : '' }}" @if(request()->routeIs('public.downloads.*')) aria-current="page" @endif>
                        <i class="fa-solid fa-download" aria-hidden="true" style="margin-right:8px"></i> Pusat Unduhan
                    </a>
                </div>
            </nav>

            {{-- MOBILE MENU BACKDROP --}}
            <div x-show="mobileMenuOpen" x-cloak @click="mobileMenuOpen = false"
                x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
                x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
                class="fixed inset-0 bg-black/40 z-40 lg:hidden backdrop-blur-xs top-[65px] sm:top-[73px]"></div>

            {{-- MOBILE MENU DRAWER --}}
            <div x-show="mobileMenuOpen" x-cloak @click.away="mobileMenuOpen = false"
                x-transition:enter="transition ease-out duration-300"
                x-transition:enter-start="opacity-0 -translate-y-4" x-transition:enter-end="opacity-100 translate-y-0"
                x-transition:leave="transition ease-in duration-200"
                x-transition:leave-start="opacity-100 translate-y-0" x-transition:leave-end="opacity-0 -translate-y-4"
                class="lg:hidden bg-white w-full absolute inset-x-0 top-full shadow-2xl z-50 border-t border-gray-100">
                <div class="public-mobile-menu-scroll flex flex-col space-y-1 p-4 text-sm max-h-[calc(100dvh-70px)] overflow-y-auto" style="-webkit-overflow-scrolling: touch;">
                    {{-- Quick Search on Mobile Drawer --}}
                    <button @click="searchModalOpen = true; mobileMenuOpen = false"
                        class="w-full flex items-center gap-3 bg-gray-100 hover:bg-gray-200 text-gray-500 rounded-xl px-4 py-2.5 text-sm transition-colors mb-2">
                        <i class="fa-solid fa-magnifying-glass text-gray-400"></i>
                        <span>Cari di SMK Amaliah...</span>
                    </button>

                    <a href="/"
                        class="block px-4 py-3 text-gray-700 rounded-md hover:bg-gray-100 hover:text-[#426f2d]">Home</a>
                    <div x-data="{ open: false }">
                        <button @click="open = !open"
                            class="w-full flex justify-between items-center px-4 py-3 text-gray-700 rounded-md hover:bg-gray-100 hover:text-[#426f2d]"><span>Discover
                                Amaliah</span><i class="fa-solid fa-chevron-down text-xs transition-transform"
                                :class="{ 'rotate-180': open }"></i></button>
                        <div x-show="open" x-transition class="pl-6 pt-2 pb-1 space-y-1">
                            <a href="{{ route('public.about.index') }}"
                                class="block px-4 py-2 text-gray-600 rounded-md hover:bg-gray-100 hover:text-[#426f2d]">About</a>
                            <a href="{{ route('public.partners.index') }}"
                                class="block px-4 py-2 text-gray-600 rounded-md hover:bg-gray-100 hover:text-[#426f2d]">Industry
                                Partners</a>
                            <a href="{{ route('public.teachers.index') }}"
                                class="block px-4 py-2 text-gray-600 rounded-md hover:bg-gray-100 hover:text-[#426f2d]">Teacher
                                & Staff</a>
                            <a href="{{ route('public.testimonials.index') }}"
                                class="block px-4 py-2 text-gray-600 rounded-md hover:bg-gray-100 hover:text-[#426f2d]">Testimonials</a>
                            <a href="{{ route('public.news.index') }}"
                                class="block px-4 py-2 text-gray-600 rounded-md hover:bg-gray-100 hover:text-[#426f2d]">News</a>

                        </div>
                    </div>
                    {{-- Ini adalah link, bukan dropdown --}}
                    <a href="{{ route('public.majors.index') }}"
                        class="block px-4 py-3 text-gray-700 rounded-md hover:bg-gray-100 hover:text-[#426f2d]">
                        Major Competency
                    </a>
                    <div x-data="{ open: false }">
                        <button @click="open = !open"
                            class="w-full flex justify-between items-center px-4 py-3 text-gray-700 rounded-md hover:bg-gray-100 hover:text-[#426f2d]"><span>Education
                                Preview</span><i class="fa-solid fa-chevron-down text-xs transition-transform"
                                :class="{ 'rotate-180': open }"></i></button>
                        <div x-show="open" x-transition class="pl-6 pt-2 pb-1 space-y-1">
                            <a href="{{ route('public.achievement.index') }}"
                                class="block px-4 py-2 text-gray-600 rounded-md hover:bg-gray-100 hover:text-[#426f2d]">Achievements</a>
                            <a href="{{ route('public.pkk.index') }}"
                                class="block px-4 py-2 text-gray-600 rounded-md hover:bg-gray-100 hover:text-[#426f2d]">Karya Siswa (PKK)</a>
                            <a href="{{ route('public.program.index') }}"
                                class="block px-4 py-2 text-gray-600 rounded-md hover:bg-gray-100 hover:text-[#426f2d]">School
                                Programs</a>
                            <a href="{{ route('public.extracurricular.index') }}"
                                class="block px-4 py-2 text-gray-600 rounded-md hover:bg-gray-100 hover:text-[#426f2d]">Extracurriculars</a>
                            <a href="https://elib.smkamaliah.sch.id/"
                                class="block px-4 py-2 text-gray-700 hover:bg-gray-100 hover:text-[#426f2d]">E-Library</a>
                            <a href="https://yourdisc710.itch.io/amaliah-tour"
                                class="block px-4 py-2 text-gray-700 hover:bg-gray-100 hover:text-[#426f2d]">Virtual
                                Tour</a>
                        </div>
                    </div>
                    <a href="{{ route('public.facilities.index') }}"
                        class="block px-4 py-3 text-gray-700 rounded-md hover:bg-gray-100 hover:text-[#426f2d]">Facilitation</a>
                    <div x-data="{ open: false }">
                        <button @click="open = !open"
                            class="w-full flex justify-between items-center px-4 py-3 text-gray-700 rounded-md hover:bg-gray-100 hover:text-[#426f2d]"><span>Help
                                Center</span><i class="fa-solid fa-chevron-down text-xs transition-transform"
                                :class="{ 'rotate-180': open }"></i></button>
                        <div x-show="open" x-transition class="pl-6 pt-2 pb-1 space-y-1"><a
                                href="{{ route('public.help.faq') }}"
                                class="block px-4 py-2 text-gray-600 rounded-md hover:bg-gray-100 hover:text-[#426f2d]">FAQs</a>
                            <a href="https://forms.gle/sveGZa9nd9uX62YE9"
                                class="block px-4 py-2 text-gray-700 hover:bg-gray-100 hover:text-[#426f2d]">Feedback</a><a
                                href="https://wa.me/6285649011449"
                                class="block px-4 py-2 text-gray-600 rounded-md hover:bg-gray-100 hover:text-[#426f2d]">Contact</a>
                            <a href="{{ route('public.traffic.index') }}"
                                class="block px-4 py-2 text-gray-600 rounded-md hover:bg-gray-100 hover:text-[#426f2d]">Traffic Web</a>
                        </div>
                    </div>
                    <a href="{{ route('public.downloads.index') }}"
                        class="public-mobile-download px-4 py-3 text-gray-700 rounded-md hover:bg-gray-100 hover:text-[#426f2d]" @if(request()->routeIs('public.downloads.*')) aria-current="page" @endif>
                        <i class="fa-solid fa-download" aria-hidden="true"></i> Pusat Unduhan
                    </a>


                    <hr class="my-2">
                    <a href="https://ppdb.smkamaliah.sch.id"
                        class="block px-4 py-3 text-gray-700 rounded-md hover:bg-gray-100 hover:text-[#426f2d]">Info
                        PPDB</a>
                    <a href="https://www.instagram.com/bkksmkamaliah/"
                        class="block px-4 py-3 text-gray-700 rounded-md hover:bg-gray-100 hover:text-[#426f2d]">Info
                        BKK</a>
                    <a href="https://lms.smkamaliah.sch.id"
                        class="block px-4 py-3 text-gray-700 rounded-md hover:bg-gray-100 hover:text-[#426f2d]">E-Learning</a>
                    <a href="https://nonton.smkamaliah.sch.id/"
                        class="block px-4 py-3 text-gray-700 rounded-md hover:bg-gray-100 hover:text-[#426f2d]">AM
                        Movie</a>
                    <a href="https://wa.me/6285649011449"
                        class="block px-4 py-3 text-[#50B70E] font-semibold rounded-md hover:bg-gray-100">Contact
                        Us</a>
                </div>
            </div>
        </header>

        {{-- Spacer agar konten tidak tertutup fixed header --}}
        <div class="navbar-spacer {{ request()->routeIs('home') ? '' : 'navbar-spacer--inner' }}" aria-hidden="true"></div>
        @unless(request()->routeIs('home'))
            <script>
                (() => {
                    const header = document.getElementById('public-site-header');
                    const spacer = document.querySelector('.navbar-spacer--inner');
                    const syncSpacer = () => { spacer.style.height = `${header.getBoundingClientRect().height}px`; };
                    syncSpacer();
                    if (window.ResizeObserver) new ResizeObserver(syncSpacer).observe(header);
                    window.addEventListener('resize', syncSpacer);
                })();
            </script>
        @endunless

        {{-- MODAL PENCARIAN --}}
        <div x-show="searchModalOpen" x-cloak x-transition:enter="transition ease-out duration-300"
            x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
            x-transition:leave="transition ease-in duration-200" x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            class="fixed inset-0 z-[60] bg-black/50 backdrop-blur-xs flex items-start justify-center pt-16 sm:pt-24">

            <div @click.away="searchModalOpen = false" x-show="searchModalOpen"
                x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0 scale-95"
                x-transition:enter-end="opacity-100 scale-100" x-transition:leave="transition ease-in duration-200"
                x-transition:leave-start="opacity-100 scale-100" x-transition:leave-end="opacity-0 scale-95"
                class="bg-white rounded-xl shadow-2xl w-full max-w-lg mx-4">

                <form action="{{ route('search') }}" method="GET" class="relative">
                    <input type="search" name="query"
                        class="w-full border-0 rounded-xl py-4 pl-12 pr-6 text-black placeholder-gray-400 focus:ring-2 focus:ring-[#76c442] text-lg"
                        placeholder="Ketikkan pencarian Anda..." autocomplete="off" autofocus>
                    <span class="absolute left-4 top-1/2 -translate-y-1/2 text-gray-400">
                        <i class="fa-solid fa-magnifying-glass"></i>
                    </span>
                    <button type="button" @click="searchModalOpen = false" aria-label="Tutup pencarian"
                        class="absolute right-4 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600">
                        <i class="fa-solid fa-times text-xl"></i>
                    </button>
                </form>
            </div>
        </div>
        @include('partials.mobile-bottom-nav')
    </div>
    <main>
            @php
                // Definisikan variabel warna dan nomor WhatsApp Anda
                $amaliahGreen = '#76c442';
                $whatsappNumber = '6285649011449'; // Ganti dengan nomor Anda
                $whatsappMessage = 'Halo, saya ingin bertanya tentang informasi SMK Amaliah 1 & 2 Ciawi';
            @endphp

            {{-- ================================================================= --}}
            {{-- TOMBOL CEPAT & WIDGET (WHATSAPP, UP BUTTON) --}}
            {{-- ================================================================= --}}

            {{-- Tombol kembali ke atas di tengah pada desktop, dan di sudut pada ponsel. --}}
            <div x-data="{ shown: false }"
                x-init="window.addEventListener('scroll', () => { shown = window.scrollY > 300 })"
                class="public-back-to-top-wrap fixed left-1/2 -translate-x-1/2 z-40" x-show="shown" x-cloak x-transition>
                <button @click="window.scrollTo({ top: 0, behavior: 'smooth' })" aria-label="Kembali ke atas"
                    class="public-back-to-top w-10 h-10 sm:w-11 sm:h-11 rounded-full text-white flex items-center justify-center transition-all shadow-md hover:scale-105">
                    <i class="fas fa-arrow-up text-sm sm:text-base"></i>
                </button>
            </div>
            @yield('content')
        </main>

        {{-- ===== Footer (redesign) ===== --}}
        <style>
            .ft-footer {
                position: relative;
                background: #202021;
                color: #cfcfd2;
            }

            .ft-footer::before {
                content: '';
                position: absolute;
                top: 0;
                left: 0;
                right: 0;
                height: 4px;
                background: linear-gradient(90deg, #76c442 0%, #a9d977 50%, #76c442 100%);
            }

            .ft-footer::after {
                content: '';
                position: absolute;
                top: 0;
                right: 0;
                width: min(420px, 100%);
                height: min(420px, 100%);
                background: radial-gradient(circle, rgba(118, 196, 66, 0.14) 0%, transparent 65%);
                pointer-events: none;
            }

            .ft-container {
                width: 100%;
                max-width: 80rem;
                margin: 0 auto;
                padding-left: 1rem;
                padding-right: 1rem;
                position: relative;
                z-index: 1;
            }

            @media (min-width: 1024px) {
                .ft-container {
                    padding-right: 5.5rem;
                }
            }

            .ft-top {
                padding-top: 2.25rem;
                padding-bottom: 2rem;
            }

            .ft-grid {
                display: grid;
                grid-template-columns: 1fr 1fr;
                gap: 1.75rem 1.25rem;
            }

            .ft-col-brand {
                grid-column: 1 / -1;
            }

            .ft-col-links-1 {
                grid-column: 1 / 2;
            }

            .ft-col-links-2 {
                grid-column: 2 / 3;
            }

            .ft-col-contact {
                grid-column: 1 / -1;
            }

            .ft-brand__logo {
                display: flex;
                align-items: center;
                gap: 0.75rem;
                text-decoration: none;
            }

            .ft-brand__logo img {
                height: 2.35rem;
                width: auto;
            }

            .ft-brand__name {
                display: block;
                color: #ffffff;
                font-weight: 700;
                font-size: 0.95rem;
                line-height: 1.2;
            }

            .ft-brand__loc {
                display: block;
                color: #76c442;
                font-size: 0.7rem;
                font-weight: 600;
                letter-spacing: 0.05em;
            }

            .ft-brand__desc {
                margin-top: 0.75rem;
                font-size: 0.8125rem;
                line-height: 1.55;
                color: #9a9aa0;
                max-width: min(28rem, 100%);
            }

            .ft-socials {
                display: flex;
                align-items: center;
                gap: 0.5rem;
                margin-top: 0.9rem;
                flex-wrap: wrap;
            }

            .ft-social {
                display: inline-flex;
                align-items: center;
                justify-content: center;
                width: 2.15rem;
                height: 2.15rem;
                border-radius: 9999px;
                background: #333335;
                color: #b8b8bd;
                font-size: 0.9rem;
                text-decoration: none;
                transition: transform 0.25s ease, background-color 0.25s ease, color 0.25s ease, box-shadow 0.25s ease;
            }

            .ft-social:hover {
                transform: translateY(-2px);
                background: #76c442;
                color: #25351b;
                box-shadow: 0 8px 16px -6px rgba(118, 196, 66, 0.6);
            }

            .ft-col__title {
                position: relative;
                margin: 0 0 0.85rem;
                padding-bottom: 0.45rem;
                color: #ffffff;
                font-size: 0.75rem;
                font-weight: 700;
                letter-spacing: 0.1em;
                text-transform: uppercase;
            }

            .ft-col__title::after {
                content: '';
                position: absolute;
                left: 0;
                bottom: 0;
                width: 1.75rem;
                height: 2.5px;
                border-radius: 9999px;
                background: #76c442;
            }

            .ft-links {
                list-style: none;
                margin: 0;
                padding: 0;
                display: flex;
                flex-direction: column;
                gap: 0.55rem;
            }

            .ft-link {
                display: inline-flex;
                align-items: center;
                gap: 0.45rem;
                color: #9a9aa0;
                font-size: 0.8125rem;
                text-decoration: none;
                transition: color 0.2s ease, transform 0.2s ease;
            }

            .ft-link i {
                color: #76c442;
                font-size: 0.625rem;
                transition: transform 0.2s ease;
            }

            .ft-link:hover {
                color: #ffffff;
                transform: translateX(3px);
            }

            .ft-link:hover i {
                transform: translateX(2px);
            }

            .ft-contact {
                display: flex;
                flex-direction: column;
                gap: 0.75rem;
            }

            .ft-contact__item {
                display: flex;
                align-items: flex-start;
                gap: 0.65rem;
                font-size: 0.8125rem;
                color: #9a9aa0;
                line-height: 1.5;
            }

            .ft-contact__icon {
                flex-shrink: 0;
                width: 1.95rem;
                height: 1.95rem;
                border-radius: 0.5rem;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                background: rgba(118, 196, 66, 0.12);
                color: #76c442;
                font-size: 0.75rem;
            }

            .ft-contact__item a {
                color: #cfcfd2;
                text-decoration: none;
                transition: color 0.2s ease;
            }

            .ft-contact__item a:hover {
                color: #76c442;
            }

            .ft-contact__nums {
                display: flex;
                flex-direction: row;
                flex-wrap: wrap;
                gap: 0.4rem 0.9rem;
            }

            .ft-bottom {
                border-top: 1px solid rgba(255, 255, 255, 0.08);
                background: rgba(0, 0, 0, 0.25);
            }

            .ft-bottom__inner {
                display: flex;
                flex-direction: column;
                align-items: center;
                gap: 0.6rem;
                padding-top: 1rem;
                padding-bottom: 7rem;
                text-align: center;
            }

            @media (min-width: 768px) {
                .ft-bottom__inner {
                    flex-direction: row;
                    justify-content: space-between;
                    padding-bottom: 1.25rem;
                    padding-right: 6.5rem;
                    text-align: left;
                }
            }

            .ft-copy {
                margin: 0;
                font-size: 0.75rem;
                color: #7c7c82;
            }

            .ft-copy strong {
                color: #b8b8bd;
                font-weight: 600;
            }

            .ft-legal {
                display: flex;
                align-items: center;
                gap: 0.75rem;
                font-size: 0.75rem;
            }

            .ft-legal a {
                color: #9a9aa0;
                text-decoration: none;
                transition: color 0.2s ease;
            }

            .ft-legal a:hover {
                color: #76c442;
            }

            .ft-legal__dot {
                color: #4a4a4e;
            }

            @media (min-width: 640px) {
                .ft-container {
                    padding-left: 1.5rem;
                    padding-right: 1.5rem;
                }

                .ft-top {
                    padding-top: 2.75rem;
                    padding-bottom: 2.5rem;
                }

                .ft-grid {
                    grid-template-columns: repeat(2, minmax(0, 1fr));
                    gap: 2rem 1.75rem;
                }

                .ft-col-brand,
                .ft-col-links-1,
                .ft-col-links-2,
                .ft-col-contact {
                    grid-column: span 1;
                }

                .ft-bottom__inner {
                    flex-direction: row;
                    justify-content: space-between;
                    text-align: left;
                }
            }

            @media (min-width: 1024px) {
                .ft-container {
                    padding-left: 2rem;
                    padding-right: 2rem;
                }

                .ft-top {
                    padding-top: 3.25rem;
                    padding-bottom: 2.75rem;
                }

                .ft-grid {
                    grid-template-columns: 1.4fr 0.9fr 1fr 1.3fr;
                    gap: 2.5rem;
                }

                .ft-col-brand,
                .ft-col-links-1,
                .ft-col-links-2,
                .ft-col-contact {
                    grid-column: auto;
                }
            }
        </style>

        <footer class="ft-footer">
            <div class="ft-container ft-top">
                <div class="ft-grid">

                    {{-- Kolom 1: Brand, deskripsi, sosial media --}}
                    <div class="ft-col-brand">
                        <a href="/" class="ft-brand__logo">
                            <img src="{{ asset('assets/logo/amaliah_white.webp') }}" alt="Logo SMK Amaliah">
                            <span>
                                <span class="ft-brand__name">SMK Amaliah 1 & 2</span>
                                <span class="ft-brand__loc">CIAWI - BOGOR</span>
                            </span>
                        </a>

                        <p class="ft-brand__desc">
                            Berkomitmen untuk mencetak lulusan yang kompeten, berakhlak mulia, dan siap bersaing di
                            dunia industri global.
                        </p>

                        <div class="ft-socials">
                            <a href="https://youtube.com/@smkamaliahciawi?si=j67hYjVWMNc2F3vK" target="_blank"
                                rel="noopener" aria-label="Kunjungi YouTube SMK Amaliah" class="ft-social">
                                <i class="fab fa-youtube"></i>
                            </a>
                            <a href="https://www.instagram.com/smkamaliah" target="_blank" rel="noopener"
                                aria-label="Kunjungi Instagram SMK Amaliah" class="ft-social">
                                <i class="fab fa-instagram"></i>
                            </a>
                            <a href="https://www.facebook.com/smk.amaliah.1.dan.2" target="_blank" rel="noopener"
                                aria-label="Kunjungi Facebook SMK Amaliah" class="ft-social">
                                <i class="fab fa-facebook-f"></i>
                            </a>
                            <a href="https://www.tiktok.com/@smk.amaliah?_t=ZS-90cdH7Gk5Ml&_r=1" target="_blank"
                                rel="noopener" aria-label="Kunjungi TikTok SMK Amaliah" class="ft-social">
                                <i class="fab fa-tiktok"></i>
                            </a>
                        </div>
                    </div>

                    {{-- Kolom 2: Jelajahi --}}
                    <div class="ft-col-links-1">
                        <h4 class="ft-col__title">Jelajahi</h4>
                        <ul class="ft-links">
                            <li><a href="/" class="ft-link"><i class="fas fa-chevron-right"></i>Beranda</a></li>
                            <li><a href="{{ route('public.about.index') }}" class="ft-link"><i
                                        class="fas fa-chevron-right"></i>Tentang Kami</a></li>
                            <li><a href="{{ route('public.news.index') }}" class="ft-link"><i
                                        class="fas fa-chevron-right"></i>Berita</a></li>
                            <li><a href="{{ route('public.majors.index') }}" class="ft-link"><i
                                        class="fas fa-chevron-right"></i>Jurusan</a></li>
                            <li><a href="{{ route('public.pkk.index') }}" class="ft-link"><i
                                        class="fas fa-chevron-right"></i>Karya Siswa (PKK)</a></li>
                        </ul>
                    </div>

                    {{-- Kolom 3: Informasi --}}
                    <div class="ft-col-links-2">
                        <h4 class="ft-col__title">Informasi</h4>
                        <ul class="ft-links">
                            <li><a href="{{ route('public.downloads.index') }}" class="ft-link"><i
                                        class="fas fa-download" aria-hidden="true"></i>Pusat Unduhan</a></li>
                            <li><a href="https://ppdb.smkamaliah.sch.id" target="_blank" rel="noopener"
                                    class="ft-link"><i class="fas fa-chevron-right"></i>Info PPDB</a></li>
                            <li><a href="{{ route('public.facilities.index') }}" class="ft-link"><i
                                        class="fas fa-chevron-right"></i>Fasilitas</a></li>
                            <li><a href="https://yourdisc710.itch.io/amaliah-tour" target="_blank" rel="noopener"
                                    class="ft-link"><i class="fas fa-chevron-right"></i>Tur Virtual</a></li>
                            <li><a href="https://wa.me/6285649011449" target="_blank" rel="noopener" class="ft-link"><i
                                        class="fas fa-chevron-right"></i>Kontak</a></li>
                        </ul>
                    </div>

                    {{-- Kolom 4: Hubungi Kami --}}
                    <div class="ft-col-contact">
                        <h4 class="ft-col__title">Hubungi Kami</h4>
                        <div class="ft-contact">
                            <div class="ft-contact__item">
                                <span class="ft-contact__icon"><i class="fas fa-map-marker-alt"></i></span>
                                <span>Jl. Tol Jagorawi No.1, Ciawi, Kec. Ciawi, Kabupaten Bogor, Jawa Barat 16720</span>
                            </div>
                            <div class="ft-contact__item">
                                <span class="ft-contact__icon"><i class="fas fa-envelope"></i></span>
                                <a href="mailto:{{ $email ?? 'smkamaliahciawi@gmail.com' }}">smkamaliahciawi@gmail.com</a>
                            </div>
                            <div class="ft-contact__item">
                                <span class="ft-contact__icon"><i class="fas fa-phone-alt"></i></span>
                                <span class="ft-contact__nums">
                                    <a href="https://wa.me/628561922827" target="_blank" rel="noopener">0856-1922-827</a>
                                    <span class="text-gray-500">&bull;</span>
                                    <a href="https://wa.me/6285649011449" target="_blank" rel="noopener">0856-4901-1449</a>
                                </span>
                            </div>
                        </div>
                    </div>

                </div>
            </div>

            <div class="ft-bottom">
                <div class="ft-container ft-bottom__inner">
                    <p class="ft-copy">&copy; {{ date('Y') }} <strong>Tim IT SMK Amaliah</strong>. All Rights Reserved.</p>
                    <div class="ft-legal md:mr-20">
                        <a href="{{ route('public.legal.privacy') }}">Kebijakan Privasi</a>
                        <span class="ft-legal__dot">&bull;</span>
                        <a href="{{ route('public.legal.terms') }}">Syarat & Ketentuan</a>
                    </div>
                </div>
            </div>
        </footer>

    {{-- Popup pengumuman PPDB (muncul sekali per versi pengumuman) --}}
    @if (!empty($ppdbSetting))
        <x-ppdb-popup :setting="$ppdbSetting" />
    @endif

    {{-- Pelacakan traffic (kunjungan halaman & klik) --}}
    @include('partials.traffic-tracking')

    {{-- Chatbot AI lokal: tombol gantung + modal Tanya Amaliah AI --}}
    @include('partials.floating-tools')
    @include('partials.ai-chatbot')

    {{-- Auto-Refresh CSRF Token & Session Keepalive (Mencegah Halaman Expire 419) --}}
    <script>
        (function() {
            function refreshCsrfToken() {
                fetch('{{ route("csrf.keepalive") }}', {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    credentials: 'same-origin'
                })
                .then(function(res) { return res.json(); })
                .then(function(data) {
                    if (data && data.csrf_token) {
                        var meta = document.querySelector('meta[name="csrf-token"]');
                        if (meta) meta.setAttribute('content', data.csrf_token);
                        var inputs = document.querySelectorAll('input[name="_token"]');
                        inputs.forEach(function(inp) { inp.value = data.csrf_token; });
                    }
                })
                .catch(function() { /* silent */ });
            }

            // Refresh setiap 15 menit
            setInterval(refreshCsrfToken, 15 * 60 * 1000);

            // Refresh saat tab aktif kembali setelah ditinggal
            document.addEventListener('visibilitychange', function() {
                if (document.visibilityState === 'visible') {
                    refreshCsrfToken();
                }
            });
        })();
    </script>

</body>

</html>
