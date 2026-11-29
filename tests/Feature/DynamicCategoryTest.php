<?php

namespace Tests\Feature;

use App\Models\Channel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DynamicCategoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_navbar_follows_database_order_and_active_state(): void
    {
        Channel::create(['name' => 'Belakang', 'slug' => 'belakang', 'sort_order' => 9, 'is_active' => true, 'show_in_menu' => true]);
        Channel::create(['name' => 'Depan', 'slug' => 'depan', 'sort_order' => 1, 'is_active' => true, 'show_in_menu' => true]);
        Channel::create(['name' => 'Nonaktif', 'slug' => 'nonaktif', 'sort_order' => 0, 'is_active' => false, 'show_in_menu' => true]);
        Channel::create(['name' => 'Tanpa menu', 'slug' => 'tanpa-menu', 'sort_order' => 2, 'is_active' => true, 'show_in_menu' => false]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSeeInOrder(['DEPAN', 'BELAKANG'])
            ->assertDontSee('NONAKTIF')
            ->assertDontSee('TANPA MENU');
    }
}
