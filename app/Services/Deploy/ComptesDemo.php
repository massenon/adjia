<?php

namespace App\Services\Deploy;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * Comptes de démonstration hérités du thème : détection (partagée avec le contrôle de production), analyse et suppression.
 * Les adresses et mots de passe ne sont jamais exposés : les comptes sont désignés par leur identifiant interne.
 */
class ComptesDemo
{
    /** Adresses des comptes de démonstration livrés avec le thème (user1 à user4, admin et superadmin chez gmail.com). */
    public const EMAILS_DEMO = '/^(user[1-4]|admin|superadmin)@gmail\.com$/i';

    public const NOMS_DEMO = ['William Smith', 'Roger Rover', 'John Doe'];

    /** Historique qui protège un utilisateur : [table, colonne, motif affiché]. */
    private const PROTECTIONS = [
        ['orders', 'User_Id', 'commandes'],
        ['fact_documents', 'created_by', 'factures pro forma'],
        ['fact_documents', 'updated_by', 'factures pro forma'],
        ['fact_paiements', 'created_by', 'factures pro forma'],
        ['fact_journal', 'user_id', 'factures pro forma'],
        ['caisse_ventes', 'caissier_id', 'ventes'],
        ['caisse_sessions', 'caissier_id', 'ventes'],
        ['caisse_sessions', 'cloturee_par', 'ventes'],
        ['caisse_retours', 'user_id', 'ventes'],
        ['caisse_mouvements', 'user_id', 'ventes'],
        ['caisse_journal', 'user_id', 'ventes'],
        ['blogs', 'user_id', 'articles'],
        ['crm_interactions', 'auteur_id', 'historique client'],
        ['compta_audit', 'user_id', 'comptabilité'],
    ];

    /** Protection via la fiche client CRM liée au compte : table => motif. */
    private const PROTECTIONS_CLIENT = ['devis_demandes' => 'devis', 'fact_documents' => 'factures pro forma', 'caisse_ventes' => 'ventes', 'formation_inscriptions' => 'inscriptions'];

    /** Données liées supprimées avec le compte : table => colonne. */
    private const DONNEES_LIEES = [
        'wishlists' => 'User_Id', 'compare_lists' => 'User_Id', 'product_reviews' => 'user_id', 'blog_comments' => 'User_Id',
        'abandoned_carts' => 'user_id', 'caisse_caissiers' => 'user_id', 'billings' => 'User_Id', 'shippings' => 'User_Id',
    ];

    public static function estDemo(?string $email, ?string $nom): bool
    {
        return preg_match(self::EMAILS_DEMO, (string) $email) === 1 || in_array($nom, self::NOMS_DEMO, true);
    }

    /**
     * Comptes de démonstration présents (source « users », ou « admins » : table héritée du thème, non utilisée pour la connexion).
     *
     * @return array<int, array{source: string, id: int, admin: bool}>
     */
    public function lister(): array
    {
        $comptes = [];
        foreach (['users', 'admins'] as $table) {
            if (! Schema::hasTable($table)) {
                continue;
            }
            $colonnes = $table === 'users' ? ['id', 'name', 'email', 'is_admin'] : ['id', 'name', 'email'];
            foreach (DB::table($table)->get($colonnes) as $u) {
                if (self::estDemo($u->email, $u->name)) {
                    $comptes[] = ['source' => $table, 'id' => (int) $u->id, 'admin' => $table === 'admins' || (int) $u->is_admin === 1];
                }
            }
        }

        return $comptes;
    }

    /**
     * @return array{supprimables: array, ignores: array<int, array{source: string, id: int, admin: bool, motifs: string[]}>, administrateurs_restants: int, liees: array<string, int>}
     */
    public function analyser(): array
    {
        $supprimables = [];
        $ignores = [];
        foreach ($this->lister() as $compte) {
            $motifs = $compte['source'] === 'users' ? $this->motifsDeProtection($compte['id']) : [];
            if ($motifs === []) {
                $supprimables[] = $compte;
            } else {
                $ignores[] = $compte + ['motifs' => $motifs];
            }
        }

        $ids = $this->idsUtilisateurs($supprimables);

        return [
            'supprimables' => $supprimables,
            'ignores' => $ignores,
            'administrateurs_restants' => DB::table('users')->where('is_admin', 1)->where('status', 1)->whereNotIn('id', $ids)->count(),
            'liees' => $this->compterLiees($ids),
        ];
    }

    /**
     * Supprime les comptes supprimables dans une transaction.
     *
     * @return array<string, int> compteurs (comptes et données liées supprimés)
     *
     * @throws \RuntimeException si cela supprimerait le dernier administrateur actif
     */
    public function supprimer(): array
    {
        $plan = $this->analyser();
        if ($plan['supprimables'] === []) {
            return ['utilisateurs' => 0, 'admins_theme' => 0, 'donnees_liees' => 0];
        }
        if ($plan['administrateurs_restants'] < 1) {
            throw new \RuntimeException('Cela supprimerait le dernier administrateur actif : créer d\'abord un autre administrateur (php artisan adjia:creer-admin).');
        }

        $ids = $this->idsUtilisateurs($plan['supprimables']);
        $idsAdmins = array_column(array_filter($plan['supprimables'], fn ($c) => $c['source'] === 'admins'), 'id');

        $compteurs = DB::transaction(function () use ($ids, $idsAdmins) {
            $liees = $this->supprimerLiees($ids);
            $nbAdmins = 0;
            if ($idsAdmins !== []) {
                $liees += DB::table('personal_access_tokens')->where('tokenable_type', 'App\\Models\\Admin')->whereIn('tokenable_id', $idsAdmins)->delete();
                $nbAdmins = DB::table('admins')->whereIn('id', $idsAdmins)->delete();
            }
            $nbUsers = $ids === [] ? 0 : DB::table('users')->whereIn('id', $ids)->delete();

            return ['utilisateurs' => $nbUsers, 'admins_theme' => $nbAdmins, 'donnees_liees' => $liees];
        });

        Log::info('adjia.comptes_demo_supprimes', $compteurs);

        return $compteurs;
    }

    /** @return string[] */
    private function motifsDeProtection(int $id): array
    {
        $motifs = [];
        foreach (self::PROTECTIONS as [$table, $colonne, $motif]) {
            if (Schema::hasTable($table) && DB::table($table)->where($colonne, $id)->exists()) {
                $motifs[$motif] = $motif;
            }
        }
        $clients = DB::table('crm_clients')->where('user_id', $id)->pluck('id');
        if ($clients->isNotEmpty()) {
            foreach (self::PROTECTIONS_CLIENT as $table => $motif) {
                if (Schema::hasTable($table) && DB::table($table)->whereIn('client_id', $clients)->exists()) {
                    $motifs[$motif] = $motif;
                }
            }
        }

        return array_values($motifs);
    }

    private function idsUtilisateurs(array $comptes): array
    {
        return array_column(array_filter($comptes, fn ($c) => $c['source'] === 'users'), 'id');
    }

    /** @return array<string, int> */
    private function compterLiees(array $ids): array
    {
        return array_map(fn ($requete) => $requete->count(), $this->requetesLiees($ids));
    }

    private function supprimerLiees(array $ids): int
    {
        $total = 0;
        foreach ($this->requetesLiees($ids) as $requete) {
            $total += $requete->delete();
        }
        if ($ids !== []) {
            DB::table('crm_clients')->whereIn('user_id', $ids)->update(['user_id' => null]);
            DB::table('crm_clients')->whereIn('responsable_id', $ids)->update(['responsable_id' => null]);
        }

        return $total;
    }

    /** @return array<string, \Illuminate\Database\Query\Builder> */
    private function requetesLiees(array $ids): array
    {
        if ($ids === []) {
            return [];
        }
        $requetes = [];
        foreach (self::DONNEES_LIEES as $table => $colonne) {
            if (Schema::hasTable($table)) {
                $requetes[$table] = DB::table($table)->whereIn($colonne, $ids);
            }
        }
        foreach (['model_has_roles', 'model_has_permissions'] as $table) {
            $requetes[$table] = DB::table($table)->where('model_type', 'App\\Models\\User')->whereIn('model_id', $ids);
        }
        $requetes['personal_access_tokens'] = DB::table('personal_access_tokens')->where('tokenable_type', 'App\\Models\\User')->whereIn('tokenable_id', $ids);
        $requetes['password_resets'] = DB::table('password_resets')->whereIn('email', DB::table('users')->whereIn('id', $ids)->pluck('email'));

        return $requetes;
    }
}
