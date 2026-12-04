<?php
namespace Tests\Feature\Storefront;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
class Phase810IncrementTest extends TestCase
{
    use RefreshDatabase;
    public function test_checkout_review_shell_renders(): void
    {
        $this->get('/checkout')->assertOk()->assertSee('data-checkout', false);
    }
    public function test_order_pages_render_without_exposing_order_data(): void
    {
        $this->get('/account/orders')->assertOk()->assertSee('data-orders', false);
        $this->get('/account/orders/123')->assertOk()->assertSee('data-order-id="123"', false);
        $this->getJson('/api/v1/orders/123')->assertUnauthorized();
    }
}
