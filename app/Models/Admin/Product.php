<?php

namespace App\Models\Admin;

use App\Models\ProductReview;
use Cviebrock\EloquentSluggable\Sluggable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    use HasFactory, Sluggable;
    protected $fillable=[
        'Category_Id',
        'Brand_Id',
        'en_Product_Name',
        'en_Product_Slug',
        'en_About',
        'ItemTag',
        'Price',
        'Discount',
        'Discount_Price',
        'price_from',
        'prix_a_partir_de',
        'Quantity',
        'Sold',
        'Primary_Image',
        'Image2',
        'Image3',
        'Image4',
        'Image5',
        'Featured_Product',
        'Best_Selling',
        'New_Arrival',
        'On_Sale',
        'Status',
        'en_Description',
        'fr_Description',
        'en_ShippingReturn',
        'en_AdditionalInformation',
        'Voucher',
        'digital_type',
        'digital_file',
        'digital_link',
        'license_name',
        'license_key',
        'affiliate_link',
        'type',
    ];
    /**
     * Return the sluggable configuration array for this model.
     *
     * @return array
     */
    public function sluggable(): array
    {
        return [
            'en_Product_Slug' => [
                'source' => 'en_Product_Name'
            ],
            'fr_Product_Slug' => [
                'source' => 'fr_Product_Name'
            ],
        ];
    }
    /**
     * Produit « sur demande » : prix à 0, non achetable en ligne. Seul le devis (ou WhatsApp) permet de le commander.
     */
    public function isOnRequest(): bool
    {
        return (float) $this->Price <= 0;
    }

    /** Réalisations liées à ce produit (toutes, publiées ou non), dans l'ordre choisi. */
    public function realisations()
    {
        return $this->belongsToMany(\App\Models\Realisation::class, 'product_realisation')
            ->withPivot('ordre')->orderBy('product_realisation.ordre')->orderBy('realisations.id');
    }

    /** Vidéos de réalisation publiées liées à ce produit : vide = aucune section sur la fiche. */
    public function realisationsLiees()
    {
        return $this->realisations->filter(fn ($r) => $r->publie && $r->type === 'video')->values();
    }

    /** Produit sur demande avec un prix de départ affichable (« À partir de N FCFA »). */
    public function hasStartingPrice(): bool
    {
        return (int) $this->prix_a_partir_de > 0;
    }

    /** « À partir de 200 000 FCFA », ou null si aucun prix de départ n'est renseigné. */
    public function startingPriceLabel(): ?string
    {
        return $this->hasStartingPrice() ? __('À partir de') . ' ' . currencyConverter($this->prix_a_partir_de) : null;
    }

    /** Offre JSON-LD pour un prix de départ (AggregateOffer : prix minimum, sans prix ferme). Null sans prix de départ. */
    public function startingPriceOffer(): ?array
    {
        return $this->hasStartingPrice()
            ? ['@type' => 'AggregateOffer', 'lowPrice' => (string) (int) $this->prix_a_partir_de, 'priceCurrency' => 'XOF', 'offerCount' => 1]
            : null;
    }

    /** Une enseigne : catégorie « Enseigne… » ou adresse commençant par « enseigne ». */
    public function isEnseigne(): bool
    {
        $categorie = $this->category ? \Illuminate\Support\Str::ascii(mb_strtolower((string) $this->category->fr_Category_Name)) : '';

        return str_contains($categorie, 'enseigne') || str_starts_with((string) $this->en_Product_Slug, 'enseigne');
    }

    /**
     * Délai de livraison annoncé : enseignes 7 à 14 jours (fabrication sur mesure), trophées et tous les autres produits 2 à 5 jours.
     * Remplace le réglage global « estimating_delivery », conservé comme repli côté administration.
     */
    public function deliveryEstimate(): string
    {
        return $this->isEnseigne() ? __('7 à 14 jours') : __('2 à 5 jours');
    }

    public function category(){
        return $this->belongsTo(Category::class,'Category_Id');
    }
    public function brand(){
        return $this->belongsTo(Brand::class,'Brand_Id');
    }


    public function colors()
    {
        return $this->belongsToMany(Color::class, 'color_product');
    }
    public function sizes()
    {
        return $this->belongsToMany(Size::class, 'size_product');
    }

    public function product_tags()
    {
        return $this->hasMany(ProductTag::class, 'product_id');
    }

    public function product_reviews()
    {
        // Avis publiés uniquement (après modération) : fiche produit, moyennes et données structurées.
        return $this->hasMany(ProductReview::class, 'product_id')->approved();
    }
}
