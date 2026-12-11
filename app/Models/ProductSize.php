<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProductSize extends Model
{
    use HasFactory;

    /**
     * Sizes an admin can stock on a product (one stock box each on the admin
     * product form). Adding a size here is all it takes to offer it: the admin
     * form, validation and storefront all read from this list.
     */
    public const SIZES = ['S', 'M', 'L', 'XL', 'XXL', 'XXXL'];

    /**
     * Storefront display order — SIZES plus legacy sizes (XS) that may still
     * exist on older products. Unknown sizes sort after these.
     */
    public const DISPLAY_ORDER = ['XS', 'S', 'M', 'L', 'XL', 'XXL', 'XXXL'];

    protected $fillable = [
        'product_id',
        'size',
        'stock'
    ];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}
