<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FormationFaq extends Model
{
    protected $guarded = [];

    public function formation()
    {
        return $this->belongsTo(Formation::class);
    }
}
