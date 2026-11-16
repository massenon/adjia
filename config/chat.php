<?php

/**
 * Assistant de chat (docs/CHAT.md). Les valeurs ci-dessous sont les défauts : l'administration les remplace
 * (table chat_parametres). La clé d'API n'existe QUE dans l'environnement (ANTHROPIC_API_KEY), jamais en base.
 */
return [
    'defaults' => [
        'actif' => '1',
        'mode' => 'retrieval',
        'modele' => 'claude-haiku-5-5',
        'quota_ia_quotidien' => '200',
        'seuil_confiance' => '0.5',
        'accueil' => 'Bonjour, je suis l’assistant d’ADJIA Company. Posez-moi une question sur nos produits, les devis, la commande ou la livraison.',
        'retention_jours' => '90',
    ],

    'anthropic' => [
        'key' => env('ANTHROPIC_API_KEY'),
        'url' => 'https://api.anthropic.com/v1/messages',
        'version' => '2023-06-01',
        'timeout' => 12,
        'max_tokens' => 400,
        // Tarif indicatif en USD par million de jetons (modèle rapide par défaut) : sert uniquement à l'estimation affichée.
        'prix_entree' => 0.10,
        'prix_sortie' => 0.50,
    ],

    'max_message' => 500,
    'historique_ia' => 6,
    'max_resultats' => 3,
    'cache_secondes' => 600,
];
