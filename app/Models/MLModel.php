<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MLModel extends Model
{
    use HasFactory;

    protected $table = 'models';
    
    protected $fillable = [
        'name',
        'is_default'
    ];

    protected $casts = [
        'is_default' => 'boolean'
    ];

    // Get default model from admin
    public static function getAdminDefault()
    {
        return self::where('is_default', true)->first();
    }

    // Get model for specific client (always fallback to admin default since client selection is removed)
    public static function getDefaultForClient($clientId)
    {
        return self::getAdminDefault();
    }
}