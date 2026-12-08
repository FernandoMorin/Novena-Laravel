<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;

/**
 * Checkout Pro de Mercado Pago por su API REST (sin SDK).
 * shortcut: el pago se confirma cuando el cliente regresa al sitio; agregar el webhook (notification_url)
 * cuando el sitio tenga URL pública, para enterarse aunque el cliente cierre la pestaña.
 */
class MercadoPago
{
    private const API = 'https://api.mercadopago.com';

    /** Crea la preferencia de pago del pedido y regresa la URL de Mercado Pago a la que se manda al cliente. */
    public function checkoutUrl(Order $order): string
    {
        $preference = $this->http()->post(self::API.'/checkout/preferences', [
            'items' => $order->items->map(fn (OrderItem $item) => [
                'id' => (string) $item->product_id,
                'title' => $item->product_name,
                'quantity' => $item->quantity,
                'unit_price' => (float) $item->price,
                'currency_id' => 'MXN',
            ])->values()->all(),
            'external_reference' => (string) $order->id,
            'back_urls' => [
                'success' => route('payments.return'),
                'pending' => route('payments.return'),
                'failure' => route('payments.return', ['external_reference' => $order->id]),
            ],
            // Mercado Pago rechaza el regreso automático a localhost; solo se activa con el sitio publicado en https.
            ...str_starts_with(route('payments.return'), 'https://') ? ['auto_return' => 'approved'] : [],
        ])->throw()->json();

        $order->update(['mp_preference_id' => $preference['id']]);

        return config('services.mercadopago.sandbox')
            ? $preference['sandbox_init_point'] ?? $preference['init_point']
            : $preference['init_point'];
    }

    /**
     * Consulta un pago directamente en Mercado Pago (nunca se confía en lo que trae la URL de regreso).
     *
     * @return array{status: string, external_reference: ?string, transaction_amount: float|int}
     */
    public function payment(string $id): array
    {
        return $this->http()->get(self::API.'/v1/payments/'.urlencode($id))->throw()->json();
    }

    /**
     * Busca el pago aprobado de un pedido por su external_reference. Sirve aunque el cliente no haya regresado
     * al sitio. Solo cuenta pagos posteriores al pedido, por si la BD se reinició y los IDs se repiten.
     *
     * @return array{id: int, status: string, external_reference: ?string, transaction_amount: float|int}|null
     */
    public function approvedPaymentFor(Order $order): ?array
    {
        $results = $this->http()->get(self::API.'/v1/payments/search', [
            'external_reference' => (string) $order->id,
            'status' => 'approved',
        ])->throw()->json('results', []);

        return collect($results)->first(fn (array $payment) => strtotime($payment['date_created']) >= $order->created_at->getTimestamp());
    }

    private function http(): PendingRequest
    {
        return Http::withToken((string) config('services.mercadopago.access_token'))->acceptJson()->timeout(15);
    }
}
