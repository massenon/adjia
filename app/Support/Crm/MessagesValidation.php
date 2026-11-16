<?php

namespace App\Support\Crm;

/**
 * Messages de validation en français pour le module CRM
 * (la langue du panneau admin étant forcée en anglais par le middleware en.locale).
 */
class MessagesValidation
{
    public static function messages(): array
    {
        return [
            'required' => 'Le champ « :attribute » est obligatoire.',
            'max.string' => 'Le champ « :attribute » ne doit pas dépasser :max caractères.',
            'min.string' => 'Le champ « :attribute » doit contenir au moins :min caractères.',
            'min.numeric' => 'Le champ « :attribute » doit être supérieur ou égal à :min.',
            'max.numeric' => 'Le champ « :attribute » doit être inférieur ou égal à :max.',
            'min.integer' => 'Le champ « :attribute » doit être supérieur ou égal à :min.',
            'max.integer' => 'Le champ « :attribute » doit être inférieur ou égal à :max.',
            'max.file' => 'Le fichier ne doit pas dépasser :max Ko.',
            'max.array' => 'Le champ « :attribute » ne doit pas contenir plus de :max éléments.',
            'email' => 'Le champ « :attribute » doit être une adresse e-mail valide.',
            'in' => 'La valeur choisie pour « :attribute » est invalide.',
            'integer' => 'Le champ « :attribute » doit être un nombre entier.',
            'numeric' => 'Le champ « :attribute » doit être un nombre.',
            'date' => 'Le champ « :attribute » n’est pas une date valide.',
            'exists' => 'La valeur choisie pour « :attribute » est introuvable.',
            'unique' => 'Cette valeur existe déjà pour « :attribute ».',
            'regex' => 'Le format du champ « :attribute » est invalide.',
            'boolean' => 'Le champ « :attribute » est invalide.',
            'array' => 'Le champ « :attribute » est invalide.',
            'file' => 'Le fichier envoyé est invalide.',
            'mimes' => 'Le fichier doit être au format CSV.',
            'mimetypes' => 'Le fichier doit être au format CSV.',
        ];
    }

    public static function attributs(): array
    {
        return [
            'nom' => 'nom',
            'entreprise' => 'entreprise',
            'telephone' => 'téléphone',
            'whatsapp' => 'WhatsApp',
            'email' => 'e-mail',
            'adresse' => 'adresse',
            'ville' => 'ville',
            'source' => 'source',
            'statut' => 'statut',
            'etiquettes' => 'étiquettes',
            'notes' => 'notes',
            'responsable_id' => 'responsable',
            'consentement_newsletter' => 'consentement newsletter',
            'client_id' => 'client',
            'titre' => 'titre',
            'montant' => 'montant',
            'etape' => 'étape',
            'probabilite' => 'probabilité',
            'date_cloture_prevue' => 'date de clôture prévue',
            'order_id' => 'commande',
            'type' => 'type',
            'resume' => 'résumé',
            'date_interaction' => 'date',
            'canal' => 'canal',
            'echeance' => 'échéance',
            'message' => 'message',
            'opportunite_id' => 'opportunité',
            'fichier' => 'fichier',
        ];
    }
}
