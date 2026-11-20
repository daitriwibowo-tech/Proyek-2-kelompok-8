<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProductCategory extends Model
{
    use HasFactory;

    /**
     * Nama tabel yang terkait dengan model ini.
     * (Opsional, karena Laravel secara otomatis menggunakan bentuk jamak bahasa Inggris dari nama kelas)
     *
     * @var string
     */
    protected $table = 'product_categories';

    /**
     * Kolom-kolom yang dapat diisi secara massal (Mass Assignable).
     *
     * @var array
     */
    protected $fillable = [
        'name',
    ];
}