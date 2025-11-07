<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PageVersion extends Model
{
    protected $fillable = [
        'client_page_id',
        'version',
        'snapshot_json',
        'created_by',
        'note',
    ];

    protected $casts = [
        'snapshot_json' => 'array',
    ];

    public function page()
    {
        return $this->belongsTo(ClientPage::class, 'client_page_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
