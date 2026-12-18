<?php

namespace Tests\Feature;

use Tests\TestCase;

class FloatingToolsTest extends TestCase
{
    public function test_floating_tools_are_flat_and_keep_their_actions(): void
    {
        $view = $this->view('partials.floating-tools', [
            'whatsappNumber' => '6285649011449',
            'whatsappMessage' => 'Halo sekolah',
        ]);

        $view->assertSee('fl-float-btn--ai')
            ->assertSee(asset('assets/image/chatbot-mascot.svg'))
            ->assertSee('fl-float-btn--whatsapp')
            ->assertSee("new CustomEvent('open-ai-chat')", false)
            ->assertSee('https://wa.me/6285649011449?text=Halo+sekolah', false)
            ->assertSee(route('public.traffic.index'))
            ->assertSee('Tanya AI')
            ->assertSee('WhatsApp')
            ->assertSee('Traffic Web')
            ->assertSee('opacity: 0;', false)
            ->assertSee('.fl-sub-item:hover .fl-sub-label', false)
            ->assertSee('.fl-sub-item:focus-visible .fl-sub-label', false)
            ->assertSee('aria-label="Hubungi via WhatsApp"', false)
            ->assertSee('aria-label="Statistik Kunjungan"', false)
            ->assertSee('box-shadow: none;', false)
            ->assertSee('filter: none;', false)
            ->assertSee(':focus-visible', false)
            ->assertDontSee('linear-gradient', false)
            ->assertDontSee('drop-shadow', false)
            ->assertDontSee('flHalo', false)
            ->assertDontSee('fl-launcher-btn', false)
            ->assertDontSee('x-show="open"', false)
            ->assertDontSee('translateY', false);
    }

    public function test_back_to_top_button_moves_to_the_side_on_phones(): void
    {
        $this->get('/kebijakan-privasi')->assertOk()
            ->assertSee('public-back-to-top-wrap fixed left-1/2 -translate-x-1/2', false)
            ->assertSee('bottom: calc(106px + env(safe-area-inset-bottom, 0px))', false)
            ->assertSee('right: 16px;', false)
            ->assertSee('aria-label="Kembali ke atas"', false);
    }
}
