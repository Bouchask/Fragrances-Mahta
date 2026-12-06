import { useEffect, useMemo, useRef, useState } from 'react';

const apiBase = (import.meta.env.VITE_API_BASE_URL || '/api').replace(/\/$/, '');
const fallbackImage = '/image/lizze/luxury_hair_straightener_advertisement.webp';
const pathname = window.location.pathname.replace(/\/+$/, '') || '/';
const productSlug = pathname.startsWith('/product/')
    ? decodeURIComponent(pathname.slice('/product/'.length))
    : '';
const isHome = pathname === '/';
const isCatalogue = pathname === '/catalogue';
const isContact = pathname === '/contact';
const storefrontCacheKey = 'mahta_storefront_cache_v1';
const storefrontUpdateKey = 'mahta_storefront_updated_at';

function persistStorefront(data) {
    try {
        sessionStorage.setItem(storefrontCacheKey, JSON.stringify({ data, savedAt: Date.now() }));
    } catch (error) {
        console.warn('Les données de la boutique ne peuvent pas être mises en cache.', error);
    }
}

function readStorefrontCache() {
    try {
        const cached = JSON.parse(sessionStorage.getItem(storefrontCacheKey) || 'null');
        const data = cached?.data;

        if (
            data
            && Array.isArray(data.products)
            && Array.isArray(data.collections)
            && Array.isArray(data.banners)
        ) {
            return data;
        }
    } catch (error) {
        console.warn('Le cache de la boutique ne peut pas être lu.', error);
    }

    return null;
}

async function request(path, options = {}) {
    const response = await fetch(`${apiBase}${path}`, {
        ...options,
        headers: {
            Accept: 'application/json',
            ...(options.body ? { 'Content-Type': 'application/json' } : {}),
            ...options.headers,
        },
    });

    let payload;
    try {
        const responseText = await response.text();
        payload = responseText ? JSON.parse(responseText) : {};
    } catch {
        throw new Error(`Le serveur API a renvoyé une réponse non JSON (HTTP ${response.status}). Vérifiez que Laravel tourne sur le port configuré dans vite.config.js.`);
    }

    if (!response.ok) {
        const validationMessage = Object.values(payload.errors || {})[0]?.[0];
        throw new Error(validationMessage || payload.message || 'La requête a échoué.');
    }

    return payload;
}

function readCart() {
    try {
        const saved = JSON.parse(localStorage.getItem('cart_items') || '[]');
        if (!Array.isArray(saved)) return [];

        return saved.map((item) => ({
            product_id: Number(item.product_id ?? item.id),
            quantity: Math.max(1, Number(item.quantity) || 1),
            color: item.color || null,
        })).filter((item) => Number.isInteger(item.product_id) && item.product_id > 0);
    } catch (error) {
        console.warn('Le panier sauvegardé ne peut pas être lu.', error);
        return [];
    }
}

function imageSource(value, width = 900) {
    if (!value) return fallbackImage;
    if (/^https:\/\/res\.cloudinary\.com\/[^/]+\/image\/upload\//i.test(value)) {
        return value.replace('/image/upload/', `/image/upload/f_auto,q_auto,w_${width}/`);
    }
    if (/^(https?:|data:|\/)/i.test(value)) return value;
    return `/${value.replace(/^\/+/, '')}`;
}

function isVideoUrl(value) {
    return typeof value === 'string' && /\/video\/upload\//.test(value);
}

function colorParts(value) {
    const [name, hex] = String(value).split('|');
    const presets = {
        Noir: '#000000',
        Blanc: '#ffffff',
        Rouge: '#ef4444',
        Bleu: '#3b82f6',
        Rose: '#ec4899',
        Gris: '#6b7280',
        Or: '#eab308',
        Argent: '#94a3b8',
    };

    return { name, hex: hex || presets[name] || '#e2e8f0' };
}

function formatPrice(value) {
    return `${Number(value || 0).toFixed(2)} dh`;
}

function Icon({ name, size = 22 }) {
    const paths = {
        menu: <><line x1="3" y1="6" x2="21" y2="6" /><line x1="3" y1="12" x2="21" y2="12" /><line x1="3" y1="18" x2="21" y2="18" /></>,
        search: <><circle cx="11" cy="11" r="8" /><line x1="21" y1="21" x2="16.65" y2="16.65" /></>,
        cart: <><path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z" /><line x1="3" y1="6" x2="21" y2="6" /><path d="M16 10a4 4 0 0 1-8 0" /></>,
        close: <><line x1="18" y1="6" x2="6" y2="18" /><line x1="6" y1="6" x2="18" y2="18" /></>,
        previous: <path strokeLinecap="round" strokeLinejoin="round" d="m15 19-7-7 7-7" />,
        next: <path strokeLinecap="round" strokeLinejoin="round" d="m9 5 7 7-7 7" />,
    };

    return (
        <svg
            aria-hidden="true"
            width={size}
            height={size}
            viewBox="0 0 24 24"
            stroke="currentColor"
            strokeWidth="2"
            fill="none"
            strokeLinecap="round"
            strokeLinejoin="round"
        >
            {paths[name]}
        </svg>
    );
}

function App() {
    const params = new URLSearchParams(window.location.search);
    const [cachedStore] = useState(readStorefrontCache);
    const [store, setStore] = useState(() => cachedStore || { banners: [], collections: [], products: [] });
    const [loading, setLoading] = useState(() => !cachedStore);
    const [loadError, setLoadError] = useState('');
    const [detailProduct, setDetailProduct] = useState(() => cachedStore?.products?.find((product) => product.slug === productSlug) || null);
    const [detailError, setDetailError] = useState('');
    const [search, setSearch] = useState(params.get('q') || '');
    const [collection, setCollection] = useState(params.get('collection') || '');
    const [sort, setSort] = useState(params.get('sort') || 'latest');
    const [cart, setCart] = useState(readCart);
    const [cartOpen, setCartOpen] = useState(false);
    const [mobileNavOpen, setMobileNavOpen] = useState(false);
    const [searchOpen, setSearchOpen] = useState(false);
    const [searchModalValue, setSearchModalValue] = useState(params.get('q') || '');
    const [checkoutOpen, setCheckoutOpen] = useState(false);
    const [submitting, setSubmitting] = useState(false);
    const [checkoutError, setCheckoutError] = useState('');
    const [order, setOrder] = useState(null);
    const [slide, setSlide] = useState(0);
    const [featuredPage, setFeaturedPage] = useState(0);
    const [featuredPerPage, setFeaturedPerPage] = useState(3);
    const [featuredPaused, setFeaturedPaused] = useState(false);
    const featuredTouchStartX = useRef(null);
    const [productQuantity, setProductQuantity] = useState(1);
    const [selectedColor, setSelectedColor] = useState('');
    const [shareFeedback, setShareFeedback] = useState('');

    useEffect(() => {
        let active = true;
        let inFlight = null;
        let refreshQueued = false;

        function refreshStorefront(force = false) {
            if (!active || document.visibilityState === 'hidden') return inFlight;
            if (inFlight) {
                if (force) refreshQueued = true;
                return inFlight;
            }

            inFlight = request('/storefront', { cache: 'no-store' })
                .then(({ data }) => {
                    if (active) {
                        setStore(data);
                        setLoadError('');
                        persistStorefront(data);
                    }
                })
                .catch((error) => {
                    if (active) setLoadError(error.message);
                })
                .finally(() => {
                    if (active) setLoading(false);
                    inFlight = null;
                    if (active && refreshQueued) {
                        refreshQueued = false;
                        refreshStorefront();
                    }
                });

            return inFlight;
        }

        function onVisibilityChange() {
            if (document.visibilityState === 'visible') refreshStorefront();
        }

        function onStorage(event) {
            if (event.key === storefrontUpdateKey) refreshStorefront(true);
        }

        // Product pages can render from the storefront cache immediately. Let the
        // focused product request finish first, then refresh secondary store data.
        const storefrontRefreshTimer = productSlug
            ? window.setTimeout(() => refreshStorefront(), 1200)
            : null;
        if (!productSlug) refreshStorefront();
        window.addEventListener('focus', refreshStorefront);
        window.addEventListener('pageshow', refreshStorefront);
        window.addEventListener('storage', onStorage);
        document.addEventListener('visibilitychange', onVisibilityChange);

        return () => {
            active = false;
            if (storefrontRefreshTimer) window.clearTimeout(storefrontRefreshTimer);
            window.removeEventListener('focus', refreshStorefront);
            window.removeEventListener('pageshow', refreshStorefront);
            window.removeEventListener('storage', onStorage);
            document.removeEventListener('visibilitychange', onVisibilityChange);
        };
    }, []);

    useEffect(() => {
        if (!productSlug) return undefined;
        let active = true;

        function loadProduct() {
            return request(`/products/${encodeURIComponent(productSlug)}`, { cache: 'no-store' })
            .then(({ data }) => {
                if (active) {
                    setDetailProduct(data);
                    setSelectedColor(data.colors?.length ? colorParts(data.colors[0]).name : '');
                }
            })
            .catch((error) => {
                if (active) setDetailError(error.message);
            });
        }

        function refreshProduct() {
            if (document.visibilityState === 'visible') loadProduct();
        }

        loadProduct();
        window.addEventListener('focus', refreshProduct);
        window.addEventListener('storage', refreshProduct);
        document.addEventListener('visibilitychange', refreshProduct);

        return () => {
            active = false;
            window.removeEventListener('focus', refreshProduct);
            window.removeEventListener('storage', refreshProduct);
            document.removeEventListener('visibilitychange', refreshProduct);
        };
    }, []);

    useEffect(() => {
        try {
            localStorage.setItem('cart_items', JSON.stringify(cart));
        } catch (error) {
            console.warn('Le panier ne peut pas être sauvegardé sur cet appareil.', error);
        }
    }, [cart]);

    useEffect(() => {
        document.body.style.overflow = cartOpen || mobileNavOpen || searchOpen || checkoutOpen || Boolean(order)
            ? 'hidden'
            : '';

        return () => {
            document.body.style.overflow = '';
        };
    }, [cartOpen, mobileNavOpen, searchOpen, checkoutOpen, order]);

    useEffect(() => {
        if (store.banners.length < 2) return undefined;
        const interval = window.setInterval(() => {
            setSlide((current) => (current + 1) % store.banners.length);
        }, 5000);

        return () => window.clearInterval(interval);
    }, [store.banners.length]);

    useEffect(() => {
        function updateFeaturedPageSize() {
            setFeaturedPerPage(window.innerWidth <= 520 ? 1 : window.innerWidth <= 900 ? 2 : 3);
        }

        updateFeaturedPageSize();
        window.addEventListener('resize', updateFeaturedPageSize);
        return () => window.removeEventListener('resize', updateFeaturedPageSize);
    }, []);

    useEffect(() => {
        document.title = detailProduct && productSlug
            ? `${detailProduct.name} - Mahta Shop`
            : isCatalogue
                ? 'Catalogue - Mahta Shop'
                : isContact
                    ? 'Contact - Mahta Shop'
                    : 'Mahta Shop - Accueil';
    }, [detailProduct]);

    const products = useMemo(() => {
        const term = search.trim().toLocaleLowerCase();
        const filtered = store.products.filter((product) => {
            const matchesCollection = !collection
                || product.collection?.slug === collection
                || String(product.collection_id) === collection;
            const searchable = [
                product.name,
                product.description,
                product.collection?.name,
            ].filter(Boolean).join(' ').toLocaleLowerCase();

            return matchesCollection && (!term || searchable.includes(term));
        });

        if (sort === 'asc') return filtered.sort((a, b) => Number(a.price) - Number(b.price));
        if (sort === 'desc') return filtered.sort((a, b) => Number(b.price) - Number(a.price));
        return filtered;
    }, [collection, search, sort, store.products]);

    const cartItems = useMemo(() => cart.map((line) => ({
        ...line,
        product: store.products.find((product) => product.id === line.product_id),
    })).filter((line) => line.product), [cart, store.products]);
    const cartCount = cartItems.reduce((total, item) => total + item.quantity, 0);
    const cartTotal = cartItems.reduce((total, item) => total + Number(item.product.price) * item.quantity, 0);
    const featuredPages = useMemo(() => {
        const pages = [];
        for (let index = 0; index < store.products.length; index += featuredPerPage) {
            pages.push(store.products.slice(index, index + featuredPerPage));
        }
        return pages;
    }, [featuredPerPage, store.products]);
    const featuredPageCount = featuredPages.length;
    const currentCollection = store.collections.find((item) => item.slug === collection || String(item.id) === collection);
    const relatedProducts = detailProduct
        ? store.products.filter((item) => item.id !== detailProduct.id)
            .sort((a, b) => Number(b.collection_id === detailProduct.collection_id) - Number(a.collection_id === detailProduct.collection_id))
            .slice(0, 4)
        : [];

    function addToCart(product, quantity = 1, color = null) {
        setCart((current) => {
            const existing = current.find((item) => item.product_id === product.id && item.color === color);
            if (existing) {
                return current.map((item) => item === existing
                    ? { ...item, quantity: item.quantity + quantity }
                    : item);
            }

            return [...current, {
                product_id: product.id,
                quantity,
                color,
            }];
        });
        setCartOpen(true);
    }

    async function shareProduct() {
        try {
            if (navigator.share) {
                await navigator.share({ title: detailProduct?.name || 'Mahta Shop', url: window.location.href });
                setShareFeedback('Lien partagé.');
            } else if (navigator.clipboard?.writeText) {
                await navigator.clipboard.writeText(window.location.href);
                setShareFeedback('Lien copié.');
            } else {
                window.prompt('Copiez le lien du produit :', window.location.href);
                setShareFeedback('');
            }
        } catch (error) {
            if (error.name !== 'AbortError') setShareFeedback('Impossible de partager ce lien.');
        }
    }

    function changeQuantity(productId, color, change) {
        setCart((current) => current
            .map((item) => item.product_id === productId && item.color === color
                ? { ...item, quantity: item.quantity + change }
                : item)
            .filter((item) => item.quantity > 0));
    }

    function removeFromCart(productId, color) {
        setCart((current) => current.filter((item) => !(item.product_id === productId && item.color === color)));
    }

    async function placeOrder(event, orderItems) {
        event.preventDefault();
        setSubmitting(true);
        setCheckoutError('');

        const form = new FormData(event.currentTarget);
        const payload = {
            name: form.get('name'),
            phone: form.get('phone'),
            city: form.get('city') || form.get('delivery_city'),
            delivery_address: form.get('delivery_address'),
            items: orderItems.map(({ product_id, quantity, color }) => ({
                product_id,
                quantity,
                color,
            })),
        };

        try {
            const result = await request('/orders', {
                method: 'POST',
                body: JSON.stringify(payload),
            });
            setOrder(result.data);
            setCart([]);
            setCartOpen(false);
            setCheckoutOpen(false);
        } catch (error) {
            setCheckoutError(error.message);
        } finally {
            setSubmitting(false);
        }
    }

    function submitSearch(event) {
        event.preventDefault();
        const query = searchModalValue.trim();
        window.location.href = `/catalogue${query ? `?q=${encodeURIComponent(query)}` : ''}`;
    }

    function applyCatalogueFilter(key, value) {
        const next = new URLSearchParams(window.location.search);
        if (value) next.set(key, value);
        else next.delete(key);
        const query = next.toString();
        window.location.href = `/catalogue${query ? `?${query}` : ''}`;
    }

    const selectedBanner = store.banners[slide];
    const overlayOpen = cartOpen || mobileNavOpen;

    useEffect(() => {
        setFeaturedPage((current) => Math.min(current, Math.max(0, featuredPageCount - 1)));
    }, [featuredPageCount]);

    useEffect(() => {
        if (featuredPaused || featuredPageCount < 2) return undefined;
        const interval = window.setInterval(() => {
            setFeaturedPage((current) => (current + 1) % featuredPageCount);
        }, 5500);
        return () => window.clearInterval(interval);
    }, [featuredPageCount, featuredPaused]);

    function changeFeaturedPage(amount) {
        setFeaturedPage((current) => (current + amount + featuredPageCount) % featuredPageCount);
    }

    const activeNav = isHome ? 'home' : isCatalogue || productSlug ? 'catalogue' : isContact ? 'contact' : '';
    const navLink = (key) => ({ className: activeNav === key ? 'is-active' : undefined, ...(activeNav === key ? { 'aria-current': 'page' } : {}) });

    return (
        <>
            <AnnouncementTicker variant="sale" text={store.announcement_lines?.top} />
            <header className="header">
                <div className="header__container">
                    <div className="header__icon-left">
                        <button className="icon-button hamburger-icon" type="button" onClick={() => setMobileNavOpen(true)} aria-label="Ouvrir le menu">
                            <Icon name="menu" />
                        </button>
                        <button className="icon-button" type="button" onClick={() => setSearchOpen(true)} aria-label="Rechercher">
                            <Icon name="search" size={20} />
                        </button>
                    </div>
                    <div className="header__logo">
                        <a href="/">
                            <h2>
                                <svg viewBox="0 0 24 24" width="26" height="26" fill="none" stroke="currentColor" strokeWidth="1.6" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true">
                                    <path d="M3 7l1-4h16l1 4" /><path d="M2 7h20v4a2 2 0 0 1-2 2h-1a2 2 0 0 1-2-2 2 2 0 0 1-2 2h-2a2 2 0 0 1-2-2 2 2 0 0 1-2 2H9a2 2 0 0 1-2-2 2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V7z" /><path d="M4 13v7a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-7" /><line x1="12" y1="17" x2="12" y2="22" />
                                </svg>
                                <span>Mahta Shop</span>
                            </h2>
                        </a>
                    </div>
                    <div className="header__icons-right">
                        <button className="icon-button cart-icon-button" type="button" onClick={() => setCartOpen(true)} aria-label={`Ouvrir le panier, ${cartCount} articles`}>
                            <Icon name="cart" size={22} />
                            {cartCount > 0 && <span className="cart-count">{cartCount}</span>}
                        </button>
                    </div>
                </div>
                <nav className="header__nav">
                    <ul>
                        <li><a href="/" {...navLink('home')}>Accueil</a></li>
                        <li><a href="/catalogue" {...navLink('catalogue')}>Catalogue</a></li>
                        <li><a href="/contact" {...navLink('contact')}>Contact</a></li>
                    </ul>
                </nav>
            </header>

            {isHome && (
                <main className="main-content homepage-content">
                    {store.banners.length > 1 ? (
                        <section className="hero-carousel-container" aria-label="Bannières">
                            {store.banners.map((banner, index) => (
                                <div className={`hero-carousel-slide ${index === slide ? 'active' : ''}`} key={banner.id}>
                                    {isVideoUrl(banner.image_url)
                                        ? <video src={banner.image_url} className="hero-banner__image" autoPlay={index === slide} preload={index === slide ? 'auto' : 'none'} loop muted playsInline />
                                        : <img src={imageSource(banner.image_url, 1800)} alt={banner.title || 'Mahta Shop'} className="hero-banner__image" loading={index === slide ? 'eager' : 'lazy'} fetchPriority={index === slide ? 'high' : 'auto'} onError={(event) => { event.currentTarget.onerror = null; event.currentTarget.src = '/image/accuel.webp'; }} />}
                                </div>
                            ))}
                            <button className="hero-carousel-btn hero-carousel-btn--prev" onClick={() => setSlide((slide - 1 + store.banners.length) % store.banners.length)} aria-label="Précédent">
                                <Icon name="previous" />
                            </button>
                            <button className="hero-carousel-btn hero-carousel-btn--next" onClick={() => setSlide((slide + 1) % store.banners.length)} aria-label="Suivant">
                                <Icon name="next" />
                            </button>
                            <div className="hero-carousel-dots">
                                {store.banners.map((banner, index) => (
                                    <button
                                        key={banner.id}
                                        className={`hero-carousel-dot ${index === slide ? 'active' : ''}`}
                                        onClick={() => setSlide(index)}
                                        aria-label={`Afficher la bannière ${index + 1}`}
                                    />
                                ))}
                            </div>
                        </section>
                    ) : (
                        <section className="hero-banner">
                            {isVideoUrl(selectedBanner?.image_url)
                                ? <video src={selectedBanner.image_url} className="hero-banner__image" autoPlay loop muted playsInline />
                                : <img src={imageSource(selectedBanner?.image_url || '/image/accuel.webp', 1800)} alt={selectedBanner?.title || 'Mahta Shop'} className="hero-banner__image" fetchPriority="high" onError={(event) => { event.currentTarget.onerror = null; event.currentTarget.src = '/image/accuel.webp'; }} />}
                        </section>
                    )}

                    <AnnouncementTicker variant="shipping" text={store.announcement_lines?.bottom} />

                    <section className="collections-section">
                        <h1 className="section-heading">Collections</h1>
                        {loading && !store.collections.length && <p className="store-message store-loading"><span className="store-loading__spinner" />Chargement des collections…</p>}
                        {loadError && <p className="store-message store-error">Connexion au backend impossible : {loadError}</p>}
                        <div className="product-grid">
                            {loading && !store.collections.length && <StoreSkeleton count={4} />}
                            {store.collections.map((item, index) => <CollectionCard key={item.id} item={item} index={index} />)}
                        </div>
                        {!loading && !loadError && store.collections.length === 0 && (
                            <p className="store-message">Aucune collection disponible pour le moment.</p>
                        )}
                    </section>
                    {store.products.length > 0 && (
                        <section className="home-featured-products">
                            <div className="home-featured-products__inner">
                                <p className="home-featured-products__eyebrow">SÉLECTION MAHTA</p>
                                <h2 className="home-featured-products__title">Nos essentiels beauté</h2>
                                <div
                                    className="home-featured-products__carousel"
                                    onMouseEnter={() => setFeaturedPaused(true)}
                                    onMouseLeave={() => setFeaturedPaused(false)}
                                    onFocusCapture={() => setFeaturedPaused(true)}
                                    onTouchStart={(event) => {
                                        featuredTouchStartX.current = event.touches[0]?.clientX ?? null;
                                        setFeaturedPaused(true);
                                    }}
                                    onTouchEnd={(event) => {
                                        const startX = featuredTouchStartX.current;
                                        const distance = startX === null ? 0 : event.changedTouches[0].clientX - startX;
                                        if (Math.abs(distance) > 48) changeFeaturedPage(distance > 0 ? -1 : 1);
                                        featuredTouchStartX.current = null;
                                        setFeaturedPaused(false);
                                    }}
                                    onTouchCancel={() => {
                                        featuredTouchStartX.current = null;
                                        setFeaturedPaused(false);
                                    }}
                                    onBlurCapture={(event) => {
                                        if (!event.currentTarget.contains(event.relatedTarget)) setFeaturedPaused(false);
                                    }}
                                    aria-label="Sélection de produits"
                                >
                                    <div className="home-featured-products__viewport">
                                        <div className="home-featured-products__track" style={{ transform: `translateX(-${featuredPage * 100}%)` }}>
                                            {featuredPages.map((page, pageIndex) => (
                                                <div className="home-featured-products__slide" key={`featured-page-${pageIndex}`} aria-hidden={pageIndex !== featuredPage} inert={pageIndex !== featuredPage}>
                                                    {page.map((product, index) => (
                                                        <ProductCard key={product.id} product={product} featured revealIndex={index} onAdd={() => addToCart(product)} />
                                                    ))}
                                                </div>
                                            ))}
                                        </div>
                                    </div>
                                    {featuredPageCount > 1 && (
                                        <div className="home-featured-products__controls" aria-label="Navigation des produits">
                                            <button className="featured-carousel-button" type="button" onClick={() => changeFeaturedPage(-1)} aria-label="Afficher les produits précédents"><Icon name="previous" size={19} /></button>
                                            <div className="featured-carousel-dots" role="group" aria-label="Choisir une page de produits">
                                                {featuredPages.map((_, index) => (
                                                    <button key={index} className={`featured-carousel-dot${featuredPage === index ? ' is-active' : ''}`} type="button" onClick={() => setFeaturedPage(index)} aria-label={`Afficher le groupe ${index + 1}`} aria-current={featuredPage === index ? 'true' : undefined} />
                                                ))}
                                            </div>
                                            <button className="featured-carousel-button" type="button" onClick={() => changeFeaturedPage(1)} aria-label="Afficher les produits suivants"><Icon name="next" size={19} /></button>
                                        </div>
                                    )}
                                </div>
                                <a className="home-featured-products__link" href="/catalogue">Découvrir toute la collection <span aria-hidden="true">→</span></a>
                            </div>
                        </section>
                    )}
                </main>
            )}

            {isCatalogue && (
                <main className="main-content">
                    <div className="collection-header">
                        <h1 className="collection-title">{currentCollection?.name || 'Tous les Produits'}</h1>
                        {currentCollection?.description && <p className="collection-description">{currentCollection.description}</p>}
                    </div>
                    <div className="collection-pills-container">
                        <button className={`collection-pill ${!collection ? 'active' : ''}`} onClick={() => applyCatalogueFilter('collection', '')}>
                            Tout le catalogue
                            <span className="collection-pill__count">{store.products.length}</span>
                        </button>
                        {store.collections.map((item) => (
                            <button
                                key={item.id}
                                className={`collection-pill ${collection === item.slug ? 'active' : ''}`}
                                onClick={() => applyCatalogueFilter('collection', item.slug)}
                            >
                                {item.name}
                                <span className="collection-pill__count">{item.products_count}</span>
                            </button>
                        ))}
                    </div>
                    <div className="collection-filters">
                        <div className="filters-left">
                            <form className="sort-container" onSubmit={(event) => {
                                event.preventDefault();
                                applyCatalogueFilter('q', search);
                            }}>
                                <span className="filter-label">Rechercher :</span>
                                <input className="sort-select catalogue-search" type="search" value={search} onChange={(event) => setSearch(event.target.value)} placeholder="Produit, soin ou parfum" />
                                <button className="btn-reset-filter" type="submit">Rechercher</button>
                            </form>
                        </div>
                        <div className="filters-right">
                            <label className="sort-container">
                                <span className="filter-label">Trier par :</span>
                                <select className="sort-select" value={sort} onChange={(event) => {
                                    setSort(event.target.value);
                                    applyCatalogueFilter('sort', event.target.value);
                                }}>
                                    <option value="latest">En vedette</option>
                                    <option value="asc">Prix croissant</option>
                                    <option value="desc">Prix décroissant</option>
                                </select>
                            </label>
                            <span className="product-count">{products.length} produit{products.length > 1 ? 's' : ''}</span>
                        </div>
                    </div>
                    {loading && !store.products.length && <p className="store-message store-loading"><span className="store-loading__spinner" />Chargement du catalogue…</p>}
                    {loadError && <p className="store-message store-error">Connexion au backend impossible : {loadError}</p>}
                    <div className="product-grid">
                        {loading && !store.products.length && <StoreSkeleton count={8} />}
                        {products.map((product, index) => (
                            <ProductCard key={product.id} product={product} revealIndex={index} onAdd={() => addToCart(product)} />
                        ))}
                        {!loading && !loadError && products.length === 0 && (
                            <p className="catalogue-empty">Aucun produit disponible dans cette sélection.</p>
                        )}
                    </div>
                </main>
            )}

            {productSlug && (
                <main className="main-content product-page">
                    {detailError && <p className="store-message store-error">{detailError}</p>}
                    {!detailProduct && !detailError && <p className="store-message store-loading"><span className="store-loading__spinner" />Chargement du produit…</p>}
                    {detailProduct && (
                        <>
                            <div className="product-detail">
                                <div className="product-detail__media">
                                    <div className="product-detail__image-stage"><img src={imageSource(detailProduct.image_url, 900)} alt={detailProduct.name} fetchPriority="high" decoding="async" onError={(event) => { event.currentTarget.onerror = null; event.currentTarget.src = fallbackImage; }} /></div>
                                    <span className="product-detail__media-note">Mahta Shop · Sélection beauté</span>
                                </div>
                                <div className="product-detail__info">
                                    <nav className="breadcrumb">
                                        <a href="/">Boutique</a>
                                        {detailProduct.collection && <>
                                            <span aria-hidden="true">›</span>
                                            <a href={`/catalogue?collection=${encodeURIComponent(detailProduct.collection.slug)}`}>{detailProduct.collection.name}</a>
                                        </>}
                                        <span aria-hidden="true">›</span><span>{detailProduct.name}</span>
                                    </nav>
                                    <h1 className="product-detail__title">{detailProduct.name}</h1>
                                    <div className="product-detail__price-container">
                                        {detailProduct.original_price && <span className="price-old">{formatPrice(detailProduct.original_price)}</span>}
                                        <span className="price-new">{formatPrice(detailProduct.price)}</span>
                                        {Number(detailProduct.original_price) > Number(detailProduct.price) && <span className="badge badge--sale">-{Math.round((1 - Number(detailProduct.price) / Number(detailProduct.original_price)) * 100)}%</span>}
                                    </div>
                                    {detailProduct.description && <p className="product-detail__description">{detailProduct.description}</p>}
                                    {detailProduct.colors?.length > 0 && (
                                        <div className="product-detail__color">
                                            <label className="color-label">Couleur <strong>{selectedColor ? `— ${selectedColor}` : ''}</strong></label>
                                            <div className="color-options">
                                                {detailProduct.colors.map((value) => {
                                                    const color = colorParts(value);
                                                    return (
                                                        <label key={value} title={color.name} className="color-choice">
                                                            <input type="radio" name="product-color" value={color.name} checked={selectedColor === color.name} onChange={() => setSelectedColor(color.name)} />
                                                            <span className="color-swatch" style={{ backgroundColor: color.hex }} /><span className="color-choice__name">{color.name}</span>
                                                        </label>
                                                    );
                                                })}
                                            </div>
                                        </div>
                                    )}
                                    <div className="product-detail__quantity">
                                        <label htmlFor="product-quantity">Quantité</label>
                                        <div className="quantity-selector">
                                            <button type="button" className="qty-btn" aria-label="Retirer une unité" disabled={productQuantity <= 1} onClick={() => setProductQuantity((quantity) => Math.max(1, quantity - 1))}>−</button>
                                            <input id="product-quantity" type="number" value={productQuantity} readOnly aria-live="polite" />
                                            <button type="button" className="qty-btn" aria-label="Ajouter une unité" disabled={productQuantity >= 99} onClick={() => setProductQuantity((quantity) => Math.min(99, quantity + 1))}>+</button>
                                        </div>
                                    </div>
                                    <div className="product-detail__actions">
                                        <button className="btn btn--outline btn--full" onClick={() => addToCart(detailProduct, productQuantity, selectedColor || null)}>
                                            Ajouter au panier
                                        </button>
                                    </div>
                                    <div className="product-detail__trust"><span>✓ Paiement à la livraison</span><span>✓ Livraison partout au Maroc</span><span>✓ Assistance WhatsApp</span></div>
                                    <form className="product-order-form" onSubmit={(event) => placeOrder(event, [{
                                        product_id: detailProduct.id,
                                        quantity: productQuantity,
                                        color: selectedColor || null,
                                    }])}>
                                        <h2 className="product-order-form__title">Paiement à la livraison</h2>
                                        <div className="product-order-form__fields">
                                            <OrderField name="name" label="Nom complet" placeholder="Votre nom" autoComplete="name" />
                                            <OrderField name="phone" label="Téléphone" placeholder="06 00 00 00 00" type="tel" autoComplete="tel" />
                                            <OrderField name="city" label="Ville" placeholder="Votre ville" autoComplete="address-level2" />
                                            <OrderField name="delivery_address" label="Adresse de livraison" placeholder="Rue, quartier, repère…" autoComplete="street-address" />
                                        </div>
                                        {checkoutError && <p className="product-order-form__error">{checkoutError}</p>}
                                        <button className="product-order-form__submit" type="submit" disabled={submitting}>
                                            {submitting ? 'Envoi de la commande…' : `Confirmer la commande — ${formatPrice(Number(detailProduct.price) * productQuantity)}`}
                                        </button>
                                    </form>
                                    <div className="product-detail__share">
                                        <button className="btn-share" type="button" onClick={shareProduct}>↗ Partager ce produit</button>
                                        {shareFeedback && <span role="status">{shareFeedback}</span>}
                                    </div>
                                </div>
                            </div>
                            {relatedProducts.length > 0 && (
                                <section className="cross-sell-section">
                                        <h2 className="cross-sell-title">Vous aimerez aussi</h2>
                                    <div className="product-grid">
                                        {relatedProducts.map((product, index) => <ProductCard key={product.id} product={product} revealIndex={index} onAdd={() => addToCart(product)} />)}
                                    </div>
                                </section>
                            )}
                        </>
                    )}
                </main>
            )}

            {isContact && (
                <main className="main-content contact-page">
                    <h1 className="collection-title">Contact & Service Client</h1>
                    <p>Notre équipe Mahta Shop est à votre disposition pour vos questions sur les produits et les commandes.</p>
                    <div className="contact-form-container">
                        <form className="contact-form" onSubmit={(event) => {
                            event.preventDefault();
                            const form = new FormData(event.currentTarget);
                            const message = `Salam Mahta Shop, ${form.get('name')}. ${form.get('message')}`;
                            window.open(`https://api.whatsapp.com/send?phone=212639048453&text=${encodeURIComponent(message)}`, '_blank', 'noopener,noreferrer');
                        }}>
                            <div className="form-group">
                                <label htmlFor="contact-name">Nom complet</label>
                                <input id="contact-name" name="name" required />
                            </div>
                            <div className="form-group">
                                <label htmlFor="contact-message">Votre message</label>
                                <textarea id="contact-message" name="message" rows="5" required />
                            </div>
                            <button className="btn btn--solid" type="submit">Contacter sur WhatsApp</button>
                        </form>
                    </div>
                </main>
            )}

            <Footer socialLinks={store.social_links} />

            <div className={`cart-overlay ${overlayOpen ? 'active' : ''}`} onClick={() => {
                setCartOpen(false);
                setMobileNavOpen(false);
            }} />
            <aside className={`cart-drawer ${cartOpen ? 'active' : ''}`} aria-hidden={!cartOpen}>
                <div className="cart-drawer__header">
                    <h2>Votre panier</h2>
                    <button className="cart-drawer__close" type="button" onClick={() => setCartOpen(false)} aria-label="Fermer le panier">
                        <Icon name="close" />
                    </button>
                </div>
                {cartItems.length === 0 ? (
                    <div className="cart-drawer__empty">
                        <h3>Votre panier est vide</h3>
                        <button className="btn btn--solid btn--blue" type="button" onClick={() => setCartOpen(false)}>Continuer les achats</button>
                    </div>
                ) : (
                    <div className="cart-drawer__filled">
                        <div className="cart-items-wrapper">
                            {cartItems.map(({ product, quantity, color }) => (
                                <div className="cart-item" key={`${product.id}-${color || ''}`}>
                                    <div className="cart-item__media"><img src={imageSource(product.image_url, 240)} alt={product.name} onError={(event) => { event.currentTarget.onerror = null; event.currentTarget.src = fallbackImage; }} /></div>
                                    <div className="cart-item__details">
                                        <h4>{product.name}</h4>
                                        {color && <p className="cart-item__color">Couleur : <strong>{color}</strong></p>}
                                        <p className="cart-item__price">{formatPrice(product.price)}</p>
                                        <div className="cart-item__actions">
                                            <div className="quantity-selector quantity-selector--small">
                                                <button className="qty-btn" type="button" onClick={() => changeQuantity(product.id, color, -1)} aria-label="Diminuer">−</button>
                                                <span>{quantity}</span>
                                                <button className="qty-btn" type="button" onClick={() => changeQuantity(product.id, color, 1)} aria-label="Augmenter">+</button>
                                            </div>
                                            <button className="cart-item__remove" type="button" onClick={() => removeFromCart(product.id, color)} aria-label={`Supprimer ${product.name}`}>Supprimer</button>
                                        </div>
                                    </div>
                                </div>
                            ))}
                        </div>
                        <div className="cart-drawer__footer">
                            <div className="free-delivery-note"><strong>Livraison 100% Gratuite</strong> pour votre commande</div>
                            <div className="cart-totals"><span>Total</span><span className="cart-totals__price">{formatPrice(cartTotal)}</span></div>
                            <p className="cart-taxes">Paiement à la livraison (Cash on Delivery).</p>
                            <button className="btn btn--solid btn--blue btn--full" type="button" onClick={() => {
                                setCartOpen(false);
                                setCheckoutOpen(true);
                                setCheckoutError('');
                            }}>Procéder au paiement</button>
                        </div>
                    </div>
                )}
            </aside>

            <aside className={`mobile-nav-drawer ${mobileNavOpen ? 'active' : ''}`} aria-hidden={!mobileNavOpen}>
                <div className="mobile-nav__header">
                    <button className="mobile-nav__close" type="button" onClick={() => setMobileNavOpen(false)} aria-label="Fermer le menu"><Icon name="close" size={28} /></button>
                </div>
                <nav className="mobile-nav__menu">
                    <ul>
                        <li><a href="/" {...navLink('home')}>Accueil</a></li>
                        <li><a href="/catalogue" {...navLink('catalogue')}>Catalogue</a></li>
                        <li><a href="/contact" {...navLink('contact')}>Contact</a></li>
                    </ul>
                </nav>
            </aside>

            {searchOpen && (
                <div className="search-modal-overlay" onMouseDown={(event) => event.target === event.currentTarget && setSearchOpen(false)}>
                    <div className="search-modal-content">
                        <form onSubmit={submitSearch}>
                            <Icon name="search" size={22} />
                            <input
                                autoFocus
                                type="search"
                                value={searchModalValue}
                                onChange={(event) => setSearchModalValue(event.target.value)}
                                placeholder="Rechercher un produit, soin ou parfum..."
                                aria-label="Rechercher dans le catalogue"
                            />
                            <button type="button" onClick={() => setSearchOpen(false)}>Fermer ×</button>
                        </form>
                        <div className="search-collections">
                            <p>Recherche rapide par collection</p>
                            <a href="/catalogue">✨ Tout le catalogue</a>
                            {store.collections.map((item) => (
                                <a key={item.id} href={`/catalogue?collection=${encodeURIComponent(item.slug)}`}>{item.name}</a>
                            ))}
                        </div>
                    </div>
                </div>
            )}

            {checkoutOpen && (
                <div className="checkout-modal">
                    <section className="checkout-modal__card">
                        <div className="checkout-modal__top">
                            <h2 className="checkout-modal__heading">COMMANDE AVEC PAIEMENT À LA LIVRAISON</h2>
                            <button className="checkout-modal__close" type="button" onClick={() => setCheckoutOpen(false)}>×</button>
                        </div>
                        <div className="checkout-modal__body">
                            <form onSubmit={(event) => placeOrder(event, cart)}>
                                <div className="checkout-field-group">
                                    <label className="checkout-label">Mode de livraison</label>
                                    <div className="checkout-shipping-box"><span className="shipping-radio" /> <span className="shipping-title">Livraison Gratuite (Domicile & Relais)</span><span className="shipping-price">0.00 dh</span></div>
                                </div>
                                <CheckoutField name="name" label="Nom complet" placeholder="Ex: Yassine Benmoussa" />
                                <CheckoutField name="phone" label="Téléphone" placeholder="Ex: 0614531670" type="tel" />
                                <CheckoutField name="city" label="Ville & Adresse" placeholder="Ex: Casablanca, Maarif" />
                                <div className="checkout-summary-box">
                                    <div className="summary-line"><span>Sous-total</span><strong>{formatPrice(cartTotal)}</strong></div>
                                    <div className="summary-line"><span>Livraison</span><span className="free-badge">Gratuite (0.00 dh)</span></div>
                                    <div className="summary-line total-line"><span>Total</span><span>{formatPrice(cartTotal)}</span></div>
                                </div>
                                <div className="checkout-items-preview">
                                    {cartItems.map(({ product, quantity, color }) => (
                                        <div className="preview-item-card" key={`${product.id}-${color || ''}`}>
                                            <img src={imageSource(product.image_url, 180)} className="preview-item-thumb" alt="" onError={(event) => { event.currentTarget.onerror = null; event.currentTarget.src = fallbackImage; }} />
                                            <div className="preview-item-info">
                                                <p className="preview-item-name">{product.name}</p>
                                                {color && <span className="preview-item-color">Couleur : {color}</span>}
                                                <span className="preview-item-qty">Quantité : x{quantity}</span>
                                            </div>
                                            <span className="preview-item-price">{formatPrice(Number(product.price) * quantity)}</span>
                                        </div>
                                    ))}
                                </div>
                                {checkoutError && <p className="checkout-error" role="alert">{checkoutError}</p>}
                                <button className="btn-checkout-submit" type="submit" disabled={submitting}>
                                    {submitting ? 'Envoi en cours…' : `Terminez votre achat - ${formatPrice(cartTotal)}`}
                                </button>
                            </form>
                        </div>
                    </section>
                </div>
            )}

            {order && (
                <div className="clean-success-overlay">
                    <section className="clean-success-content">
                        <div className="clean-success-icon"><span>✓</span></div>
                        <h2 className="clean-success-title">Commande validée</h2>
                        <p className="clean-success-subtitle">Merci de votre confiance. Votre commande #{order.id} est enregistrée.</p>
                        <div className="clean-livraison-banner"><strong>Livraison 100% Gratuite</strong><p>Total : {formatPrice(order.total_price)}</p></div>
                        <p className="clean-success-info">Pour confirmer votre commande, contactez-nous sur WhatsApp.</p>
                        <a href={order.whatsapp_url} target="_blank" rel="noreferrer" className="btn-whatsapp-confirm">💬 Confirmer sur WhatsApp / تأكيد الطلبية</a>
                        <button className="btn-success-close" type="button" onClick={() => setOrder(null)}>Continuer mes achats</button>
                    </section>
                </div>
            )}

            <a
                className="store-whatsapp-button"
                href="https://wa.me/212639048453?text=Salam%20Mahta%20Shop%2C%20j%E2%80%99ai%20une%20question."
                target="_blank"
                rel="noopener noreferrer"
                aria-label="Contacter Mahta Shop sur WhatsApp au 0639048453"
                title="Contacter Mahta Shop sur WhatsApp"
            >
                <svg aria-hidden="true" viewBox="0 0 24 24">
                    <path d="M20.52 3.48A11.8 11.8 0 0 0 12.12 0C5.58 0 .26 5.32.26 11.86c0 2.09.55 4.13 1.6 5.93L.16 24l6.37-1.67a11.87 11.87 0 0 0 5.59 1.42h.01c6.53 0 11.85-5.32 11.86-11.86a11.8 11.8 0 0 0-3.47-8.41ZM12.13 21.7a9.85 9.85 0 0 1-5.02-1.37l-.36-.21-3.78.99 1.01-3.69-.24-.38a9.81 9.81 0 0 1-1.51-5.18c0-5.45 4.44-9.89 9.9-9.89a9.83 9.83 0 0 1 7 2.9 9.83 9.83 0 0 1 2.89 7c0 5.46-4.44 9.9-9.89 9.9Zm5.43-7.41c-.3-.15-1.77-.87-2.04-.97-.27-.1-.47-.15-.67.15-.2.3-.77.97-.94 1.17-.17.2-.35.22-.65.07-.3-.15-1.26-.46-2.4-1.47-.89-.8-1.49-1.78-1.66-2.08-.17-.3-.02-.46.13-.61.13-.13.3-.35.45-.52.15-.17.2-.3.3-.5.1-.2.05-.37-.02-.52-.07-.15-.67-1.62-.92-2.22-.24-.58-.49-.5-.67-.51h-.57c-.2 0-.52.07-.79.37-.27.3-1.04 1.02-1.04 2.49s1.07 2.89 1.22 3.09c.15.2 2.1 3.2 5.08 4.49.71.31 1.26.5 1.69.64.71.23 1.36.2 1.87.12.57-.08 1.77-.72 2.02-1.42.25-.7.25-1.3.17-1.42-.07-.12-.27-.2-.57-.35Z" />
                </svg>
            </a>
        </>
    );
}

function useScrollReveal() {
    const elementRef = useRef(null);
    const [visible, setVisible] = useState(false);

    useEffect(() => {
        const element = elementRef.current;
        if (!element) return undefined;
        if (!('IntersectionObserver' in window)) {
            setVisible(true);
            return undefined;
        }

        const observer = new IntersectionObserver(([entry]) => {
            if (entry.isIntersecting) {
                setVisible(true);
                observer.unobserve(entry.target);
            }
        }, { threshold: 0.08, rootMargin: '0px 0px -35px 0px' });

        observer.observe(element);
        return () => observer.disconnect();
    }, []);

    return { elementRef, visible };
}

function CollectionCard({ item, index }) {
    const { elementRef, visible } = useScrollReveal();

    return (
        <article ref={elementRef} className={`collection-card${visible ? ' is-visible' : ''}`} style={{ '--reveal-delay': `${Math.min(index, 6) * 65}ms` }}>
            <a href={`/catalogue?collection=${encodeURIComponent(item.slug)}`} className="collection-card__link">
                <div className="collection-card__image-wrapper">
                    <img src={imageSource(item.image_url || '/image/lizze/lizze_hair_straightener_macro.webp', 600)} alt={item.name} loading="lazy" decoding="async" onError={(event) => { event.currentTarget.onerror = null; event.currentTarget.src = fallbackImage; }} />
                    {item.description && <span className="collection-badge">{item.description.slice(0, 20)}</span>}
                </div>
                <h3 className="collection-card__title">{item.name} →</h3>
            </a>
        </article>
    );
}

function ProductCard({ product, onAdd, featured = false, revealIndex = 0 }) {
    const { elementRef, visible } = useScrollReveal();

    return (
        <article ref={elementRef} className={`product-card${featured ? ' product-card--featured' : ''}${visible ? ' is-visible' : ''}`} style={{ '--reveal-delay': `${Math.min(revealIndex, 6) * 65}ms` }}>
            <a href={`/product/${encodeURIComponent(product.slug)}`} className="product-card__link">
                <div className="product-card__image-wrapper">
                    {Number(product.original_price) > Number(product.price) && <span className="badge badge--sale">En vente</span>}
                    <img src={imageSource(product.image_url, 640)} alt={product.name} loading="lazy" decoding="async" onError={(event) => { event.currentTarget.onerror = null; event.currentTarget.src = fallbackImage; }} />
                </div>
                <div className="product-card__info">
                    <h3 className="product-card__title">{product.name}</h3>
                    <div className="product-card__prices">
                        {product.original_price && <span className="price-old">{formatPrice(product.original_price)}</span>}
                        <span className="price-new">{formatPrice(product.price)}</span>
                    </div>
                </div>
            </a>
            <div className="product-card__action">
                {featured
                    ? <a className="btn product-card__featured-link" href={`/product/${encodeURIComponent(product.slug)}`}>Acheter maintenant</a>
                    : <button className="btn btn--outline" type="button" onClick={onAdd}>Ajouter au panier</button>}
            </div>
        </article>
    );
}

function StoreSkeleton({ count }) {
    return Array.from({ length: count }, (_, index) => (
        <div className="store-skeleton-card" key={`skeleton-${index}`} aria-hidden="true">
            <span className="store-skeleton-card__image" />
            <span className="store-skeleton-card__line" />
            <span className="store-skeleton-card__line store-skeleton-card__line--short" />
        </div>
    ));
}

function AnnouncementTicker({ variant, text }) {
    const defaultText = variant === 'sale'
        ? 'BLACK FRIDAY ✦ 40% OFF ✦ SHOP NOW'
        : 'LIVRAISON PARTOUT AU MAROC ✦ BLACK FRIDAY ✦ PRODUITS 100% ORIGINAUX';
    const phrases = (text || defaultText).split('✦').map((phrase) => phrase.trim()).filter(Boolean);
    const message = phrases.join(' · ');

    function TickerContent() {
        return Array.from({ length: 8 }, (_, repeat) => (
            <span className="promo-ticker__sequence" key={repeat}>
                {phrases.map((phrase, index) => (
                    <span className={`promo-ticker__item${index === 1 ? ' is-accent' : ''}`} key={`${repeat}-${index}-${phrase}`}>
                        {phrase}<span className="promo-ticker__star" aria-hidden="true">✦</span>
                    </span>
                ))}
            </span>
        ));
    }

    return (
        <div className={`promo-ticker promo-ticker--${variant}`} role="region" aria-label={message}>
            <div className="promo-ticker__track">
                <div className="promo-ticker__group"><TickerContent /></div>
                <div className="promo-ticker__group" aria-hidden="true"><TickerContent /></div>
            </div>
        </div>
    );
}

function OrderField({ name, label, placeholder, type = 'text', autoComplete }) {
    return (
        <div className="product-order-form__field">
            <label htmlFor={`order-${name}`}>{label} <span>*</span></label>
            <div className="product-order-form__control">
                <input id={`order-${name}`} name={name} type={type} placeholder={placeholder} autoComplete={autoComplete} required />
            </div>
        </div>
    );
}

function CheckoutField({ name, label, placeholder, type = 'text' }) {
    return (
        <div className="checkout-field-group">
            <label className="checkout-label" htmlFor={`checkout-${name}`}>{label} <span className="required-star">*</span></label>
            <div className="checkout-input-wrapper">
                <input id={`checkout-${name}`} className="checkout-input" name={name} type={type} placeholder={placeholder} required />
            </div>
        </div>
    );
}

function Footer({ socialLinks }) {
    const links = socialLinks || {
        instagram_url: 'https://www.instagram.com/nabil.mahta',
        facebook_url: 'https://www.facebook.com/',
        tiktok_url: 'https://www.tiktok.com/@mahta.fragrances',
    };

    return (
        <footer className="footer">
            <div className="footer__logo"><a href="/"><h2>Mahta Shop</h2></a></div>
            <div className="footer__socials">
                {links.instagram_url && <a className="footer__social-link" href={links.instagram_url} target="_blank" rel="noopener noreferrer" aria-label="Instagram" title="Instagram"><SocialIcon network="instagram" /></a>}
                {links.facebook_url && <a className="footer__social-link" href={links.facebook_url} target="_blank" rel="noopener noreferrer" aria-label="Facebook" title="Facebook"><SocialIcon network="facebook" /></a>}
                {links.tiktok_url && <a className="footer__social-link" href={links.tiktok_url} target="_blank" rel="noopener noreferrer" aria-label="TikTok" title="TikTok"><SocialIcon network="tiktok" /></a>}
            </div>
            <div className="footer__bottom"><p>© 2026, Mahta Shop. Tous droits réservés.</p></div>
        </footer>
    );
}

function SocialIcon({ network }) {
    if (network === 'instagram') {
        return <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="5" /><circle cx="12" cy="12" r="4" /><circle className="social-icon__dot" cx="17.5" cy="6.8" r=".8" /></svg>;
    }
    if (network === 'facebook') {
        return <svg viewBox="0 0 24 24" aria-hidden="true"><path className="social-icon__fill" d="M13.5 21v-8h2.7l.4-3.1h-3.1v-2c0-.9.3-1.5 1.6-1.5h1.7V3.6c-.3 0-1.3-.1-2.5-.1-2.5 0-4.2 1.5-4.2 4.3v2.1H7.3V13h2.8v8h3.4Z" /></svg>;
    }
    return <svg viewBox="0 0 24 24" aria-hidden="true"><path className="social-icon__fill" d="M19.6 7.1a5.3 5.3 0 0 1-3.3-1.2v8.2a5.6 5.6 0 1 1-4.8-5.5v3.1a2.6 2.6 0 1 0 1.7 2.4V2.8h3.1c.1 2.2 1.6 3.9 3.7 4.2v.1a4.8 4.8 0 0 0-.4 0Z" /></svg>;
}

export default App;
