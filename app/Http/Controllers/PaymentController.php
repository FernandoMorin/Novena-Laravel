<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\MercadoPago;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    /** Manda al cliente a pagar en Mercado Pago (al crear el pedido o desde "Pagar ahora"). */
    public function pay(Order $order, MercadoPago $mercadoPago): RedirectResponse
    {
        if ($order->isPaid() || $order->status === 'cancelado') {
            return redirect()->route('orders.show', $order);
        }

        try {
            return redirect()->away($mercadoPago->checkoutUrl($order->load('items')));
        } catch (ConnectionException|RequestException $e) {
            report($e);

            return redirect()->route('orders.show', $order)
                ->with('status', 'No pudimos conectar con Mercado Pago. Intenta pagar de nuevo en unos minutos.');
        }
    }

    /** Regreso desde Mercado Pago: se verifica el pago con su API antes de marcar el pedido. */
    public function callback(Request $request, MercadoPago $mercadoPago): RedirectResponse
    {
        $paymentId = $request->input('payment_id');

        if (! $paymentId || $paymentId === 'null') {
            $order = $request->user()->orders()->find($request->input('external_reference'));

            return $order
                ? redirect()->route('orders.show', $order)->with('status', 'El pago no se completó. Puedes intentarlo de nuevo.')
                : redirect()->route('orders.index');
        }

        try {
            $payment = $mercadoPago->payment($paymentId);
        } catch (ConnectionException|RequestException $e) {
            report($e);

            return redirect()->route('orders.index')->with('status', 'No pudimos verificar tu pago. Revisa tu pedido en unos minutos.');
        }

        // Solo pedidos propios: el external_reference viene de Mercado Pago, pero el pago podría ser de otra cuenta.
        $order = $request->user()->orders()->findOrFail($payment['external_reference'] ?? 0);

        if ($order->isPaid()) {
            return redirect()->route('orders.show', $order);
        }

        if ($payment['status'] === 'approved') {
            return $this->markAsPaid($order, $payment);
        }

        if (in_array($payment['status'], ['rejected', 'cancelled'], true)) {
            $order->update(['payment_status' => 'rechazado', 'mp_payment_id' => $paymentId]);

            return redirect()->route('orders.show', $order)->with('status', 'Mercado Pago rechazó el pago. Puedes intentarlo con otro método.');
        }

        return redirect()->route('orders.show', $order)->with('status', 'Tu pago está en proceso; te avisaremos cuando se confirme.');
    }

    /** "Ya pagué": busca el pago en Mercado Pago para cuando el cliente no regresó al sitio después de pagar. */
    public function verify(Order $order, MercadoPago $mercadoPago): RedirectResponse
    {
        if ($order->isPaid()) {
            return redirect()->route('orders.show', $order);
        }

        try {
            $payment = $mercadoPago->approvedPaymentFor($order);
        } catch (ConnectionException|RequestException $e) {
            report($e);

            return back()->with('status', 'No pudimos conectar con Mercado Pago. Intenta de nuevo en unos minutos.');
        }

        return $payment
            ? $this->markAsPaid($order, $payment)
            : back()->with('status', 'Todavía no vemos un pago aprobado para este pedido.');
    }

    /** @param  array{id: int|string, transaction_amount: float|int}  $payment */
    private function markAsPaid(Order $order, array $payment): RedirectResponse
    {
        return $order->markAsPaidWith($payment)
            ? redirect()->route('orders.show', $order)->with('status', '¡Pago recibido! Tu pedido #'.$order->id.' está pagado.')
            : redirect()->route('orders.show', $order)->with('status', 'No pudimos confirmar tu pago. Contáctanos con tu número de pedido.');
    }
}
