<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProductSize extends Model
{
    use HasFactory;

    /**
     * Sizes an admin can stock on a product (one stock box each on the admin
     * product form), in display order. Adding a size here is all it takes to
     * offer it: the admin form, validation and storefront ordering all read
     * from this list.
     */
    public const SIZES = ['XS', 'S', 'M', 'L', 'XL', 'XXL', 'XXXL'];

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
