<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LandingContent extends Model
{
    use HasFactory;

    protected $table = 'landing_contents';

    protected $fillable = [
        'section_name',
        'title',
        'description',
        'icon_or_image',
        'order',
    ];
}
