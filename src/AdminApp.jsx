import { useEffect, useState } from 'react';
import './admin.css';

const adminApi = '/api/admin';
const statuses = ['Créé', 'Validation de confirmation', 'Livré', 'Retour'];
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
        payload = await response.json();
    } catch {
        throw new Error('Le backend a renvoyé une réponse invalide.');
    }

    if (!response.ok) {
        const validationMessage = Object.values(payload.errors || {})[0]?.[0];
        const error = new Error(validationMessage || payload.message || 'La requête a échoué.');
        error.status = response.status;
        throw error;
    }

    return payload;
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

function useAdminSession() {
    const [csrfToken, setCsrfToken] = useState('');
    const [user, setUser] = useState(null);
    const [ready, setReady] = useState(false);
    const [error, setError] = useState('');
    const isLoginPage = window.location.pathname.replace(/\/+$/, '') === '/login';

    useEffect(() => {
        let active = true;

        async function initialize() {
            try {
                const csrf = await request('/csrf');
                if (!active) return;
                setCsrfToken(csrf.data.token);

                const session = await request('/me');
                if (!active) return;

                if (session.data) {
                    setUser(session.data);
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

    return { csrfToken, setCsrfToken, user, setUser, ready, error, setError };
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
            const csrf = await request('/csrf');
            setCsrfToken(csrf.data.token);
            setUser(result.data);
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
    const [productSearch, setProductSearch] = useState('');

    useEffect(() => {
        if (!session.ready || !session.user || loginPage) return undefined;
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
                if (validSection === 'products' && productSearch) {
                    path += `?${new URLSearchParams({ search: productSearch })}`;
                }
                const result = await request(path);
                if (active) setData(result.data);
            } catch (loadError) {
                if (active) setPageError(loadError.message);
            } finally {
                if (active) setLoading(false);
            }
        }

        load();
        return () => {
            active = false;
        };
    }, [session.ready, session.user, loginPage, validSection, orderFilters, productSearch, refreshKey]);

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
                    {loading && !data ? (
                        <div className="adm-loading">Chargement des données…</div>
                    ) : (
                        <>
                            {validSection === 'dashboard' && <DashboardView data={data} />}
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
                                    search={productSearch}
                                    setSearch={setProductSearch}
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
        ['Commandes', data.stats.orders_total, 'Toutes les commandes'],
        ['À traiter', data.stats.orders_new, 'Nouvelles commandes'],
        ['Produits', data.stats.products_total, 'Dans le catalogue'],
        ['Collections', data.stats.collections_total, 'Collections disponibles'],
    ];

    return (
        <section>
            <div className="adm-welcome">
                <div><p className="adm-eyebrow">VOTRE BOUTIQUE EN UN COUP D’ŒIL</p><h2>Bienvenue dans votre espace de gestion.</h2></div>
                <div className="adm-revenue"><span>Chiffre d’affaires enregistré</span><b>{formatPrice(data.stats.revenue_total)}</b></div>
            </div>
            <div className="adm-stat-grid">
                {stats.map(([label, value, caption]) => (
                    <article className="adm-stat-card" key={label}>
                        <span>{label}</span><b>{value}</b><small>{caption}</small>
                    </article>
                ))}
            </div>
            <section className="adm-panel">
                <div className="adm-panel-heading"><div><p className="adm-eyebrow">ACTIVITÉ RÉCENTE</p><h2>Dernières commandes</h2></div><a className="adm-text-link" href="/admin/orders">Toutes les commandes →</a></div>
                <OrderTable orders={data.recent_orders || []} compact />
                {!data.recent_orders?.length && <p className="adm-empty">Aucune commande pour le moment.</p>}
            </section>
        </section>
    );
}

function OrderTable({ orders, onStatusChange, onDelete, compact = false }) {
    return (
        <div className="adm-table-wrap">
            <table className="adm-table">
                <thead><tr><th>Commande</th><th>Client</th><th>Articles</th><th>Total</th><th>Statut</th>{!compact && <th>Actions</th>}</tr></thead>
                <tbody>
                    {orders.map((order) => (
                        <tr key={order.id}>
                            <td><b>#{order.id}</b><small>{formatDate(order.created_at)}</small></td>
                            <td>{order.name}<small>{order.phone} · {order.city}</small></td>
                            <td>{(order.items || []).map((item) => `${item.product?.name || 'Produit'} × ${item.quantity}${item.color ? ` (${item.color})` : ''}`).join(', ') || '—'}</td>
                            <td><b>{formatPrice(order.total_price)}</b></td>
                            <td>
                                {onStatusChange ? (
                                    <select className="adm-status-select" value={order.status} onChange={(event) => onStatusChange(order, event.target.value)}>
                                        {statuses.map((status) => <option key={status} value={status}>{statusNames[status]}</option>)}
                                    </select>
                                ) : <span className={`adm-badge adm-badge--${statuses.indexOf(order.status)}`}>{statusNames[order.status] || order.status}</span>}
                            </td>
                            {!compact && <td><button className="adm-button adm-button--danger adm-button--small" onClick={() => onDelete(order)}>Supprimer</button></td>}
                        </tr>
                    ))}
                </tbody>
            </table>
        </div>
    );
}

function OrdersView({ data, filters, setFilters, mutate, setPageError }) {
    const [draft, setDraft] = useState(filters);
    const orders = data?.items || [];
    const filterOptions = data?.filters;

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
                <div className="adm-panel-heading"><div><p className="adm-eyebrow">RECHERCHE & FILTRES</p><h2>Retrouver une commande</h2></div></div>
                <div className="adm-filter-grid">
                    <label>Date<input type="date" value={draft.date || ''} onChange={(event) => setDraft({ ...draft, date: event.target.value })} /></label>
                    <label>Statut<select value={draft.status || ''} onChange={(event) => setDraft({ ...draft, status: event.target.value })}><option value="">Tous les statuts</option>{(filterOptions?.statuses || statuses).map((status) => <option key={status} value={status}>{statusNames[status] || status}</option>)}</select></label>
                    <label>Produit<select value={draft.product_id || ''} onChange={(event) => setDraft({ ...draft, product_id: event.target.value })}><option value="">Tous les produits</option>{(filterOptions?.products || []).map((product) => <option key={product.id} value={product.id}>{product.name}</option>)}</select></label>
                    <label>Collection<select value={draft.collection_id || ''} onChange={(event) => setDraft({ ...draft, collection_id: event.target.value })}><option value="">Toutes les collections</option>{(filterOptions?.collections || []).map((collection) => <option key={collection.id} value={collection.id}>{collection.name}</option>)}</select></label>
                    <div className="adm-filter-actions"><button className="adm-button adm-button--primary">Filtrer</button><button type="button" className="adm-button adm-button--light" onClick={() => { setDraft({}); setFilters({}); }}>Réinitialiser</button></div>
                </div>
            </form>
            <section className="adm-panel">
                <div className="adm-panel-heading"><div><p className="adm-eyebrow">SUIVI DES VENTES</p><h2>{data?.pagination?.total || 0} commande(s)</h2></div></div>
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

function ProductsView({ data, mutate, search, setSearch }) {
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
            ...(imageData ? { image_data: imageData } : {}),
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
            <form className="adm-search" onSubmit={(event) => event.preventDefault()}>
                <input aria-label="Rechercher un produit" placeholder="Rechercher un produit…" value={search} onChange={(event) => setSearch(event.target.value)} />
            </form>
            <div className="adm-table-wrap">
                <table className="adm-table">
                    <thead><tr><th>Produit</th><th>Collection</th><th>Prix</th><th>Stock</th><th>Visibilité</th><th>Actions</th></tr></thead>
                    <tbody>{items.map((product) => (
                        <tr key={product.id}>
                            <td><b>{product.name}</b><small>/{product.slug}</small></td>
                            <td>{product.collection?.name || '—'}</td>
                            <td><b>{formatPrice(product.price)}</b>{product.original_price && <small className="adm-strike">{formatPrice(product.original_price)}</small>}</td>
                            <td>{product.quantity}</td>
                            <td><span className={`adm-badge ${product.is_active ? 'adm-badge--active' : 'adm-badge--off'}`}>{product.is_active ? 'Actif' : 'Masqué'}</span></td>
                            <td className="adm-row-actions"><button className="adm-button adm-button--light adm-button--small" onClick={() => openEdit(product)}>Modifier</button><button className="adm-button adm-button--danger adm-button--small" onClick={() => deleteProduct(product)}>Supprimer</button></td>
                        </tr>
                    ))}</tbody>
                </table>
            </div>
            {!items.length && <p className="adm-empty">Aucun produit trouvé.</p>}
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
                        <label>Image<input type="file" accept="image/*" onChange={chooseImage} />{imageData && <small>Nouvelle image prête à enregistrer.</small>}</label>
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
            setForm({ name: result.data.name, description: result.data.description || '' });
            setEditingId(collection.id);
            setImageData('');
            setError('');
            setOpen(true);
        } catch (editError) {
            setError(editError.message);
        }
    }

    function create() {
        setForm({ name: '', description: '' });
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
                ...form,
                ...(imageData ? { image_data: imageData } : {}),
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
                        <div className="adm-collection-monogram">{collection.name?.slice(0, 1)?.toUpperCase() || 'C'}</div>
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
                            <label>Image<input type="file" accept="image/*" onChange={chooseImage} /></label>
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

    useEffect(() => {
        setBanners(data || []);
    }, [data]);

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
                                {banner.image_data?.startsWith('data:video/') ? <video src={banner.image_data} controls /> : <img src={banner.image_data} alt={banner.title || 'Bannière'} />}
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
