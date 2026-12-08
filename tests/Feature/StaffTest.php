<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StaffTest extends TestCase
{
    use RefreshDatabase;

    public function test_each_role_only_reaches_its_modules(): void
    {
        $access = [
            'admin' => ['/admin' => 200, '/admin/productos' => 200, '/admin/categorias' => 200, '/admin/pedidos' => 200, '/admin/usuarios' => 200, '/carrito' => 403],
            'ventas' => ['/admin' => 200, '/admin/productos' => 403, '/admin/categorias' => 403, '/admin/pedidos' => 200, '/admin/usuarios' => 403, '/carrito' => 403],
            'almacen' => ['/admin' => 200, '/admin/productos' => 200, '/admin/categorias' => 403, '/admin/pedidos' => 403, '/admin/usuarios' => 403, '/carrito' => 403],
            'user' => ['/admin' => 403, '/admin/productos' => 403, '/admin/pedidos' => 403, '/carrito' => 200],
        ];

        foreach ($access as $role => $pages) {
            $this->actingAs(User::factory()->create(['role' => $role]));
            foreach ($pages as $page => $status) {
                $this->get($page)->assertStatus($status);
            }
        }
    }

    public function test_almacen_adjusts_stock_but_cannot_edit_products(): void
    {
        $product = Product::factory()->create(['stock' => 3]);
        $this->actingAs(User::factory()->almacen()->create());

        $this->get('/admin/productos')->assertOk()->assertDontSee('Nuevo producto')->assertDontSee('Dar de baja');
        $this->patch("/admin/productos/{$product->id}/stock", ['stock' => 30])->assertSessionHasNoErrors();
        $this->assertSame(30, $product->fresh()->stock);

        $this->delete("/admin/productos/{$product->id}")->assertForbidden();
        $this->put("/admin/productos/{$product->id}", ['name' => 'X', 'price' => 1, 'stock' => 1, 'category_id' => $product->category_id])->assertForbidden();
    }

    public function test_ventas_only_ships_paid_orders(): void
    {
        $unpaid = Order::factory()->create();
        $paid = Order::factory()->paid()->create();
        $this->actingAs(User::factory()->ventas()->create());

        $this->patch("/admin/pedidos/{$unpaid->id}", ['status' => 'enviado'])->assertSessionHasErrors('status');
        $this->assertSame('pendiente', $unpaid->fresh()->status);

        $this->patch("/admin/pedidos/{$paid->id}", ['status' => 'enviado']);
        $this->assertSame('enviado', $paid->fresh()->status);
    }

    public function test_admin_manages_users_but_not_itself(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);

        $this->post('/admin/usuarios', ['name' => 'Ana', 'email' => 'ana@novena.com', 'password' => '1234', 'role' => 'almacen'])->assertSessionHasNoErrors();
        $ana = User::firstWhere('email', 'ana@novena.com');
        $this->assertSame('almacen', $ana->role);
        $this->assertTrue(password_verify('1234', $ana->password));

        $this->post('/admin/usuarios', ['name' => 'X', 'email' => 'x@novena.com', 'password' => '1234', 'role' => 'jefe'])->assertSessionHasErrors('role');

        $this->patch("/admin/usuarios/{$ana->id}", ['role' => 'ventas']);
        $this->assertSame('ventas', $ana->fresh()->role);

        $this->patch("/admin/usuarios/{$admin->id}", ['role' => 'user'])->assertSessionHasErrors('role');
        $this->delete("/admin/usuarios/{$admin->id}")->assertSessionHasErrors('role');
        $this->assertSame('admin', $admin->fresh()->role);

        $customer = Order::factory()->create()->user;
        $this->delete("/admin/usuarios/{$customer->id}")->assertSessionHasErrors('role');
        $this->assertModelExists($customer);

        $this->delete("/admin/usuarios/{$ana->id}");
        $this->assertModelMissing($ana);
    }

    public function test_dashboard_shows_sales_and_stock_alerts(): void
    {
        $taza = Product::factory()->create(['name' => 'Taza', 'stock' => 0]);
        $order = Order::factory()->paid()->create(['total' => 300]);
        Order::factory()->create(['total' => 777]); // sin pagar: no cuenta como venta
        $order->items()->create(['product_id' => $taza->id, 'product_name' => 'Taza', 'price' => 150, 'quantity' => 2]);
        Order::factory()->create(['total' => 999, 'status' => 'cancelado']);

        $this->actingAs(User::factory()->admin()->create());
        $this->get('/admin')->assertOk()
            ->assertSee('Exportar PDF')
            ->assertSee('$300.00')
            ->assertDontSee('$1,299.00')
            ->assertDontSee('$1,077.00')
            ->assertSee('Agotado');

        $this->actingAs(User::factory()->almacen()->create());
        $this->get('/admin')->assertOk()->assertSee('Por reabastecer')->assertDontSee('Ventas del mes');
    }
}
