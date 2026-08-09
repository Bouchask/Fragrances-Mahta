<!DOCTYPE html>
<html lang="fr" dir="ltr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Catalogue & Soins Capillaires - Fragrances Mahta</title>
    <meta name="description" content="Explorez notre catalogue officiel Fragrances Mahta : élixirs parfumés, masques, lissage professionnel Lizze et soins capillaires haut de gamme au Maroc.">
    <meta name="keywords" content="Catalogue Fragrances Mahta, soins capillaires, produits Lizze, lissage capillaire, élixir maroc, cosmétique luxe">
    <meta name="robots" content="index, follow">
    <link rel="canonical" href="{{ url()->current() }}">
    <meta property="og:type" content="website">
    <meta property="og:title" content="Catalogue & Soins Capillaires - Fragrances Mahta">
    <meta property="og:description" content="Notre collection complète d'élixirs capillaires d'exception avec paiement à la livraison.">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:site_name" content="Fragrances Mahta">
    <meta property="og:image" content="{{ asset('image/accuel.webp') }}">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <!-- Using a modern sans-serif to match the clean look -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('style.css') }}?v=2.3">
    <script type="application/ld+json">
    {
      "@@context": "https://schema.org",
      "@@type": "CollectionPage",
      "name": "Catalogue & Soins Capillaires - Fragrances Mahta",
      "url": "{{ url()->current() }}",
      "description": "Catalogue complet des produits de soins capillaires professionnels Fragrances Mahta et Lizze."
    }
    </script>
    @include('front.partials.analytics')
</head>
<body>


    <!-- Header -->
    <header class="header">
        <div class="header__container">
            <div class="header__icon-left">
                <svg viewBox="0 0 24 24" width="24" height="24" stroke="currentColor" stroke-width="2" fill="none" class="hamburger-icon" onclick="openMobileNav()"><line x1="3" y1="12" x2="21" y2="12"></line><line x1="3" y1="6" x2="21" y2="6"></line><line x1="3" y1="18" x2="21" y2="18"></line></svg>
                <svg viewBox="0 0 24 24" width="20" height="20" stroke="currentColor" stroke-width="2" fill="none" onclick="openSearchModal()" style="cursor: pointer;" title="Rechercher"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
            </div>
            
            <div class="header__logo">
                <a href="{{ route('home') }}" style="text-decoration: none; color: inherit;">
                    <h2 style="display: inline-flex; align-items: center; gap: 10px; margin: 0;">
                        <svg viewBox="0 0 24 24" width="26" height="26" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" style="color: #cbd5e1; flex-shrink: 0;"><path d="M3 7l1-4h16l1 4"></path><path d="M2 7h20v4a2 2 0 0 1-2 2h-1a2 2 0 0 1-2-2 2 2 0 0 1-2 2h-2a2 2 0 0 1-2-2 2 2 0 0 1-2 2H9a2 2 0 0 1-2-2 2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V7z"></path><path d="M4 13v7a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-7"></path><line x1="12" y1="17" x2="12" y2="22"></line></svg>
                        <span>Fragrances Mahta</span>
                    </h2>
                </a>
            </div>
            
            <div class="header__icons-right">
                <svg viewBox="0 0 24 24" width="22" height="22" stroke="currentColor" stroke-width="2" fill="none" class="cart-icon" onclick="openCart()" style="cursor: pointer;"><path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"></path><line x1="3" y1="6" x2="21" y2="6"></line><path d="M16 10a4 4 0 0 1-8 0"></path></svg>
            </div>
        </div>
        <nav class="header__nav">
            <ul>
                <li><a href="{{ route('home') }}">Accueil</a></li>
                <li><a href="{{ route('catalogue') }}">Catalogue</a></li>
                <li><a href="{{ route('contact') }}">Contact</a></li>
            </ul>
        </nav>
    </header>

    <main class="main-content">
        <!-- Collection Header -->
        <div class="collection-header">
            <h1 class="collection-title">{{ $currentCollection ? $currentCollection->name : 'Tous les Produits' }}</h1>
            @if($currentCollection && $currentCollection->description)
                <p style="text-align: center; margin-top: 10px; color: #666; max-width: 700px; margin-left: auto; margin-right: auto;">{{ $currentCollection->description }}</p>
            @endif
        </div>

        <!-- Filters Row -->
        <div class="collection-filters">
            <div class="filters-left">
                <form method="GET" action="{{ route('catalogue') }}" class="sort-container" id="collection-filter-form">
                    @if(request('sort'))
                        <input type="hidden" name="sort" value="{{ request('sort') }}">
                    @endif
                    @if(request('q'))
                        <input type="hidden" name="q" value="{{ request('q') }}">
                    @endif
                    <span class="filter-label">Collection :</span>
                    
                    <div class="custom-listbox-container" style="position: relative; display: inline-block;">
                        <input type="hidden" name="collection" id="collection-input" value="{{ request('collection') }}">
                        <button type="button" class="sort-select" onclick="toggleListbox('collection-listbox')" id="collection-listbox-btn" style="display: flex; align-items: center; justify-content: space-between; gap: 10px; width: auto; min-width: 180px; height: 34px; box-sizing: border-box;">
                            <span id="collection-listbox-text" style="white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 200px;">
                                @if($currentCollection)
                                    {{ $currentCollection->name }} ({{ $currentCollection->products_count ?? $currentCollection->products()->where('is_active', true)->count() }})
                                @else
                                    Tous les produits ({{ $allProductsCount ?? \App\Models\Product::where('is_active', true)->count() }})
                                @endif
                            </span>
                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 9l6 6 6-6"/></svg>
                        </button>
                        
                        <div id="collection-listbox" class="custom-listbox-menu" style="display: none; position: absolute; top: calc(100% + 4px); left: 0; background: #fff; border: 1px solid #e2e8f0; border-radius: 6px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1), 0 2px 4px -1px rgba(0,0,0,0.06); width: 100%; min-width: 200px; max-height: 250px; overflow-y: auto; z-index: 50; padding: 4px 0;">
                            <div class="listbox-option hover:bg-slate-50" onclick="selectCollection('', 'Tous les produits ({{ $allProductsCount ?? \App\Models\Product::where('is_active', true)->count() }})')" style="padding: 8px 14px; cursor: pointer; font-size: 13px; font-weight: 500; transition: background 0.1s; {{ !$currentCollection ? 'background: #f8fafc; color: #000;' : 'color: #475569;' }}" onmouseover="this.style.background='#f1f5f9'" onmouseout="this.style.background='{{ !$currentCollection ? '#f8fafc' : 'transparent' }}'">
                                Tous les produits ({{ $allProductsCount ?? \App\Models\Product::where('is_active', true)->count() }})
                            </div>
                            @if(isset($collections))
                                @foreach($collections as $col)
                                    <div class="listbox-option hover:bg-slate-50" onclick="selectCollection('{{ $col->slug ?: $col->id }}', '{{ addslashes($col->name) }} ({{ $col->products_count ?? $col->products()->where('is_active', true)->count() }})')" style="padding: 8px 14px; cursor: pointer; font-size: 13px; font-weight: 500; transition: background 0.1s; {{ ($currentCollection && ($currentCollection->id == $col->id || $currentCollection->slug == $col->slug)) ? 'background: #f8fafc; color: #000;' : 'color: #475569;' }}" onmouseover="this.style.background='#f1f5f9'" onmouseout="this.style.background='{{ ($currentCollection && ($currentCollection->id == $col->id || $currentCollection->slug == $col->slug)) ? '#f8fafc' : 'transparent' }}'">
                                        {{ $col->name }} ({{ $col->products_count ?? $col->products()->where('is_active', true)->count() }})
                                    </div>
                                @endforeach
                            @endif
                        </div>
                    </div>
                </form>
                <script>
                    function toggleListbox(id) {
                        const el = document.getElementById(id);
                        if (el.style.display === 'none') {
                            // close others
                            document.querySelectorAll('.custom-listbox-menu').forEach(menu => menu.style.display = 'none');
                            el.style.display = 'block';
                        } else {
                            el.style.display = 'none';
                        }
                    }
                    function selectCollection(value, text) {
                        document.getElementById('collection-input').value = value;
                        document.getElementById('collection-listbox-text').textContent = text;
                        document.getElementById('collection-listbox').style.display = 'none';
                        document.getElementById('collection-filter-form').submit();
                    }
                    document.addEventListener('click', function(e) {
                        if (!e.target.closest('.custom-listbox-container')) {
                            document.querySelectorAll('.custom-listbox-menu').forEach(menu => menu.style.display = 'none');
                        }
                    });
                </script>
                @if($currentCollection)
                    <a href="{{ route('catalogue', array_merge(request('sort') ? ['sort' => request('sort')] : [], request('q') ? ['q' => request('q')] : [])) }}" class="btn-reset-filter" title="Réinitialiser le filtre">&times; Réinitialiser</a>
                @endif
                @if(request('q'))
                    <a href="{{ route('catalogue', array_merge(request('collection') ? ['collection' => request('collection')] : [], request('sort') ? ['sort' => request('sort')] : [])) }}" class="btn-reset-filter" style="background: #0f172a; color: #fff; border-color: #0f172a;" title="Supprimer la recherche">🔍 "{{ request('q') }}" &times;</a>
                @endif
            </div>
            <div class="filters-right">
                <form method="GET" action="{{ route('catalogue') }}" class="sort-container" id="sort-filter-form">
                    @if(request('collection'))
                        <input type="hidden" name="collection" value="{{ request('collection') }}">
                    @endif
                    @if(request('q'))
                        <input type="hidden" name="q" value="{{ request('q') }}">
                    @endif
                    <span class="filter-label">Trier par :</span>
                    
                    <div class="custom-listbox-container" style="position: relative; display: inline-block;">
                        <input type="hidden" name="sort" id="sort-input" value="{{ request('sort', 'latest') }}">
                        <button type="button" class="sort-select" onclick="toggleListbox('sort-listbox')" id="sort-listbox-btn" style="display: flex; align-items: center; justify-content: space-between; gap: 10px; width: auto; min-width: 140px; height: 34px; box-sizing: border-box;">
                            <span id="sort-listbox-text" style="white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                                @if(request('sort') == 'asc') Prix croissant
                                @elseif(request('sort') == 'desc') Prix décroissant
                                @else En vedette @endif
                            </span>
                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 9l6 6 6-6"/></svg>
                        </button>
                        
                        <div id="sort-listbox" class="custom-listbox-menu" style="display: none; position: absolute; top: calc(100% + 4px); right: 0; background: #fff; border: 1px solid #e2e8f0; border-radius: 6px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1), 0 2px 4px -1px rgba(0,0,0,0.06); width: 100%; min-width: 150px; z-index: 50; padding: 4px 0;">
                            <div class="listbox-option hover:bg-slate-50" onclick="selectSort('latest', 'En vedette')" style="padding: 8px 14px; cursor: pointer; font-size: 13px; font-weight: 500; transition: background 0.1s; {{ request('sort', 'latest') == 'latest' ? 'background: #f8fafc; color: #000;' : 'color: #475569;' }}" onmouseover="this.style.background='#f1f5f9'" onmouseout="this.style.background='{{ request('sort', 'latest') == 'latest' ? '#f8fafc' : 'transparent' }}'">
                                En vedette
                            </div>
                            <div class="listbox-option hover:bg-slate-50" onclick="selectSort('asc', 'Prix croissant')" style="padding: 8px 14px; cursor: pointer; font-size: 13px; font-weight: 500; transition: background 0.1s; {{ request('sort') == 'asc' ? 'background: #f8fafc; color: #000;' : 'color: #475569;' }}" onmouseover="this.style.background='#f1f5f9'" onmouseout="this.style.background='{{ request('sort') == 'asc' ? '#f8fafc' : 'transparent' }}'">
                                Prix croissant
                            </div>
                            <div class="listbox-option hover:bg-slate-50" onclick="selectSort('desc', 'Prix décroissant')" style="padding: 8px 14px; cursor: pointer; font-size: 13px; font-weight: 500; transition: background 0.1s; {{ request('sort') == 'desc' ? 'background: #f8fafc; color: #000;' : 'color: #475569;' }}" onmouseover="this.style.background='#f1f5f9'" onmouseout="this.style.background='{{ request('sort') == 'desc' ? '#f8fafc' : 'transparent' }}'">
                                Prix décroissant
                            </div>
                        </div>
                    </div>
                </form>
                <script>
                    function selectSort(value, text) {
                        document.getElementById('sort-input').value = value;
                        document.getElementById('sort-listbox-text').textContent = text;
                        document.getElementById('sort-listbox').style.display = 'none';
                        document.getElementById('sort-filter-form').submit();
                    }
                </script>
                <span class="product-count">{{ $products->count() }} produit{{ $products->count() > 1 ? 's' : '' }}</span>
            </div>
        </div>

        <!-- Product Grid -->
        <div class="product-grid">
            @forelse($products as $product)
            <div class="product-card">
                <a href="{{ route('product', $product->slug) }}" class="product-card__link">
                    <div class="product-card__image-wrapper">
                        @if($product->original_price > $product->price)
                            <span class="badge badge--sale">En vente</span>
                        @endif
                        @if($product->image_data)
                            <img src="{{ $product->image_data }}" alt="{{ $product->name }}">
                        @else
                            <img src="{{ asset('image/lizze/luxury_hair_straightener_advertisement.webp') }}" alt="{{ $product->name }}">
                        @endif
                    </div>
                    <div class="product-card__info">
                        <h3 class="product-card__title">{{ $product->name }}</h3>
                        <div class="product-card__prices">
                            @if($product->original_price)
                                <span class="price-old">{{ number_format($product->original_price, 2) }} dh</span>
                            @endif
                            <span class="price-new">{{ number_format($product->price, 2) }} dh</span>
                        </div>
                    </div>
                </a>
                <div class="product-card__action">
                    <button type="button" class="btn btn--outline" onclick="addToCart({{ $product->id }}, '{{ addslashes($product->name) }}', {{ $product->price }}, {{ $product->original_price ?: 'null' }}, this.closest('.product-card').querySelector('img').src, 1)">Ajouter au panier</button>
                </div>
            </div>
            @empty
                <div style="grid-column: 1 / -1; text-align: center; padding: 40px 20px;">
                    <p style="font-size: 18px; color: #666;">Aucun produit disponible dans cette sélection.</p>
                </div>
            @endforelse
        </div>
    </main>

    <!-- Footer -->
    <footer class="footer">
        <div class="footer__logo">
            <a href="{{ route('home') }}" style="text-decoration: none; color: inherit;"><h2>Fragrances Mahta</h2></a>
        </div>
        <div class="footer__socials" style="display: flex; gap: 16px; justify-content: center; align-items: center; margin: 15px 0;">
            @include('front.partials.social-icons')
        </div>
        <div class="footer__bottom">
            <p>&copy; 2026, Fragrances Mahta. Tous droits réservés.</p>
        </div>
    </footer>

    @include('front.partials.cart-drawer')

    <!-- Mobile Nav Drawer -->
    <aside class="mobile-nav-drawer" id="mobile-nav-drawer">
        <div class="mobile-nav__header">
            <button class="mobile-nav__close" onclick="closeMobileNav()">
                <svg viewBox="0 0 24 24" width="28" height="28" stroke="currentColor" stroke-width="1.5" fill="none"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
            </button>
        </div>
        
        <nav class="mobile-nav__menu">
            <ul>
                <li><a href="{{ route('home') }}">Accueil</a></li>
                <li><a href="{{ route('catalogue') }}">Catalogue</a></li>
                <li><a href="{{ route('contact') }}">Contact</a></li>
            </ul>
        </nav>

        <div class="mobile-nav__footer">
            <div class="mobile-nav__socials" style="display: flex; gap: 16px; align-items: center; justify-content: center; width: 100%; margin-top: 10px;">
                @include('front.partials.social-icons')
            </div>
        </div>
    </aside>

    @include('front.partials.checkout-modal')
    @include('front.partials.search-modal')
    <script src="{{ asset('script.js') }}"></script>
</body>
</html>
