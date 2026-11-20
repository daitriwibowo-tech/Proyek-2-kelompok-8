<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProductWarranty extends Model
{
    use HasFactory;

    /**
     * Nama tabel yang terhubung dengan model.
     */
    protected $table = 'product_warranties';

    /**
     * Kolom-kolom yang dapat diisi secara massal.
     */
    protected $fillable = [
        'product_id',
        'product_warranty_category_id',
        'product_warranty_category',
        'warranty_percent_admin',
        'warranty_percent_client',
        'warranty_tc',
    ];

    /**
     * Relasi ke tabel products
     */
    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Relasi ke tabel product_warranty_categories
     */
    public function warrantyCategory()
    {
        return $this->belongsTo(ProductWarrantyCategory::class, 'product_warranty_category_id');
    }

    /**
     * Accessor pendukung untuk atribut lama product_warranty_category
     */
    public function getProductWarrantyCategoryAttribute()
    {
        return $this->attributes['product_warranty_category_id'] ?? $this->attributes['product_warranty_category'] ?? null;
    }
}