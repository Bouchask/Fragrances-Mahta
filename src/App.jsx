import { useEffect, useMemo, useState } from 'react';

const apiBase = (import.meta.env.VITE_API_BASE_URL || '/api').replace(/\/$/, '');
const fallbackImage = '/image/lizze/luxury_hair_straightener_advertisement.webp';
const pathname = window.location.pathname.replace(/\/+$/, '') || '/';
const productSlug = pathname.startsWith('/product/')
    ? decodeURIComponent(pathname.slice('/product/'.length))
    : '';
const isHome = pathname === '/';
const isCatalogue = pathname === '/catalogue';
const isContact = pathname === '/contact';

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
        payload = await response.json();
    } catch {
        throw new Error('Le backend a renvoyé une réponse invalide.');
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

function imageSource(value) {
    if (!value) return fallbackImage;
    if (/^(https?:|data:|\/)/i.test(value)) return value;
    return `/${value.replace(/^\/+/, '')}`;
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
    const [store, setStore] = useState({ banners: [], collections: [], products: [] });
    const [loading, setLoading] = useState(true);
    const [loadError, setLoadError] = useState('');
    const [detailProduct, setDetailProduct] = useState(null);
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
    const [productQuantity, setProductQuantity] = useState(1);
    const [selectedColor, setSelectedColor] = useState('');

    useEffect(() => {
        let active = true;

        request('/storefront')
            .then(({ data }) => {
                if (active) setStore(data);
            })
            .catch((error) => {
                if (active) setLoadError(error.message);
            })
            .finally(() => {
                if (active) setLoading(false);
            });

        return () => {
            active = false;
        };
    }, []);

    useEffect(() => {
        if (!productSlug) return undefined;
        let active = true;

        request(`/products/${encodeURIComponent(productSlug)}`)
            .then(({ data }) => {
                if (active) {
                    setDetailProduct(data);
                    setSelectedColor(data.colors?.length ? colorParts(data.colors[0]).name : '');
                }
            })
            .catch((error) => {
                if (active) setDetailError(error.message);
            });

        return () => {
            active = false;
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

    return (
        <>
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
                        <li><a href="/">Accueil</a></li>
                        <li><a href="/catalogue">Catalogue</a></li>
                        <li><a href="/contact">Contact</a></li>
                    </ul>
                </nav>
            </header>

            {isHome && (
                <main className="main-content homepage-content">
                    {store.banners.length > 1 ? (
                        <section className="hero-carousel-container" aria-label="Bannières">
                            {store.banners.map((banner, index) => (
                                <div className={`hero-carousel-slide ${index === slide ? 'active' : ''}`} key={banner.id}>
                                    {banner.image_data?.startsWith('data:video')
                                        ? <video src={banner.image_data} className="hero-banner__image" autoPlay loop muted playsInline />
                                        : <img src={imageSource(banner.image_data)} alt={banner.title || 'Mahta Shop'} className="hero-banner__image" />}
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
                            {selectedBanner?.image_data?.startsWith('data:video')
                                ? <video src={selectedBanner.image_data} className="hero-banner__image" autoPlay loop muted playsInline />
                                : <img src={imageSource(selectedBanner?.image_data || '/image/accuel.webp')} alt={selectedBanner?.title || 'Mahta Shop'} className="hero-banner__image" />}
                        </section>
                    )}

                    <section className="collections-section">
                        <h1 className="section-heading">Collections</h1>
                        {loading && <p className="store-message">Chargement des collections…</p>}
                        {loadError && <p className="store-message store-error">Connexion au backend impossible : {loadError}</p>}
                        <div className="product-grid">
                            {store.collections.map((item) => (
                                <article className="collection-card" key={item.id}>
                                    <a href={`/catalogue?collection=${encodeURIComponent(item.slug)}`} className="collection-card__link">
                                        <div className="collection-card__image-wrapper">
                                            <img src={imageSource(item.image_data || '/image/lizze/lizze_hair_straightener_macro.webp')} alt={item.name} />
                                            {item.description && <span className="collection-badge">{item.description.slice(0, 20)}</span>}
                                        </div>
                                        <h3 className="collection-card__title">{item.name} →</h3>
                                    </a>
                                </article>
                            ))}
                        </div>
                        {!loading && !loadError && store.collections.length === 0 && (
                            <p className="store-message">Aucune collection disponible pour le moment.</p>
                        )}
                    </section>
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
                    {loading && <p className="store-message">Chargement du catalogue…</p>}
                    {loadError && <p className="store-message store-error">Connexion au backend impossible : {loadError}</p>}
                    <div className="product-grid">
                        {products.map((product) => (
                            <ProductCard key={product.id} product={product} onAdd={() => addToCart(product)} />
                        ))}
                        {!loading && !loadError && products.length === 0 && (
                            <p className="catalogue-empty">Aucun produit disponible dans cette sélection.</p>
                        )}
                    </div>
                </main>
            )}

            {productSlug && (
                <main className="main-content">
                    {detailError && <p className="store-message store-error">{detailError}</p>}
                    {!detailProduct && !detailError && <p className="store-message">Chargement du produit…</p>}
                    {detailProduct && (
                        <>
                            <div className="product-detail">
                                <div className="product-detail__media">
                                    <img src={imageSource(detailProduct.image_data)} alt={detailProduct.name} />
                                </div>
                                <div className="product-detail__info">
                                    <nav className="breadcrumb">
                                        <a href="/">Ma boutique</a>
                                        {detailProduct.collection && <>
                                            <span> / </span>
                                            <a href={`/catalogue?collection=${encodeURIComponent(detailProduct.collection.slug)}`}>{detailProduct.collection.name}</a>
                                        </>}
                                    </nav>
                                    <h1 className="product-detail__title">{detailProduct.name}</h1>
                                    <div className="product-detail__price-container">
                                        {detailProduct.original_price && <span className="price-old">{formatPrice(detailProduct.original_price)}</span>}
                                        <span className="price-new">{formatPrice(detailProduct.price)}</span>
                                        {Number(detailProduct.original_price) > Number(detailProduct.price) && <span className="badge badge--sale">En vente</span>}
                                    </div>
                                    {detailProduct.description && <p className="product-detail__description">{detailProduct.description}</p>}
                                    {detailProduct.colors?.length > 0 && (
                                        <div className="product-detail__color">
                                            <label className="color-label">Couleur : <strong>{selectedColor}</strong></label>
                                            <div className="color-options">
                                                {detailProduct.colors.map((value) => {
                                                    const color = colorParts(value);
                                                    return (
                                                        <label key={value} title={color.name} className="color-choice">
                                                            <input type="radio" name="product-color" value={color.name} checked={selectedColor === color.name} onChange={() => setSelectedColor(color.name)} />
                                                            <span className="color-swatch" style={{ backgroundColor: color.hex }} />
                                                        </label>
                                                    );
                                                })}
                                            </div>
                                        </div>
                                    )}
                                    <div className="product-detail__quantity">
                                        <label htmlFor="product-quantity">Quantité</label>
                                        <div className="quantity-selector">
                                            <button type="button" className="qty-btn" onClick={() => setProductQuantity((quantity) => Math.max(1, quantity - 1))}>−</button>
                                            <input id="product-quantity" type="number" value={productQuantity} readOnly />
                                            <button type="button" className="qty-btn" onClick={() => setProductQuantity((quantity) => quantity + 1)}>+</button>
                                        </div>
                                    </div>
                                    <div className="product-detail__actions">
                                        <button className="btn btn--outline btn--full" onClick={() => addToCart(detailProduct, productQuantity, selectedColor || null)}>
                                            Ajouter au panier
                                        </button>
                                    </div>
                                    <form className="product-order-form" dir="rtl" onSubmit={(event) => placeOrder(event, [{
                                        product_id: detailProduct.id,
                                        quantity: productQuantity,
                                        color: selectedColor || null,
                                    }])}>
                                        <h2 className="product-order-form__title">الدفع عند الاستلام</h2>
                                        <OrderField name="name" label="الاسم الأول" placeholder="أدخل اسمك الأول" autoComplete="given-name" />
                                        <OrderField name="phone" label="الهاتف" placeholder="أدخل رقم هاتفك" type="tel" autoComplete="tel" />
                                        <OrderField name="city" label="المدينة" placeholder="أدخل المدينة" autoComplete="address-level2" />
                                        <OrderField name="delivery_address" label="العنوان" placeholder="أدخل العنوان" autoComplete="street-address" />
                                        {checkoutError && <p className="product-order-form__error">{checkoutError}</p>}
                                        <button className="product-order-form__submit" type="submit" disabled={submitting}>
                                            {submitting ? 'جاري إرسال الطلب…' : `تأكيد الطلب — ${formatPrice(Number(detailProduct.price) * productQuantity)}`}
                                        </button>
                                    </form>
                                    <div className="product-detail__share">
                                        <button className="btn-share" onClick={() => navigator.clipboard?.writeText(window.location.href)}>Partager</button>
                                    </div>
                                </div>
                            </div>
                            {relatedProducts.length > 0 && (
                                <section className="cross-sell-section">
                                    <h2 className="cross-sell-title">You may also like</h2>
                                    <div className="product-grid">
                                        {relatedProducts.map((product) => <ProductCard key={product.id} product={product} onAdd={() => addToCart(product)} />)}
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

            <Footer />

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
                                    <div className="cart-item__media"><img src={imageSource(product.image_data)} alt={product.name} /></div>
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
                        <li><a href="/">Accueil</a></li>
                        <li><a href="/catalogue">Catalogue</a></li>
                        <li><a href="/contact">Contact</a></li>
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
                                            <img src={imageSource(product.image_data)} className="preview-item-thumb" alt="" />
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
        </>
    );
}

function ProductCard({ product, onAdd }) {
    return (
        <article className="product-card">
            <a href={`/product/${encodeURIComponent(product.slug)}`} className="product-card__link">
                <div className="product-card__image-wrapper">
                    {Number(product.original_price) > Number(product.price) && <span className="badge badge--sale">En vente</span>}
                    <img src={imageSource(product.image_data)} alt={product.name} loading="lazy" />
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
                <button className="btn btn--outline" type="button" onClick={onAdd}>Ajouter au panier</button>
            </div>
        </article>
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

function Footer() {
    return (
        <footer className="footer">
            <div className="footer__logo"><a href="/"><h2>Mahta Shop</h2></a></div>
            <div className="footer__socials">
                <a href="https://www.instagram.com/nabil.mahta" target="_blank" rel="noreferrer">Instagram</a>
                <a href="https://www.facebook.com/" target="_blank" rel="noreferrer">Facebook</a>
                <a href="https://www.tiktok.com/@mahta.fragrances" target="_blank" rel="noreferrer">TikTok</a>
            </div>
            <div className="footer__bottom"><p>© 2026, Mahta Shop. Tous droits réservés.</p></div>
        </footer>
    );
}

export default App;
