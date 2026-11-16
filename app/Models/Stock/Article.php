<?php

namespace App\Models\Stock;

use App\Models\Admin\Product;
use App\Support\Stock\Qty;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Article de stock : matière première, consommable, produit fini ou fourniture.
 * La quantité totale n'est jamais stockée ici : elle est la somme des niveaux par emplacement.
 */
class Article extends Model
{
    public const TYPES = [
        'matiere_premiere' => 'Matière première',
        'consommable' => 'Consommable',
        'produit_fini' => 'Produit fini',
        'fourniture' => 'Fourniture',
    ];

    public const ETATS = ['normal' => 'Normal', 'a_commander' => 'À commander', 'bas' => 'Stock bas', 'rupture' => 'Rupture'];

    protected $table = 'stock_articles';

    protected $guarded = ['id', 'cmp', 'dernier_prix_achat'];

    protected $casts = [
        'actif' => 'boolean',
        'suivre_ventes' => 'boolean',
        'cmp' => 'integer',
        'dernier_prix_achat' => 'integer',
    ];

    /** Sous-requête SQL de la quantité totale (somme des niveaux). */
    private const SQL_TOTAL = '(SELECT COALESCE(SUM(n.quantite), 0) FROM stock_niveaux n WHERE n.article_id = stock_articles.id)';

    public function categorie()
    {
        return $this->belongsTo(Categorie::class, 'categorie_id');
    }

    public function uniteStock()
    {
        return $this->belongsTo(Unite::class, 'unite_stock_id');
    }

    public function uniteAchat()
    {
        return $this->belongsTo(Unite::class, 'unite_achat_id');
    }

    public function produit()
    {
        return $this->belongsTo(Product::class, 'produit_id');
    }

    public function niveaux()
    {
        return $this->hasMany(Niveau::class, 'article_id');
    }

    public function mouvements()
    {
        return $this->hasMany(Mouvement::class, 'article_id');
    }

    public function fournisseurs()
    {
        return $this->hasMany(FournisseurArticle::class, 'article_id');
    }

    public function nomenclature()
    {
        return $this->hasOne(Nomenclature::class, 'article_id');
    }

    public function libelleType(): string
    {
        return self::TYPES[$this->type] ?? $this->type;
    }

    /** Ajoute la colonne « stock_total » (quantité totale tous emplacements). */
    public function scopeAvecTotal(Builder $q): Builder
    {
        return $q->addSelect('stock_articles.*')->selectRaw(self::SQL_TOTAL . ' AS stock_total');
    }

    /**
     * Filtre par état (même définition que etat()) :
     *  rupture = total ≤ 0 pour un article surveillé (seuil ou point de commande renseigné) ;
     *  bas = 0 < total < seuil minimum ; à commander = total ≥ seuil et < point de commande ; sinon normal.
     */
    public function scopeEtat(Builder $q, string $etat): Builder
    {
        $total = self::SQL_TOTAL;
        $surveille = '(stock_articles.seuil_minimum > 0 OR stock_articles.point_commande > 0)';

        return match ($etat) {
            'rupture' => $q->whereRaw("$surveille AND $total <= 0"),
            'bas' => $q->whereRaw("$total > 0 AND stock_articles.seuil_minimum > 0 AND $total < stock_articles.seuil_minimum"),
            'a_commander' => $q->whereRaw("$total > 0 AND $total >= stock_articles.seuil_minimum AND stock_articles.point_commande > 0 AND $total < stock_articles.point_commande"),
            'normal' => $q->whereRaw("NOT ($surveille AND $total <= 0) AND NOT ($total > 0 AND stock_articles.seuil_minimum > 0 AND $total < stock_articles.seuil_minimum) AND NOT ($total > 0 AND $total >= stock_articles.seuil_minimum AND stock_articles.point_commande > 0 AND $total < stock_articles.point_commande)"),
            default => $q,
        };
    }

    /** Articles actifs en alerte (rupture, bas ou à commander). */
    public function scopeEnAlerte(Builder $q): Builder
    {
        $total = self::SQL_TOTAL;

        return $q->where('stock_articles.actif', true)
            ->whereRaw("(stock_articles.seuil_minimum > 0 OR stock_articles.point_commande > 0) AND ($total <= 0 OR $total < stock_articles.seuil_minimum OR $total < stock_articles.point_commande)");
    }

    /** État calculé en PHP pour une quantité totale donnée. */
    public function etatPour(string $total): string
    {
        $seuil = (string) $this->seuil_minimum;
        $point = (string) $this->point_commande;
        $surveille = Qty::estPositif($seuil) || Qty::estPositif($point);

        return match (true) {
            $surveille && ! Qty::estPositif($total) => 'rupture',
            Qty::estPositif($total) && Qty::estPositif($seuil) && Qty::cmp($total, $seuil) < 0 => 'bas',
            Qty::estPositif($total) && Qty::cmp($total, $seuil) >= 0 && Qty::estPositif($point) && Qty::cmp($total, $point) < 0 => 'a_commander',
            default => 'normal',
        };
    }

    public static function classeEtat(string $etat): string
    {
        return ['rupture' => 'adm-badge--danger', 'bas' => 'adm-badge--warning', 'a_commander' => 'adm-badge--info', 'normal' => 'adm-badge--success'][$etat] ?? '';
    }
}
