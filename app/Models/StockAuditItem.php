<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockAuditItem extends Model
{
    protected $fillable = [
        'stock_audit_id',
        'product_id',
        'product_name',
        'sku',
        'unit',
        'allow_fraction',
        'system_quantity',
        'physical_quantity',
        'difference',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'allow_fraction' => 'boolean',
            'system_quantity' => 'decimal:3',
            'physical_quantity' => 'decimal:3',
            'difference' => 'decimal:3',
        ];
    }

    public function stockAudit(): BelongsTo
    {
        return $this->belongsTo(StockAudit::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
