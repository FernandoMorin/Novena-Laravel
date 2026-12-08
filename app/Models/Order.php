<?php

namespace App\Models;

use Database\Factories\OrderFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['user_id', 'total', 'status', 'address', 'latitude', 'longitude', 'phone', 'payment_status', 'mp_preference_id', 'mp_payment_id', 'paid_at'])]
class Order extends Model
{
    /** @use HasFactory<OrderFactory> */
    use HasFactory;

    /** Estado => color del badge de Bootstrap. */
    public const STATUSES = [
        'pendiente' => 'warning',
        'enviado' => 'info',
        'entregado' => 'success',
        'cancelado' => 'secondary',
    ];

    /** Estado del pago => color del badge de Bootstrap. */
    public const PAYMENT_STATUSES = [
        'pendiente' => 'warning',
        'aprobado' => 'success',
        'rechazado' => 'danger',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function isPaid(): bool
    {
        return $this->payment_status === 'aprobado';
    }

    /**
     * Marca el pedido como pagado con un pago aprobado de Mercado Pago, solo si el monto coincide.
     *
     * @param  array{id: int|string, transaction_amount: float|int}  $payment
     */
    public function markAsPaidWith(array $payment): bool
    {
        if (abs($payment['transaction_amount'] - $this->total) >= 0.01) {
            report(new \RuntimeException("Pago {$payment['id']} aprobado por {$payment['transaction_amount']} para el pedido #{$this->id} de {$this->total}."));

            return false;
        }

        return $this->update(['payment_status' => 'aprobado', 'mp_payment_id' => (string) $payment['id'], 'paid_at' => now()]);
    }

    /** Pedidos que cuentan como venta en el dashboard: pagados y no cancelados. */
    public function scopeCountedAsSale(Builder $query): void
    {
        $query->where('payment_status', 'aprobado')->where('status', '!=', 'cancelado');
    }

    protected function casts(): array
    {
        return [
            'total' => 'decimal:2',
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'paid_at' => 'datetime',
        ];
    }
}
