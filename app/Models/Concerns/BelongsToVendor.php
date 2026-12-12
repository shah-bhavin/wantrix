<?php

namespace App\Models\Concerns;

use App\Models\Vendor;
use App\Support\VendorContext;
use Illuminate\Database\Eloquent\Builder;

/**
 * Put this on every model that belongs to ONE business.
 *  - Reading: only rows of the current business are returned (fails closed: no business = no rows).
 *  - Creating: vendor_id is filled automatically.
 * This is what keeps one business from ever seeing another business's data.
 */
trait BelongsToVendor
{
    protected static function bootBelongsToVendor(): void
    {
        static::addGlobalScope('vendor', function (Builder $query) {
            $column = $query->getModel()->getTable().'.vendor_id';
            if ($id = VendorContext::id()) {
                $query->where($column, $id);
            } elseif (! VendorContext::bypassed()) {
                $query->whereRaw('1 = 0');
            }
        });

        static::creating(function ($model) {
            if (! $model->vendor_id && ($id = VendorContext::id())) {
                $model->vendor_id = $id;
            }
        });
    }

    public function vendor()
    {
        return $this->belongsTo(Vendor::class);
    }
}
