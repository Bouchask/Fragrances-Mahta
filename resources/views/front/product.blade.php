<!DOCTYPE html>
<html lang="fr" dir="ltr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $product->name }} - Mahta Shop</title>
    <meta name="description" content="{{ \Illuminate\Support\Str::limit(strip_tags($product->description ?: 'Découvrez ' . $product->name . ', soin capillaire d\'exception Mahta Shop.'), 160) }}">
    <meta name="keywords" content="{{ $product->name }}, soins capillaires, lissage Lizze, Mahta Shop, acheter cosmétique maroc">
    <meta name="robots" content="index, follow">
    <link rel="canonical" href="{{ url()->current() }}">
    <meta property="og:type" content="product">
    <meta property="og:title" content="{{ $product->name }} - Mahta Shop">
    <meta property="og:description" content="{{ \Illuminate\Support\Str::limit(strip_tags($product->description ?: $product->name . ' disponible sur la boutique officielle Mahta Shop.'), 200) }}">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:site_name" content="Mahta Shop">
    <meta property="og:image" content="{{ asset($product->image_url) }}">
    <meta property="product:price:amount" content="{{ $product->price }}">
    <meta property="product:price:currency" content="MAD">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('style.css') }}?v=2.1">
    <script type="application/ld+json">
    {
      "@@context": "https://schema.org",
      "@@type": "Product",
      "name": "{{ $product->name }}",
      "image": ["{{ asset($product->image_url) }}"],
      "description": "{{ \Illuminate\Support\Str::limit(strip_tags($product->description ?: $product->name . ' de la gamme Mahta Shop.'), 300) }}",
      "sku": "FM-{{ $product->id }}",
      "offers": {
        "@@type": "Offer",
        "url": "{{ url()->current() }}",
        "priceCurrency": "MAD",
        "price": "{{ $product->price }}",
        "priceValidUntil": "2027-12-31",
        "availability": "https://schema.org/InStock",
        "seller": {
          "@@type": "Organization",
          "name": "Mahta Shop"
        }
      }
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
                        <span>Mahta Shop</span>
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
        
        <!-- Product Detail Section -->
        <div class="product-detail">
            <!-- Left: Image -->
            <div class="product-detail__media">
                @if($product->image_data)
                    <img src="{{ $product->image_data }}" alt="{{ $product->name }}">
                @else
                    <img src="{{ asset('image/lizze/luxury_hair_straightener_advertisement.webp') }}" alt="{{ $product->name }}">
                @endif
            </div>

            <!-- Right: Info -->
            <div class="product-detail__info">
                <nav class="breadcrumb">
                    <a href="{{ route('home') }}">Ma boutique</a>
                    @if($product->collection)
                        <span>/</span> <a href="{{ route('catalogue') }}?collection={{ $product->collection->slug }}">{{ $product->collection->name }}</a>
                    @endif
                </nav>

                <h1 class="product-detail__title">{{ $product->name }}</h1>

                <div class="product-detail__price-container">
                    @if($product->original_price)
                        <span class="price-old">{{ number_format($product->original_price, 2) }} dh</span>
                    @endif
                    <span class="price-new">{{ number_format($product->price, 2) }} dh</span>
                    @if($product->original_price > $product->price)
                        <span class="badge badge--sale">En vente</span>
                    @endif
                </div>

                @if($product->colors && count($product->colors) > 0)
                <div class="product-detail__color" style="margin-bottom: 20px;">
                    <label style="display: block; font-size: 13px; color: #64748b; font-weight: 500; margin-bottom: 12px; text-transform: uppercase; letter-spacing: 0.05em;">Couleur</label>
                    <div style="display: flex; gap: 10px; flex-wrap: wrap;">
                        @php
                            $presetColors = [
                                'Noir' => '#000000', 'Blanc' => '#FFFFFF', 'Rouge' => '#EF4444', 
                                'Bleu' => '#3B82F6', 'Rose' => '#EC4899', 'Gris' => '#6B7280', 
                                'Or' => '#EAB308', 'Argent' => '#94A3B8'
                            ];
                        @endphp
                        @foreach($product->colors as $index => $color)
                            @php
                                $parts = explode('|', $color);
                                $name = $parts[0];
                                $hex = $parts[1] ?? ($presetColors[$name] ?? '#e2e8f0');
                            @endphp
                            <label style="cursor: pointer; display: flex; flex-direction: column; items-center; gap: 4px; position: relative;" title="{{ $name }}">
                                <input type="radio" name="color" value="{{ $name }}" style="position: absolute; opacity: 0; pointer-events: none;" {{ $index === 0 ? 'checked' : '' }} onchange="updateColorSelection(this)">
                                <span class="color-swatch" style="display: inline-block; width: 32px; height: 32px; border-radius: 50%; background-color: {{ $hex }}; border: 1px solid #cbd5e1; box-shadow: inset 0 2px 4px rgba(0,0,0,0.06); transition: all 0.2s ease; outline: 2px solid transparent; outline-offset: 2px;" data-hex="{{ $hex }}"></span>
                            </label>
                        @endforeach
                    </div>
                    @php
                        $firstParts = explode('|', $product->colors[0] ?? '');
                        $firstName = $firstParts[0] ?? '';
                    @endphp
                    <div id="selected-color-name" style="margin-top: 8px; font-size: 14px; font-weight: 600; color: #1e293b;">{{ $firstName }}</div>
                </div>
                
                <style>
                    input[name="color"]:checked + .color-swatch {
                        outline-color: #0f172a !important;
                        transform: scale(1.1);
                    }
                </style>
                <script>
                        function updateColorSelection(radio) {
                        document.getElementById('selected-color-name').textContent = radio.value;
                            const orderColor = document.getElementById('product-order-color');
                            if (orderColor) orderColor.value = radio.value;
                    }
                </script>
                @endif

                <div class="product-detail__quantity">
                    <label>Quantité</label>
                    <div class="quantity-selector">
                        <button type="button" class="qty-btn" onclick="updateQty(-1)">-</button>
                        <input type="number" id="qty-input" value="{{ old('quantity', 1) }}" min="1" readonly>
                        <button type="button" class="qty-btn" onclick="updateQty(1)">+</button>
                    </div>
                </div>

                <div class="product-detail__actions">
                    <button type="button" class="btn btn--outline btn--full" onclick="addToCart({{ $product->id }}, '{{ addslashes($product->name) }}', {{ $product->price }}, {{ $product->original_price ?: 'null' }}, document.querySelector('.product-detail__media img') ? document.querySelector('.product-detail__media img').src : '', parseInt(document.getElementById('qty-input').value) || 1, document.querySelector('input[name=\'color\']:checked') ? document.querySelector('input[name=\'color\']:checked').value : null)">Ajouter au panier</button>
                </div>

                <form class="product-order-form" action="{{ route('checkout') }}" method="POST" dir="rtl">
                    @csrf
                    <input type="hidden" name="product_id" value="{{ $product->id }}">
                    <input type="hidden" name="quantity" id="product-order-quantity" value="{{ old('quantity', 1) }}">
                    <input type="hidden" name="color" id="product-order-color" value="{{ old('color', $firstName ?? '') }}">

                    <h2 class="product-order-form__title">الدفع عند الاستلام</h2>

                    <div class="product-order-form__field">
                        <label for="order-name">الاسم الأول <span>*</span></label>
                        <div class="product-order-form__control">
                            <input id="order-name" type="text" name="name" value="{{ old('name') }}" placeholder="أدخل اسمك الأول" autocomplete="given-name" required>
                            <span class="product-order-form__icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2M12 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8Z"/></svg>
                            </span>
                        </div>
                        @error('name') <small class="product-order-form__error">{{ $message }}</small> @enderror
                    </div>

                    <div class="product-order-form__field">
                        <label for="order-phone">الهاتف <span>*</span></label>
                        <div class="product-order-form__control">
                            <input id="order-phone" type="tel" name="phone" value="{{ old('phone') }}" placeholder="أدخل رقم هاتفك" autocomplete="tel" inputmode="tel" required>
                            <span class="product-order-form__icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.8 19.8 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.12 4.2 2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.12.9.33 1.78.7 2.62a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.46-1.27a2 2 0 0 1 2.11-.45c.84.37 1.72.58 2.62.7A2 2 0 0 1 22 16.92Z"/></svg>
                            </span>
                        </div>
                        @error('phone') <small class="product-order-form__error">{{ $message }}</small> @enderror
                    </div>

                    <div class="product-order-form__field">
                        <label for="order-city">المدينة <span>*</span></label>
                        <div class="product-order-form__control">
                            <input id="order-city" type="text" name="delivery_city" value="{{ old('delivery_city') }}" placeholder="أدخل المدينة" autocomplete="address-level2" required>
                            <span class="product-order-form__icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24"><path d="M3 21h18M5 21V7l8-4v18M19 21V11l-6-4M9 9v.01M9 12v.01M9 15v.01M9 18v.01M15 14v.01M15 17v.01M15 20v.01"/></svg>
                            </span>
                        </div>
                        @error('delivery_city') <small class="product-order-form__error">{{ $message }}</small> @enderror
                    </div>

                    <div class="product-order-form__field">
                        <label for="order-address">العنوان <span>*</span></label>
                        <div class="product-order-form__control">
                            <input id="order-address" type="text" name="delivery_address" value="{{ old('delivery_address') }}" placeholder="أدخل العنوان" autocomplete="street-address" required>
                            <span class="product-order-form__icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24"><path d="M20 10c0 5-8 12-8 12S4 15 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/></svg>
                            </span>
                        </div>
                        @error('delivery_address') <small class="product-order-form__error">{{ $message }}</small> @enderror
                    </div>

                    <button id="product-order-submit" class="product-order-form__submit" type="submit" data-unit-price="{{ $product->price }}">
                        تأكيد الطلب — {{ number_format($product->price * (int) old('quantity', 1), 2) }} درهم
                    </button>
                    @error('error') <p class="product-order-form__error product-order-form__general-error">{{ $message }}</p> @enderror
                </form>

                <div class="product-detail__share">
                    <button class="btn-share">
                        <svg viewBox="0 0 24 24" width="16" height="16" stroke="currentColor" stroke-width="2" fill="none"><circle cx="18" cy="5" r="3"></circle><circle cx="6" cy="12" r="3"></circle><circle cx="18" cy="19" r="3"></circle><line x1="8.59" y1="13.51" x2="15.42" y2="17.49"></line><line x1="15.41" y1="6.51" x2="8.59" y2="10.49"></line></svg>
                        Share
                    </button>
                </div>
            </div>
        </div>

        <!-- Cross-sell Section -->
        @if($relatedProducts->count() > 0)
        <div class="cross-sell-section">
            <h2 class="cross-sell-title">You may also like</h2>
            
            <div class="product-grid">
                @foreach($relatedProducts as $related)
                <div class="product-card">
                    <a href="{{ route('product', $related->slug) }}" class="product-card__link">
                        <div class="product-card__image-wrapper">
                            @if($related->image_data)
                                <img src="{{ $related->image_data }}" alt="{{ $related->name }}">
                            @else
                                <img src="{{ asset('image/lizze/luxury_hair_straightener_advertisement.webp') }}" alt="{{ $related->name }}">
                            @endif
                        </div>
                        <div class="product-card__info">
                            <h3 class="product-card__title">{{ $related->name }}</h3>
                            <div class="product-card__prices">
                                @if($related->original_price)
                                    <span class="price-old">{{ number_format($related->original_price, 2) }} dh</span>
                                @endif
                                <span class="price-new">{{ number_format($related->price, 2) }} dh</span>
                            </div>
                        </div>
                    </a>
                </div>
                @endforeach
            </div>
        </div>
        @endif

    </main>

    <!-- Footer -->
    <footer class="footer">
        <div class="footer__logo">
            <a href="{{ route('home') }}" style="text-decoration: none; color: inherit;"><h2>Mahta Shop</h2></a>
        </div>
        <div class="footer__socials" style="display: flex; gap: 16px; justify-content: center; align-items: center; margin: 15px 0;">
            @include('front.partials.social-icons')
        </div>
        <div class="footer__bottom">
            <p>&copy; 2026, Mahta Shop. Tous droits réservés.</p>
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
    <script src="{{ asset('script.js') }}?v=2.1"></script>
</body>
</html>
