<?php

namespace App\Models\Chat;

use App\Models\Crm\Client;
use Illuminate\Database\Eloquent\Model;

class ChatConversation extends Model
{
    public const STATUTS = ['ouverte' => 'Ouverte', 'transferee' => 'Transférée', 'resolue' => 'Résolue', 'abandonnee' => 'Abandonnée'];

    protected $table = 'chat_conversations';

    protected $fillable = ['uuid', 'statut', 'client_id', 'ip_hash', 'nb_messages', 'mode', 'notes', 'etiquettes', 'derniere_activite_at'];

    protected $casts = ['etiquettes' => 'array', 'derniere_activite_at' => 'datetime', 'nb_messages' => 'integer'];

    public function messages()
    {
        return $this->hasMany(ChatMessage::class, 'conversation_id')->orderBy('id');
    }

    public function client()
    {
        return $this->belongsTo(Client::class, 'client_id')->withTrashed();
    }
}
