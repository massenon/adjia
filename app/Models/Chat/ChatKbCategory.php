<?php

namespace App\Models\Chat;

use Illuminate\Database\Eloquent\Model;

class ChatKbCategory extends Model
{
    protected $table = 'chat_kb_categories';

    protected $fillable = ['nom', 'slug', 'ordre'];

    public function articles()
    {
        return $this->hasMany(ChatKbArticle::class, 'categorie_id');
    }
}
