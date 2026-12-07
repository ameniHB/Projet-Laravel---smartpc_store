<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    use HasFactory;

    /**
     * Seul moyen de paiement proposé : espèces à la livraison.
     */
    public const string METHOD_CASH_ON_DELIVERY = 'cash_on_delivery';

    public const string STATUS_PENDING = 'pending';

    public const string STATUS_PAID = 'paid';

    public const string STATUS_CANCELLED = 'cancelled';

    /**
     * @var array<string, string>
     */
    public const array METHOD_LABELS = [
        self::METHOD_CASH_ON_DELIVERY => 'Espèces à la livraison',
    ];

    /**
     * @var array<string, string>
     */
    public const array STATUS_LABELS = [
        self::STATUS_PENDING => 'À encaisser à la livraison',
        self::STATUS_PAID => 'Payé',
        self::STATUS_CANCELLED => 'Annulé',
    ];

    protected $fillable = [
        'order_id',
        'reference',
        'payment_method',
        'amount',
        'status',
        'transaction_reference',
        'paid_at',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'paid_at' => 'datetime',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function methodLabel(): string
    {
        return self::METHOD_LABELS[$this->payment_method] ?? $this->payment_method;
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status] ?? $this->status;
    }
}
