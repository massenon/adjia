@extends('front.layouts.master')
@section('title', isset($title) ? $title : 'Home')
@section('description', isset($description) ? $description : '')
@section('keywords', isset($keywords) ? $keywords : '')
@section('content')
    <!-- breadcrumb area start here  -->
    <div class="breadcrumb-area">
        <div class="container">
            <div class="breadcrumb-wrap text-center">
                <h2 class="page-title">{{ langConverter($products->en_Product_Name, $products->fr_Product_Name) }}</h2>
                <ul class="breadcrumb-pages">
                    <li class="page-item"><a class="page-item-link" href="{{ route('front') }}">{{ __('Home') }}</a>
                    </li>
                    <li class="page-item">{{ __('Product Single Page') }}</li>
                </ul>
            </div>
        </div>
    </div>
    <!-- breadcrumb area end here  -->

    <!-- product-single-area start here  -->
    <div class="product-single-area section-top">
        <div class="container">
            <div class="product-single-details">
                <div class="row">
                    <div class="col-lg-6">
                        <div class="product-single-left">
                            <div class="product-thumbnail-image">
                                <ul class="product-thumb-silide slider slider-nav">

                                    <li class="single-item"><img class="single-item-image"
                                            src="{{ asset(ProductImage() . $products->Primary_Image) }}"
                                            alt="{{ __('product') }}" /></li>
                                    @if ($products->Image4)
                                        <li class="single-item"><img class="single-item-image"
                                                src="{{ asset(ProductImage() . $products->Image4) }}"
                                                alt="{{ __('product') }}" />
                                        </li>
                                    @endif
                                    @if ($products->Image3)
                                        <li class="single-item"><img class="single-item-image"
                                                src="{{ asset(ProductImage() . $products->Image3) }}"
                                                alt="{{ __('product') }}" />
                                        </li>
                                    @endif
                                    @if ($products->Image5)
                                        <li class="single-item"><img class="single-item-image"
                                                src="{{ asset(ProductImage() . $products->Image5) }}"
                                                alt="{{ __('product') }}" /></li>
                                    @endif
                                    @if ($products->Image2)
                                        <li class="single-item"><img class="single-item-image"
                                                src="{{ asset(ProductImage() . $products->Image2) }}"
                                                alt="{{ __('product') }}" /></li>
                                    @endif
                                </ul>
                            </div>
                            <div class="product-slier-big-image">
                                <div class="product-priview-slide slider slider-for">
                                    <div class="single-slide">
                                        <img class="slide-image"
                                            src="{{ asset(ProductImage() . $products->Primary_Image) }}"
                                            alt="{{ __('product') }}" />
                                    </div>
                                    @if ($products->Image4)
                                        <div class="single-slide">
                                            <img class="slide-image" src="{{ asset(ProductImage() . $products->Image4) }}"
                                                alt="{{ __('product') }}" />
                                        </div>
                                    @endif
                                    @if ($products->Image3)
                                        <div class="single-slide">
                                            <img class="slide-image" src="{{ asset(ProductImage() . $products->Image3) }}"
                                                alt="{{ __('product') }}" />
                                        </div>
                                    @endif
                                    @if ($products->Image5)
                                        <div class="single-slide">
                                            <img class="slide-image" src="{{ asset(ProductImage() . $products->Image5) }}"
                                                alt="{{ __('product') }}" />
                                        </div>
                                    @endif
                                    @if ($products->Image2)
                                        <div class="single-slide">
                                            <img class="slide-image" src="{{ asset(ProductImage() . $products->Image2) }}"
                                                alt="{{ __('product') }}" />
                                        </div>
                                    @endif

                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-6">
                        <div class="product-single-right">
                            <div class="product-info">
                                @foreach ($products->product_tags as $ppt)
                                    <h4 class="product-catagory">{{ $ppt->tag }}</h4>
                                @endforeach

                                <h3 class="product-name" style="line-height : 50px;">
                                    {{ langConverter($products->en_Product_Name, $products->fr_Product_Name) }}</h3>
                                <!-- This is server side code. User can not modify it. -->
                                {!! productReview($products->id) !!}

                                <p class="note-text">{{ langConverter($products->en_About, $products->fr_About) }}
                                </p>
                                <p class="note-text">Chez ADJIA, nous nous efforçons de rendre votre expérience d'achat aussi agréable que possible. Nous nous engageons à fournir des produits personnalisés et fabriqués sur mesure de haute qualité et un service client exceptionnel</p>
                                <p class="note-text">📦Chaque commande est soigneusement emballée. <br/>🖐🏻Livraison à domicile à la charge du client
                                </p>

                                <div class="product-bottom-button d-flex">
                                    <a href="https://wa.me/+22963778779?text=J'aimerais commander ce produit {{ langConverter($products->en_Product_Name, $products->fr_Product_Name) }} trouvé sur le site https://adjiacompany.com/public/product/single/{!! $products->en_Product_Slug !!}/" class="primary-btn buyNow"
                                        >{{ __('Buy Now') }}</a>
                                </div>

                            </div>
                            <div class="product-right-bottom">
                                <ul class="features">
                                    <li class="single-feature"><img class="icon"
                                            src="{{ asset('frontend/assets/images/delivery-van-icon.svg') }}"
                                            alt="icon" /><strong
                                            class="feature-title">{{ __('Estimated Delivery:') }}</strong><span
                                            class="feature-text">{{ allsetting()['estimating_delivery'] }}</span></li>
                                    <li class="single-feature"><img class="icon"
                                            src="{{ asset('frontend/assets/images/shipping-return.svg') }}"
                                            alt="icon" /><strong
                                            class="feature-title">{{ __('Shipping Charge:') }}</strong><span
                                            class="feature-text">
                                            @if (@allsetting()['shipping_free_text'])
                                                {{ @allsetting()['shipping_free_text'] }}
                                            @else
                                                {{ currencyConverter(allsetting()['shipping_charge']) }}
                                            @endif
                                            {{-- {{ __('On all orders over') }}
                                            {{ currencyConverter(allsetting()['shipping_charge']) }} --}}
                                        </span>
                                    </li>
                                </ul>



                                @if ($allsettings['news_letter_status'] == '1')
                                    <div class="guarantee-checkout-area">
                                        <h3 class="guarantee-title">{{ $allsettings['news_letter_title'] }}</h3>
                                        <img src="{{ asset(IMG_FOOTER_PATH . $allsettings['news_letter_img']) }}"
                                            alt="payment-method-image" />
                                    </div>
                                @endif

                                <div class="share-area mt-30">
                                    <h3 class="share-title">{{ __('SHARE:') }}</h3>
                                    <ul class="social-media a2a_kit">
                                        <li class="media-item"><a class="media-link facebook a2a_button_facebook"
                                                href="javascript:void(0)"><i class="fab fa-facebook-f"></i></a></li>
                                        <li class="media-item"><a class="media-link twitter a2a_button_twitter"
                                                href="javascript:void(0)"><i class="fab fa-twitter"></i></a></li>
                                        <li class="media-item"><a class="media-link linkedin a2a_button_linkedin"
                                                href="javascript:void(0)"><i class="fab fa-linkedin-in"></i></a></li>
                                        <li class="media-item"><a class="media-link pinterest a2a_button_pinterest"
                                                href="javascript:void(0)"><i class="fab fa-pinterest-p"></i></a></li>
                                    </ul>
                                    <script async src="https://static.addtoany.com/menu/page.js"></script>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="product-bottom-info mt-50">
                <div class="nav-tabs-menu">
                    <ul class="nav nav-tabs" id="ProductTab" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active" id="Description-tab" data-bs-toggle="tab"
                                data-bs-target="#Description" type="button" role="tab" aria-controls="Description"
                                aria-selected="true">
                                {{ __('Description') }}</button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="Reviews-tab" data-bs-toggle="tab" data-bs-target="#Reviews"
                                type="button" role="tab" aria-controls="Reviews" aria-selected="false">
                                {{ __('Reviews') }}</button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="Shipping-Return-tab" data-bs-toggle="tab"
                                data-bs-target="#Shipping-Return" type="button" role="tab"
                                aria-controls="Shipping-Return" aria-selected="false">
                                {{ __('Shipping & Return') }}</button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="Additional-Information-tab" data-bs-toggle="tab"
                                data-bs-target="#Additional-Information" type="button" role="tab"
                                aria-controls="Additional-Information" aria-selected="false">
                                {{ __('Additional Information') }}</button>
                        </li>
                    </ul>
                </div>

                <div class="tab-content" id="ProductTabContent">

                    <div class="tab-pane fade show active" id="Description" role="tabpanel"
                        aria-labelledby="Description-tab">
                        <div class="product-description">
                            {!! langConverter($products->en_Description, $products->fr_Description) !!}
                        </div>
                    </div>

                    <div class="tab-pane fade" id="Reviews" role="tabpanel" aria-labelledby="Reviews-tab">
                        <div class="product-reviews">
                            <div class="review-top">
                                <div class="review-top-left">
                                    <span class="review-point">{{ productReviewNumber($products->id) }}</span>
                                    <!-- This is server side code. User can not modify it. -->
                                    {!! productReview($products->id) !!}
                                    <span class="review-count">{{ productReviewerNumber($products->id) }}
                                        {{ __('Reviews') }}</span>
                                </div>
                            </div>

                            <div class="reviews-list">
                                @forelse($products->product_reviews as $review)
                                    <div class="single-review">
                                        <div class="reviewer">
                                            <div class="reviewer-wrap">
                                                <img class="reviewer-image"
                                                    src="{{ isset($review->user->image) ? asset(AdminProfilePicture() . $review->user->image) : Avatar::create($review->user->name)->toBase64() }}"
                                                    alt="reviewer-image" />
                                                <h4 class="reviewer-name">{{ $review->user->name }}</h4>
                                            </div>
                                        </div>
                                        <div class="review-middle">
                                            <!-- This is server side code. User can not modify it. -->
                                            {!! reviewRating($review->id) !!}
                                            <span
                                                class="remiew-time">{{ \Carbon\Carbon::parse($review->created_at)->diffForHumans() }}</span>
                                        </div>
                                        <h4 class="review-meta"><span
                                                class="time">{{ \Carbon\Carbon::parse($review->created_at)->format('jS M Y') }}
                                            </span> by <a class="author"
                                                href="javascript:void(0)">{{ $review->user->name }}</a></h4>
                                        <p class="review-text">{{ $review->feedback }}</p>
                                    </div>
                                @empty
                                    <h1>{{ __('No Review Yet!') }}</h1>
                                @endforelse

                            </div>
                        </div>
                    </div>
                    <div class="tab-pane fade" id="Shipping-Return" role="tabpanel"
                        aria-labelledby="Shipping-Return-tab">
                        <div class="shipping-return-area">
                            {!! langConverter($products->en_ShippingReturn, $products->fr_ShippingReturn) !!}
                        </div>
                    </div>
                    <div class="tab-pane fade" id="Additional-Information" role="tabpanel"
                        aria-labelledby="Additional-Information-tab">
                        {!! langConverter($products->en_AdditionalInformation, $products->fr_AdditionalInformation) !!}
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- product-single-area end here  -->

    <!-- Featured Products area start here  -->
    <div class="featured-productss-area section-top pb-100">
        <div class="container">
            <div class="section-header-area">
                <div class="row">
                    <div class="col-md-6">
                        <h3 class="sub-title">{{ __('Similar Products') }}</h3>
                        <h2 class="section-title">{{ __('Related Products') }}</h2>
                    </div>
                    <div class="col-md-6 align-self-end text-md-end">
                        <a href="{{ route('all.product') }}" class="see-btn">{{ __('See All') }}</a>
                    </div>
                </div>
            </div>
            <div class="row">
                @forelse($similar_product as $product)
                    <div class="col-lg-3 col-md-4 col-sm-6">
                        <div class="single-grid-product">
                            <div class="product-top" style="text-align: center;">
                                <a href="{{ route('single.product', $product->en_Product_Slug) }}"><img
                                        class="product-thumbnal" style="width: 297px ; height: 307px; "
                                        src="{{ asset(ProductImage() . $product->Primary_Image) }}" alt="product" /></a>
                                <div class="product-flags">
                                    @if ($product->ItemTag)
                                        <span class="product-flag sale">ADJIA</span>
                                    @endif
                                </div>
                                <ul class="prdouct-btn-wrapper">
                                    <li class="single-product-btn">
                                        <a class="addToWishlist product-btn MyWishList" data-id="{{ $products->id }}"
                                            href="javascript:void(0)" title="{{ __('Add To Compare') }}"><i
                                                class="icon flaticon-bar-chart"></i></a>
                                    </li>
                                    <li class="single-product-btn">
                                        <a class="addCompare product-btn CompareList" data-id="{{ $products->id }}"
                                            href="javascript:void(0)" title="{{ __('Add To Wishlist') }}"><i
                                                class="icon flaticon-like"></i></a>
                                    </li>
                                </ul>
                            </div>


                            <div class="product-info text-center">
                                @foreach ($product->product_tags as $ppt)
                                    <h4 class="product-catagory">{{ $ppt->tag }}</h4>
                                @endforeach
                                <h3 class="product-name"><a class="product-link"
                                        href="{{ route('single.product', $product->en_Product_Slug) }}">{{ langConverter($product->en_Product_Name, $product->fr_Product_Name) }}</a>
                                </h3>
                                <!-- This is server side code. User can not modify it. -->
                                {!! productReview($product->id) !!}
                                <a href="{{ route('single.product', $product->en_Product_Slug) }}" title="Commander ce {{ langConverter($product->en_Product_Name, $product->fr_Product_Name) }}" class="add-cart addCart"
                                >Commander <i
                                    class="icon fas fa-arrow-right"></i></a>
                            </div>
                        </div>
                    </div>
                @empty
                    <h1>{{ __('No related product found!') }}</h1>
                @endforelse
            </div>
        </div>
    </div>
@endsection
