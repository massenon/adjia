<!-- hero-section area start here  -->
<div class="hero-section">
    <div class="hero-slider">
        @foreach ($sliders as $slider)
            <div class="signle-slide"
                style="background-image: url('{{ asset(SliderImage() . $slider->Background_Image) }}');">
                <div class="container">
                    <div class="row align-items-center">
                        <div class="col-lg-6 col-6">
                            <div class="hero-slider-content text-center">
                                <h2 class="slider-sub-title" style="color: #7E5331;">
                                    {{ langConverter($slider->en_Sub_Title, $slider->fr_Sub_Title) }}</h2>
                                <h1 class="slider-title" style="font-size: 25px; margin-top: 2px;">
                                    {{ langConverter($slider->en_Title, $slider->fr_Title) }}
                                </h1>
                                <p class="slider-text">
                                    {{ langConverter($slider->en_Description, $slider->fr_Description) }}</p>
                                <div class="slider-btn">
                                    <a href="{{ route('all.product') }}"
                                        class="secondary-btn">{{ langConverter($slider->en_Button_Text, $slider->fr_Button_Text) }}
                                        <i class="iocn flaticon-right-arrow"></i></a>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-5 offset-lg-1 col-6">
                            <div class="hero-slider-image text-center">
                                <img class="hero-image img-fluid" src="{{ asset(SliderImage() . $slider->Thumbnail) }}"
                                    alt="hero-banner-image" />
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
</div>
<!-- hero-section area end here  -->

<!-- brads area start 
<div class="brads-area">
    <div class="container">
        <div class="brads-slide">
            @foreach ($brands as $brand)
                <div class="sigle-brad">
                    <img src="{{ asset(BrandImage() . $brand->BrandImage) }}" alt="brad image" />
                </div>
            @endforeach
        </div>
    </div>
</div>
 start here  -->

    <!-- about us area start here  -->
    <div class="about-us-area section" style="margin-top: -10px; margin-bottom: -10px;">
        <div class="container">
            <div class="row align-items-lg-center">
                <div class="col-lg-5 offset-lg-1 col-md-6">
                    <div class="about-us-image" >
                        <img src="https://adjiacompany.com/public/uploaded_files/about_us_page/charpentier-male-coupant-du-bois_274679-32924.jpg"
                            alt="ADJIA, votre allié pour des réalisations uniques" />
                    </div>
                </div>
                <div class="col-lg-5 col-md-6">
                    <div class="about-us-content">
                        <div class="section-header-area">
                            <h3 class="sub-title">
                                {{ __("ADJIA") }}
                            </h3>
                            <h4 class="section-title" style="font-size: 30px;">L'imprimerie de choix pour tous vos grands ou petits projets d'impression</h4>
                        </div>
                        <p>Chez ADJIA, notre objectif est de vous offrir le service d'impression le plus simple et le plus fiable que vous ayez jamais utilisé. Que ce soit pour un événement spécial, un cadeau unique ou une communication visuelle pour votre entreprise, ADJIA est là pour vous accompagner dans la réalisation de vos projets.</p>
                        <p>Nous offrons une large gamme de produits personnalisés tels que des pochettes, des porte-clés, des tableaux en 2D et 3D, des horloges murales, des enseignes intérieures et extérieures, des figurines, des trophées, des photos de table et des calendriers de table. Chaque produit est conçu avec soin et attention aux détails pour répondre à vos besoins spécifiques.</p>
                        <div class="">
                            <a href="#featured-products" class="primary-btn">Découvrir nos produits</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- about us area end here  -->

<!-- Popular Categories area start here  -->
<div class="popular-categories-area section-bg section-top pb-100" style="margin-top: -30px; margin-bottom: -30px;">
    <div class="container">
        <div class="section-header-area">
            <div class="row">
                <div class="col-md-8">
                    <h3 class="sub-title">
                        {{ langConverter(siteContentHomePage('many_goods')->en_Title, siteContentHomePage('many_goods')->fr_Title) }}
                    </h3>
                    <h2 class="section-title" style="font-size: 30px;">
                        {{ langConverter(siteContentHomePage('many_goods')->en_Description_One, siteContentHomePage('many_goods')->fr_Description_One) }}
                    </h2>
                </div>
                <div class="col-md-4 align-self-end text-md-end">
                    <a href="{{ route('all.product') }}" class="primary-btn">{{ __('Voir tous les produits') }}</a>
                </div>
            </div>
        </div>
        <div class="row">
            @foreach (Category_Des_Icon() as $item)
                <div class="col-lg-4 col-md-6">
                    <a class="single-categorie" href="{{ route('category.product', $item->id) }}">
                        <div class="categorie-wrap">
                            <div class="categorie-icon">
                                <img  style="border-top-left-radius: 50% 50%; border-top-right-radius: 50% 50%; border-bottom-right-radius: 50% 50%; border-bottom-left-radius: 50% 50%;" src="{{ asset(CategoryImage() . $item->Category_Image) }}" alt="{{ langConverter($item->en_Category_Name, $item->fr_Category_Name) }}" />
                            </div>
                            <div class="categorie-info">
                                <h3 class="categorie-name">
                                    {{ langConverter($item->en_Category_Name, $item->fr_Category_Name) }}</h3>
                                <p class="categorie-subtitle" style="font-size: 12px; line-height: normal;">
                                    {{ langConverter($item->en_Description, $item->fr_Description) }}</p>
                            </div>
                        </div>
                        <i class="arrow flaticon-right-arrow"></i>
                    </a>
                </div>
            @endforeach
        </div>
    </div>
</div>
<!-- Popular Categories area end here  -->

<!-- Featured Products area start here  -->
<div class="featured-productss-area section-top pb-100" style="margin-top: -30px; margin-bottom: -30px;" id="featured-products">
    <div class="container">
        <div class="section-header-area">
            <div class="row">
                <div class="col-md-8">
                    <h3 class="sub-title">
                        {{ langConverter(siteContentHomePage('products')->en_Title, siteContentHomePage('products')->fr_Title) }}
                    </h3>
                    <h2 class="section-title" style="font-size: 30px;">
                        {{ langConverter(siteContentHomePage('products')->en_Description_One, siteContentHomePage('products')->fr_Description_One) }}
                    </h2>
                </div>
                <div class="col-md-4 align-self-end text-md-end">
                    <a href="{{ route('all.product') }}" class="see-btn">{{ __('Voir tout') }}</a>
                </div>
            </div>
        </div>
        <div class="row">
            @foreach ($products as $product)
                <div class="col-lg-3 col-md-4 col-sm-6">
                    <div class="single-grid-product">
                        <div class="product-top" style="text-align: center;">
                            <a href="{{ route('single.product', $product->en_Product_Slug) }}">
                                <img style="width: 297px ; height: 307px; " class="product-thumbnal"
                                    src="{{ asset(ProductImage() . $product->Primary_Image) }}"
                                    alt="{{ __('product') }}" /></a>
                            <div class="product-flags">
                                @if ($product->ItemTag)
                                    <span class="product-flag sale">ADJIA</span>
                                @endif
                            </div>
                            <ul class="prdouct-btn-wrapper">
                                <li class="single-product-btn">
                                    <a class="product-btn CompareList" data-id="{{ $product->id }}"
                                        title="{{ __('Add To Compare') }}"><i class="icon flaticon-bar-chart"></i></a>
                                </li>
                                <li class="single-product-btn">
                                    <a class="product-btn MyWishList" data-id="{{ $product->id }}"
                                        title="{{ __('Add To Wishlist') }}"><i class="icon flaticon-like"></i></a>
                                </li>
                            </ul>
                        </div>
                        <div class="product-info text-center">
                            @foreach ($product->product_tags as $ppt)
                                <h4 class="product-catagory">{{ $ppt->tag }}</h4>
                            @endforeach
                            <input type="hidden" name="quantity" value="1" id="product_quantity">
                            <h3 class="product-name" style="margin-top: -12px;"><a class="product-link"
                                    href="{{ route('single.product', $product->en_Product_Slug) }}">

                                    {{ langConverter($product->en_Product_Name, $product->fr_Product_Name) }}

                                </a>
                            </h3>
                            <!-- This is server side code. User can not modify it. -->
                            {!! productReview($product->id) !!}
                            <a href="{{ route('single.product', $product->en_Product_Slug) }}" title="Commander ce {{ langConverter($product->en_Product_Name, $product->fr_Product_Name) }}" class="add-cart addCart"
                                >Commander <i
                                    class="icon fas fa-arrow-right"></i></a>
                        </div>
                    </div>
                </div>
            @endforeach

        </div>
    </div>
</div>
<!-- Featured Products area end here  -->

<!-- About Area start here  -->
<div class="about-area section"
    style="background-image: url({{ asset(aboutUsPage() . siteContentHomePage('about_us')->image) }})">
    <div class="container">
        <div class="section-header-area">
            <div class="row">
                <div class="col-md-8">
                    <h3 class="sub-title">
                        {{ langConverter(siteContentHomePage('about_us')->en_Title, siteContentHomePage('about_us')->fr_Title) }}
                    </h3>
                    <h2 class="section-title">{!! langConverter(
                        siteContentHomePage('about_us')->en_Description_One,
                        siteContentHomePage('about_us')->fr_Description_One,
                    ) !!}</h2>
                </div>
                <div class="col-md-4 align-self-end text-md-end">
                    <a href="{{ route('about.us') }}" class="primary-btn">{{ __('Know More About Us') }}</a>
                </div>
            </div>
        </div>
        <div class="story-box-slide">
            @foreach ($story as $item)
                <div class="single-story-box">
                    <h3 class="story-title">{{ __('STEP') }} <span class="story-year">{{ $item->Year }}</span>
                    </h3>
                    <p class="story-content">{!! langConverter($item->en_Description, $item->fr_Description) !!}</p>
                </div>
            @endforeach
        </div>
    </div>
</div>
<!-- About Area  end here  -->

<!-- Trending Products area start here  -->
<div class="trending-products-area section-top pb-100">
    <div class="container">
        <div class="section-header-area">
            <div class="row">
                <div class="col-lg-6">
                    <h3 class="sub-title">
                        {{ langConverter(siteContentHomePage('popular_products')->en_Title, siteContentHomePage('popular_products')->fr_Title) }}
                    </h3>
                    <h2 class="section-title">
                        {{ langConverter(siteContentHomePage('popular_products')->en_Description_One, siteContentHomePage('popular_products')->fr_Description_One) }}
                    </h2>
                </div>
                <div class="col-lg-6 align-self-end text-lg-end">
                    <div class="primary-tabs">
                        <ul class="nav nav-tabs" id="TrendingProducts" role="tablist">
                            @if ($allsettings['new_arrival'] == ACTIVE)
                                <li class="nav-item" role="presentation">
                                    <button
                                        class="nav-link {{ $allsettings['new_arrival'] == ACTIVE ? 'active' : '' }}"
                                        id="new-arrival-tab" data-bs-toggle="tab" data-bs-target="#new-arrival"
                                        type="button" role="tab" aria-controls="new-arrival"
                                        aria-selected="true">{{ __('NEW ARRIVAL') }}</button>
                                </li>
                            @endif
                            @if ($allsettings['best_selling'] == ACTIVE)
                                <li class="nav-item" role="presentation">
                                    <button
                                        class="nav-link {{ $allsettings['new_arrival'] == INACTIVE && $allsettings['best_selling'] == ACTIVE ? 'active' : '' }}"
                                        id="best-selling-tab" data-bs-toggle="tab" data-bs-target="#best-selling"
                                        type="button" role="tab" aria-controls="best-selling"
                                        aria-selected="false">{{ __('BEST SELLING') }}</button>
                                </li>
                            @endif
                            @if ($allsettings['on_sale'] == ACTIVE)
                                <li class="nav-item" role="presentation">
                                    <button
                                        class="nav-link {{ $allsettings['new_arrival'] == INACTIVE && $allsettings['best_selling'] == INACTIVE && $allsettings['on_sale'] == ACTIVE ? 'active' : '' }}"
                                        id="on-sell-tab" data-bs-toggle="tab" data-bs-target="#on-sell"
                                        type="button" role="tab" aria-controls="on-sell"
                                        aria-selected="false">{{ __('ON SALE') }}</button>
                                </li>
                            @endif
                            @if ($allsettings['featured_items'] == ACTIVE)
                                <li class="nav-item" role="presentation">
                                    <button
                                        class="nav-link {{ $allsettings['new_arrival'] == INACTIVE && $allsettings['best_selling'] == INACTIVE && $allsettings['on_sale'] == INACTIVE && $allsettings['featured_items'] == ACTIVE ? 'active' : '' }}"
                                        id="featured-items-tab" data-bs-toggle="tab" data-bs-target="#featured-items"
                                        type="button" role="tab" aria-controls="featured-items"
                                        aria-selected="false">{{ __('FEATURED ITEMS') }}</button>
                                </li>
                            @endif
                        </ul>
                    </div>
                </div>
            </div>
        </div>
        <div class="tab-content" id="TrendingProductsContent">
            @if ($allsettings['new_arrival'] == ACTIVE)
                <div class="tab-pane fade {{ $allsettings['new_arrival'] == ACTIVE ? 'show active' : '' }}"
                    id="new-arrival" role="tabpanel" aria-labelledby="new-arrival-tab">
                    <div class="row">
                        @foreach ($new_arrivals as $product)
                            <div class="col-lg-3 col-md-4 col-sm-6">
                                <div class="single-grid-product">
                                    <div class="product-top" style="text-align: center;">
                                        <a href="{{ route('single.product', $product->en_Product_Slug) }}"><img
                                                class="product-thumbnal" style="width: 297px ; height: 307px;"
                                                src="{{ asset(ProductImage() . $product->Primary_Image) }}"
                                                alt="{{ __('product') }}" /></a>
                                        <div class="product-flags">
                                            @if ($product->ItemTag)
                                                <span class="product-flag sale">ADJIA</span>
                                            @endif
                                        </div>
                                        <ul class="prdouct-btn-wrapper">
                                            <li class="single-product-btn">
                                                <a class="product-btn CompareList" data-id="{{ $product->id }}"
                                                    title="{{ __('Add To Compare') }}"><i
                                                        class="icon flaticon-bar-chart"></i></a>
                                            </li>
                                            <li class="single-product-btn">
                                                <a class="product-btn MyWishList" data-id="{{ $product->id }}"
                                                    title="{{ __('Add To Wishlist') }}"><i
                                                        class="icon flaticon-like"></i></a>
                                            </li>
                                        </ul>
                                    </div>
                                    <div class="product-info text-center">
                                        @foreach ($product->product_tags as $pptn)
                                            <h4 class="product-catagory">{{ $pptn->tag }}</h4>
                                        @endforeach
                                        <input type="hidden" name="quantity" value="1" id="product_quantity">
                                        <h3 class="product-name"><a class="product-link" style="margin-top: -12px;"
                                                href="{{ route('single.product', $product->en_Product_Slug) }}">{{ langConverter($product->en_Product_Name, $product->fr_Product_Name) }}</a>
                                        </h3>
                                        <!-- This is server side code. User can not modify it. -->
                                        {!! productReview($product->id) !!}
                                        <a href="{{ route('single.product', $product->en_Product_Slug) }}" title="Commander ce {{ langConverter($product->en_Product_Name, $product->fr_Product_Name) }}"
                                            class="add-cart addCart"
                                            data-id="{{ $product->id }}">Commander <i
                                                class="icon fas fa-arrow-right"></i></a>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
            @if ($allsettings['best_selling'] == ACTIVE)
                <div class="tab-pane fade {{ $allsettings['new_arrival'] == INACTIVE && $allsettings['best_selling'] == ACTIVE ? 'show active' : '' }}"
                    id="best-selling" role="tabpanel" aria-labelledby="best-selling-tab">
                    <div class="row">
                        @foreach ($best_sellings as $product)
                            <div class="col-lg-3 col-md-4 col-sm-6">
                                <div class="single-grid-product">
                                    <div class="product-top" style="text-align: center;">
                                        <a href="{{ route('single.product', $product->en_Product_Slug) }}"><img
                                                class="product-thumbnal" style="width: 297px ; height: 307px;"
                                                src="{{ asset(ProductImage() . $product->Primary_Image) }}"
                                                alt="{{ __('product') }}" /></a>
                                        <div class="product-flags">
                                            @if ($product->ItemTag)
                                                <span class="product-flag sale">ADJIA</span>
                                            @endif
                                        </div>
                                        <ul class="prdouct-btn-wrapper">
                                            <li class="single-product-btn">
                                                <a class="product-btn CompareList" data-id="{{ $product->id }}"
                                                    title="{{ __('Add To Compare') }}"><i
                                                        class="icon flaticon-bar-chart"></i></a>
                                            </li>
                                            <li class="single-product-btn">
                                                <a class="product-btn MyWishList" data-id="{{ $product->id }}"
                                                    title="{{ __('Add To Wishlist') }}"><i
                                                        class="icon flaticon-like"></i></a>
                                            </li>
                                        </ul>
                                    </div>
                                    <div class="product-info text-center">
                                        @foreach ($product->product_tags as $pptb)
                                            <h4 class="product-catagory">{{ $pptb->tag }}</h4>
                                        @endforeach
                                        <input type="hidden" name="quantity" value="1" id="product_quantity">
                                        <h3 class="product-name"><a class="product-link" style="margin-top: -12px;"
                                                href="{{ route('single.product', $product->en_Product_Slug) }}">{{ langConverter($product->en_Product_Name, $product->fr_Product_Name) }}</a>
                                        </h3>
                                        <!-- This is server side code. User can not modify it. -->
                                        {!! productReview($product->id) !!}
                                        <a href="{{ route('single.product', $product->en_Product_Slug) }}" title="Commander ce {{ langConverter($product->en_Product_Name, $product->fr_Product_Name) }}"
                                            class="add-cart addCart"
                                            data-id="{{ $product->id }}">Commander <i
                                                class="icon fas fa-arrow-right"></i></a>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
            @if ($allsettings['on_sale'] == ACTIVE)
                <div class="tab-pane fade {{ $allsettings['new_arrival'] == INACTIVE && $allsettings['best_selling'] == INACTIVE && $allsettings['on_sale'] == ACTIVE ? 'show active' : '' }}"
                    id="on-sell" role="tabpanel" aria-labelledby="on-sell-tab">
                    <div class="row">
                        @foreach ($on_sales as $product)
                            <div class="col-lg-3 col-md-4 col-sm-6">
                                <div class="single-grid-product">
                                    <div class="product-top" style="text-align: center;">
                                        <a href="{{ route('single.product', $product->en_Product_Slug) }}}"><img
                                                class="product-thumbnal" style="width: 297px ; height: 307px;"
                                                src="{{ asset(ProductImage() . $product->Primary_Image) }}"
                                                alt="product" /></a>
                                        <div class="product-flags">
                                            @if ($product->ItemTag)
                                                <span class="product-flag sale">ADJIA</span>
                                            @endif
                                        </div>
                                        <ul class="prdouct-btn-wrapper">
                                            <li class="single-product-btn">
                                                <a class="product-btn CompareList" data-id="{{ $product->id }}"
                                                    title="Add to compare"><i class="icon flaticon-bar-chart"></i></a>
                                            </li>
                                            <li class="single-product-btn">
                                                <a class="product-btn MyWishList" data-id="{{ $product->id }}"
                                                    title="Add to wishlist"><i class="icon flaticon-like"></i></a>
                                            </li>
                                        </ul>
                                    </div>
                                    <div class="product-info text-center">
                                        @foreach ($product->product_tags as $ppto)
                                            <h4 class="product-catagory">{{ $ppto->tag }}</h4>
                                        @endforeach
                                        <input type="hidden" name="quantity" value="1" id="product_quantity">
                                        <h3 class="product-name"><a class="product-link" style="margin-top: -12px;"
                                                href="{{ route('single.product', $product->en_Product_Slug) }}">{{ langConverter($product->en_Product_Name, $product->fr_Product_Name) }}</a>
                                        </h3>
                                        <!-- This is server side code. User can not modify it. -->
                                        {!! productReview($product->id) !!}
                                        <a href="{{ route('single.product', $product->en_Product_Slug) }}" title="Commander ce {{ langConverter($product->en_Product_Name, $product->fr_Product_Name) }}"
                                            class="add-cart addCart"
                                            data-id="{{ $product->id }}">Commander <i
                                                class="icon fas fa-arrow-right"></i></a>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
            @if ($allsettings['featured_items'] == ACTIVE)
                <div class="tab-pane fade {{ $allsettings['new_arrival'] == INACTIVE && $allsettings['best_selling'] == INACTIVE && $allsettings['on_sale'] == INACTIVE && $allsettings['featured_items'] == ACTIVE ? 'show active' : '' }}"
                    id="featured-items" role="tabpanel" aria-labelledby="featured-items-tab">
                    <div class="row">
                        @foreach ($featured_products as $product)
                            <div class="col-lg-3 col-md-4 col-sm-6">
                                <div class="single-grid-product">
                                    <div class="product-top" style="text-align: center;">
                                        <a href="{{ route('single.product', $product->en_Product_Slug) }}"><img
                                                class="product-thumbnal" style="width: 297px ; height: 307px;"
                                                src="{{ asset(ProductImage() . $product->Primary_Image) }}"
                                                alt="product" /></a>
                                        <div class="product-flags">
                                            @if ($product->ItemTag)
                                                <span class="product-flag sale">ADJIA</span>
                                            @endif
                                        </div>
                                        <ul class="prdouct-btn-wrapper">
                                            <li class="single-product-btn">
                                                <a class="product-btn CompareList" data-id="{{ $product->id }}"
                                                    title="Add to compare"><i class="icon flaticon-bar-chart"></i></a>
                                            </li>
                                            <li class="single-product-btn">
                                                <a class="product-btn MyWishList" data-id="{{ $product->id }}"
                                                    title="Add to wishlist"><i class="icon flaticon-like"></i></a>
                                            </li>
                                        </ul>
                                    </div>
                                    <div class="product-info text-center">
                                        @foreach ($product->product_tags as $pptf)
                                            <h4 class="product-catagory">{{ $pptf->tag }}</h4>
                                        @endforeach
                                        <input type="hidden" name="quantity" value="1" id="product_quantity">
                                        <h3 class="product-name"><a class="product-link" style="margin-top: -12px;"
                                                href="{{ route('single.product', $product->en_Product_Slug) }}">{{ langConverter($product->en_Product_Name, $product->fr_Product_Name) }}</a>
                                        </h3>
                                        <!-- This is server side code. User can not modify it. -->
                                        {!! productReview($product->id) !!}
                                        
                                        <a href="{{ route('single.product', $product->en_Product_Slug) }}" title="Commander ce {{ langConverter($product->en_Product_Name, $product->fr_Product_Name) }}"
                                            class="add-cart addCart"
                                            data-id="{{ $product->id }}">Commander <i
                                                class="icon fas fa-arrow-right"></i></a>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>
<!-- Trending Products area end here  -->

<!-- product banenr area start here  -->
<div class="product-banner" style="padding-bottom: -20px;">
    <div class="container">
        <div class="row">
            @foreach ($promotion as $promo)
                <div class="col-md-3">
                    <a href="https://wa.me/+22963778779?text=J'aimerais commander" class="single-banner"><img class="banner-image"
                            src="{{ asset(PromotionImage() . $promo->Image_One) }}" alt="ADJIA: votre partenaire pour des produits personnalisés de haute qualité" style="width: 356px; height: 540px;" /></a>
                </div>
                <div class="col-md-3">
                    <a href="https://wa.me/+22963778779?text=J'aimerais commander" class="single-banner"><img class="banner-image"
                            src="{{ asset(PromotionImage() . $promo->Image_Two) }}" alt="ADJIA: votre partenaire pour des produits personnalisés de haute qualité" style="width: 356px; height: 540px;" /></a>
                </div>
                <div class="col-md-3">
                    <a href="https://wa.me/+22963778779?text=J'aimerais commander" class="single-banner"><img class="banner-image"
                            src="{{ asset(PromotionImage() . $promo->Image_Three) }}" alt="ADJIA: votre partenaire pour des produits personnalisés de haute qualité" style="width: 356px; height: 540px;" /></a>
                </div>
                <div class="col-md-3">
                    <a href="https://wa.me/+22963778779?text=J'aimerais commander" class="single-banner"><img class="banner-image"
                            src="{{ asset(PromotionImage() . $promo->Image_Five) }}" alt="ADJIA: votre partenaire pour des produits personnalisés de haute qualité" style="width: 356px; height: 540px;" /></a>
                </div>

        </div>
        @endforeach
    </div>
</div>
<!-- product banner area end here  -->


<!-- Image Gallery area start here  -->
<x-frontend.image-gallery></x-frontend.image-gallery>
<!-- Image Gallery area end here  -->


    <!-- service area start here  -->
    <div class="service-area section-bg" style="padding-bottom: 50px;">
        <div class="container-fluid p-0">
            <div class="row align-items-center g-0">
                    <div class="service-lsit">
                        <div class="row">
                            <div class="col-md-6 col-sm-6">
                                <img src="https://adjiacompany.com/public/uploaded_files/imgae_gallery/gallery.jpeg" alt="Faites confiance à ADJIA pour donner vie à vos idées et transformer vos projets en réalité.">
                            </div>
                            
                            <div class="col-md-6 col-sm-6" >
                                <div class="single-service" style="@media (min-width: 576px) and (max-width: 768px) { margin-left: 75px; }">
                                    <div class="service-info">
                                        <h3 class="service-title">
                                           <br/> Faites confiance à ADJIA pour donner vie à vos idées <br/>et transformer vos projets en réalité😊.
                                        </h3>
                                        <p class="service-content">
                                            Contactez-nous dès aujourd'hui pour en savoir plus sur nos services et découvrir ce que nous pouvons faire pour vous. ADJIA, votre partenaire de confiance pour tous vos besoins de découpe, gravure, marquage et impression. ADJIA est là pour vous accompagner dans la réalisation de vos projets 🥰.<br/>
                                        </p><br/>
                                        <div class="">
                                            <a href="https://wa.me/+22963-778-779" class="primary-btn">Contactez-nous par Whatsapp</a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                </div>
            </div>
        </div>
    </div>
    <!-- service area end here  -->