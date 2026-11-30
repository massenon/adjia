<?php

namespace App\Console\Commands;

use App\Services\Deploy\CreationAdmin;
use App\Services\Deploy\PolitiqueMotDePasse;
use Illuminate\Console\Command;

class CreerAdminCommand extends Command
{
    protected $signature = 'adjia:creer-admin
        {email : Adresse e-mail de l\'administrateur}
        {--nom= : Nom affiché (par défaut : Administrateur)}
        {--generer : Génère un mot de passe aléatoire fort, affiché une seule fois}
        {--promouvoir : Si le compte existe déjà, le promouvoir administrateur (son mot de passe est conservé)}';

    protected $description = 'Crée un compte administrateur (rôle Super Admin). Le mot de passe est saisi en masqué ou généré : jamais passé en argument';

    public function handle(CreationAdmin $creation, PolitiqueMotDePasse $politique): int
    {
        $email = trim((string) $this->argument('email'));
        $erreurs = $creation->erreursEmail($email);
        if ($erreurs !== []) {
            $this->error('Adresse e-mail invalide.');

            return self::FAILURE;
        }

        $existant = $creation->utilisateur($email);
        if ($existant !== null) {
            if (! $this->option('promouvoir')) {
                $this->error('Un compte existe déjà avec cette adresse. Utiliser --promouvoir pour en faire un administrateur.');

                return self::FAILURE;
            }
            $creation->promouvoir($existant);
            $this->info('Compte promu administrateur (identifiant interne ' . $existant->id . '). Son mot de passe actuel est conservé.');

            return self::SUCCESS;
        }

        $generer = (bool) $this->option('generer');
        if (! $generer && ! $this->input->isInteractive()) {
            $this->error('Mode non interactif : ajouter --generer (le mot de passe ne se passe jamais en argument).');

            return self::FAILURE;
        }

        $motDePasse = $generer ? $politique->generer() : $this->saisirMotDePasse($politique);
        if ($motDePasse === null) {
            return self::FAILURE;
        }

        $user = $creation->creer($email, (string) ($this->option('nom') ?: 'Administrateur'), $motDePasse);
        $this->info('Administrateur créé (identifiant interne ' . $user->id . ', rôle ' . CreationAdmin::ROLE . ').');
        if ($generer) {
            $this->newLine();
            $this->line('Mot de passe généré (affiché UNE SEULE fois, à noter dans un gestionnaire de mots de passe) :');
            $this->line('  ' . $motDePasse);
            $this->comment('Le changer dès la première connexion.');
        }

        return self::SUCCESS;
    }

    private function saisirMotDePasse(PolitiqueMotDePasse $politique): ?string
    {
        $motDePasse = (string) $this->secret('Mot de passe (saisie masquée)');
        $erreurs = $politique->erreurs($motDePasse);
        if ($erreurs !== []) {
            $this->error('Mot de passe refusé : ' . implode(' ', $erreurs));

            return null;
        }
        if ($motDePasse !== (string) $this->secret('Confirmer le mot de passe')) {
            $this->error('Les deux saisies ne correspondent pas.');

            return null;
        }

        return $motDePasse;
    }
}
