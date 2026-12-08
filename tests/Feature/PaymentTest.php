<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PaymentTest extends TestCase
{
    use RefreshDatabase;

    private function fakePayment(array $payment): void
    {
        Http::fake(['api.mercadopago.com/v1/payments/*' => Http::response($payment)]);
    }

    public function test_checkout_sends_the_customer_to_mercado_pago_with_database_prices(): void
    {
        $user = User::factory()->create();
        $taza = Product::factory()->create(['name' => 'Taza', 'price' => 120]);
        $this->actingAs($user)->post("/carrito/{$taza->id}", ['quantity' => 2]);

        $this->post('/pedidos', ['address' => 'Av. Carranza 100', 'latitude' => 22.15, 'longitude' => -100.98])
            ->assertRedirect('https://sandbox.mercadopago.com.mx/checkout/v1/redirect?pref_id=pref-123');

        $order = $user->orders()->sole();
        $this->assertSame('pref-123', $order->mp_preference_id);
        $this->assertSame('pendiente', $order->payment_status);
        Http::assertSent(fn (Request $request) => $request['external_reference'] === (string) $order->id
            && $request['items'][0]['unit_price'] === 120.0
            && $request['items'][0]['quantity'] === 2
            && $request['items'][0]['currency_id'] === 'MXN');
    }

    public function test_approved_payment_marks_the_order_as_paid(): void
    {
        $order = Order::factory()->create(['total' => 240]);
        $this->fakePayment(['id' => 999, 'status' => 'approved', 'external_reference' => (string) $order->id, 'transaction_amount' => 240]);

        $this->actingAs($order->user)->get('/pagos/retorno?payment_id=999')->assertRedirect(route('orders.show', $order));

        $order->refresh();
        $this->assertTrue($order->isPaid());
        $this->assertSame('999', $order->mp_payment_id);
        $this->assertNotNull($order->paid_at);
    }

    public function test_payment_is_not_trusted_when_it_does_not_match_the_order(): void
    {
        $order = Order::factory()->create(['total' => 240]);

        // Monto distinto.
        $this->fakePayment(['id' => 1, 'status' => 'approved', 'external_reference' => (string) $order->id, 'transaction_amount' => 1]);
        $this->actingAs($order->user)->get('/pagos/retorno?payment_id=1');
        $this->assertFalse($order->fresh()->isPaid());
    }

    public function test_payment_of_another_customers_order_is_rejected(): void
    {
        $order = Order::factory()->create(['total' => 240]);
        $this->fakePayment(['id' => 2, 'status' => 'approved', 'external_reference' => (string) $order->id, 'transaction_amount' => 240]);

        $this->actingAs(User::factory()->create())->get('/pagos/retorno?payment_id=2')->assertNotFound();
        $this->assertFalse($order->fresh()->isPaid());
    }

    public function test_rejected_payment_and_retry(): void
    {
        $order = Order::factory()->create(['total' => 240]);
        $this->fakePayment(['id' => 3, 'status' => 'rejected', 'external_reference' => (string) $order->id, 'transaction_amount' => 240]);

        $this->actingAs($order->user)->get('/pagos/retorno?payment_id=3');
        $this->assertSame('rechazado', $order->fresh()->payment_status);

        $this->get("/mis-pedidos/{$order->id}")->assertSee('Pagar con Mercado Pago');
        $this->post("/mis-pedidos/{$order->id}/pagar")->assertRedirect('https://sandbox.mercadopago.com.mx/checkout/v1/redirect?pref_id=pref-123');
    }

    public function test_cancelled_checkout_returns_to_the_order(): void
    {
        $order = Order::factory()->create();

        $this->actingAs($order->user)->get("/pagos/retorno?payment_id=null&external_reference={$order->id}")
            ->assertRedirect(route('orders.show', $order));
        $this->assertSame('pendiente', $order->fresh()->payment_status);
    }

    public function test_opening_the_order_detects_a_payment_made_without_returning(): void
    {
        $order = Order::factory()->create(['total' => 180, 'mp_preference_id' => 'pref-123']);
        Http::fake(['api.mercadopago.com/v1/payments/search*' => Http::response(['results' => [
            ['id' => 55, 'status' => 'approved', 'external_reference' => (string) $order->id, 'transaction_amount' => 180, 'date_created' => now()->addMinute()->toIso8601String()],
        ]])]);

        $this->actingAs($order->user)->get("/mis-pedidos/{$order->id}")->assertOk()->assertSee('Pagado');
        $this->assertTrue($order->fresh()->isPaid());
    }

    public function test_customer_who_did_not_return_can_verify_the_payment(): void
    {
        $order = Order::factory()->create(['total' => 180, 'mp_preference_id' => 'pref-123']);
        $old = ['id' => 1, 'status' => 'approved', 'external_reference' => (string) $order->id, 'transaction_amount' => 180, 'date_created' => now()->subYear()->toIso8601String()];
        $new = ['id' => 191850353494, 'status' => 'approved', 'external_reference' => (string) $order->id, 'transaction_amount' => 180, 'date_created' => now()->addMinute()->toIso8601String()];

        // Solo existe un pago viejo (de antes de reiniciar la BD): no cuenta.
        Http::fake(['api.mercadopago.com/v1/payments/search*' => Http::sequence()->push(['results' => [$old]])->push(['results' => [$old, $new]])]);

        // Al abrir el pedido se revisa solo; como el único pago es viejo, sigue sin pagar y se ofrece el botón.
        $this->actingAs($order->user)->get("/mis-pedidos/{$order->id}")->assertSee('Ya pagué, verificar pago');
        $this->assertFalse($order->fresh()->isPaid());

        $this->post("/mis-pedidos/{$order->id}/verificar-pago")->assertRedirect(route('orders.show', $order));
        $this->assertTrue($order->fresh()->isPaid());
        $this->assertSame('191850353494', $order->fresh()->mp_payment_id);
    }
}
