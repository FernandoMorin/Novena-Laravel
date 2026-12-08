<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use OpenSpout\Reader\XLSX\Reader;
use Tests\TestCase;

class ExportTest extends TestCase
{
    use RefreshDatabase;

    /** @var list<string> Hojas del último .xlsx leído. */
    private array $sheets = [];

    /** @return list<list<mixed>> Filas del .xlsx descargado. */
    private function rows(TestResponse $response): array
    {
        $reader = new Reader;
        $reader->open($response->baseResponse->getFile()->getPathname());
        $rows = [];
        foreach ($reader->getSheetIterator() as $sheet) {
            foreach ($sheet->getRowIterator() as $row) {
                $rows[] = $row->toArray();
            }
            $this->sheets[] = $sheet->getName();
        }
        $reader->close();

        return $rows;
    }

    public function test_products_excel_uses_the_list_filters(): void
    {
        Product::factory()->create(['name' => 'Taza roja', 'price' => 150, 'stock' => 7]);
        Product::factory()->create(['name' => 'Vaso azul']);
        Product::factory()->create(['name' => 'Taza vieja', 'is_active' => false]);
        $this->actingAs(User::factory()->almacen()->create());

        $response = $this->get('/admin/productos/exportar/xlsx?q=Taza&estado=activos')->assertOk()->assertDownload('productos-'.now()->format('Y-m-d').'.xlsx');
        $rows = $this->rows($response);

        $this->assertSame(['ID', 'Producto', 'Categoría', 'Precio', 'Stock', 'Estado', 'Destacado'], $rows[0]);
        $this->assertCount(2, $rows);
        $this->assertEquals(['Taza roja', 150, 7, 'Activo'], [$rows[1][1], $rows[1][3], $rows[1][4], $rows[1][5]]);
    }

    public function test_orders_excel_uses_the_status_filter_and_is_restricted(): void
    {
        $sent = Order::factory()->paid()->create(['status' => 'enviado', 'total' => 300, 'address' => 'Av. Carranza 100']);
        Order::factory()->create();

        $this->actingAs(User::factory()->almacen()->create())->get('/admin/pedidos/exportar/xlsx')->assertForbidden();

        $this->actingAs(User::factory()->ventas()->create());
        $rows = $this->rows($this->get('/admin/pedidos/exportar/xlsx?estado=enviado')->assertOk());

        $this->assertCount(2, $rows);
        $this->assertEquals([$sent->id, $sent->user->email, 300, 'enviado', 'aprobado', 'Av. Carranza 100'],
            [$rows[1][0], $rows[1][3], $rows[1][5], $rows[1][6], $rows[1][7], $rows[1][8]]);
    }

    public function test_dashboard_pdf_downloads_for_staff_only(): void
    {
        Order::factory()->paid()->create(['total' => 300]);

        $this->actingAs(User::factory()->create())->get('/admin/reporte.pdf')->assertForbidden();

        $response = $this->actingAs(User::factory()->admin()->create())->get('/admin/reporte.pdf')
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf')
            ->assertDownload('reporte-novena-'.now()->format('Y-m-d').'.pdf');
        $this->assertStringStartsWith('%PDF', $response->getContent());

        $this->actingAs(User::factory()->almacen()->create())->get('/admin/reporte.pdf')->assertOk();
    }

    public function test_dashboard_excel_has_one_sheet_per_section_by_role(): void
    {
        $taza = Product::factory()->create(['name' => 'Taza', 'stock' => 0]);
        $order = Order::factory()->paid()->create(['total' => 300]);
        $order->items()->create(['product_id' => $taza->id, 'product_name' => 'Taza', 'price' => 150, 'quantity' => 2]);

        $this->actingAs(User::factory()->create())->get('/admin/reporte.xlsx')->assertForbidden();

        $rows = $this->rows($this->actingAs(User::factory()->admin()->create())->get('/admin/reporte.xlsx')
            ->assertOk()->assertDownload('reporte-novena-'.now()->format('Y-m-d').'.xlsx'));
        $this->assertSame(['Indicadores', 'Ventas 30 días', 'Más vendidos', 'Últimos pedidos', 'Por reabastecer'], $this->sheets);
        $this->assertEquals(['Ventas del mes', 300], $rows[1]);
        $this->assertContains(['Taza', 2], $rows);

        $this->sheets = [];
        $this->rows($this->actingAs(User::factory()->almacen()->create())->get('/admin/reporte.xlsx')->assertOk());
        $this->assertSame(['Indicadores', 'Más vendidos', 'Por reabastecer'], $this->sheets);
    }

    public function test_lists_also_export_to_pdf(): void
    {
        Product::factory()->create();
        Order::factory()->paid()->create(['status' => 'enviado']);
        $this->actingAs(User::factory()->admin()->create());

        foreach (['productos', 'pedidos'] as $list) {
            $response = $this->get("/admin/{$list}/exportar/pdf")->assertOk()
                ->assertHeader('content-type', 'application/pdf')
                ->assertDownload("{$list}-".now()->format('Y-m-d').'.pdf');
            $this->assertStringStartsWith('%PDF', $response->getContent());
        }

        $this->get('/admin/pedidos/exportar/csv')->assertNotFound();
        $this->actingAs(User::factory()->ventas()->create())->get('/admin/productos/exportar/pdf')->assertForbidden();
    }
}
