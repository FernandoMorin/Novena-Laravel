<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProductRequest;
use App\Models\Category;
use App\Models\Product;
use App\Services\ExcelExport;
use App\Services\PdfExport;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ProductController extends Controller
{
    /** Lista con filtros; ?nuevo=1 o ?edit={id} abren el modal del formulario. */
    public function index(Request $request): View
    {
        $products = $this->filtered($request)->paginate(15)->withQueryString();

        $editing = $request->filled('edit') ? Product::findOrFail($request->integer('edit')) : null;

        return view('admin.products', [
            'products' => $products,
            'categories' => Category::orderBy('display_order')->orderBy('name')->get(),
            'editing' => $editing,
            'showModal' => $editing !== null || $request->boolean('nuevo'),
        ]);
    }

    /** Los productos de la lista (con los mismos filtros) en Excel o PDF. */
    public function export(Request $request, string $format): BinaryFileResponse|Response
    {
        $filename = 'productos-'.now()->format('Y-m-d').'.'.$format;
        $headers = ['ID', 'Producto', 'Categoría', 'Precio', 'Stock', 'Estado', 'Destacado'];
        $rows = $this->filtered($request)->get()->map(fn (Product $product) => [
            $product->id,
            $product->name,
            $product->category?->name ?? 'Sin categoría',
            (float) $product->price,
            $product->stock,
            $product->is_active ? 'Activo' : 'Dado de baja',
            $product->is_featured ? 'Sí' : 'No',
        ]);

        return $format === 'pdf'
            ? PdfExport::table($filename, 'Productos', $headers, $rows)
            : ExcelExport::download($filename, $headers, $rows);
    }

    public function store(ProductRequest $request): RedirectResponse
    {
        $product = Product::create([
            ...$request->safe()->except('image'),
            'image_path' => $this->saveImage($request->file('image')),
        ]);

        return redirect()->route('admin.products.index')->with('status', "«{$product->name}» se creó correctamente.");
    }

    public function update(ProductRequest $request, Product $product): RedirectResponse
    {
        $data = $request->safe()->except('image');

        if ($request->hasFile('image')) {
            $data['image_path'] = $this->saveImage($request->file('image'));
        }

        $product->update($data);

        return redirect()->route('admin.products.index')->with('status', "«{$product->name}» se actualizó.");
    }

    public function updateStock(Request $request, Product $product): RedirectResponse
    {
        $product->update($request->validate(['stock' => ['required', 'integer', 'min:0', 'max:100000']]));

        return back()->with('status', "Stock de «{$product->name}»: {$product->stock}.");
    }

    /** Baja lógica: el producto deja de verse en la tienda pero sigue en la BD y en los pedidos. */
    public function destroy(Product $product): RedirectResponse
    {
        $product->update(['is_active' => false]);

        return back()->with('status', "«{$product->name}» se dio de baja.");
    }

    public function restore(Product $product): RedirectResponse
    {
        $product->update(['is_active' => true]);

        return back()->with('status', "«{$product->name}» se reactivó.");
    }

    /** Filtros de la lista: búsqueda por nombre, categoría y estado (activos / dados de baja). */
    private function filtered(Request $request): Builder
    {
        return Product::with('category')
            ->when($request->filled('q'), fn ($query) => $query->where('name', 'like', '%'.$request->input('q').'%'))
            ->when($request->filled('cat'), fn ($query) => $query->where('category_id', $request->integer('cat')))
            ->when($request->input('estado') === 'activos', fn ($query) => $query->where('is_active', true))
            ->when($request->input('estado') === 'baja', fn ($query) => $query->where('is_active', false))
            ->latest('id');
    }

    /** Guarda la imagen en public/uploads y regresa la ruta relativa que va en la BD. */
    private function saveImage(UploadedFile $file): string
    {
        $name = $file->hashName();
        $file->move(public_path('uploads'), $name);

        return 'uploads/'.$name;
    }
}
