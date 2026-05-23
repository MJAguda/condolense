<?php

namespace App\Models;

use Database\Factories\UnitFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Unit extends Model
{
    /** @use HasFactory<UnitFactory> */
    use HasFactory;

    protected $fillable = [
        'project_id',
        'unit_type',
        'floor_area',
        'floor_number',
        'building',
        'unit_number',
        'total_contract_price',
        'payment_scheme',
        'monthly_amortization',
        'downpayment',
        'downpayment_terms',
        'status',
        'raw_text',
        'ai_extracted',
        'ai_approved',
    ];

    protected function casts(): array
    {
        return [
            'floor_area' => 'decimal:2',
            'total_contract_price' => 'decimal:2',
            'monthly_amortization' => 'decimal:2',
            'downpayment' => 'decimal:2',
            'floor_number' => 'integer',
            'ai_extracted' => 'boolean',
            'ai_approved' => 'boolean',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function isAvailable(): bool
    {
        return $this->status === 'available';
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
