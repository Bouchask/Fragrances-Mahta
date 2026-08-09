<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
            <h2 class="font-serif text-3xl md:text-4xl tracking-tight text-foreground">
                Gestion des <span class="gradient-text">Commandes</span>
            </h2>
            <span class="text-xs font-mono font-semibold text-muted-foreground uppercase tracking-widest bg-muted/50 px-3 py-1.5 rounded-full border border-border/50">
                Administration
            </span>
        </div>
    </x-slot>

    <div class="py-8 bg-transparent min-h-[calc(100vh-140px)]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            <!-- Collapsible Minimalist Filter Section -->
            <div x-data="{ showFilters: false }" class="bg-card border border-border/60 p-6 shadow-sm rounded-2xl">
                <div class="flex items-center justify-between cursor-pointer sm:cursor-default" @click="showFilters = !showFilters">
                    <h3 class="text-xs font-mono font-bold text-foreground uppercase tracking-widest flex items-center gap-3">
                        <span class="flex items-center gap-2">
                            <span class="h-1.5 w-1.5 rounded-full bg-accent"></span>
                            Recherche & Filtres
                        </span>
                        @if(request()->hasAny(['date', 'status', 'product_id', 'collection_id']))
                            <span class="px-2.5 py-0.5 text-[10px] font-mono bg-accent/10 text-accent font-bold uppercase rounded-full border border-accent/20">Actif</span>
                        @endif
                    </h3>
                    <button type="button" class="sm:hidden text-xs uppercase tracking-wider font-bold text-accent hover:text-accent-secondary transition-smooth">
                        <span x-text="showFilters ? 'Masquer' : 'Afficher'">Afficher</span>
                    </button>
                </div>

                <div class="mt-6 sm:mt-6 transition-all duration-300 ease-in-out" :class="showFilters ? 'block' : 'hidden sm:block'">
                    <form method="GET" action="{{ route('admin.orders.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4 items-end">
                        <!-- Date -->
                        <div class="space-y-1.5">
                            <label class="block text-[10px] font-mono font-bold uppercase tracking-wider text-muted-foreground">Date</label>
                            <input type="date" name="date" value="{{ request('date') }}" 
                                   class="w-full text-sm bg-background border border-border rounded-xl focus:border-accent focus:ring-2 focus:ring-accent transition-smooth p-2.5 shadow-sm text-foreground">
                        </div>

                        <!-- Statut -->
                        <div class="space-y-1.5">
                            <label class="block text-[10px] font-mono font-bold uppercase tracking-wider text-muted-foreground">Statut</label>
                            <select name="status" class="w-full text-sm bg-background border border-border rounded-xl focus:border-accent focus:ring-2 focus:ring-accent transition-smooth p-2.5 shadow-sm text-foreground">
                                <option value="">Tous les statuts</option>
                                <option value="Créé" {{ request('status') == 'Créé' ? 'selected' : '' }}>Créé</option>
                                <option value="Validation de confirmation" {{ request('status') == 'Validation de confirmation' ? 'selected' : '' }}>Confirmé</option>
                                <option value="Livré" {{ request('status') == 'Livré' ? 'selected' : '' }}>Livré</option>
                                <option value="Retour" {{ request('status') == 'Retour' ? 'selected' : '' }}>Retour</option>
                            </select>
                        </div>

                        <!-- Produit -->
                        <div class="space-y-1.5">
                            <label class="block text-[10px] font-mono font-bold uppercase tracking-wider text-muted-foreground">Produit</label>
                            <select name="product_id" class="w-full text-sm bg-background border border-border rounded-xl focus:border-accent focus:ring-2 focus:ring-accent transition-smooth p-2.5 shadow-sm text-foreground">
                                <option value="">Tous les produits</option>
                                @foreach($products as $prod)
                                    <option value="{{ $prod->id }}" {{ request('product_id') == $prod->id ? 'selected' : '' }}>{{ $prod->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <!-- Collection -->
                        <div class="space-y-1.5">
                            <label class="block text-[10px] font-mono font-bold uppercase tracking-wider text-muted-foreground">Collection</label>
                            <select name="collection_id" class="w-full text-sm bg-background border border-border rounded-xl focus:border-accent focus:ring-2 focus:ring-accent transition-smooth p-2.5 shadow-sm text-foreground">
                                <option value="">Toutes les collections</option>
                                @foreach($collections as $col)
                                    <option value="{{ $col->id }}" {{ request('collection_id') == $col->id ? 'selected' : '' }}>{{ $col->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <!-- Buttons -->
                        <div class="flex items-center gap-2">
                            <button type="submit" class="flex-grow inline-flex justify-center items-center h-[42px] bg-gradient-to-r from-accent to-accent-secondary text-white font-medium shadow-sm hover:shadow-accent-lg hover:-translate-y-0.5 rounded-xl transition-smooth">
                                Filtrer
                            </button>
                            @if(request()->hasAny(['date', 'status', 'product_id', 'collection_id']))
                                <a href="{{ route('admin.orders.index') }}" class="inline-flex justify-center items-center h-[42px] px-4 text-sm font-medium text-muted-foreground hover:text-foreground bg-muted hover:bg-muted/80 rounded-xl transition-smooth shadow-sm" title="Réinitialiser">
                                    Reset
                                </a>
                            @endif
                        </div>
                    </form>
                </div>
            </div>

            @if(session('success'))
                <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 5000)" x-transition:leave="transition ease-in duration-300" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0" class="p-4 rounded-xl border border-emerald-500/30 bg-emerald-500/10 text-emerald-600 font-medium text-sm flex items-center gap-2 shadow-sm">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                    {{ session('success') }}
                </div>
            @endif

            <!-- 1. MOBILE CARDS VIEW -->
            <div class="md:hidden space-y-4">
                @forelse($orders as $order)
                    @php
                        $cleanPhone = preg_replace('/[^0-9]/', '', $order->phone);
                        if (str_starts_with($cleanPhone, '0')) {
                            $cleanPhone = '212' . substr($cleanPhone, 1);
                        }
                        $wtsItems = "";
                        foreach($order->items as $i) {
                            $colorTxt = $i->color ? " (Couleur: {$i->color})" : "";
                            $wtsItems .= "▪️ " . (optional($i->product)->name ?? 'Produit') . $colorTxt . " (x" . $i->quantity . ")\n";
                        }
                        $wtsMsg = "تم تأكيد طلبك بنجاح، السيد(ة) " . $order->name . ". 🌸\n\n";
                        $wtsMsg .= "📦 *معلومات الطلب:* \n" . $wtsItems;
                        $wtsMsg .= "📍 *العنوان:* " . $order->city . "\n";
                        $wtsMsg .= "💰 *المجموع:* *" . number_format($order->total_price, 2) . " درهم* (توصيل مجاني)\n\n";
                        $wtsMsg .= "شكرًا لثقتك بنا، وسيتم التواصل معك قريبًا من طرف شركة التوصيل لتأكيد موعد الاستلام. نتمنى لك تجربة ممتازة مع منتجنا. 💖";
                        $wtsUrl = "https://api.whatsapp.com/send?phone=" . $cleanPhone . "&text=" . rawurlencode($wtsMsg);
                    @endphp
                    <div class="bg-card border border-border/60 p-5 rounded-2xl shadow-sm space-y-4">
                        <!-- Header: ID + Date + Status -->
                        <div class="flex items-center justify-between border-b border-border/50 pb-3">
                            <div class="flex items-center gap-2">
                                <span class="px-2.5 py-1 bg-accent/10 text-accent rounded-md border border-accent/20 font-mono font-bold text-xs uppercase tracking-wider">
                                    #{{ $order->id }}
                                </span>
                                <span class="text-xs font-mono text-muted-foreground">
                                    {{ $order->created_at->format('d/m/Y - H:i') }}
                                </span>
                            </div>
                            <div>
                                @if($order->status == 'Créé')
                                    <span class="px-2 py-1 text-[10px] font-mono uppercase font-bold text-blue-700 bg-blue-50 border border-blue-200 rounded-full">Créé</span>
                                @elseif($order->status == 'Validation de confirmation')
                                    <span class="px-2 py-1 text-[10px] font-mono uppercase font-bold text-amber-700 bg-amber-50 border border-amber-200 rounded-full">Confirmé</span>
                                @elseif($order->status == 'Livré')
                                    <span class="px-2 py-1 text-[10px] font-mono uppercase font-bold text-emerald-700 bg-emerald-50 border border-emerald-200 rounded-full">Livré</span>
                                @elseif($order->status == 'Retour')
                                    <span class="px-2 py-1 text-[10px] font-mono uppercase font-bold text-red-700 bg-red-50 border border-red-200 rounded-full">Retour</span>
                                @else
                                    <span class="px-2 py-1 text-[10px] font-mono uppercase font-bold bg-muted text-muted-foreground rounded-full">{{ $order->status }}</span>
                                @endif
                            </div>
                        </div>

                        <!-- Customer & WhatsApp -->
                        <div class="space-y-2">
                            <div class="flex items-center justify-between gap-2">
                                <h4 class="font-bold text-sm uppercase tracking-wider text-foreground truncate">
                                    {{ $order->name }}
                                </h4>
                                <a href="{{ $wtsUrl }}" target="_blank" 
                                   class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-emerald-500 hover:bg-emerald-600 text-white font-semibold uppercase text-[10px] tracking-widest rounded-lg shadow-sm transition-smooth shrink-0">
                                    <svg viewBox="0 0 24 24" width="14" height="14" fill="currentColor"><path d="M11.944 0A12 12 0 0 0 0 12a11.96 11.96 0 0 0 1.944 6.556L.067 24l5.63-1.852A11.96 11.96 0 0 0 11.944 24c6.627 0 12-5.373 12-12s-5.373-12-12-12zm6.98 17.15c-.295.83-1.72 1.583-2.38 1.66-.662.08-1.52.122-4.9-1.28-4.32-1.79-7.085-6.215-7.302-6.505-.215-.29-1.74-2.32-1.74-4.426 0-2.107 1.11-3.14 1.503-3.57.393-.43.86-.54 1.147-.54.286 0 .573.004.823.018.266.015.623-.1.977.75.365.88 1.253 3.053 1.36 3.277.108.225.18.485.036.776-.143.29-.215.473-.43.725-.215.253-.448.56-.642.753-.215.215-.443.45-.194.88.25.43 1.11 1.83 2.382 2.966 1.636 1.46 3.017 1.91 3.447 2.126.43.215.68.18.932-.108.25-.29 1.075-1.253 1.36-1.685.287-.43.574-.358.968-.215.394.143 2.508 1.182 2.937 1.397.43.215.717.323.823.502.108.18.108 1.039-.187 1.87z"/></svg>
                                    <span>WhatsApp</span>
                                </a>
                            </div>
                            <div class="flex flex-wrap items-center gap-2 text-xs text-muted-foreground">
                                <span class="bg-muted px-2 py-0.5 rounded-md font-mono font-medium">{{ $order->phone }}</span>
                                <span>•</span>
                                <span class="font-medium text-foreground">{{ $order->city }}</span>
                            </div>
                        </div>

                        <!-- Items & Total -->
                        <div class="bg-muted/30 p-4 border border-border/50 rounded-xl space-y-3">
                            <div class="text-xs text-foreground space-y-2">
                                @foreach($order->items as $item)
                                    <div class="flex items-center justify-between">
                                        <span class="font-medium">
                                            {{ optional($item->product)->name ?? 'Produit Supprimé' }}
                                            @if($item->color)
                                                @php
                                                    $hex = null;
                                                    if($item->product && is_array($item->product->colors)) {
                                                        foreach($item->product->colors as $c) {
                                                            $parts = explode('|', $c);
                                                            if(trim($parts[0]) === $item->color) {
                                                                $hex = trim($parts[1] ?? '');
                                                                break;
                                                            }
                                                        }
                                                    }
                                                    if(!$hex) {
                                                        $presetColors = [
                                                            'Noir' => '#000000', 'Blanc' => '#FFFFFF', 'Rouge' => '#EF4444', 
                                                            'Bleu' => '#3B82F6', 'Rose' => '#EC4899', 'Gris' => '#6B7280', 
                                                            'Or' => '#EAB308', 'Argent' => '#94A3B8'
                                                        ];
                                                        $hex = $presetColors[$item->color] ?? '#e2e8f0';
                                                    }
                                                @endphp
                                                <span class="inline-flex items-center justify-center w-4 h-4 rounded-full shadow-sm border border-border/60 ml-2 align-middle" style="background-color: {{ $hex }}" title="Couleur: {{ $item->color }}"></span>
                                            @endif
                                        </span>
                                        <span class="font-mono font-bold text-accent bg-background px-2 py-0.5 rounded shadow-sm border border-border/50">x{{ $item->quantity }}</span>
                                    </div>
                                @endforeach
                            </div>
                            <div class="pt-3 border-t border-border/50 flex items-center justify-between">
                                <span class="text-[11px] font-mono uppercase font-bold text-muted-foreground">Total :</span>
                                <span class="text-sm font-black font-mono text-foreground">{{ number_format($order->total_price, 2) }} DH</span>
                            </div>
                        </div>

                        <!-- Quick Action Footer (Status & Delete) -->
                        <div class="flex items-center gap-3 pt-2 border-t border-border/50">
                            <form action="{{ route('admin.orders.update', $order) }}" method="POST" class="flex-grow">
                                @csrf
                                @method('PUT')
                                <select name="status" onchange="this.form.submit()" 
                                        class="w-full text-xs font-semibold bg-background border border-border rounded-xl py-2 px-3 text-foreground focus:border-accent focus:ring-2 focus:ring-accent cursor-pointer transition-smooth shadow-sm">
                                    <option value="Créé" {{ $order->status == 'Créé' ? 'selected' : '' }}>Statut : Créé</option>
                                    <option value="Validation de confirmation" {{ $order->status == 'Validation de confirmation' ? 'selected' : '' }}>Statut : Confirmé</option>
                                    <option value="Livré" {{ $order->status == 'Livré' ? 'selected' : '' }}>Statut : Livré</option>
                                    <option value="Retour" {{ $order->status == 'Retour' ? 'selected' : '' }}>Statut : Retour</option>
                                </select>
                            </form>
                            <form action="{{ route('admin.orders.destroy', $order) }}" method="POST" onsubmit="return confirm('Supprimer la commande #{{ $order->id }} ?');" class="shrink-0">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="p-2 bg-background hover:bg-red-50 text-muted-foreground hover:text-red-500 border border-border rounded-xl shadow-sm transition-smooth" title="Supprimer">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                                    </svg>
                                </button>
                            </form>
                        </div>
                    </div>
                @empty
                    <div class="py-12 text-center text-muted-foreground font-mono text-xs uppercase border border-border/60 rounded-2xl bg-card shadow-sm">
                        Aucune commande trouvée.
                    </div>
                @endforelse
            </div>

            <!-- 2. DESKTOP ORDERS TABLE -->
            <div class="hidden md:block bg-card rounded-2xl border border-border/60 shadow-sm overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-muted/50 border-b border-border">
                                <th class="py-4 px-6 font-mono text-xs uppercase tracking-widest text-muted-foreground font-semibold">ID</th>
                                <th class="py-4 px-6 font-mono text-xs uppercase tracking-widest text-muted-foreground font-semibold">Date</th>
                                <th class="py-4 px-6 font-mono text-xs uppercase tracking-widest text-muted-foreground font-semibold">Client & WhatsApp</th>
                                <th class="py-4 px-6 font-mono text-xs uppercase tracking-widest text-muted-foreground font-semibold">Produits</th>
                                <th class="py-4 px-6 font-mono text-xs uppercase tracking-widest text-muted-foreground font-semibold text-right">Total</th>
                                <th class="py-4 px-6 font-mono text-xs uppercase tracking-widest text-muted-foreground font-semibold text-center">Statut</th>
                                <th class="py-4 px-6 font-mono text-xs uppercase tracking-widest text-muted-foreground font-semibold text-center">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border/60">
                            @forelse($orders as $order)
                                @php
                                    $cleanPhone = preg_replace('/[^0-9]/', '', $order->phone);
                                    if (str_starts_with($cleanPhone, '0')) {
                                        $cleanPhone = '212' . substr($cleanPhone, 1);
                                    }
                                    $wtsItems = "";
                                    foreach($order->items as $i) {
                                        $colorTxt = $i->color ? " (Couleur: {$i->color})" : "";
                                        $wtsItems .= "▪️ " . (optional($i->product)->name ?? 'Produit') . $colorTxt . " (x" . $i->quantity . ")\n";
                                    }
                                    $wtsMsg = "تم تأكيد طلبك بنجاح، السيد(ة) " . $order->name . ". 🌸\n\n";
                                    $wtsMsg .= "📦 *معلومات الطلب:* \n" . $wtsItems;
                                    $wtsMsg .= "📍 *العنوان:* " . $order->city . "\n";
                                    $wtsMsg .= "💰 *المجموع:* *" . number_format($order->total_price, 2) . " درهم* (توصيل مجاني)\n\n";
                                    $wtsMsg .= "شكرًا لثقتك بنا، وسيتم التواصل معك قريبًا من طرف شركة التوصيل لتأكيد موعد الاستلام. نتمنى لك تجربة ممتازة مع منتجنا. 💖";
                                    $wtsUrl = "https://api.whatsapp.com/send?phone=" . $cleanPhone . "&text=" . rawurlencode($wtsMsg);
                                @endphp
                                <tr class="hover:bg-muted/30 transition-smooth group">
                                    <td class="py-4 px-6">
                                        <span class="px-2.5 py-1 bg-accent/10 text-accent rounded-md border border-accent/20 font-mono font-bold text-xs">
                                            #{{ $order->id }}
                                        </span>
                                    </td>
                                    <td class="py-4 px-6">
                                        <div class="text-sm font-medium text-foreground">{{ $order->created_at->format('d/m/Y') }}</div>
                                        <div class="text-xs font-mono text-muted-foreground mt-0.5">{{ $order->created_at->format('H:i') }}</div>
                                    </td>
                                    <td class="py-4 px-6">
                                        <div class="space-y-2">
                                            <div class="flex items-center gap-2 flex-wrap">
                                                <span class="font-semibold text-foreground text-sm">{{ $order->name }}</span>
                                                <a href="{{ $wtsUrl }}" target="_blank" title="Envoyer WhatsApp" 
                                                   class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-emerald-500 hover:bg-emerald-600 text-white font-semibold text-[10px] uppercase tracking-wider rounded-md shadow-sm transition-smooth shrink-0">
                                                    <svg viewBox="0 0 24 24" width="12" height="12" fill="currentColor"><path d="M11.944 0A12 12 0 0 0 0 12a11.96 11.96 0 0 0 1.944 6.556L.067 24l5.63-1.852A11.96 11.96 0 0 0 11.944 24c6.627 0 12-5.373 12-12s-5.373-12-12-12zm6.98 17.15c-.295.83-1.72 1.583-2.38 1.66-.662.08-1.52.122-4.9-1.28-4.32-1.79-7.085-6.215-7.302-6.505-.215-.29-1.74-2.32-1.74-4.426 0-2.107 1.11-3.14 1.503-3.57.393-.43.86-.54 1.147-.54.286 0 .573.004.823.018.266.015.623-.1.977.75.365.88 1.253 3.053 1.36 3.277.108.225.18.485.036.776-.143.29-.215.473-.43.725-.215.253-.448.56-.642.753-.215.215-.443.45-.194.88.25.43 1.11 1.83 2.382 2.966 1.636 1.46 3.017 1.91 3.447 2.126.43.215.68.18.932-.108.25-.29 1.075-1.253 1.36-1.685.287-.43.574-.358.968-.215.394.143 2.508 1.182 2.937 1.397.43.215.717.323.823.502.108.18.108 1.039-.187 1.87z"/></svg>
                                                    <span>WhatsApp</span>
                                                </a>
                                            </div>
                                            <div class="flex items-center gap-1.5 text-xs text-muted-foreground">
                                                <svg class="w-3.5 h-3.5 shrink-0 text-muted-foreground/70" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 6.75c0 8.284 6.716 15 15 15h2.25a2.25 2.25 0 002.25-2.25v-1.372c0-.516-.351-.966-.852-1.091l-4.423-1.106c-.44-.11-.902.055-1.173.417l-.97 1.293c-.282.376-.769.542-1.21.38a12.035 12.035 0 01-7.143-7.143c-.162-.441.004-.928.38-1.21l1.293-.97c.363-.271.527-.734.417-1.173L6.963 3.102a1.125 1.125 0 00-1.091-.852H4.5A2.25 2.25 0 002.25 4.5v2.25z"></path></svg>
                                                <span class="font-mono font-medium text-foreground">{{ $order->phone }}</span>
                                            </div>
                                            <div class="flex items-start gap-1.5 text-xs text-muted-foreground">
                                                <svg class="w-3.5 h-3.5 shrink-0 mt-0.5 text-muted-foreground/70" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 11-6 0 3 3 0 016 0z"></path><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1115 0z"></path></svg>
                                                <span class="text-foreground leading-snug">{{ $order->city }}</span>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="py-4 px-6">
                                        <div class="space-y-1.5">
                                            @foreach($order->items as $item)
                                                <div class="text-sm text-foreground flex items-center gap-2">
                                                    <span class="font-medium truncate max-w-[200px]">
                                                        {{ optional($item->product)->name ?? 'Produit Supprimé' }}
                                                    </span>
                                                    @if($item->color)
                                                        @php
                                                            $hex = null;
                                                            if($item->product && is_array($item->product->colors)) {
                                                                foreach($item->product->colors as $c) {
                                                                    $parts = explode('|', $c);
                                                                    if(trim($parts[0]) === $item->color) {
                                                                        $hex = trim($parts[1] ?? '');
                                                                        break;
                                                                    }
                                                                }
                                                            }
                                                            if(!$hex) {
                                                                $presetColors = [
                                                                    'Noir' => '#000000', 'Blanc' => '#FFFFFF', 'Rouge' => '#EF4444', 
                                                                    'Bleu' => '#3B82F6', 'Rose' => '#EC4899', 'Gris' => '#6B7280', 
                                                                    'Or' => '#EAB308', 'Argent' => '#94A3B8'
                                                                ];
                                                                $hex = $presetColors[$item->color] ?? '#e2e8f0';
                                                            }
                                                        @endphp
                                                        <span class="inline-flex items-center justify-center w-5 h-5 rounded-full shadow-sm border border-border/60" style="background-color: {{ $hex }}" title="Couleur: {{ $item->color }}"></span>
                                                    @endif
                                                    <span class="font-mono font-bold text-accent bg-accent/10 px-1.5 py-0.5 rounded-md text-[10px] border border-accent/20">x{{ $item->quantity }}</span>
                                                </div>
                                            @endforeach
                                        </div>
                                    </td>
                                    <td class="py-4 px-6 text-right font-mono font-black text-foreground whitespace-nowrap">
                                        {{ number_format($order->total_price, 2) }} DH
                                    </td>
                                    <td class="py-4 px-6 text-center whitespace-nowrap">
                                        @if($order->status == 'Créé')
                                            <span class="px-3 py-1 text-[11px] font-mono font-bold uppercase text-blue-700 bg-blue-50 border border-blue-200 rounded-full">Créé</span>
                                        @elseif($order->status == 'Validation de confirmation')
                                            <span class="px-3 py-1 text-[11px] font-mono font-bold uppercase text-amber-700 bg-amber-50 border border-amber-200 rounded-full">Confirmé</span>
                                        @elseif($order->status == 'Livré')
                                            <span class="px-3 py-1 text-[11px] font-mono font-bold uppercase text-emerald-700 bg-emerald-50 border border-emerald-200 rounded-full">Livré</span>
                                        @elseif($order->status == 'Retour')
                                            <span class="px-3 py-1 text-[11px] font-mono font-bold uppercase text-red-700 bg-red-50 border border-red-200 rounded-full">Retour</span>
                                        @else
                                            <span class="px-3 py-1 text-[11px] font-mono font-bold uppercase bg-muted text-muted-foreground rounded-full border border-border">{{ $order->status }}</span>
                                        @endif
                                    </td>
                                    <td class="py-4 px-6">
                                        <div class="flex items-center justify-end gap-2">
                                            <form action="{{ route('admin.orders.update', $order) }}" method="POST">
                                                @csrf
                                                @method('PUT')
                                                <select name="status" onchange="this.form.submit()" 
                                                        class="text-[11px] uppercase font-semibold bg-background border border-border rounded-lg py-1.5 px-2 text-foreground focus:border-accent focus:ring-2 focus:ring-accent cursor-pointer transition-smooth shadow-sm">
                                                    <option value="Créé" {{ $order->status == 'Créé' ? 'selected' : '' }}>Créé</option>
                                                    <option value="Validation de confirmation" {{ $order->status == 'Validation de confirmation' ? 'selected' : '' }}>Confirmé</option>
                                                    <option value="Livré" {{ $order->status == 'Livré' ? 'selected' : '' }}>Livré</option>
                                                    <option value="Retour" {{ $order->status == 'Retour' ? 'selected' : '' }}>Retour</option>
                                                </select>
                                            </form>
                                            <form action="{{ route('admin.orders.destroy', $order) }}" method="POST" onsubmit="return confirm('Supprimer la commande #{{ $order->id }} ?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="p-2 bg-background hover:bg-red-50 text-muted-foreground hover:text-red-500 border border-border transition-smooth rounded-lg shadow-sm" title="Supprimer">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                                                    </svg>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="py-12 text-center font-mono text-xs uppercase text-muted-foreground bg-card">
                                        Aucune commande trouvée.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            @if($orders->hasPages())
                <div class="mt-6 pt-4">
                    {{ $orders->links() }}
                </div>
            @endif

        </div>
    </div>
</x-app-layout>
