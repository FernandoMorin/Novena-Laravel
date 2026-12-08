@props(['status'])
<span class="badge text-bg-{{ \App\Models\Order::PAYMENT_STATUSES[$status] ?? 'secondary' }}">
    <i class="bi bi-credit-card me-1"></i>{{ ['pendiente' => 'Por pagar', 'aprobado' => 'Pagado', 'rechazado' => 'Pago rechazado'][$status] ?? $status }}
</span>
