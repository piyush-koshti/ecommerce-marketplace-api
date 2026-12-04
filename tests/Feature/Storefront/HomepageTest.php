<?php

namespace Tests\Feature\Storefront;

use Illuminate\Foundation\Testing\RefreshDatabase;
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

    public function test_homepage_accepts_a_product_search_query(): void
    {
        $response = $this->get('/?q=sample');

        $response->assertOk()
            ->assertSee('Search results')
            ->assertSee('sample');
    }
}