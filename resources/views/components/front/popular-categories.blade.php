@props(['limit' => 6, 'variant' => 'list', 'exclude' => null])
@php
    // Catégories les plus fournies (produits actifs) : maillage interne vers les silos du catalogue.
    $popular = \Illuminate\Support\Facades\Cache::remember('seo.popular_categories.' . $limit, 600, fn () => \App\Models\Admin\Category::withCount(['products' => fn ($q) => $q->where('status', 1)])
        ->having('products_count', '>', 0)->orderByDesc('products_count')->limit($limit + 1)->get());
    $popular = $popular->reject(fn ($c) => $c->id == $exclude)->take($limit);
@endphp
@if ($popular->isNotEmpty())
    @if ($variant === 'tags')
        <div class="tf-list-tag">
            @foreach ($popular as $cat)
                @php $catName = langConverter($cat->en_Category_Name, $cat->fr_Category_Name); @endphp
                <a href="{{ route('category.product', $cat->id) }}" class="link-tag" title="{{ $catName }}">{{ $catName }}</a>
            @endforeach
        </div>
    @else
        <ul class="footer-menu-list">
            @foreach ($popular as $cat)
                @php $catName = langConverter($cat->en_Category_Name, $cat->fr_Category_Name); @endphp
                <li><a href="{{ route('category.product', $cat->id) }}" class="cl-text-3 link" title="{{ $catName }}">{{ $catName }}</a></li>
            @endforeach
            <li><a href="{{ route('all.product') }}" class="cl-text-3 link">{{ __('Tous les produits') }}</a></li>
        </ul>
    @endif
@endif
