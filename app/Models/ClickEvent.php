<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ClickEvent extends Model
{
    public const TYPES = ['whatsapp', 'call', 'email', 'cta', 'product', 'other'];

    public $timestamps = false;

    protected $fillable = ['type', 'label', 'target', 'page', 'product_id', 'visitor', 'device', 'created_at'];

    protected $casts = ['created_at' => 'datetime'];
}
