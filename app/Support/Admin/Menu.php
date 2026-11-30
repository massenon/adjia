<?php

namespace App\Support\Admin;

use App\Services\Stock\StockAlertService;
use Illuminate\Contracts\Auth\Access\Authorizable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/**
 * Menu latéral de l'administration, organisé par métier.
 *
 * Chaque entrée : label, route (+ params), permissions (au moins une suffit, vide = tous les admins),
 * motifs de routes pour l'état actif (match) et éventuellement des sous-entrées (children).
 * Voir docs/ADMIN.md pour ajouter une page.
 */
class Menu
{
    private const SEO_PAGES = [
        'home' => 'Accueil', 'about-us' => 'À propos', 'contact' => 'Contact', 'blog' => 'Blog',
        'all-products' => 'Produits', 'cart' => 'Panier', 'checkout' => 'Paiement', 'wishlist' => 'Favoris',
        'compare' => 'Comparateur', 'sign-in' => 'Connexion', 'sign-up' => 'Inscription',
        'forget-password' => 'Mot de passe oublié', 'reset-password' => 'Réinitialisation',
    ];

    private const ORDER_STATUSES = [
        'all' => 'Toutes', 'pending' => 'En attente', 'processing' => 'En préparation',
        'shipped' => 'Expédiées', 'delivered' => 'Livrées', 'returned' => 'Retournées',
    ];

    /** @return array<int, array<string, mixed>> */
    public static function definition(): array
    {
        $children = fn (array $labels, string $route) => array_map(
            fn ($slug, $label) => ['label' => $label, 'route' => $route, 'params' => [$slug], 'slug' => $slug],
            array_keys($labels),
            $labels
        );

        return [
            ['id' => 'tableau-de-bord', 'label' => 'Tableau de bord', 'icon' => 'fa-gauge-high', 'route' => 'admin.dashboard', 'match' => ['admin.dashboard']],

            ['id' => 'boutique', 'label' => 'Boutique', 'icon' => 'fa-store', 'items' => [
                ['label' => 'Produits', 'route' => 'admin.product', 'can' => ['product-list'], 'match' => ['admin.product', 'admin.product.create', 'admin.product.edit', 'admin.product.active', 'admin.product.inactive', 'admin.*.product.create']],
                ['label' => 'Catégories', 'route' => 'admin.category', 'can' => ['category-list'], 'match' => ['admin.category', 'admin.category.*']],
                ['label' => 'Marques / occasions', 'route' => 'admin.brand', 'can' => ['brand-list'], 'match' => ['admin.brand', 'admin.brand.*']],
                ['label' => 'Étiquettes produits', 'route' => 'admin.product.tag', 'can' => ['product-create', 'product-edit'], 'match' => ['admin.product.tag', 'admin.product.tag.*']],
                ['label' => 'Étiquettes d’article', 'route' => 'admin.item.tag', 'can' => ['product-create', 'product-edit'], 'match' => ['admin.item.tag', 'admin.item.tag.*']],
                ['label' => 'Couleurs', 'route' => 'admin.product.color', 'can' => ['product-list'], 'match' => ['admin.product.color', 'admin.product.color.*']],
                ['label' => 'Tailles', 'route' => 'admin.product.size', 'can' => ['product-list'], 'match' => ['admin.product.size', 'admin.product.size.*']],
            ]],

            ['id' => 'ventes', 'label' => 'Ventes', 'icon' => 'fa-cart-shopping', 'items' => [
                ['label' => 'Commandes', 'route' => 'admin.orders', 'params' => ['all'], 'can' => ['order-list'], 'match' => ['admin.orders', 'admin.order.*', 'admin.order_*', 'admin.digital_product_send'], 'children' => $children(self::ORDER_STATUSES, 'admin.orders')],
                ['label' => 'Facturation pro forma', 'route' => 'admin.facturation.dashboard', 'can' => ['facturation-dashboard', 'facturation-list'], 'match' => ['admin.facturation.*']],
                ['label' => 'Caisse', 'route' => 'admin.caisse.dashboard', 'can' => ['caisse-voir', 'caisse-vendre', 'caisse-rapports'], 'match' => ['admin.caisse.*']],
                ['label' => 'Transactions', 'route' => 'admin.transactions', 'can' => ['transaction-list'], 'match' => ['admin.transactions']],
                ['label' => 'Passerelles de paiement', 'route' => 'admin.payment_gateway_list', 'can' => ['payment-gateway-list'], 'match' => ['admin.payment_gateway_*']],
                ['label' => 'Coupons', 'route' => 'admin.coupon', 'can' => ['coupon-list'], 'match' => ['admin.coupon', 'admin.coupon.*']],
                ['label' => 'Frais de livraison', 'route' => 'admin.country_dc_list', 'can' => ['delivery-charge-list'], 'match' => ['admin.country_dc_*', 'admin.*delivery*']],
                ['label' => 'Taxes', 'route' => 'admin.country_taxation_list', 'can' => ['tax-list'], 'match' => ['admin.country_tax*']],
                ['label' => 'Devises', 'route' => 'admin.currency_list', 'can' => ['currency-list'], 'match' => ['admin.currency_*', 'admin.*_currency']],
                ['label' => 'Avis clients', 'route' => 'admin.reviews.index', 'can' => ['crm-list'], 'match' => ['admin.reviews.*']],
            ]],

            ['id' => 'achats-stock', 'label' => 'Achats & stock', 'icon' => 'fa-boxes-stacked', 'items' => [
                ['label' => 'Tableau de bord stock', 'route' => 'admin.stock.dashboard', 'can' => ['stock-dashboard'], 'match' => ['admin.stock.dashboard']],
                ['label' => 'Articles', 'route' => 'admin.stock.articles.index', 'can' => ['stock-list'], 'match' => ['admin.stock.articles.*']],
                ['label' => 'Mouvements', 'route' => 'admin.stock.mouvements.index', 'can' => ['stock-list'], 'match' => ['admin.stock.mouvements.*']],
                ['label' => 'Inventaires', 'route' => 'admin.stock.inventaires.index', 'can' => ['stock-inventory'], 'match' => ['admin.stock.inventaires.*']],
                ['label' => 'Nomenclatures', 'route' => 'admin.stock.nomenclatures.index', 'can' => ['stock-bom'], 'match' => ['admin.stock.nomenclatures.*']],
                ['label' => 'Ordres de fabrication', 'route' => 'admin.stock.ordres.index', 'can' => ['stock-manufacturing'], 'match' => ['admin.stock.ordres.*']],
                ['label' => 'Fournisseurs', 'route' => 'admin.stock.fournisseurs.index', 'can' => ['achats-list'], 'match' => ['admin.stock.fournisseurs.*', 'admin.stock.prix.*']],
                ['label' => 'Bons de commande', 'route' => 'admin.stock.bons.index', 'can' => ['achats-list'], 'match' => ['admin.stock.bons.*'], 'badge' => 'bons'],
                ['label' => 'À réapprovisionner', 'route' => 'admin.stock.reappro.index', 'can' => ['achats-reorder'], 'match' => ['admin.stock.reappro.*'], 'badge' => 'articles'],
                ['label' => 'Réglages du stock', 'route' => 'admin.stock.reglages.edit', 'can' => ['stock-settings'], 'match' => ['admin.stock.reglages.*']],
            ]],

            ['id' => 'comptabilite', 'label' => 'Comptabilité', 'icon' => 'fa-scale-balanced', 'items' => [
                ['label' => 'Tableau de bord compta', 'route' => 'admin.compta.dashboard', 'can' => ['compta-voir'], 'match' => ['admin.compta.dashboard']],
                ['label' => 'Écritures', 'route' => 'admin.compta.ecritures.index', 'can' => ['compta-voir'], 'match' => ['admin.compta.ecritures.*']],
                ['label' => 'Dépenses', 'route' => 'admin.compta.depenses.index', 'can' => ['compta-voir'], 'match' => ['admin.compta.depenses.*', 'admin.compta.reglements.*']],
                ['label' => 'Plan comptable', 'route' => 'admin.compta.plan.index', 'can' => ['compta-voir'], 'match' => ['admin.compta.plan.*']],
                ['label' => 'Lettrage', 'route' => 'admin.compta.lettrage.index', 'can' => ['compta-voir'], 'match' => ['admin.compta.lettrage.*']],
                ['label' => 'Rapprochement bancaire', 'route' => 'admin.compta.rapprochements.index', 'can' => ['compta-voir'], 'match' => ['admin.compta.rapprochements.*']],
                ['label' => 'États et exports', 'route' => 'admin.compta.rapports.index', 'can' => ['compta-voir'], 'match' => ['admin.compta.rapports.*']],
                ['label' => 'Exercices', 'route' => 'admin.compta.exercices.index', 'can' => ['compta-voir'], 'match' => ['admin.compta.exercices.*', 'admin.compta.periodes.*']],
                ['label' => 'Paramètres compta', 'route' => 'admin.compta.parametres.edit', 'can' => ['compta-parametrer'], 'match' => ['admin.compta.parametres.*']],
            ]],

            ['id' => 'crm', 'label' => 'CRM', 'icon' => 'fa-handshake', 'items' => [
                ['label' => 'Tableau de bord CRM', 'route' => 'admin.crm.dashboard', 'can' => ['crm-dashboard'], 'match' => ['admin.crm.dashboard']],
                ['label' => 'Clients', 'route' => 'admin.crm.clients.index', 'can' => ['crm-client-list'], 'match' => ['admin.crm.clients.*']],
                ['label' => 'Opportunités', 'route' => 'admin.crm.opportunites.index', 'can' => ['crm-opportunite-list'], 'match' => ['admin.crm.opportunites.*']],
                ['label' => 'Relances', 'route' => 'admin.crm.relances.index', 'can' => ['crm-relance-list'], 'match' => ['admin.crm.relances.*']],
                ['label' => 'Comptes de la boutique', 'route' => 'admin.customer_list', 'can' => ['user-list'], 'match' => ['admin.customer_*']],
            ]],

            ['id' => 'marketing', 'label' => 'Marketing et SEO', 'icon' => 'fa-bullhorn', 'items' => [
                ['label' => 'Statistiques de clics', 'route' => 'admin.click_stats', 'can' => ['crm-list'], 'match' => ['admin.click_stats']],
                ['label' => 'SEO par page', 'route' => 'admin.manage_seo', 'params' => ['home'], 'can' => ['cms-create', 'cms-edit'], 'match' => ['admin.manage_seo', 'admin.update_seo'], 'children' => $children(self::SEO_PAGES, 'admin.manage_seo')],
                ['label' => 'Sitemap', 'route' => 'admin.sitemap_list', 'role' => 'Super Admin', 'match' => ['admin.sitemap_*']],
                ['label' => 'Newsletter et abonnés', 'route' => 'admin.subscribe.index', 'can' => ['crm-list'], 'match' => ['admin.subscribe.*']],
                ['label' => 'Emails et aperçu', 'route' => 'admin.emails.preview', 'can' => ['crm-list'], 'match' => ['admin.emails.*']],
                ['label' => 'Assistant de chat', 'route' => 'admin.chat.conversations.index', 'can' => ['chat-list'], 'match' => ['admin.chat.*']],
                ['label' => 'Demandes de devis', 'route' => 'admin.devis.index', 'can' => ['crm-list'], 'match' => ['admin.devis.*']],
                ['label' => 'Messages de contact', 'route' => 'admin.contact.us.index', 'can' => ['crm-list'], 'match' => ['admin.contact.us.*', 'admin.user.reply']],
            ]],

            ['id' => 'contenu', 'label' => 'Contenu', 'icon' => 'fa-pen-nib', 'items' => [
                ['label' => 'Blog', 'route' => 'admin.blog', 'can' => ['blog-list'], 'match' => ['admin.blog', 'admin.blog.*']],
                ['label' => 'Pages', 'route' => 'admin.pages', 'can' => ['menu-list'], 'match' => ['admin.pages', 'admin.page.*']],
                ['label' => 'Menus du site', 'route' => 'admin.static_menus', 'can' => ['menu-list'], 'match' => ['admin.static_menus', 'admin.dynamic_menus', 'admin.submenus', 'admin.*_menu', 'admin.*_submenu', 'admin.edit_static_menu']],
                ['label' => 'Réalisations', 'route' => 'admin.realisations.index', 'can' => ['cms-list'], 'match' => ['admin.realisations.*']],
                ['label' => 'Formations', 'route' => 'admin.formations.index', 'can' => ['cms-list'], 'match' => ['admin.formations.*']],
                ['label' => 'FAQ', 'route' => 'admin.faq_list', 'can' => ['cms-list'], 'match' => ['admin.faq_*']],
                ['label' => 'Témoignages', 'route' => 'admin.testimonial', 'can' => ['cms-list'], 'match' => ['admin.testimonial', 'admin.testimonial.*']],
                ['label' => 'Sliders', 'route' => 'admin.slider', 'can' => ['slider-list'], 'match' => ['admin.slider', 'admin.slider.*']],
                ['label' => 'Bannières', 'route' => 'admin.banner', 'can' => ['banner-list'], 'match' => ['admin.banner', 'admin.banner.*', 'admin.theme.special.offer*']],
                ['label' => 'Publicités', 'route' => 'admin.advertise', 'can' => ['advertise-list'], 'match' => ['admin.advertise', 'admin.advertise.*']],
                ['label' => 'Galerie', 'route' => 'admin.image.gallery', 'can' => ['cms-list'], 'match' => ['admin.image.gallery', 'admin.image.gallery.*']],
                ['label' => 'À propos', 'route' => 'admin.about.page.site.content', 'can' => ['cms-list'], 'match' => ['admin.about.page.*', 'admin.company.story', 'admin.company.story.*']],
                ['label' => 'Accueil', 'route' => 'admin.home.page.site.content', 'can' => ['cms-list'], 'match' => ['admin.home.page.*']],
                ['label' => 'Pages légales', 'route' => 'admin.privacy_policy', 'can' => ['cms-list'], 'match' => ['admin.privacy_policy', 'admin.refund_policy', 'admin.shipping_return', 'admin.terms_conditions', 'admin.content_update']],
                ['label' => 'Pied de page', 'route' => 'admin.footer.information.edit', 'can' => ['cms-list'], 'match' => ['admin.footer.information.*']],
                ['label' => 'Réseaux sociaux', 'route' => 'admin.social.link', 'can' => ['cms-list'], 'match' => ['admin.social.link', 'admin.social.link.*']],
            ]],

            ['id' => 'reglages', 'label' => 'Réglages', 'icon' => 'fa-gear', 'items' => [
                ['label' => 'Général', 'route' => 'admin.general.settings', 'can' => ['cms-list'], 'match' => ['admin.general.settings*']],
                ['label' => 'Apparence', 'route' => 'admin.theme', 'match' => ['admin.theme', 'admin.theme.update']],
                ['label' => 'Langues', 'route' => 'admin.language_list', 'can' => ['cms-list'], 'match' => ['admin.language_*']],
                ['label' => 'Administrateurs', 'route' => 'admin.admin_list', 'can' => ['user-list'], 'match' => ['admin.admin_list', 'admin.create_admin', 'admin.edit_admin', 'admin.status_change', 'admin.store_admin', 'admin.update_admin']],
                ['label' => 'Rôles et permissions', 'route' => 'admin.role_list', 'can' => ['user-list'], 'match' => ['admin.role_list', 'admin.*_role']],
                ['label' => 'Mon profil', 'route' => 'admin.profile', 'match' => ['admin.profile', 'admin.profile.*']],
            ]],
        ];
    }

    /**
     * Menu filtré selon les permissions de l'utilisateur, avec l'état actif calculé.
     *
     * @return array<int, array<string, mixed>>
     */
    public function build(?Authorizable $user, Request $request): array
    {
        $groups = [];
        foreach (self::definition() as $group) {
            if (isset($group['route'])) {
                $groups[] = $this->decorate($group, $request);
                continue;
            }
            $items = [];
            foreach ($group['items'] as $item) {
                if ($this->allowed($user, $item)) {
                    $items[] = $this->decorate($item, $request);
                }
            }
            if ($items === []) {
                continue;
            }
            $group['items'] = $items;
            $group['active'] = (bool) array_filter($items, fn ($i) => $i['active']);
            $group['badge_count'] = array_sum(array_column($items, 'badge_count'));
            $groups[] = $group;
        }

        return $groups;
    }

    private function allowed(?Authorizable $user, array $item): bool
    {
        // Une entrée dont la route n'existe pas (module pas encore installé) est masquée.
        if (! $user || ! Route::has($item['route'])) {
            return false;
        }
        if (! empty($item['role']) && ! (method_exists($user, 'hasRole') && $user->hasRole($item['role']))) {
            return false;
        }
        $can = $item['can'] ?? [];

        return $can === [] || (bool) array_filter($can, fn ($permission) => $user->can($permission));
    }

    /** Pastille d'alerte du menu. Une erreur (module pas encore migré) ne doit jamais empêcher l'affichage de l'administration. */
    private static function compteur(string $cle): int
    {
        try {
            return (int) (app(StockAlertService::class)->compteurs()[$cle] ?? 0);
        } catch (\Throwable) {
            return 0;
        }
    }

    private function decorate(array $item, Request $request): array
    {
        $item['url'] = route($item['route'], $item['params'] ?? []);
        $item['badge_count'] = isset($item['badge']) ? self::compteur($item['badge']) : 0;
        $item['active'] = $request->routeIs(...($item['match'] ?? [$item['route']]));
        foreach ($item['children'] ?? [] as $i => $child) {
            $child['url'] = route($child['route'], $child['params']);
            $param = $child['route'] === 'admin.orders' ? 'status' : 'slug';
            $child['active'] = $request->routeIs($child['route']) && (string) $request->route($param) === (string) $child['slug'];
            $item['children'][$i] = $child;
        }

        return $item;
    }
}
