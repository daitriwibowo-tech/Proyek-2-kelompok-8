<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    use HasFactory;

    /**
     * Kolom-kolom yang dapat diisi secara massal (Mass Assignable).
     */
    protected $fillable = [
        'iot_type_id',
        'product_category_id',
        'name',
        'min_qty',
        'unit_id',
        'buy_price',
        'sell_price',
        'installation_cost_id',
        'weight',
        'warranty_duration',
        'description',
        'is_visible',
        'video_url',
    ];

    /**
     * Get short description for card
     */
    public function getShortDescriptionAttribute()
    {
        if (str_contains($this->name, 'SP-R')) {
            return 'Sensor pemantau kondisi gabah & lingkungan penyimpanan.';
        }
        if (str_contains($this->name, 'SP-HA')) {
            return 'Sensor pemantau proses pengeringan gabah.';
        }
        return $this->description ? substr($this->description, 0, 100) . '...' : 'Produk IoT berkualitas untuk monitoring pertanian.';
    }

    /* 
    |--------------------------------------------------------------------------
    | Relasi Antar Tabel (Disarankan)
    |--------------------------------------------------------------------------
    */

    public function productCategory()
    {
        return $this->belongsTo(ProductCategory::class);
    }

    public function unit()
    {
        return $this->belongsTo(Unit::class);
    }

    public function installationCost()
    {
        return $this->belongsTo(InstallationCost::class);
    }

    public function iotType()
    {
        return $this->belongsTo(IotType::class);
    }

    public function stock()
    {
        return $this->hasOne(ProductStock::class);
    }

    public function stockOpnames()
    {
        return $this->hasMany(ProductStockOpname::class);
    }

    public function photos()
    {
        return $this->hasMany(ProductPhoto::class);
    }

    public function warranties()
    {
        return $this->hasMany(ProductWarranty::class);
    }
}