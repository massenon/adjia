<?php

namespace App\Models\Chat;

use Illuminate\Database\Eloquent\Model;

class ChatMessage extends Model
{
    public $timestamps = false;

    protected $table = 'chat_messages';

    protected $fillable = [
        'conversation_id', 'role', 'contenu', 'mode', 'score', 'sans_reponse', 'article_id', 'meta', 'vote',
        'tokens_entree', 'tokens_sortie', 'created_at',
    ];

    protected $casts = ['meta' => 'array', 'sans_reponse' => 'boolean', 'score' => 'float', 'created_at' => 'datetime'];

    public function conversation()
    {
        return $this->belongsTo(ChatConversation::class, 'conversation_id');
    }
}
