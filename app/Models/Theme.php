<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Theme extends Model
{
    protected $fillable = [
        'key',
        'name',
        'primary_color',
        'secondary_color',
        'background_color',
        'text_color',
        'is_default',
    ];

    protected $casts = [
        'is_default' => 'boolean',
    ];

    public function clientPages()
    {
        return $this->hasMany(ClientPage::class);
    }
}
