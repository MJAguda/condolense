<?php

namespace App\Models;

use Database\Factories\SaleFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Sale extends Model
{
    /** @use HasFactory<SaleFactory> */
    use HasFactory;

    protected $fillable = [
        'user_id',
        'lead_id',
        'client_name',
        'project_name',
        'unit_type',
        'units_sold',
        'tcp_per_unit',
        'commission_rate',
        'incentive_per_unit',
        'commission_amount',
        'grand_total',
    ];

    protected function casts(): array
    {
        return [
            'units_sold' => 'integer',
            'tcp_per_unit' => 'decimal:2',
            'commission_rate' => 'decimal:4',
            'incentive_per_unit' => 'decimal:2',
            'commission_amount' => 'decimal:2',
            'grand_total' => 'decimal:2',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }

    public static function computeAmounts(float $tcpPerUnit, int $unitsSold, float $commissionRate, float $incentivePerUnit): array
    {
        $commissionAmount = $tcpPerUnit * $unitsSold * $commissionRate;
        $grandTotal = $commissionAmount + ($incentivePerUnit * $unitsSold);

        return compact('commissionAmount', 'grandTotal');
    }

    public function unitTypeLabel(): string
    {
        return match ($this->unit_type) {
            'studio' => 'Studio',
            '1br' => '1BR',
            '2br' => '2BR',
            '3br' => '3BR',
            default => 'Other',
        };
    }
}
