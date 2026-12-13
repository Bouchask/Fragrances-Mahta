import { useEffect, useRef, useState } from 'react';
import './admin.css';

const adminApi = '/api/admin';
const storefrontUpdateKey = 'mahta_storefront_updated_at';
const statuses = ['Créé', 'Validation de confirmation', 'Livré', 'Retour'];
const defaultWhatsAppMessage = 'Salam Mahta Shop 👋, j’ai une question concernant vos produits.';
const statusNames = {
    'Créé': 'Nouveau',
    'Validation de confirmation': 'Confirmé',
    'Livré': 'Livré',
    'Retour': 'Retour',
};

async function request(path, { method = 'GET', body, csrfToken } = {}) {
    const response = await fetch(`${adminApi}${path}`, {
        method,
        credentials: 'same-origin',
        headers: {
            Accept: 'application/json',
            ...(body === undefined ? {} : { 'Content-Type': 'application/json' }),
            ...(csrfToken ? { 'X-CSRF-TOKEN': csrfToken } : {}),
        },
        ...(body === undefined ? {} : { body: JSON.stringify(body) }),
    });

    if (response.status === 204) return null;

    let payload;
    try {
        const responseText = await response.text();
        payload = responseText ? JSON.parse(responseText) : {};
    } catch {
        throw new Error(`Le serveur API a renvoyé une réponse non JSON (HTTP ${response.status}). Vérifiez que Laravel tourne sur le port configuré dans vite.config.js.`);
    }

    if (!response.ok) {
        const validationMessage = Object.values(payload.errors || {})[0]?.[0];
        const error = new Error(validationMessage || payload.message || 'La requête a échoué.');
        error.status = response.status;
        throw error;
    }

    return payload;
}

function notifyStorefrontUpdated() {
    try {
        localStorage.setItem(storefrontUpdateKey, String(Date.now()));
    } catch (error) {
        console.warn('La mise à jour de la boutique ne peut pas être signalée aux autres onglets.', error);
    }
}

function formatPrice(value) {
    return `${Number(value || 0).toFixed(2)} DH`;
}

function formatDate(value) {
    if (!value) return '—';
    return new Intl.DateTimeFormat('fr-FR', {
        dateStyle: 'medium',
        timeStyle: 'short',
    }).format(new Date(value));
}

function adminImageSource(value) {
    if (!value) return '/image/lizze/lizze_hair_straightener_macro.webp';
    if (/^https:\/\/res\.cloudinary\.com\/[^/]+\/image\/upload\//i.test(value)) {
        return value.replace('/image/upload/', '/image/upload/f_auto,q_auto,w_160/');
    }
    if (/^(https?:|data:|\/)/i.test(value)) return value;
    return `/${value.replace(/^\/+/, '')}`;
}

function whatsappPhone(phone) {
    let digits = String(phone || '').replace(/\D/g, '');

    if (digits.startsWith('00')) digits = digits.slice(2);
    else if (digits.startsWith('0')) digits = `212${digits.slice(1)}`;

    return /^\d{8,15}$/.test(digits) ? digits : '';
}

function orderConfirmationMessage(order) {
    // The order API stores city and street address together in `city`.
    const [city = '', ...addressParts] = String(order.city || '').split(/,\s*/);
    const address = addressParts.join(', ').trim();
    const total = `${Number(order.total_price || 0).toFixed(2)} درهم`;

    return [
        'السلام عليكم، مرحباً بكم في MAHTA SHOP 🛍️',
        '',
        'توصلنا بطلبكم بنجاح.',
        '',
        'المرجو التأكد من المعلومات المدخلة:',
        `- الاسم الكامل: 👤 ${order.name || '—'}`,
        `- رقم الهاتف: 📱 ${order.phone || '—'}`,
        `- المدينة: 📍 ${city || '—'}`,
        `- العنوان: 🏠 ${address || '—'}`,
        `- المبلغ الإجمالي: 💰 ${total}`,
        '',
        'هل تؤكدون الطلب وأنتم مستعدون لاستلامه؟',
        '',
        '🚚 التوصيل مجاني لجميع مدن المغرب.',
        '',
        'شكراً على ثقتكم في MAHTA SHOP ❤️',
    ].join('\n');
}

function orderWhatsAppUrl(order) {
    const phone = whatsappPhone(order.phone);
    const text = encodeURIComponent(orderConfirmationMessage(order));
    return `https://api.whatsapp.com/send?phone=${phone}&text=${text}`;
}

function WhatsAppIcon() {
    return (
        <svg aria-hidden="true" viewBox="0 0 24 24" width="18" height="18" fill="currentColor">
            <path d="M20.52 3.48A11.8 11.8 0 0 0 12.12 0C5.58 0 .26 5.32.26 11.86c0 2.09.55 4.13 1.6 5.93L.16 24l6.37-1.67a11.87 11.87 0 0 0 5.59 1.42h.01c6.53 0 11.85-5.32 11.86-11.86a11.8 11.8 0 0 0-3.47-8.41ZM12.13 21.7a9.85 9.85 0 0 1-5.02-1.37l-.36-.21-3.78.99 1.01-3.69-.24-.38a9.81 9.81 0 0 1-1.51-5.18c0-5.45 4.44-9.89 9.9-9.89a9.83 9.83 0 0 1 7 2.9 9.83 9.83 0 0 1 2.89 7c0 5.46-4.44 9.9-9.89 9.9Zm5.43-7.41c-.3-.15-1.77-.87-2.04-.97-.27-.1-.47-.15-.67.15-.2.3-.77.97-.94 1.17-.17.2-.35.22-.65.07-.3-.15-1.26-.46-2.4-1.47-.89-.8-1.49-1.78-1.66-2.08-.17-.3-.02-.46.13-.61.13-.13.3-.35.45-.52.15-.17.2-.3.3-.5.1-.2.05-.37-.02-.52-.07-.15-.67-1.62-.92-2.22-.24-.58-.49-.5-.67-.51h-.57c-.2 0-.52.07-.79.37-.27.3-1.04 1.02-1.04 2.49s1.07 2.89 1.22 3.09c.15.2 2.1 3.2 5.08 4.49.71.31 1.26.5 1.69.64.71.23 1.36.2 1.87.12.57-.08 1.77-.72 2.02-1.42.25-.7.25-1.3.17-1.42-.07-.12-.27-.2-.57-.35Z" />
        </svg>
    );
}

function useAdminSession() {
    const [csrfToken, setCsrfToken] = useState('');
    const [user, setUser] = useState(null);
    const [dashboard, setDashboard] = useState(null);
    const [ready, setReady] = useState(false);
    const [error, setError] = useState('');
    const isLoginPage = window.location.pathname.replace(/\/+$/, '') === '/login';

    useEffect(() => {
        let active = true;

        async function initialize() {
            try {
                const wantsDashboard = ['/admin', '/admin/dashboard'].includes(window.location.pathname.replace(/\/+$/, '') || '/');
                const bootstrap = await request(`/bootstrap${wantsDashboard ? '?include_dashboard=1' : ''}`);
                if (!active) return;
                setCsrfToken(bootstrap.data.csrf_token);

                if (bootstrap.data.user) {
                    setUser(bootstrap.data.user);
                    setDashboard(bootstrap.data.dashboard);
                    if (isLoginPage || window.location.pathname.replace(/\/+$/, '') === '/admin') {
                        window.location.replace('/admin/dashboard');
                        return;
                    }
                } else if (!isLoginPage) {
                    window.location.replace('/login');
                    return;
                }
            } catch (initializationError) {
                if (active) setError(initializationError.message);
            } finally {
                if (active) setReady(true);
            }
        }

        initialize();
        return () => {
            active = false;
        };
    }, [isLoginPage]);

    return { csrfToken, setCsrfToken, user, setUser, dashboard, ready, error, setError };
}

function LoginPage({ csrfToken, setCsrfToken, setUser, error: initError }) {
    const [email, setEmail] = useState('');
    const [password, setPassword] = useState('');
    const [error, setError] = useState('');
    const [submitting, setSubmitting] = useState(false);

    async function submit(event) {
        event.preventDefault();
        setError('');
        setSubmitting(true);

        try {
            const result = await request('/login', {
                method: 'POST',
                csrfToken,
                body: { email, password },
            });
            setCsrfToken(result.data.csrf_token);
            setUser({ id: result.data.id, name: result.data.name, email: result.data.email });
            window.location.assign('/admin/dashboard');
        } catch (loginError) {
            setError(loginError.message);
        } finally {
            setSubmitting(false);
        }
    }

    return (
        <main className="adm-login">
            <section className="adm-login-card">
                <a className="adm-brand adm-brand--login" href="/" aria-label="Mahta Shop">
                    <span className="adm-brand-mark">M</span>
                    <span>MAHTA <b>SHOP</b></span>
                </a>
                <p className="adm-eyebrow">ESPACE SÉCURISÉ</p>
                <h1>Connexion <span>administrateur</span></h1>
                <p className="adm-login-copy">Connectez-vous pour gérer la boutique et les commandes.</p>
                {initError && <p className="adm-alert adm-alert--error" role="alert">{initError}</p>}
                {error && <p className="adm-alert adm-alert--error" role="alert">{error}</p>}
                <form className="adm-form" onSubmit={submit}>
                    <label>
                        Adresse e-mail
                        <input
                            autoComplete="username"
                            type="email"
                            value={email}
                            onChange={(event) => setEmail(event.target.value)}
                            required
                        />
                    </label>
                    <label>
                        Mot de passe
                        <input
                            autoComplete="current-password"
                            type="password"
                            value={password}
                            onChange={(event) => setPassword(event.target.value)}
                            required
                        />
                    </label>
                    <button className="adm-button adm-button--primary adm-button--wide" disabled={submitting || !csrfToken}>
                        {submitting ? 'Connexion…' : 'Se connecter'}
                    </button>
                </form>
                <a className="adm-back-link" href="/">← Retour à la boutique</a>
            </section>
        </main>
    );
}

function AdminApp() {
    const session = useAdminSession();
    const pathname = window.location.pathname.replace(/\/+$/, '') || '/';
    const loginPage = pathname === '/login';
    const sections = ['dashboard', 'orders', 'products', 'collections', 'banners'];
    const section = pathname === '/admin' ? 'dashboard' : pathname.split('/')[2] || 'dashboard';
    const validSection = sections.includes(section) ? section : 'dashboard';
    const [data, setData] = useState(null);
    const [pageError, setPageError] = useState('');
    const [loading, setLoading] = useState(false);
    const [refreshKey, setRefreshKey] = useState(0);
    const [orderFilters, setOrderFilters] = useState({});
    const [productFilters, setProductFilters] = useState({ search: '', collection_id: '', visibility: '', stock: '', page: 1 });
    const initialDashboardApplied = useRef(false);
    const previousProductSearch = useRef(productFilters.search);

    useEffect(() => {
        if (!session.ready || !session.user || loginPage) return undefined;
        if (validSection === 'dashboard' && session.dashboard && refreshKey === 0 && !initialDashboardApplied.current) {
            initialDashboardApplied.current = true;
            setData(session.dashboard);
            setLoading(false);
            return undefined;
        }
        let active = true;
        setLoading(true);
        setPageError('');

        async function load() {
            try {
                let path = `/${validSection}`;
                if (validSection === 'orders') {
                    const query = new URLSearchParams(
                        Object.entries(orderFilters).filter(([, value]) => value !== ''),
                    ).toString();
                    if (query) path += `?${query}`;
                }
                if (validSection === 'products') {
                    const query = new URLSearchParams(
                        Object.entries(productFilters).filter(([, value]) => value !== '' && value !== null),
                    ).toString();
                    if (query) path += `?${query}`;
                }
                const result = await request(path);
                if (active) setData(result.data);
            } catch (loadError) {
                if (active) setPageError(loadError.message);
            } finally {
                if (active) setLoading(false);
            }
        }

        const searchChanged = validSection === 'products' && previousProductSearch.current !== productFilters.search;
        previousProductSearch.current = productFilters.search;
        const timer = window.setTimeout(load, searchChanged ? 250 : 0);
        return () => {
            active = false;
            window.clearTimeout(timer);
        };
    }, [session.ready, session.user, session.dashboard, loginPage, validSection, orderFilters, productFilters, refreshKey]);

    useEffect(() => {
        document.title = loginPage ? 'Connexion admin — Mahta Shop' : 'Administration — Mahta Shop';
    }, [loginPage]);

    if (!session.ready) {
        return <div className="adm-loading">Chargement sécurisé…</div>;
    }

    if (loginPage || !session.user) {
        return (
            <LoginPage
                csrfToken={session.csrfToken}
                setCsrfToken={session.setCsrfToken}
                setUser={session.setUser}
                error={session.error}
            />
        );
    }

    async function logout() {
        try {
            await request('/logout', { method: 'POST', csrfToken: session.csrfToken });
            window.location.assign('/login');
        } catch (logoutError) {
            setPageError(logoutError.message);
        }
    }

    async function mutate(path, method, body) {
        setPageError('');
        const result = await request(path, {
            method,
            body,
            csrfToken: session.csrfToken,
        });
        if (/^\/(products|collections|banners|social-links)(\/|$)/.test(path)) notifyStorefrontUpdated();
        setRefreshKey((key) => key + 1);
        return result;
    }

    const nav = [
        ['dashboard', 'Tableau de bord'],
        ['orders', 'Commandes'],
        ['products', 'Produits'],
        ['collections', 'Collections'],
        ['banners', 'Bannières'],
    ];

    return (
        <div className="adm-shell">
            <aside className="adm-sidebar">
                <a className="adm-brand" href="/admin/dashboard">
                    <span className="adm-brand-mark">M</span>
                    <span>MAHTA <b>SHOP</b></span>
                </a>
                <p className="adm-nav-label">GESTION DE LA BOUTIQUE</p>
                <nav className="adm-nav">
                    {nav.map(([key, label]) => (
                        <a
                            className={validSection === key ? 'is-active' : ''}
                            href={`/admin/${key}`}
                            key={key}
                        >
                            <span className={`adm-nav-dot adm-nav-dot--${key}`} />
                            {label}
                        </a>
                    ))}
                </nav>
                <div className="adm-sidebar-bottom">
                    <a href="/" className="adm-store-link">← Voir la boutique</a>
                    <div className="adm-user">
                        <span className="adm-avatar">{session.user.name?.slice(0, 1) || 'A'}</span>
                        <span><b>{session.user.name}</b><small>Administrateur</small></span>
                    </div>
                </div>
            </aside>
            <div className="adm-main">
                <header className="adm-topbar">
                    <div>
                        <p className="adm-eyebrow">ADMINISTRATION</p>
                        <h1>{nav.find(([key]) => key === validSection)?.[1]}</h1>
                    </div>
                    <button className="adm-button adm-button--light" onClick={logout}>Déconnexion</button>
                </header>
                <main className="adm-content">
                    {pageError && <p className="adm-alert adm-alert--error" role="alert">{pageError}</p>}
                    {loading && data && <p className="adm-sync-banner" role="status"><span className="adm-sync-spinner" />Actualisation des données…</p>}
                    {loading && !data ? (
                        <div className="adm-loading">Chargement des données…</div>
                    ) : (
                        <>
                            {validSection === 'dashboard' && <DashboardView data={data || session.dashboard} />}
                            {validSection === 'orders' && (
                                <OrdersView
                                    data={data}
                                    filters={orderFilters}
                                    setFilters={setOrderFilters}
                                    mutate={mutate}
                                    setPageError={setPageError}
                                />
                            )}
                            {validSection === 'products' && (
                                <ProductsView
                                    data={data}
                                    mutate={mutate}
                                    filters={productFilters}
                                    setFilters={setProductFilters}
                                />
                            )}
                            {validSection === 'collections' && (
                                <CollectionsView
                                    data={data}
                                    mutate={mutate}
                                />
                            )}
                            {validSection === 'banners' && (
                                <BannersView
                                    data={data}
                                    mutate={mutate}
                                />
                            )}
                        </>
                    )}
                </main>
            </div>
        </div>
    );
}

function DashboardView({ data }) {
    if (!data) return null;
    const stats = [
        { label: 'Commandes', value: data.stats.orders_total, caption: 'Depuis l’ouverture', mark: '↗', tone: 'blue' },
        { label: 'Aujourd’hui', value: data.stats.orders_today ?? 0, caption: 'Commandes reçues', mark: '◷', tone: 'violet' },
        { label: 'À traiter', value: data.stats.orders_new, caption: 'En attente de confirmation', mark: '!', tone: 'amber' },
        { label: 'Produits', value: data.stats.products_total, caption: 'Références au catalogue', mark: '◇', tone: 'green' },
        { label: 'Collections', value: data.stats.collections_total, caption: 'Dans la boutique', mark: '▦', tone: 'rose' },
        { label: 'Stock faible', value: data.stats.products_low_stock ?? 0, caption: '5 unités ou moins', mark: '↓', tone: 'red' },
    ];

    return (
        <section>
            <div className="adm-welcome">
                <div className="adm-welcome-copy">
                    <p className="adm-eyebrow">VOTRE BOUTIQUE EN UN COUP D’ŒIL</p>
                    <h2>Bonjour, voici l’essentiel de votre activité.</h2>
                    <span className="adm-welcome-date">{new Intl.DateTimeFormat('fr-FR', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' }).format(new Date())}</span>
                </div>
                <div className="adm-revenue"><span>Chiffre d’affaires livré</span><b>{formatPrice(data.stats.revenue_total)}</b><small>Commandes marquées « Livré »</small></div>
            </div>
            <div className="adm-stat-grid">
                {stats.map((stat) => (
                    <article className={`adm-stat-card adm-stat-card--${stat.tone}`} key={stat.label}>
                        <div className="adm-stat-card__top"><span>{stat.label}</span><i aria-hidden="true">{stat.mark}</i></div>
                        <b>{stat.value}</b><small>{stat.caption}</small>
                    </article>
                ))}
            </div>
            <div className="adm-dashboard-panels">
                <section className="adm-panel">
                    <div className="adm-panel-heading"><div><p className="adm-eyebrow">ACTIVITÉ RÉCENTE</p><h2>Dernières commandes</h2></div><a className="adm-text-link" href="/admin/orders">Toutes les commandes →</a></div>
                    <OrderTable orders={data.recent_orders || []} compact />
                    {!data.recent_orders?.length && <p className="adm-empty">Aucune commande pour le moment.</p>}
                </section>
                <section className="adm-panel adm-stock-panel">
                    <div className="adm-panel-heading"><div><p className="adm-eyebrow">À SURVEILLER</p><h2>Stock à réapprovisionner</h2></div><a className="adm-text-link" href="/admin/products">Gérer les produits →</a></div>
                    {(data.low_stock_products || []).length ? (
                        <ul className="adm-stock-list">
                            {data.low_stock_products.map((product) => (
                                <li key={product.id}>
                                    <span className="adm-stock-icon" aria-hidden="true">◇</span>
                                    <span className="adm-stock-name"><b>{product.name}</b><small>{product.collection_name || 'Sans collection'}</small></span>
                                    <span className={`adm-stock-quantity${product.quantity === 0 ? ' is-empty' : ''}`}>{product.quantity === 0 ? 'Épuisé' : `${product.quantity} restant${product.quantity > 1 ? 's' : ''}`}</span>
                                </li>
                            ))}
                        </ul>
                    ) : <p className="adm-stock-clear">Tout va bien, aucun produit actif n’est sous le seuil de 6 unités.</p>}
                </section>
            </div>
        </section>
    );
}

function OrderTable({ orders, onStatusChange, onDelete, compact = false }) {
    return (
        <div className={`adm-table-wrap${compact ? '' : ' adm-table-wrap--orders'}`}>
            <table className="adm-table">
                <thead><tr><th>Commande</th><th>Client</th><th>Articles</th><th>Total</th><th>Statut</th>{!compact && <th>Actions</th>}</tr></thead>
                <tbody>
                    {orders.map((order) => (
                        <tr key={order.id}>
                            <td><span className="adm-order-id">#{order.id}</span><small>{formatDate(order.created_at)}</small></td>
                            <td><b>{order.name}</b><small><a className="adm-order-phone" href={`tel:${String(order.phone || '').replace(/[^+\d]/g, '')}`}>{order.phone}</a> · {order.city}</small></td>
                            <td><div className="adm-order-items">{(order.items || []).slice(0, 2).map((item) => <span key={item.id || `${item.product_id}-${item.color || ''}`}>{item.product?.name || 'Produit'} <b>× {item.quantity}</b>{item.color && <small>{item.color}</small>}</span>)}{(order.items || []).length > 2 && <small>+ {(order.items || []).length - 2} autre(s) article(s)</small>}{!order.items?.length && '—'}</div></td>
                            <td><b className="adm-order-total">{formatPrice(order.total_price)}</b></td>
                            <td>
                                {onStatusChange ? (
                                    <select className="adm-status-select" value={order.status} onChange={(event) => onStatusChange(order, event.target.value)}>
                                        {statuses.map((status) => <option key={status} value={status}>{statusNames[status]}</option>)}
                                    </select>
                                ) : <span className={`adm-badge adm-badge--${statuses.indexOf(order.status)}`}>{statusNames[order.status] || order.status}</span>}
                            </td>
                            {!compact && (
                                <td>
                                    <div className="adm-row-actions">
                                        {whatsappPhone(order.phone) ? (
                                            <a
                                                className="adm-button adm-button--whatsapp adm-button--small adm-button--icon"
                                                href={orderWhatsAppUrl(order)}
                                                target="_blank"
                                                rel="noopener noreferrer"
                                                aria-label={`Préparer la confirmation WhatsApp de la commande #${order.id}`}
                                                title="Écrire au client sur WhatsApp"
                                            >
                                                <WhatsAppIcon />
                                            </a>
                                        ) : (
                                            <span className="adm-button adm-button--light adm-button--small" title="Numéro de téléphone invalide">
                                                Téléphone invalide
                                            </span>
                                        )}
                                        <button className="adm-button adm-button--danger adm-button--small" onClick={() => onDelete(order)}>Supprimer</button>
                                    </div>
                                </td>
                            )}
                        </tr>
                    ))}
                </tbody>
            </table>
            {!compact && <div className="adm-order-cards">{orders.map((order) => (
                <article className="adm-order-card" key={order.id}>
                    <div className="adm-order-card__head"><span><b>Commande #{order.id}</b><small>{formatDate(order.created_at)}</small></span><span className={`adm-badge adm-badge--${statuses.indexOf(order.status)}`}>{statusNames[order.status] || order.status}</span></div>
                    <div className="adm-order-card__customer"><b>{order.name}</b><a href={`tel:${String(order.phone || '').replace(/[^+\d]/g, '')}`}>{order.phone}</a><span>{order.city}</span></div>
                    <div className="adm-order-card__items">{(order.items || []).map((item) => <span key={item.id || `${item.product_id}-${item.color || ''}`}>{item.product?.name || 'Produit'} × {item.quantity}{item.color ? ` — ${item.color}` : ''}</span>)}{!order.items?.length && <span>Aucun article détaillé</span>}</div>
                    <div className="adm-order-card__footer"><strong>{formatPrice(order.total_price)}</strong>{onStatusChange ? <select className="adm-status-select" aria-label={`Statut de la commande ${order.id}`} value={order.status} onChange={(event) => onStatusChange(order, event.target.value)}>{statuses.map((status) => <option key={status} value={status}>{statusNames[status]}</option>)}</select> : <span className={`adm-badge adm-badge--${statuses.indexOf(order.status)}`}>{statusNames[order.status] || order.status}</span>}</div>
                    <div className="adm-row-actions">{whatsappPhone(order.phone) && <a className="adm-button adm-button--whatsapp adm-button--small adm-button--icon" href={orderWhatsAppUrl(order)} target="_blank" rel="noopener noreferrer" aria-label={`Écrire au client sur WhatsApp pour la commande ${order.id}`} title="Écrire au client sur WhatsApp"><WhatsAppIcon /></a>}<button className="adm-button adm-button--danger adm-button--small" onClick={() => onDelete(order)}>Supprimer</button></div>
                </article>
            ))}</div>}
        </div>
    );
}

function OrdersView({ data, filters, setFilters, mutate, setPageError }) {
    const [draft, setDraft] = useState(filters);
    const orders = data?.items || [];
    const filterOptions = data?.filters;

    useEffect(() => setDraft(filters), [filters]);

    async function changeStatus(order, status) {
        try {
            await mutate(`/orders/${order.id}`, 'PATCH', { status });
        } catch (error) {
            setPageError(error.message);
        }
    }

    async function deleteOrder(order) {
        if (!window.confirm(`Supprimer la commande #${order.id} ?`)) return;
        try {
            await mutate(`/orders/${order.id}`, 'DELETE');
        } catch (error) {
            setPageError(error.message);
        }
    }

    return (
        <section className="adm-stack">
            <form
                className="adm-filter-panel"
                onSubmit={(event) => {
                    event.preventDefault();
                    setFilters({ ...draft, page: 1 });
                }}
            >
                <div className="adm-panel-heading"><div><p className="adm-eyebrow">GESTION DES VENTES</p><h2>Filtres des commandes</h2><small className="adm-panel-description">Affinez par date, statut ou contenu de commande.</small></div></div>
                <div className="adm-filter-grid">
                    <label>Date<input type="date" value={draft.date || ''} onChange={(event) => setDraft({ ...draft, date: event.target.value })} /></label>
                    <label>Statut<select value={draft.status || ''} onChange={(event) => setDraft({ ...draft, status: event.target.value })}><option value="">Tous les statuts</option>{(filterOptions?.statuses || statuses).map((status) => <option key={status} value={status}>{statusNames[status] || status}</option>)}</select></label>
                    <label>Produit<select value={draft.product_id || ''} onChange={(event) => setDraft({ ...draft, product_id: event.target.value })}><option value="">Tous les produits</option>{(filterOptions?.products || []).map((product) => <option key={product.id} value={product.id}>{product.name}</option>)}</select></label>
                    <label>Collection<select value={draft.collection_id || ''} onChange={(event) => setDraft({ ...draft, collection_id: event.target.value })}><option value="">Toutes les collections</option>{(filterOptions?.collections || []).map((collection) => <option key={collection.id} value={collection.id}>{collection.name}</option>)}</select></label>
                    <div className="adm-filter-actions"><button className="adm-button adm-button--primary">Appliquer</button><button type="button" className="adm-button adm-button--light" onClick={() => { setDraft({}); setFilters({}); }}>Effacer</button></div>
                </div>
            </form>
            <section className="adm-panel">
                <div className="adm-panel-heading"><div><p className="adm-eyebrow">SUIVI DES VENTES</p><h2>{data?.pagination?.total || 0} commande(s)</h2><small className="adm-panel-description">Commandes récentes et actions de suivi</small></div></div>
                <OrderTable orders={orders} onStatusChange={changeStatus} onDelete={deleteOrder} />
                {!orders.length && <p className="adm-empty">Aucune commande ne correspond à ces filtres.</p>}
                {data?.pagination?.last_page > 1 && (
                    <div className="adm-pagination">
                        <button className="adm-button adm-button--light" disabled={data.pagination.current_page <= 1} onClick={() => setFilters({ ...filters, page: data.pagination.current_page - 1 })}>Précédent</button>
                        <span>Page {data.pagination.current_page} / {data.pagination.last_page}</span>
                        <button className="adm-button adm-button--light" disabled={data.pagination.current_page >= data.pagination.last_page} onClick={() => setFilters({ ...filters, page: data.pagination.current_page + 1 })}>Suivant</button>
                    </div>
                )}
            </section>
        </section>
    );
}

const blankProduct = {
    name: '',
    collection_id: '',
    price: '',
    original_price: '',
    quantity: 0,
    description: '',
    colors: '',
    is_active: true,
};

function ProductsView({ data, mutate, filters, setFilters }) {
    const [collections, setCollections] = useState([]);
    const [form, setForm] = useState(blankProduct);
    const [imageData, setImageData] = useState('');
    const [editingId, setEditingId] = useState(null);
    const [modalError, setModalError] = useState('');
    const [saving, setSaving] = useState(false);
    const [open, setOpen] = useState(false);

    useEffect(() => {
        request('/collections')
            .then((result) => setCollections(result.data.items || []))
            .catch((error) => setModalError(error.message));
    }, []);

    function openCreate() {
        setForm(blankProduct);
        setImageData('');
        setEditingId(null);
        setModalError('');
        setOpen(true);
    }

    async function openEdit(product) {
        setModalError('');
        try {
            const result = await request(`/products/${product.id}`);
            const item = result.data;
            setForm({
                ...item,
                collection_id: String(item.collection_id),
                original_price: item.original_price ?? '',
                colors: (item.colors || []).join(', '),
            });
            setImageData('');
            setEditingId(item.id);
            setOpen(true);
        } catch (error) {
            setModalError(error.message);
        }
    }

    async function saveProduct(event) {
        event.preventDefault();
        setSaving(true);
        setModalError('');
        const payload = {
            name: form.name,
            collection_id: Number(form.collection_id),
            price: Number(form.price),
            original_price: form.original_price === '' ? null : Number(form.original_price),
            quantity: Number(form.quantity),
            description: form.description || null,
            colors: String(form.colors || '').split(',').map((color) => color.trim()).filter(Boolean),
            is_active: Boolean(form.is_active),
            ...(imageData ? { image: imageData } : {}),
        };

        try {
            await mutate(`/products${editingId ? `/${editingId}` : ''}`, editingId ? 'PUT' : 'POST', payload);
            setOpen(false);
        } catch (error) {
            setModalError(error.message);
        } finally {
            setSaving(false);
        }
    }

    async function deleteProduct(product) {
        if (!window.confirm(`Supprimer « ${product.name} » ?`)) return;
        try {
            await mutate(`/products/${product.id}`, 'DELETE');
        } catch (error) {
            setModalError(error.message);
        }
    }

    async function chooseImage(event) {
        const file = event.target.files?.[0];
        if (!file) return;
        if (file.size > 2.8 * 1024 * 1024) {
            setModalError('L’image doit faire 2,8 Mo maximum.');
            return;
        }
        try {
            setImageData(await fileToDataUrl(file));
        } catch (error) {
            setModalError(error.message);
        }
    }

    const items = data?.items || [];
    return (
        <section className="adm-panel">
            <div className="adm-panel-heading">
                <div><p className="adm-eyebrow">CATALOGUE</p><h2>Gestion des produits</h2></div>
                <button className="adm-button adm-button--primary" onClick={openCreate}>+ Ajouter un produit</button>
            </div>
            {modalError && !open && <p className="adm-alert adm-alert--error">{modalError}</p>}
            <div className="adm-product-toolbar">
                <label className="adm-product-search"><span className="adm-product-search-label">Rechercher</span><span className="adm-product-search-icon" aria-hidden="true">⌕</span><input aria-label="Rechercher un produit" placeholder="Nom du produit…" value={filters.search} onChange={(event) => setFilters({ ...filters, search: event.target.value, page: 1 })} /></label>
                <label>Collection<select value={filters.collection_id} onChange={(event) => setFilters({ ...filters, collection_id: event.target.value, page: 1 })}><option value="">Toutes les collections</option>{collections.map((collection) => <option key={collection.id} value={collection.id}>{collection.name}</option>)}</select></label>
                <label>Visibilité<select value={filters.visibility} onChange={(event) => setFilters({ ...filters, visibility: event.target.value, page: 1 })}><option value="">Tous</option><option value="active">Actifs</option><option value="inactive">Masqués</option></select></label>
                <label>Stock<select value={filters.stock} onChange={(event) => setFilters({ ...filters, stock: event.target.value, page: 1 })}><option value="">Tous les stocks</option><option value="available">En stock</option><option value="low">Stock faible (1–5)</option><option value="out">Épuisés</option></select></label>
                <button className="adm-button adm-button--light" onClick={() => setFilters({ search: '', collection_id: '', visibility: '', stock: '', page: 1 })}>Effacer</button>
            </div>
            <div className="adm-product-summary"><span>{data?.pagination?.total || 0} produit(s)</span>{filters.search && <span>Recherche : « {filters.search} »</span>}</div>
            <div className="adm-table-wrap">
                <table className="adm-table">
                    <thead><tr><th>Produit</th><th>Collection</th><th>Prix</th><th>Stock</th><th>Visibilité</th><th>Actions</th></tr></thead>
                    <tbody>{items.map((product) => (
                        <tr key={product.id}>
                            <td><div className="adm-product-cell"><img className="adm-product-thumb" src={adminImageSource(product.image_url)} alt={product.image_url ? `Photo de ${product.name}` : ''} onError={(event) => { event.currentTarget.onerror = null; event.currentTarget.src = '/image/lizze/lizze_hair_straightener_macro.webp'; }} loading="lazy" decoding="async" /><span><b>{product.name}</b><small>/{product.slug}</small></span></div></td>
                            <td>{product.collection?.name || '—'}</td>
                            <td><b>{formatPrice(product.price)}</b>{product.original_price && <small className="adm-strike">{formatPrice(product.original_price)}</small>}</td>
                            <td><span className={`adm-stock-quantity${product.quantity === 0 ? ' is-empty' : product.quantity <= 5 ? ' is-low' : ''}`}>{product.quantity === 0 ? 'Épuisé' : `${product.quantity} unité${product.quantity > 1 ? 's' : ''}`}</span></td>
                            <td><span className={`adm-badge ${product.is_active ? 'adm-badge--active' : 'adm-badge--off'}`}>{product.is_active ? 'Actif' : 'Masqué'}</span></td>
                            <td className="adm-row-actions"><button className="adm-button adm-button--light adm-button--small" onClick={() => openEdit(product)}>Modifier</button><button className="adm-button adm-button--danger adm-button--small" onClick={() => deleteProduct(product)}>Supprimer</button></td>
                        </tr>
                    ))}</tbody>
                </table>
            </div>
            {!items.length && <p className="adm-empty">Aucun produit trouvé.</p>}
            {(data?.pagination?.last_page || 1) > 1 && <div className="adm-pagination"><button className="adm-button adm-button--light" disabled={data.pagination.current_page <= 1} onClick={() => setFilters({ ...filters, page: data.pagination.current_page - 1 })}>Précédent</button><span>Page {data.pagination.current_page} / {data.pagination.last_page}</span><button className="adm-button adm-button--light" disabled={data.pagination.current_page >= data.pagination.last_page} onClick={() => setFilters({ ...filters, page: data.pagination.current_page + 1 })}>Suivant</button></div>}
            {open && (
                <ProductModal
                    form={form}
                    setForm={setForm}
                    imageData={imageData}
                    chooseImage={chooseImage}
                    collections={collections}
                    editing={editingId !== null}
                    saving={saving}
                    error={modalError}
                    close={() => { setOpen(false); setEditingId(null); setModalError(''); }}
                    submit={saveProduct}
                />
            )}
        </section>
    );
}

function ProductModal({ form, setForm, imageData, chooseImage, collections, editing, saving, error, close, submit }) {
    const previewImage = imageData || form.image_url;

    return (
        <div className="adm-modal-backdrop" role="presentation" onMouseDown={(event) => { if (event.target === event.currentTarget) close(); }}>
            <section className="adm-modal" role="dialog" aria-modal="true" aria-labelledby="product-modal-title">
                <div className="adm-modal-heading"><div><p className="adm-eyebrow">{editing ? 'MODIFICATION' : 'NOUVEAU PRODUIT'}</p><h2 id="product-modal-title">{editing ? 'Modifier le produit' : 'Ajouter un produit'}</h2></div><button className="adm-icon-close" onClick={close} aria-label="Fermer">×</button></div>
                {error && <p className="adm-alert adm-alert--error">{error}</p>}
                <form className="adm-form adm-modal-form" onSubmit={submit}>
                    <div className="adm-form-grid">
                        <label>Nom du produit<input value={form.name || ''} onChange={(event) => setForm({ ...form, name: event.target.value })} required /></label>
                        <label>Collection<select value={form.collection_id || ''} onChange={(event) => setForm({ ...form, collection_id: event.target.value })} required><option value="">Sélectionner</option>{collections.map((collection) => <option key={collection.id} value={collection.id}>{collection.name}</option>)}</select></label>
                        <label>Prix (DH)<input type="number" min="0" step="0.01" value={form.price ?? ''} onChange={(event) => setForm({ ...form, price: event.target.value })} required /></label>
                        <label>Prix original (DH)<input type="number" min="0" step="0.01" value={form.original_price ?? ''} onChange={(event) => setForm({ ...form, original_price: event.target.value })} /></label>
                        <label>Quantité en stock<input type="number" min="0" step="1" value={form.quantity ?? 0} onChange={(event) => setForm({ ...form, quantity: event.target.value })} required /></label>
                        <label>Image<input type="file" accept="image/*" onChange={chooseImage} />{previewImage && <span className="adm-upload-preview"><img src={previewImage.startsWith('data:') ? previewImage : adminImageSource(previewImage)} alt="Aperçu du produit" /><small>{imageData ? 'Nouvelle image prête à enregistrer.' : 'Image actuelle'}</small></span>}</label>
                    </div>
                    <label>Description<textarea rows="3" value={form.description || ''} onChange={(event) => setForm({ ...form, description: event.target.value })} /></label>
                    <label>Couleurs disponibles<input placeholder="Noir|#000000, Blanc|#FFFFFF" value={form.colors || ''} onChange={(event) => setForm({ ...form, colors: event.target.value })} /><small>Séparez les couleurs par des virgules. Format : nom|code hexadécimal.</small></label>
                    <label className="adm-checkbox"><input type="checkbox" checked={Boolean(form.is_active)} onChange={(event) => setForm({ ...form, is_active: event.target.checked })} /> Produit actif sur la boutique</label>
                    <div className="adm-modal-actions"><button type="button" className="adm-button adm-button--light" onClick={close}>Annuler</button><button className="adm-button adm-button--primary" disabled={saving}>{saving ? 'Enregistrement…' : 'Enregistrer'}</button></div>
                </form>
            </section>
        </div>
    );
}

function CollectionsView({ data, mutate }) {
    const [form, setForm] = useState({ name: '', description: '' });
    const [imageData, setImageData] = useState('');
    const [editingId, setEditingId] = useState(null);
    const [error, setError] = useState('');
    const [saving, setSaving] = useState(false);
    const [open, setOpen] = useState(false);

    async function edit(collection) {
        try {
            const result = await request(`/collections/${collection.id}`);
            setForm({ name: result.data.name, description: result.data.description || '', image_url: result.data.image_url || '' });
            setEditingId(collection.id);
            setImageData('');
            setError('');
            setOpen(true);
        } catch (editError) {
            setError(editError.message);
        }
    }

    function create() {
        setForm({ name: '', description: '', image_url: '' });
        setEditingId(null);
        setImageData('');
        setError('');
        setOpen(true);
    }

    async function save(event) {
        event.preventDefault();
        setSaving(true);
        setError('');
        try {
            await mutate(`/collections${editingId ? `/${editingId}` : ''}`, editingId ? 'PUT' : 'POST', {
                name: form.name,
                description: form.description || null,
                ...(imageData ? { image: imageData } : {}),
            });
            setOpen(false);
        } catch (saveError) {
            setError(saveError.message);
        } finally {
            setSaving(false);
        }
    }

    async function deleteCollection(collection) {
        if (!window.confirm(`Supprimer « ${collection.name} » ?`)) return;
        try {
            await mutate(`/collections/${collection.id}`, 'DELETE');
            setError('');
        } catch (deleteError) {
            setError(deleteError.message);
        }
    }

    async function chooseImage(event) {
        const file = event.target.files?.[0];
        if (!file) return;
        if (file.size > 2.8 * 1024 * 1024) {
            setError('L’image doit faire 2,8 Mo maximum.');
            return;
        }
        try {
            setImageData(await fileToDataUrl(file));
        } catch (imageError) {
            setError(imageError.message);
        }
    }

    return (
        <section className="adm-panel">
            <div className="adm-panel-heading"><div><p className="adm-eyebrow">ORGANISATION DU CATALOGUE</p><h2>Collections</h2></div><button className="adm-button adm-button--primary" onClick={create}>+ Ajouter une collection</button></div>
            {error && !open && <p className="adm-alert adm-alert--error">{error}</p>}
            <div className="adm-card-grid">
                {(data?.items || []).map((collection) => (
                    <article className="adm-collection-card" key={collection.id}>
                        <div className="adm-collection-cover">
                            {collection.image_url
                                ? <img src={adminImageSource(collection.image_url)} alt={`Collection ${collection.name}`} loading="lazy" decoding="async" onError={(event) => { event.currentTarget.onerror = null; event.currentTarget.src = '/image/lizze/lizze_hair_straightener_macro.webp'; }} />
                                : <span className="adm-collection-monogram">{collection.name?.slice(0, 1)?.toUpperCase() || 'C'}</span>}
                        </div>
                        <h3>{collection.name}</h3>
                        <p>{collection.products_count} produit(s)</p>
                        <div className="adm-row-actions"><button className="adm-button adm-button--light adm-button--small" onClick={() => edit(collection)}>Modifier</button><button className="adm-button adm-button--danger adm-button--small" onClick={() => deleteCollection(collection)}>Supprimer</button></div>
                    </article>
                ))}
            </div>
            {!data?.items?.length && <p className="adm-empty">Aucune collection. Créez-en une pour classer les produits.</p>}
            {open && (
                <div className="adm-modal-backdrop" role="presentation" onMouseDown={(event) => { if (event.target === event.currentTarget) setOpen(false); }}>
                    <section className="adm-modal adm-modal--narrow" role="dialog" aria-modal="true">
                        <div className="adm-modal-heading"><div><p className="adm-eyebrow">{editingId ? 'MODIFICATION' : 'NOUVELLE COLLECTION'}</p><h2>{editingId ? 'Modifier la collection' : 'Ajouter une collection'}</h2></div><button className="adm-icon-close" onClick={() => setOpen(false)} aria-label="Fermer">×</button></div>
                        {error && <p className="adm-alert adm-alert--error">{error}</p>}
                        <form className="adm-form" onSubmit={save}>
                            <label>Nom<input value={form.name} onChange={(event) => setForm({ ...form, name: event.target.value })} required /></label>
                            <label>Description<textarea rows="4" value={form.description} onChange={(event) => setForm({ ...form, description: event.target.value })} /></label>
                            <label>Image<input type="file" accept="image/*" onChange={chooseImage} />{(imageData || form.image_url) && <span className="adm-upload-preview"><img src={imageData || adminImageSource(form.image_url)} alt="Aperçu de la collection" onError={(event) => { event.currentTarget.onerror = null; event.currentTarget.src = '/image/lizze/lizze_hair_straightener_macro.webp'; }} /><small>{imageData ? 'Nouvelle image prête à enregistrer.' : 'Image actuelle'}</small></span>}</label>
                            <div className="adm-modal-actions"><button type="button" className="adm-button adm-button--light" onClick={() => setOpen(false)}>Annuler</button><button className="adm-button adm-button--primary" disabled={saving}>{saving ? 'Enregistrement…' : 'Enregistrer'}</button></div>
                        </form>
                    </section>
                </div>
            )}
        </section>
    );
}

function BannersView({ data, mutate }) {
    const [title, setTitle] = useState('');
    const [files, setFiles] = useState([]);
    const [error, setError] = useState('');
    const [saving, setSaving] = useState(false);
    const [banners, setBanners] = useState([]);
    const [socialLinks, setSocialLinks] = useState({ instagram_url: '', facebook_url: '', tiktok_url: '' });
    const [tickerText, setTickerText] = useState({ top_ticker_text: 'BLACK FRIDAY ✦ 40% OFF ✦ SHOP NOW', bottom_ticker_text: 'LIVRAISON PARTOUT AU MAROC ✦ BLACK FRIDAY ✦ PRODUITS 100% ORIGINAUX' });
    const [whatsappMessage, setWhatsappMessage] = useState(defaultWhatsAppMessage);
    const [socialLoading, setSocialLoading] = useState(true);
    const [socialSaving, setSocialSaving] = useState(false);
    const [socialError, setSocialError] = useState('');
    const [socialSaved, setSocialSaved] = useState(false);
    const [tickerSaving, setTickerSaving] = useState(false);
    const [tickerError, setTickerError] = useState('');
    const [tickerSaved, setTickerSaved] = useState(false);
    const [whatsappSaving, setWhatsappSaving] = useState(false);
    const [whatsappError, setWhatsappError] = useState('');
    const [whatsappSaved, setWhatsappSaved] = useState(false);

    useEffect(() => {
        setBanners(data || []);
    }, [data]);

    useEffect(() => {
        let active = true;
        request('/social-links')
            .then((result) => {
                if (active) {
                    setSocialLinks(result.data || {});
                    setTickerText({
                        top_ticker_text: result.data?.top_ticker_text || 'BLACK FRIDAY ✦ 40% OFF ✦ SHOP NOW',
                        bottom_ticker_text: result.data?.bottom_ticker_text || 'LIVRAISON PARTOUT AU MAROC ✦ BLACK FRIDAY ✦ PRODUITS 100% ORIGINAUX',
                    });
                    setWhatsappMessage(result.data?.whatsapp_message ?? defaultWhatsAppMessage);
                }
            })
            .catch((loadError) => {
                if (active) setSocialError(loadError.message);
            })
            .finally(() => {
                if (active) setSocialLoading(false);
            });

        return () => { active = false; };
    }, []);

    async function saveSocialLinks(event) {
        event.preventDefault();
        setSocialSaving(true);
        setSocialError('');
        setSocialSaved(false);
        try {
            const result = await mutate('/social-links', 'PUT', socialLinks);
            setSocialLinks(result.data);
            setSocialSaved(true);
        } catch (saveError) {
            setSocialError(saveError.message);
        } finally {
            setSocialSaving(false);
        }
    }

    async function saveTickerText(event) {
        event.preventDefault();
        setTickerSaving(true);
        setTickerError('');
        setTickerSaved(false);
        try {
            const result = await mutate('/social-links', 'PUT', tickerText);
            setTickerText({
                top_ticker_text: result.data.top_ticker_text,
                bottom_ticker_text: result.data.bottom_ticker_text,
            });
            setTickerSaved(true);
        } catch (saveError) {
            setTickerError(saveError.message);
        } finally {
            setTickerSaving(false);
        }
    }

    async function saveWhatsAppMessage(event) {
        event.preventDefault();
        setWhatsappSaving(true);
        setWhatsappError('');
        setWhatsappSaved(false);
        try {
            const result = await mutate('/social-links', 'PUT', { whatsapp_message: whatsappMessage });
            setWhatsappMessage(result.data.whatsapp_message ?? defaultWhatsAppMessage);
            setWhatsappSaved(true);
        } catch (saveError) {
            setWhatsappError(saveError.message);
        } finally {
            setWhatsappSaving(false);
        }
    }

    async function addBanners(event) {
        event.preventDefault();
        if (!files.length) {
            setError('Sélectionnez au moins une image ou vidéo.');
            return;
        }
        setSaving(true);
        setError('');
        try {
            const images = await Promise.all(files.map(fileToDataUrl));
            await mutate('/banners', 'POST', { title: title || null, images });
            setFiles([]);
            setTitle('');
            event.target.reset();
        } catch (saveError) {
            setError(saveError.message);
        } finally {
            setSaving(false);
        }
    }

    async function updateBanner(banner, changes) {
        try {
            await mutate(`/banners/${banner.id}`, 'PATCH', {
                title: banner.title || null,
                sort_order: Number(banner.sort_order),
                is_active: Boolean(banner.is_active),
                ...changes,
            });
            setError('');
        } catch (updateError) {
            setError(updateError.message);
        }
    }

    async function deleteBanner(banner) {
        if (!window.confirm('Supprimer cette bannière du carrousel ?')) return;
        try {
            await mutate(`/banners/${banner.id}`, 'DELETE');
            setError('');
        } catch (deleteError) {
            setError(deleteError.message);
        }
    }

    return (
        <section className="adm-stack">
            <form className="adm-panel adm-form" onSubmit={saveSocialLinks}>
                <div className="adm-panel-heading"><div><p className="adm-eyebrow">LIENS DU PIED DE PAGE</p><h2>Réseaux sociaux</h2><small className="adm-panel-description">Ces profils seront affichés dans le pied de page de la boutique.</small></div></div>
                {socialError && <p className="adm-alert adm-alert--error" role="alert">{socialError}</p>}
                <div className="adm-form-grid">
                    <label>Instagram<input type="url" inputMode="url" placeholder="https://www.instagram.com/votre-profil" value={socialLinks.instagram_url || ''} onChange={(event) => { setSocialLinks({ ...socialLinks, instagram_url: event.target.value }); setSocialSaved(false); }} /></label>
                    <label>Facebook<input type="url" inputMode="url" placeholder="https://www.facebook.com/votre-page" value={socialLinks.facebook_url || ''} onChange={(event) => { setSocialLinks({ ...socialLinks, facebook_url: event.target.value }); setSocialSaved(false); }} /></label>
                    <label>TikTok<input type="url" inputMode="url" placeholder="https://www.tiktok.com/@votre-profil" value={socialLinks.tiktok_url || ''} onChange={(event) => { setSocialLinks({ ...socialLinks, tiktok_url: event.target.value }); setSocialSaved(false); }} /></label>
                </div>
                <div className="adm-panel-footer"><span role="status">{socialSaved ? 'Liens enregistrés et boutique actualisée.' : socialLoading ? 'Chargement des liens…' : 'Formats acceptés : URL HTTPS.'}</span><button className="adm-button adm-button--primary" disabled={socialSaving || socialLoading}>{socialSaving ? 'Enregistrement…' : 'Enregistrer les liens'}</button></div>
            </form>
            <form className="adm-panel adm-form" onSubmit={saveTickerText}>
                <div className="adm-panel-heading"><div><p className="adm-eyebrow">TEXTES DÉFILANTS</p><h2>Bandeaux promotionnels</h2><small className="adm-panel-description">Personnalisez chaque ligne indépendamment. Séparez les messages avec ✦.</small></div></div>
                {tickerError && <p className="adm-alert adm-alert--error" role="alert">{tickerError}</p>}
                <div className="adm-form-grid">
                    <label>Ligne supérieure<input maxLength="300" value={tickerText.top_ticker_text} placeholder="BLACK FRIDAY ✦ 20% DE REMISE ✦ ACHETEZ MAINTENANT" onChange={(event) => { setTickerText({ ...tickerText, top_ticker_text: event.target.value }); setTickerSaved(false); }} /></label>
                    <label>Ligne sous la bannière<input maxLength="300" value={tickerText.bottom_ticker_text} placeholder="LIVRAISON PARTOUT AU MAROC ✦ PRODUITS ORIGINAUX" onChange={(event) => { setTickerText({ ...tickerText, bottom_ticker_text: event.target.value }); setTickerSaved(false); }} /></label>
                </div>
                <div className="adm-panel-footer"><span role="status">{tickerSaved ? 'Textes enregistrés et boutique actualisée.' : socialLoading ? 'Chargement des textes…' : 'Maximum 300 caractères par ligne.'}</span><button className="adm-button adm-button--primary" disabled={tickerSaving || socialLoading}>{tickerSaving ? 'Enregistrement…' : 'Enregistrer les bandeaux'}</button></div>
            </form>
            <form className="adm-panel adm-form" onSubmit={saveWhatsAppMessage}>
                <div className="adm-panel-heading"><div><p className="adm-eyebrow">CONTACT CLIENT</p><h2>Message du bouton WhatsApp</h2><small className="adm-panel-description">Ce texte est prérempli quand un visiteur ouvre le bouton WhatsApp flottant. Le visiteur doit ensuite appuyer sur Envoyer.</small></div></div>
                {whatsappError && <p className="adm-alert adm-alert--error" role="alert">{whatsappError}</p>}
                <label>Message<textarea rows="4" maxLength="1000" value={whatsappMessage} onChange={(event) => { setWhatsappMessage(event.target.value); setWhatsappSaved(false); }} placeholder={defaultWhatsAppMessage} /></label>
                <div className="adm-panel-footer"><span role="status">{whatsappSaved ? 'Message WhatsApp enregistré et boutique actualisée.' : socialLoading ? 'Chargement du message…' : `${whatsappMessage.length}/1000 caractères. Les emojis sont acceptés.`}</span><button className="adm-button adm-button--primary" disabled={whatsappSaving || socialLoading}>{whatsappSaving ? 'Enregistrement…' : 'Enregistrer le message'}</button></div>
            </form>
            <form className="adm-panel adm-form" onSubmit={addBanners}>
                <div className="adm-panel-heading"><div><p className="adm-eyebrow">VISUELS DE LA PAGE D’ACCUEIL</p><h2>Ajouter au carrousel</h2></div></div>
                {error && <p className="adm-alert adm-alert--error">{error}</p>}
                <div className="adm-form-grid">
                    <label>Titre (facultatif)<input value={title} onChange={(event) => setTitle(event.target.value)} /></label>
                    <label>Images ou vidéos (2,8 Mo au total)<input type="file" accept="image/*,video/mp4,video/webm,video/quicktime" multiple onChange={(event) => {
                        const selected = Array.from(event.target.files || []);
                        if (selected.length > 4 || selected.some((file) => file.size > 2.8 * 1024 * 1024)
                            || selected.reduce((total, file) => total + file.size, 0) > 2.8 * 1024 * 1024) {
                            setError('Choisissez au maximum 4 fichiers, pour une taille totale de 2,8 Mo.');
                            setFiles([]);
                            return;
                        }
                        setError('');
                        setFiles(selected);
                    }} /></label>
                </div>
                <div className="adm-panel-footer"><span>{files.length} fichier(s) sélectionné(s)</span><button className="adm-button adm-button--primary" disabled={saving}>{saving ? 'Envoi…' : 'Ajouter au carrousel'}</button></div>
            </form>
            <section className="adm-panel">
                <div className="adm-panel-heading"><div><p className="adm-eyebrow">CONTENU ACTUEL</p><h2>Bannières de la boutique</h2></div></div>
                <div className="adm-banner-grid">
                    {banners.map((banner) => (
                        <article className="adm-banner-card" key={banner.id}>
                            <div className="adm-banner-preview">
                                {banner.image_url?.includes('/video/upload/') ? <video src={banner.image_url} controls /> : <img src={banner.image_url} alt={banner.title || 'Bannière'} />}
                            </div>
                            <div className="adm-banner-content">
                                <label>Titre<input value={banner.title || ''} onChange={(event) => setBanners((items) => items.map((item) => item.id === banner.id ? { ...item, title: event.target.value } : item))} onBlur={(event) => updateBanner({ ...banner, title: event.target.value }, { title: event.target.value || null })} /></label>
                                <label>Ordre<input type="number" min="0" value={banner.sort_order} onChange={(event) => setBanners((items) => items.map((item) => item.id === banner.id ? { ...item, sort_order: event.target.value } : item))} onBlur={(event) => updateBanner({ ...banner, sort_order: event.target.value }, { sort_order: Number(event.target.value) })} /></label>
                                <label className="adm-checkbox"><input type="checkbox" checked={Boolean(banner.is_active)} onChange={(event) => {
                                    const next = { ...banner, is_active: event.target.checked };
                                    setBanners((items) => items.map((item) => item.id === banner.id ? next : item));
                                    updateBanner(next, { is_active: event.target.checked });
                                }} /> Visible sur le site</label>
                                <button className="adm-button adm-button--danger adm-button--small" onClick={() => deleteBanner(banner)}>Supprimer</button>
                            </div>
                        </article>
                    ))}
                </div>
                {!banners.length && <p className="adm-empty">Aucune bannière disponible.</p>}
            </section>
        </section>
    );
}

function fileToDataUrl(file) {
    return new Promise((resolve, reject) => {
        const reader = new FileReader();
        reader.onload = () => resolve(reader.result);
        reader.onerror = () => reject(new Error(`Impossible de lire le fichier ${file.name}.`));
        reader.readAsDataURL(file);
    });
}

export default AdminApp;
