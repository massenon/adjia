<?php

use App\Http\Controllers\Api\PaymentApiController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Frontend\AuthController;
use App\Http\Controllers\Frontend\ClickTrackingController;
use App\Http\Controllers\Frontend\AboutUsController;
use App\Http\Controllers\Frontend\BlogController;
use App\Http\Controllers\Frontend\BlogCommentController;
use App\Http\Controllers\Frontend\CartController;
use App\Http\Controllers\Frontend\HomeController;
use App\Http\Controllers\Frontend\LegacyRedirectController;
use App\Http\Controllers\Frontend\MediaController;
use App\Http\Controllers\Frontend\SeoController;
use App\Http\Controllers\Frontend\BuyNowController;
use App\Http\Controllers\Frontend\CouponController;
use App\Http\Controllers\Frontend\ProductController;
use App\Http\Controllers\Frontend\CheckoutController;
use App\Http\Controllers\Frontend\WishlistController;
use App\Http\Controllers\Frontend\ContactUsController;
use App\Http\Controllers\Frontend\SubscribeController;
use App\Http\Controllers\Frontend\CompareListController;
use App\Http\Controllers\Frontend\UserProfileController;
use App\Http\Controllers\Frontend\ServiceCustomerController;
use App\Http\Controllers\Frontend\SubscribeSessionController;
use App\Http\Controllers\Frontend\PaymentController;
use App\Http\Controllers\Frontend\PageController;
use App\Http\Controllers\Frontend\ServicesController;
use App\Http\Controllers\SslCommerzPaymentController;

//Route::redirect('/', '');

// Redirections 301 des anciennes URLs anglaises (conservation du référencement)
foreach ([
    'about-us' => 'a-propos', 'contact-us' => 'contact', 'user/sign-in' => 'compte/connexion', 'user/sign-up' => 'compte/inscription',
    'user/profile' => 'compte/profil', 'user/my-order' => 'compte/mes-commandes', 'user/wishlist' => 'compte/favoris',
    'user/compare' => 'compte/comparaison', 'cart/content' => 'panier/contenu', 'checkout' => 'commande',
    'product/all' => 'boutique', 'terms/conditions' => 'conditions-generales', 'privacy/policy' => 'politique-de-confidentialite',
    'shipping/return' => 'livraison-et-retours', 'refund/policy' => 'politique-de-remboursement',
] as $old => $new) {
    Route::permanentRedirect($old, '/' . $new);
}
Route::get('product/single/{slug}', [LegacyRedirectController::class, 'product']);
Route::get('product/category/{id}', [LegacyRedirectController::class, 'category']);
Route::get('product/brand/{id}', [LegacyRedirectController::class, 'brand']);
Route::get('blog/blog-details/{id}', [BlogController::class, 'legacy']);
Route::get('category/search', [LegacyRedirectController::class, 'search']);

Route::get('media/{width}/{path}', [MediaController::class, 'show'])->where(['width' => '[0-9]+', 'path' => '.+\.webp'])->name('media');
Route::get('sitemap.xml', [SeoController::class, 'sitemap'])->name('sitemap');
Route::get('robots.txt', [SeoController::class, 'robots'])->name('robots');
Route::post('currency-price', [CartController::class, 'currencyPrice'])->name('currency_price');
Route::get('currency-symbol', [CartController::class, 'currencySymbol'])->name('currency_symbol');
Route::group(['middleware' => ['is_user']], function () {
    Route::get('/', [HomeController::class, 'index'])->name('front');
    Route::get('/theme-set/{theme}', [HomeController::class, 'theme_set']);
    Route::get('locale/{lang}', [HomeController::class, 'localeSwitch'])->name('locale.switch');
    Route::get('currency/{amount}', [HomeController::class, 'currencySwitch'])->name('currency.switch');
    Route::post('suivi/clic', [ClickTrackingController::class, 'store'])->name('track.click')->middleware('throttle:60,1');
    Route::post('subscribe', [SubscribeController::class, 'subscribe'])->name('subscribe');

    //session value store get and delete
    Route::get('do_not_subscribe', [SubscribeSessionController::class, 'doNotSubscribe'])->name('do.not.subscribe');
    Route::get('get_session', [SubscribeSessionController::class, 'doNotSubscribeGet']);
    Route::get('remove_session', [SubscribeSessionController::class, 'doNotSubscribeRemove']);

    Route::group(['prefix' => 'contact'], function () {
        Route::get('/', [ContactUsController::class, 'contactUs'])->name('contact.us');
        Route::post('store', [ContactUsController::class, 'contactUsStore'])->name('contact.us.store')->middleware(['isDemo']);
    });
    Route::group(['prefix' => 'blog'], function () {
        Route::get('/', [BlogController::class, 'index'])->name('blog');
        Route::get('/article/{id}', [BlogController::class, 'legacy'])->whereNumber('id');
        Route::get('/{slug}', [BlogController::class, 'blogDetails'])->name('blog.details');
        Route::post('/commentaire', [BlogCommentController::class, 'blogComment'])->name('user.blog.comment')->middleware(['isDemo']);
    });

    Route::get('/paiements/validation', [CheckoutController::class, 'approval'])->name('approval');
    Route::get('/paiements/annulation', [CheckoutController::class, 'cancelled'])->name('cancelled');
    Route::get('/stripe-collapse', [PaymentController::class, 'stripeCollapse'])->name('stripe_collapse');

    Route::get('a-propos', [AboutUsController::class, 'aboutUS'])->name('about.us');
    Route::get('services', [ServicesController::class, 'index'])->name('services');

    Route::group(['prefix' => 'compte/'], function () {
        //User Sign-in and Sign-up
        Route::get('connexion', [AuthController::class, 'userSignIn'])->name('login');
        Route::post('connexion', [AuthController::class, 'userSignInPost'])->name('user.sign.in.post');
        Route::post('connexion-modale', [AuthController::class, 'loginModal'])->name('user.sign.modal');
        Route::get('inscription', [AuthController::class, 'userSignUp'])->name('user.sign.up');
        Route::post('inscription', [AuthController::class, 'userSignUpPost'])->name('user.sign.up.post');
        Route::get('auth/google', [AuthController::class, 'redirectToGoogle'])->name('user.redirect_google');
        Route::get('auth/google/callback', [AuthController::class, 'handleGoogleCallback'])->name('user.handle_google_callback');
        Route::get('auth/facebook', [AuthController::class, 'redirectToFacebook'])->name('user.redirect_facebook');
        Route::get('auth/facebook/callback', [AuthController::class, 'handleFacebookCallback'])->name('user.handle_facebook_callback');
        Route::get('deconnexion', [AuthController::class, 'userLogout'])->name('user.logout');
        Route::post('changer-mot-de-passe', [AuthController::class, 'userChangePassword'])->name('user.profile.change.password')->middleware(['isDemo']);
        //forget password
        Route::get('mot-de-passe-oublie', [AuthController::class, 'userForgetPasswordGet'])->name('forget.password.get');
        Route::post('mot-de-passe-oublie', [AuthController::class, 'userForgetPasswordPost'])->name('forget.password.post')->middleware(['isDemo']);
        Route::get('reinitialiser-mot-de-passe/{token}', [AuthController::class, 'userShowResetPasswordForm'])->name('reset.password.get');
        Route::post('reinitialiser-mot-de-passe', [AuthController::class, 'submitResetPasswordForm'])->name('reset.password.post')->middleware(['isDemo']);

        //User Profile

        Route::group(['middleware' => 'auth'], function () {
            Route::get('profil', [UserProfileController::class, 'userProfile'])->name('user.profile');
            Route::get('profil/modifier', [UserProfileController::class, 'userProfileEdit'])->name('user.profile.edit');
            Route::post('profil/mettre-a-jour', [UserProfileController::class, 'userProfileUpdate'])->name('user.profile.update')->middleware(['isDemo']);
            Route::get('mes-commandes', [UserProfileController::class, 'myOrder'])->name('user.profile.myOrder');
            Route::get('mes-avis', [UserProfileController::class, 'myReview'])->name('user.profile.myReview');
            Route::post('avis/enregistrer', [UserProfileController::class, 'reviewStore'])->name('user.profile.review_store')->middleware(['isDemo']);
            Route::get('suivi-commande/{id}', [UserProfileController::class, 'trackMyOrder'])->name('user.profile.track.my.order');

            // wishlist
            Route::group(['prefix' => 'favoris'], function () {
                Route::get('/', [WishlistController::class, 'Wishlist'])->name('wishlist');
                Route::get('supprimer', [WishlistController::class, 'delete'])->name('wishlist.delete');
            });

            // comparelist
            Route::group(['prefix' => 'comparaison'], function () {
                Route::get('', [CompareListController::class, 'Comparelist'])->name('compare');
                Route::get('supprimer', [CompareListController::class, 'delete'])->name('compare.delete')->middleware(['isDemo']);
            });
        });
        Route::get('comparaison/ajouter', [CompareListController::class, 'add'])->name('compare.add')->middleware(['isDemo']);
        Route::get('favoris/ajouter', [WishlistController::class, 'add'])->name('wishlist.add')->middleware(['isDemo']);
    });

    Route::group(['prefix' => 'panier', 'middleware' => 'cart.enabled'], function () {
        Route::post('ajouter', [CartController::class, 'addToCart'])->name('add.to.cart');
        Route::get('/contenu', [CartController::class, 'cartContent'])->name('cart.content');
        Route::get('/tiroir', [CartController::class, 'drawer'])->name('cart.drawer');
        Route::get('/supprimer', [CartController::class, 'cartDelete'])->name('cart.delete');
        Route::get('/diminuer', [CartController::class, 'cartDecrease'])->name('cart.decrease');
        Route::get('/augmenter', [CartController::class, 'cartIncrease'])->name('cart.increase');
    });
    Route::post('acheter-maintenant', [BuyNowController::class, 'buyNow'])->name('buy.now')->middleware('cart.enabled');

    Route::group(['prefix' => ''], function () {
        Route::get('produit/{slug}', [ProductController::class, 'singleProduct'])->name('single.product');
        Route::get('boutique', [ProductController::class, 'allProduct'])->name('all.product');
        Route::get('boutique/barre-laterale', [ProductController::class, 'productListLeftSidebar'])->name('product.list.left.sidebar');
        Route::get('boutique/tri', [ProductController::class, 'productSorting'])->name('product.shorting');
        Route::get('boutique/filtre', [ProductController::class, 'productFiltering'])->name('product.filtering');
        Route::get('boutique/tri-lateral', [ProductController::class, 'productSortingLeftSide'])->name('product.shorting.left.side');
        Route::get('boutique/filtre-lateral', [ProductController::class, 'productFilteringLeftSide'])->name('product.filtering.left.side');
        Route::get('categorie/{slug}', [ProductController::class, 'CategoryWiseProduct'])->name('category.product');
        Route::get('categorie/lateral/{slug}', [ProductController::class, 'CategoryWiseProductLeft'])->name('category.product_left');
        Route::get('marque/{slug}', [ProductController::class, 'BrandWiseProduct'])->name('brand.product');
        Route::get('marque/lateral/{slug}', [ProductController::class, 'BrandWiseProductLeft'])->name('brand.product_left');
    });

    Route::get('conditions-generales', [ServiceCustomerController::class, 'termsConditions'])->name('terms.conditions');
    Route::get('politique-de-confidentialite', [ServiceCustomerController::class, 'privacyPolicy'])->name('privacy.policy');
    Route::get('livraison-et-retours', [ServiceCustomerController::class, 'shippingReturn'])->name('shipping.return');
    Route::get('faq', [ServiceCustomerController::class, 'Faq'])->name('faq');
    Route::get('politique-de-remboursement', [ServiceCustomerController::class, 'refundPolicy'])->name('refund.policy');

    Route::group(['prefix' => 'recherche'], function () {
        Route::get('/', [ProductController::class, 'CategorySearchProduct'])->name('category.search');
    });

    Route::group(['prefix' => 'commande'], function () {
        Route::get('', [CheckoutController::class, 'checkoutPage'])->name('checkout')->middleware('cart.enabled');
        Route::post('valider', [CheckoutController::class, 'checkoutOrder'])->name('checkout.order')->middleware('cart.enabled');
        Route::post('valider-invite', [CheckoutController::class, 'guestCheckoutOrder'])->name('guest.checkout.order')->middleware('cart.enabled');
        Route::post('calcul-taxes', [CheckoutController::class, 'getTaxAmount'])->name('checkout.get_tax_amount')->middleware('cart.enabled');
        // « merci » reste accessible : une commande déjà payée doit toujours afficher sa confirmation.
        Route::get('merci', [CheckoutController::class, 'thankyouPage'])->name('checkout.thankyou_page');
    });
    Route::group(['prefix' => 'coupon'], function () {
        Route::post('appliquer', [CouponController::class, 'couponApply'])->name('apply.coupon')->middleware('cart.enabled');
    });

    Route::get('/page/{slug}', [PageController::class, 'singlePage'])->name('page.single');
    Route::post('/suivi-de-commande', [CheckoutController::class, 'orderTrack'])->name('checkout.order_track');
});

Route::match(array('GET','POST'),'/payment-notify/{id}', [PaymentApiController::class, 'paymentNotifier'])->name('paymentNotify');
Route::match(array('GET','POST'),'payment-cancel/{id}', [PaymentApiController::class, 'paymentCancel'])->name('paymentCancel');

// SSLCOMMERZ Start
Route::post('/success', [SslCommerzPaymentController::class, 'success']);
Route::post('/fail', [SslCommerzPaymentController::class, 'fail']);
Route::post('/cancel', [SslCommerzPaymentController::class, 'cancel']);
Route::post('/ipn', [SslCommerzPaymentController::class, 'ipn']);
//SSLCOMMERZ END
