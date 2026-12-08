<?php

namespace App\Http\Controllers;

use App\Http\Requests\CheckoutRequest;
use App\Models\Order;
use App\Models\Product;
use App\Services\Cart;
use App\Services\MercadoPago;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function index(Request $request): View
    {
        $orders = $request->user()->orders()->withCount('items')->latest()->paginate(10);

        return view('orders.index', ['orders' => $orders]);
    }

    public function show(Order $order, MercadoPago $mercadoPago): View
    {
        // Si pagó y no regresó al sitio (en localhost Mercado Pago no regresa solo), se revisa al abrir el pedido.
        if (! $order->isPaid() && $order->mp_preference_id && $order->status !== 'cancelado') {
            try {
                $payment = $mercadoPago->approvedPaymentFor($order);
                if ($payment) {
                    $order->markAsPaidWith($payment);
                }
            } catch (ConnectionException|RequestException $e) {
                report($e);
            }
        }

        return view('orders.show', ['order' => $order->load('items.product')]);
    }

    /** Paso previo al pedido: resumen del carrito y datos de entrega con mapa. */
    public function create(Cart $cart): View|RedirectResponse
    {
        $items = $cart->items();

        if ($items->isEmpty()) {
            return redirect()->route('cart.index')->with('status', 'Tu carrito está vacío.');
        }

        return view('checkout', [
            'items' => $items,
            'total' => $items->sum('subtotal'),
            'studio' => config('services.studio'),
        ]);
    }

    /** Convierte el carrito en un pedido con su dirección de entrega. */
    public function store(CheckoutRequest $request, Cart $cart, MercadoPago $mercadoPago): RedirectResponse
    {
        $items = $cart->items();

        if ($items->isEmpty()) {
            return redirect()->route('cart.index')->with('status', 'Tu carrito está vacío.');
        }

        // Pedido y renglones se guardan juntos: si algo falla no queda un pedido a medias.
        $order = DB::transaction(function () use ($request, $items) {
            // El WHERE stock >= cantidad hace el descuento atómico: dos pedidos simultáneos no pueden vender la misma pieza.
            foreach ($items as $item) {
                $taken = Product::whereKey($item->product->id)->where('stock', '>=', $item->quantity)->decrement('stock', $item->quantity);

                if (! $taken) {
                    throw ValidationException::withMessages([
                        'quantity' => "Solo quedan {$item->product->stock} piezas de «{$item->product->name}».",
                    ]);
                }
            }

            $order = $request->user()->orders()->create([...$request->validated(), 'total' => $items->sum('subtotal')]);

            $order->items()->createMany($items->map(fn ($item) => [
                'product_id' => $item->product->id,
                'product_name' => $item->product->name,
                'price' => $item->product->price,
                'quantity' => $item->quantity,
            ])->all());

            return $order;
        });

        $cart->clear();

        // Siguiente paso: pagar en Mercado Pago (si falla la conexión, el pedido queda registrado por pagar).
        return app(PaymentController::class)->pay($order, $mercadoPago);
    }
}
