<?php

namespace Tests\Feature;

use Tests\TestCase;

class PublicNavbarSpacingTest extends TestCase
{
    public function test_inner_pages_follow_the_fixed_navbar_height_without_changing_home_spacing(): void
    {
        $this->get(route('home'))->assertOk()
            ->assertSee('class="navbar-spacer "', false);

        $this->get('/kebijakan-privasi')->assertOk()
            ->assertSee('class="navbar-spacer navbar-spacer--inner"', false)
            ->assertSee('class="bg-[#76c442] hidden lg:block text-white"', false)
            ->assertSee('new ResizeObserver(syncSpacer).observe(header)', false);
    }
}
