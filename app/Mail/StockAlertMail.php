<?php

namespace App\Mail;

/**
 * Récapitulatif des alertes de stock et d'achats (stock bas, prix à renégocier, bons de commande en retard).
 * Message de service interne : pas de désinscription. Les données sont de simples tableaux (aucun modèle sérialisé).
 */
class StockAlertMail extends BrandedMail
{
    private const TITRES = ['article' => 'Articles à réapprovisionner', 'prix' => 'Prix fournisseur à renégocier', 'bon' => 'Bons de commande en retard'];

    /** @param array<string, array{type: string, etat: string, id: int, route: string, libelle: string, detail: string}> $alertes */
    public function __construct(public array $alertes)
    {
    }

    protected function template(): string
    {
        return 'alerte-stock';
    }

    protected function subjectLine(): string
    {
        return 'Stock : ' . count($this->alertes) . ' alerte' . (count($this->alertes) > 1 ? 's' : '') . ' à traiter';
    }

    protected function preheader(): string
    {
        return 'Articles sous leur seuil, prix à renégocier et commandes fournisseur en retard.';
    }

    protected function data(): array
    {
        $groupes = [];
        foreach ($this->alertes as $alerte) {
            $groupes[$alerte['type']][] = [
                'libelle' => $alerte['libelle'],
                'detail' => $alerte['detail'],
                'url' => route($alerte['route'], $alerte['id']),
            ];
        }

        return [
            'groupes' => collect(self::TITRES)->map(fn (string $titre, string $type) => ['titre' => $titre, 'lignes' => $groupes[$type] ?? []])->filter(fn ($g) => $g['lignes'] !== [])->values()->all(),
            'ctaUrl' => route('admin.stock.reappro.index'),
            'ctaLabel' => 'Ouvrir la liste à réapprovisionner',
        ];
    }
}
