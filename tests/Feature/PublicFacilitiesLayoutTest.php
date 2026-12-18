<?php

namespace Tests\Feature;

use App\Models\Facility;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class PublicFacilitiesLayoutTest extends TestCase
{
    use DatabaseTransactions;

    public function test_facility_summary_cards_are_hidden_but_filters_and_list_remain(): void
    {
        Facility::create([
            'name' => 'Ruang Praktik Uji',
            'description' => 'Ruang belajar siswa.',
            'type' => 'Akademik',
            'publisher' => 'Sekolah',
        ]);

        $this->get(route('public.facilities.index'))->assertOk()
            ->assertDontSee('Total Fasilitas')
            ->assertSee('Ruang Praktik Uji')
            ->assertSee('class="fc-tabs mb-8"', false);
    }
}
