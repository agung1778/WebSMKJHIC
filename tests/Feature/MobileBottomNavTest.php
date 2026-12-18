<?php

namespace Tests\Feature;

use Tests\TestCase;

class MobileBottomNavTest extends TestCase
{
    public function test_phone_navigation_has_five_actions_and_existing_destinations(): void
    {
        $html = $this->get('/kebijakan-privasi')->assertOk()->getContent();

        $this->assertSame(5, preg_match_all('/<(?:a|button)\b[^>]*class="mobile-bottom-nav__item(?:\s|\")/', $html));
        $this->assertStringContainsString('aria-label="Navigasi utama ponsel"', $html);
        $this->assertStringContainsString('grid-template-columns: repeat(5, minmax(0, 1fr))', $html);
        $this->assertStringContainsString('border-radius: 24px 24px 0 0', $html);
        $this->assertStringContainsString('margin-top: -30px', $html);
        $this->assertStringContainsString('href="'.route('home').'" class="mobile-bottom-nav__item"', $html);
        $this->assertStringContainsString('href="'.route('public.majors.index').'" class="mobile-bottom-nav__item"', $html);
        $this->assertStringContainsString('aria-controls="mobile-nav-discover"', $html);
        $this->assertStringContainsString('href="'.route('public.downloads.index').'" class="mobile-bottom-nav__item"', $html);
        $this->assertStringContainsString('<span>Pusat<br>Unduhan</span>', $html);
        $this->assertStringContainsString('aria-label="Buka menu Discover Amaliah"', $html);
        $this->assertStringContainsString('Kenali sekolah, warga, dan kabar terbaru kami.', $html);
        $this->assertStringNotContainsString('aria-controls="mobile-nav-help"', $html);
        $this->assertStringContainsString('href="'.route('public.traffic.index').'"', $html);
        $this->assertStringContainsString('.fl-float-wrap { display: none; }', $html);
        $this->assertStringContainsString("new CustomEvent('open-ai-chat')", $html);
        $this->assertStringContainsString('src="'.asset('assets/image/chatbot-mascot.svg').'"', $html);
        $this->assertFileExists(public_path('assets/image/chatbot-mascot.svg'));
        $this->assertStringContainsString('bottom: calc(145px + env(safe-area-inset-bottom, 0px))', $html);
    }

    public function test_discover_pages_highlight_the_discover_action(): void
    {
        $html = $this->get(route('public.about.index'))->assertOk()->getContent();

        $this->assertStringContainsString('class="mobile-bottom-nav__item mobile-bottom-nav__item--active"', $html);
        $this->assertStringContainsString('aria-label="Buka menu Discover Amaliah"', $html);
    }
}
