<!-- Spotlight Search Modal (Luxury Minimalist Theme) -->
<div class="search-modal-overlay" id="search-modal-overlay" onclick="if(event.target.id === 'search-modal-overlay') closeSearchModal()" style="position: fixed; top: 0; left: 0; width: 100vw; height: 100vh; background: rgba(0, 0, 0, 0.65); backdrop-filter: blur(4px); -webkit-backdrop-filter: blur(4px); z-index: 99999; opacity: 0; visibility: hidden; transition: all 0.25s cubic-bezier(0.16, 1, 0.3, 1); display: flex; justify-content: center; align-items: flex-start; padding-top: 12vh; padding-left: 15px; padding-right: 15px;">
    <div class="search-modal-content" style="background: #ffffff; width: 100%; max-width: 580px; border-radius: 12px; box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25); overflow: hidden; transform: translateY(-15px); transition: all 0.25s cubic-bezier(0.16, 1, 0.3, 1); border: 1px solid #e2e8f0;">
        <!-- Search Input Bar -->
        <form method="GET" action="{{ route('catalogue') }}" style="margin: 0; display: flex; align-items: center; border-bottom: 1px solid #f1f5f9; padding: 4px 18px; background: #ffffff;">
            <svg viewBox="0 0 24 24" width="22" height="22" stroke="#64748b" stroke-width="2" fill="none" style="flex-shrink: 0; margin-right: 12px;"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
            <input type="text" name="q" id="search-modal-input" placeholder="Rechercher un produit, soin ou parfum..." value="{{ request('q') }}" autocomplete="off" required style="flex: 1; border: none; outline: none; padding: 15px 0; font-size: 16px; color: #0f172a; background: transparent; font-family: inherit; font-weight: 500;">
            <button type="button" onclick="closeSearchModal()" style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 6px; padding: 5px 10px; color: #64748b; font-size: 12px; font-weight: 600; cursor: pointer; transition: all 0.2s; margin-left: 10px; display: inline-flex; align-items: center; gap: 4px;">Fermer &times;</button>
        </form>

        <!-- Quick Suggestions / Categories -->
        <div style="padding: 18px 20px; background: #fafafa;">
            <p style="font-size: 11px; font-weight: 700; color: #94a3b8; text-transform: uppercase; letter-spacing: 0.05em; margin-top: 0; margin-bottom: 12px;">Recherche rapide par collection</p>
            <div style="display: flex; flex-wrap: wrap; gap: 8px;">
                <a href="{{ route('catalogue') }}" onclick="closeSearchModal()" style="display: inline-flex; align-items: center; padding: 7px 14px; border-radius: 9999px; background: #ffffff; border: 1px solid #e2e8f0; font-size: 13px; color: #1e293b; text-decoration: none; font-weight: 500; box-shadow: 0 1px 2px rgba(0,0,0,0.03); transition: all 0.2s;">
                    ✨ Tout le catalogue
                </a>
                @php
                    $quickCollections = \App\Models\Collection::all();
                @endphp
                @foreach($quickCollections as $qCol)
                    <a href="{{ route('catalogue', ['collection' => $qCol->slug ?: $qCol->id]) }}" onclick="closeSearchModal()" style="display: inline-flex; align-items: center; padding: 7px 14px; border-radius: 9999px; background: #ffffff; border: 1px solid #e2e8f0; font-size: 13px; color: #1e293b; text-decoration: none; font-weight: 500; box-shadow: 0 1px 2px rgba(0,0,0,0.03); transition: all 0.2s;">
                        {{ $qCol->name }}
                    </a>
                @endforeach
            </div>
        </div>
    </div>
</div>

<script>
function openSearchModal() {
    const modal = document.getElementById('search-modal-overlay');
    const box = modal ? modal.querySelector('.search-modal-content') : null;
    const input = document.getElementById('search-modal-input');
    if (modal) {
        modal.style.visibility = 'visible';
        modal.style.opacity = '1';
        if (box) box.style.transform = 'translateY(0)';
        document.body.style.overflow = 'hidden';
        if (input) {
            setTimeout(() => input.focus(), 60);
        }
    }
}

function closeSearchModal() {
    const modal = document.getElementById('search-modal-overlay');
    const box = modal ? modal.querySelector('.search-modal-content') : null;
    if (modal) {
        modal.style.opacity = '0';
        modal.style.visibility = 'hidden';
        if (box) box.style.transform = 'translateY(-15px)';
        // Only restore overflow if cart/nav drawers are not active
        const cart = document.getElementById('cart-drawer');
        const nav = document.getElementById('mobile-nav-drawer');
        if ((!cart || !cart.classList.contains('active')) && (!nav || !nav.classList.contains('active'))) {
            document.body.style.overflow = '';
        }
    }
}

document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closeSearchModal();
    }
});
</script>
