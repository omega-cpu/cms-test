<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PageView extends Model
{
    protected $fillable = [
        'client_page_id',
        'ip',
        'user_agent',
        'visitor_hash',
        'session_id',
        'referer',
    ];

    public function page()
    {
        return $this->belongsTo(ClientPage::class, 'client_page_id');
    }
}
