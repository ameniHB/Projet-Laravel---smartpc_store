<?php

namespace App\Models;

use Database\Factories\OrderFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Order extends Model
{
    /** @use HasFactory<OrderFactory> */
    use HasFactory;

    public const string STATUS_PENDING = 'pending';

    public const string STATUS_CONFIRMED = 'confirmed';

    public const string STATUS_SHIPPED = 'shipped';

    public const string STATUS_DELIVERED = 'delivered';

    public const string STATUS_CANCELLED = 'cancelled';

    /**
     * Libellés français des statuts, dans l'ordre du cycle de vie.
     *
     * @var array<string, string>
     */
    public const array STATUS_LABELS = [
        self::STATUS_PENDING => 'En attente de confirmation',
        self::STATUS_CONFIRMED => 'Confirmée',
        self::STATUS_SHIPPED => 'Expédiée',
        self::STATUS_DELIVERED => 'Livrée',
        self::STATUS_CANCELLED => 'Annulée',
    ];

    /**
     * Transitions de statut autorisées.
     *
     * @var array<string, list<string>>
     */
    public const array STATUS_TRANSITIONS = [
        self::STATUS_PENDING => [self::STATUS_CONFIRMED, self::STATUS_CANCELLED],
        self::STATUS_CONFIRMED => [self::STATUS_SHIPPED, self::STATUS_CANCELLED],
        self::STATUS_SHIPPED => [self::STATUS_DELIVERED, self::STATUS_CANCELLED],
        self::STATUS_DELIVERED => [],
        self::STATUS_CANCELLED => [],
    ];

    protected $fillable = [
        'num',
        'date',
        'user_id',
        'status',
        'total',
        'shipping_name',
        'shipping_phone',
        'shipping_street',
        'shipping_city',
        'shipping_postal_code',
        'notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date' => 'date',
            'total' => 'decimal:2',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class)->withPivot(['quantity', 'unit_price'])->withTimestamps();
    }

    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class);
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status] ?? $this->status;
    }

    /**
     * Classe Bootstrap du badge de statut.
     */
    public function statusBadgeClass(): string
    {
        return match ($this->status) {
            self::STATUS_PENDING => 'text-bg-warning',
            self::STATUS_CONFIRMED => 'text-bg-info',
            self::STATUS_SHIPPED => 'text-bg-primary',
            self::STATUS_DELIVERED => 'text-bg-success',
            default => 'text-bg-secondary',
        };
    }

    /**
     * Statuts vers lesquels la commande peut passer.
     *
     * @return list<string>
     */
    public function allowedNextStatuses(): array
    {
        return self::STATUS_TRANSITIONS[$this->status] ?? [];
    }

    public function canTransitionTo(string $status): bool
    {
        return in_array($status, $this->allowedNextStatuses(), true);
    }

    /**
     * Le client peut annuler lui-même tant que la commande n'est pas confirmée.
     */
    public function isCancellableByCustomer(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function formattedTotal(): string
    {
        return number_format((float) $this->total, 3, ',', ' ').' DT';
    }
}
