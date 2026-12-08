<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class NovenaTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeders_create_the_demo_data(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->get('/')->assertOk()->assertSee('Visítanos')->assertSee('data-map', false);

        // <x-layout> hereda layouts/app (@extends/@yield): un solo documento con el título de la página.
        $html = $this->get('/productos')->assertSee('<title>Novena Studio · Tienda</title>', false)->getContent();
        $this->assertSame(1, substr_count($html, '<html'));
        $this->assertSame(4, Category::count());
        $this->assertSame(13, Product::count());
        $this->assertSame(3, User::firstWhere('email', 'user@novena.com')->orders()->count());
        $this->post('/login', ['email' => 'admin@novena.com', 'password' => 'admin123']);
        $this->get('/admin')->assertOk()->assertSee('Ventas del mes');
        $this->get('/admin/productos')->assertOk();
    }

    public function test_store_lists_only_active_products_and_filters_by_category(): void
    {
        $tazas = Category::factory()->create();
        Product::factory()->for($tazas)->create(['name' => 'Taza roja']);
        Product::factory()->create(['name' => 'Vaso azul']);
        Product::factory()->create(['name' => 'Oculto', 'is_active' => false]);

        $this->get('/productos')->assertOk()->assertSee('Taza roja')->assertSee('Vaso azul')->assertDontSee('Oculto');
        $this->get('/productos?cat='.$tazas->id)->assertSee('Taza roja')->assertDontSee('Vaso azul');
    }

    public function test_only_admins_can_open_the_admin_panel(): void
    {
        $this->get('/admin/productos')->assertForbidden();
        $this->actingAs(User::factory()->create())->get('/admin/pedidos')->assertForbidden();

        $this->actingAs(User::factory()->admin()->create());
        foreach (['/admin/productos', '/admin/categorias', '/admin/pedidos'] as $page) {
            $this->get($page)->assertOk();
        }

        // El administrador no compra: sin carrito ni "Mis pedidos".
        $this->get('/carrito')->assertForbidden();
        $this->get('/mis-pedidos')->assertForbidden();
        $this->post('/pedidos')->assertForbidden();
        $this->get('/perfil')->assertOk()->assertDontSee('Mis pedidos');
    }

    public function test_login_register_and_logout(): void
    {
        $user = User::factory()->create(['password' => 'secreto']);

        $this->post('/login', ['email' => $user->email, 'password' => 'mal'])->assertSessionHasErrorsIn('login', 'email');
        $this->assertGuest();

        $this->post('/login', ['email' => $user->email, 'password' => 'secreto'])
            ->assertCookieMissing(Auth::guard()->getRecallerName());
        $this->assertAuthenticatedAs($user);
        $this->post('/logout');

        // "Recordarme": cookie de larga duración con el remember_token.
        $this->post('/login', ['email' => $user->email, 'password' => 'secreto', 'remember' => '1'])
            ->assertCookie(Auth::guard()->getRecallerName());
        $this->assertNotNull($user->fresh()->remember_token);

        $this->post('/logout');
        $this->assertGuest();

        $this->post('/register', ['name' => 'Nuevo', 'email' => 'nuevo@novena.com', 'password' => '1234', 'password_confirmation' => '4321'])
            ->assertSessionHasErrorsIn('register', 'password');

        $this->post('/register', [
            'name' => 'Nuevo', 'email' => 'nuevo@novena.com', 'password' => '1234', 'password_confirmation' => '1234',
        ]);
        $this->assertAuthenticated();
        $this->assertSame('user', User::firstWhere('email', 'nuevo@novena.com')->role);
    }

    public function test_admin_creates_category_with_generated_slug(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $this->post('/admin/categorias', ['name' => 'Regalos Bonitos', 'is_active' => 'on'])->assertSessionHasNoErrors();

        $category = Category::firstWhere('slug', 'regalos-bonitos');
        $this->assertTrue($category->is_active);
        $this->assertSame(0, $category->display_order);

        $this->post('/admin/categorias', ['name' => 'Regalos bonitos'])->assertSessionHasErrors('slug');
    }

    public function test_admin_creates_product_with_image(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $category = Category::factory()->create();

        // PNG real de 1x1 para no depender de la extensión GD.
        $tmp = tempnam(sys_get_temp_dir(), 'img');
        file_put_contents($tmp, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg=='));

        $this->post('/admin/productos', [
            'name' => 'Termo', 'price' => 250, 'stock' => 8, 'category_id' => $category->id, 'is_active' => 'on',
            'image' => new UploadedFile($tmp, 'termo.png', 'image/png', null, true),
        ])->assertSessionHasNoErrors();

        $product = Product::firstWhere('name', 'Termo');
        $this->assertTrue($product->is_active);
        $this->assertFalse($product->is_featured);
        $this->assertSame(8, $product->stock);
        $this->assertFileExists(public_path($product->image_path));
        unlink(public_path($product->image_path));

        $this->post('/admin/productos', ['name' => 'Sin imagen', 'price' => 10, 'stock' => 1, 'category_id' => $category->id])
            ->assertSessionHasErrors('image');
    }

    public function test_admin_edits_product_and_its_stock(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $product = Product::factory()->create(['description' => 'Taza de cerámica']);

        $this->get("/admin/productos?edit={$product->id}")->assertOk()
            ->assertSee('value="'.$product->name.'"', false)
            ->assertSee('>Taza de cerámica</textarea>', false);

        $this->put("/admin/productos/{$product->id}", [
            'name' => 'Taza grande', 'price' => 150, 'stock' => 3, 'category_id' => $product->category_id,
        ])->assertSessionHasNoErrors();
        $product->refresh();
        $this->assertSame('Taza grande', $product->name);
        $this->assertSame(3, $product->stock);
        $this->assertFalse($product->is_active);

        $this->put("/admin/productos/{$product->id}", ['name' => 'X', 'price' => 0, 'stock' => 1, 'category_id' => $product->category_id])
            ->assertSessionHasErrors('price');

        $this->patch("/admin/productos/{$product->id}/stock", ['stock' => 40])->assertSessionHasNoErrors();
        $this->assertSame(40, $product->fresh()->stock);
        $this->patch("/admin/productos/{$product->id}/stock", ['stock' => -1])->assertSessionHasErrors('stock');
    }

    public function test_deleting_a_product_only_deactivates_it(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $product = Product::factory()->create();

        $this->delete("/admin/productos/{$product->id}");
        $this->assertModelExists($product);
        $this->assertFalse($product->fresh()->is_active);
        $this->get('/admin/productos?estado=baja')->assertSee($product->name);
        $this->get('/admin/productos?estado=activos')->assertDontSee($product->name);

        $this->patch("/admin/productos/{$product->id}/reactivar");
        $this->assertTrue($product->fresh()->is_active);
    }

    public function test_deleting_a_category_keeps_its_products(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $product = Product::factory()->create();
        $category = $product->category;

        $this->delete("/admin/categorias/{$category->id}")->assertRedirect('/admin/categorias');

        $this->assertModelMissing($category);
        $this->assertNull($product->fresh()->category_id);
    }
}
