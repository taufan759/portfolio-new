<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PageView extends Model
{
    public $timestamps = false;

    protected $fillable = ['path', 'locale', 'visitor', 'referrer', 'source', 'country', 'device', 'browser', 'os', 'js_ok', 'interacted', 'has_lang', 'agent'];

    protected $casts = ['created_at' => 'datetime'];
}
