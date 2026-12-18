<style>
    .mobile-bottom-nav { display: none; }
    .mobile-bottom-nav.mobile-bottom-nav--hidden { display: none; }
    @media (max-width: 639px) {
        .mobile-bottom-nav {
            position: fixed;
            inset: auto 0 0;
            z-index: 100;
            display: block;
            padding: 10px 6px calc(9px + env(safe-area-inset-bottom, 0px));
            border-radius: 24px 24px 0 0;
            background: #fff;
            box-shadow: 0 -5px 24px rgb(25 45 20 / 12%);
        }
        .mobile-bottom-nav__items {
            display: grid;
            grid-template-columns: repeat(5, minmax(0, 1fr));
            gap: 0;
            max-width: 480px;
            margin-inline: auto;
        }
        .mobile-bottom-nav__item {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 2px;
            min-width: 0;
            min-height: 66px;
            padding: 4px 2px;
            border: 0;
            border-radius: 14px;
            background: transparent;
            color: #4e5c4b;
            font: inherit;
            font-size: 10px;
            font-weight: 600;
            line-height: 1.15;
            text-align: center;
            text-decoration: none;
            cursor: pointer;
            -webkit-tap-highlight-color: transparent;
        }
        .mobile-bottom-nav__item > i {
            display: grid;
            width: 34px;
            height: 30px;
            place-items: center;
            border-radius: 10px;
            font-size: 19px;
        }
        .mobile-bottom-nav__item > span { max-width: 100%; overflow-wrap: anywhere; }
        .mobile-bottom-nav__item:hover,
        .mobile-bottom-nav__item[aria-current="page"],
        .mobile-bottom-nav__item[aria-expanded="true"],
        .mobile-bottom-nav__item--active { color: #286f28; }
        .mobile-bottom-nav__item[aria-current="page"],
        .mobile-bottom-nav__item[aria-expanded="true"],
        .mobile-bottom-nav__item--active { background: #f1f8ed; font-weight: 700; }
        .mobile-bottom-nav__item[aria-current="page"] > i,
        .mobile-bottom-nav__item[aria-expanded="true"] > i,
        .mobile-bottom-nav__item--active > i { background: #dff0d7; }
        .mobile-bottom-nav__item--ai { position: relative; color: #365f26; }
        .mobile-bottom-nav__item--ai > img {
            display: block;
            width: 54px;
            height: 54px;
            margin-top: -30px;
            border: 4px solid #fff;
            border-radius: 50%;
            background: #f2f8ee;
            box-shadow: 0 5px 12px rgb(32 91 36 / 22%);
            object-fit: contain;
        }
        .mobile-bottom-nav__item--ai > span { margin-top: 2px; font-weight: 700; }
        .mobile-bottom-nav__item--ai:hover > img { box-shadow: 0 6px 15px rgb(32 91 36 / 30%); }
        .mobile-bottom-nav__item:focus-visible,
        .mobile-bottom-nav__panel a:focus-visible { outline: 3px solid #426f2d; outline-offset: 2px; }
        .mobile-bottom-nav__panel {
            position: absolute;
            right: 12px;
            bottom: calc(100% + 8px);
            left: 12px;
            max-width: 480px;
            max-height: min(60dvh, 430px);
            margin-inline: auto;
            padding: 14px;
            overflow-y: auto;
            border: 1px solid #dce8d3;
            border-radius: 18px;
            background: #fff;
            box-shadow: 0 12px 34px rgb(25 45 20 / 18%);
        }
        .mobile-bottom-nav__panel strong { display: block; padding: 3px 8px 9px; color: #25351b; font-size: 13px; }
        .mobile-bottom-nav__panel p { margin: -4px 8px 8px; color: #5c6e58; font-size: 12px; line-height: 1.4; }
        .mobile-bottom-nav__panel a {
            display: block;
            min-height: 44px;
            padding: 12px;
            border-radius: 10px;
            color: #25351b;
            font-size: 13px;
            text-decoration: none;
        }
        .mobile-bottom-nav__panel a:hover { background: #eef7e7; }
        @media (max-width: 359px) {
            .mobile-bottom-nav__item { font-size: 9px; }
        }
    }
</style>

<nav class="mobile-bottom-nav" aria-label="Navigasi utama ponsel" x-data="{ panel: null }"
    :class="{ 'mobile-bottom-nav--hidden': searchModalOpen }"
    @click.outside="panel = null" @keydown.escape.window="panel = null">
    <div id="mobile-nav-discover" class="mobile-bottom-nav__panel" x-show="panel === 'discover'" x-cloak>
        <strong>Discover Amaliah</strong>
        <p>Kenali sekolah, warga, dan kabar terbaru kami.</p>
        <a href="{{ route('public.about.index') }}">Tentang Sekolah</a>
        <a href="{{ route('public.partners.index') }}">Mitra Industri</a>
        <a href="{{ route('public.teachers.index') }}">Guru &amp; Staf</a>
        <a href="{{ route('public.testimonials.index') }}">Testimoni</a>
        <a href="{{ route('public.news.index') }}">Berita</a>
    </div>
    <div class="mobile-bottom-nav__items">
        <a href="{{ route('home') }}" class="mobile-bottom-nav__item" @if(request()->routeIs('home')) aria-current="page" @endif>
            <i class="fa-solid fa-house" aria-hidden="true"></i><span>Home</span>
        </a>
        <button type="button" class="mobile-bottom-nav__item {{ request()->routeIs('public.about.*', 'public.partners.*', 'public.teachers.*', 'public.testimonials.*', 'public.news.*') ? 'mobile-bottom-nav__item--active' : '' }}"
            @click="panel = panel === 'discover' ? null : 'discover'"
            :aria-expanded="(panel === 'discover').toString()" aria-controls="mobile-nav-discover" aria-label="Buka menu Discover Amaliah">
            <i class="fa-solid fa-compass" aria-hidden="true"></i><span>Discover<br>Amaliah</span>
        </button>
        <button type="button" class="mobile-bottom-nav__item mobile-bottom-nav__item--ai"
            @click="panel = null; window.dispatchEvent(new CustomEvent('open-ai-chat'))" aria-label="Buka Chatbot AI">
            <img src="{{ asset('assets/image/chatbot-mascot.svg') }}" alt="" width="54" height="54"><span>Chatbot AI</span>
        </button>
        <a href="{{ route('public.majors.index') }}" class="mobile-bottom-nav__item" @if(request()->routeIs('public.majors.*')) aria-current="page" @endif>
            <i class="fa-solid fa-graduation-cap" aria-hidden="true"></i><span>Major<br>Competency</span>
        </a>
        <a href="{{ route('public.downloads.index') }}" class="mobile-bottom-nav__item" @if(request()->routeIs('public.downloads.*')) aria-current="page" @endif>
            <i class="fa-solid fa-download" aria-hidden="true"></i><span>Pusat<br>Unduhan</span>
        </a>
    </div>
</nav>
