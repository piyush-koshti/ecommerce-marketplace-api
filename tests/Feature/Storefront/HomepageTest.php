<?php

namespace Tests\Feature\Storefront;

use App\Models\Category;
use Tests\RefreshDatabase;
use Tests\TestCase;

class HomepageTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_homepage_is_rendered(): void
    {
        $response = $this->get('/');

        $response->assertOk()
            ->assertViewIs('storefront.home')
            ->assertSee('Explore categories')
            ->assertSee('Featured finds')
            ->assertSee('New arrivals');
    }

    public function test_navigation_only_links_to_active_children_of_active_roots(): void
    {
        $parent = Category::create(['name' => 'Library', 'slug' => 'library', 'is_active' => true]);
        Category::create(['parent_id' => $parent->id, 'name' => 'Visible section', 'slug' => 'visible-section', 'is_active' => true]);
        Category::create(['parent_id' => $parent->id, 'name' => 'Hidden section', 'slug' => 'hidden-section', 'is_active' => false]);

        $this->get('/')->assertOk()->assertSee('Visible section')->assertDontSee('Hidden section');
        $parent->update(['is_active' => false]);
        $this->get('/')->assertOk()->assertDontSee('Visible section');
    }

    public function test_homepage_accepts_a_product_search_query(): void
    {
        $response = $this->get('/?q=sample');

        $response->assertOk()
            ->assertSee('Search results')
            ->assertSee('sample');
    }
}
