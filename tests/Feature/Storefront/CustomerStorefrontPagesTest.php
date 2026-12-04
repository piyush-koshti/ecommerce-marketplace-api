<?php

namespace Tests\Feature\Storefront;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerStorefrontPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_catalogue_and_product_discovery_page_renders(): void
    {
        $this->get('/products')->assertOk()->assertSee('Discover products');
    }

    public function test_customer_authentication_pages_render(): void
    {
        $this->get('/account/login')->assertOk()->assertSee('Welcome back');
        $this->get('/account/register')->assertOk()->assertSee('Create your account');
        $this->get('/account/forgot-password')->assertOk()->assertSee('Reset your password');
    }

    public function test_cart_and_wishlist_pages_render(): void
    {
        $this->get('/cart')->assertOk()->assertSee('Your shopping bag');
        $this->get('/wishlist')->assertOk()->assertSee('Your wishlist');
    }
}
