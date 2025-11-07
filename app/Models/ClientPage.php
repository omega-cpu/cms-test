<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ClientPage extends Model
{
    protected $fillable = [
        'user_id',
        'theme_id',
        'slug',
        'title',
        'content_json',
        'color_overrides',
        'logo_path',
        'background_image_path',
        'is_published',
        'published_at',
        'preview_token',
        'is_in_menu',
    ];

    protected $casts = [
        'content_json' => 'array',
        'color_overrides' => 'array',
        'is_published' => 'boolean',
        'published_at' => 'datetime',
        'is_in_menu' => 'boolean',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function theme()
    {
        return $this->belongsTo(Theme::class);
    }

    public function versions()
    {
        return $this->hasMany(PageVersion::class);
    }

    public function views()
    {
        return $this->hasMany(PageView::class);
    }
}
