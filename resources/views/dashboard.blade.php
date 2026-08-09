<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
            <h2 class="font-serif text-4xl md:text-[5.25rem] tracking-tight text-foreground leading-[1.05]">
                Tableau de <span class="gradient-text">Bord</span>
            </h2>
            <div class="inline-flex items-center gap-3 rounded-full border border-accent/30 bg-accent/5 px-5 py-2 mb-2 shadow-sm">
                <span class="h-2 w-2 rounded-full bg-accent animate-pulse-ring"></span>
                <span class="font-mono text-xs uppercase tracking-[0.15em] text-accent font-semibold">
                    En Ligne
                </span>
            </div>
        </div>
    </x-slot>

    <div class="py-16 bg-transparent min-h-[calc(100vh-140px)]">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 space-y-16">
            
            <!-- Clean Welcome Banner (Minimalist Modern) -->
            <div class="bg-card rounded-2xl p-8 md:p-12 shadow-lg border border-border/50 relative overflow-hidden">
                <!-- Decorative background elements -->
                <div class="absolute -top-24 -right-24 w-96 h-96 bg-accent/5 rounded-full blur-3xl pointer-events-none"></div>
                
                <div class="flex flex-col md:flex-row md:items-end justify-between gap-10 relative z-10">
                    <div class="space-y-4 max-w-2xl">
                        <div class="inline-flex items-center gap-3 rounded-full border border-accent/20 bg-accent/5 px-4 py-1.5 mb-2">
                            <span class="font-mono text-[10px] uppercase tracking-[0.15em] text-accent font-bold">Espace de Gestion</span>
                        </div>
                        <h3 class="text-3xl sm:text-4xl font-serif text-foreground tracking-tight leading-tight">
                            Bienvenue, {{ Auth::user()->name }}
                        </h3>
                        <p class="text-muted-foreground text-lg leading-relaxed font-sans max-w-lg">
                            Gérez vos commandes, produits et collections dans une interface conçue pour la clarté et l'efficacité.
                        </p>
                    </div>

                    <div class="flex flex-col sm:flex-row gap-4 shrink-0">
                        <a href="{{ route('admin.orders.index') }}" 
                           class="inline-flex items-center justify-center gap-2 px-8 h-14 rounded-xl bg-gradient-to-r from-accent to-accent-secondary text-white font-medium shadow-sm hover:shadow-accent-lg hover:-translate-y-0.5 transition-smooth text-center">
                            <span>📦 Commandes Reçues</span>
                        </a>
                        <a href="{{ route('admin.products.index') }}" 
                           class="inline-flex items-center justify-center gap-2 px-8 h-14 rounded-xl bg-transparent border border-border text-foreground font-medium hover:border-accent/30 hover:bg-muted/50 hover:shadow-sm transition-smooth text-center">
                            <span>✨ Catalogue</span>
                        </a>
                    </div>
                </div>
            </div>

            <!-- Minimalist Stats Overview Grid -->
            <div>
                <div class="inline-flex items-center gap-3 mb-6">
                    <span class="h-1.5 w-1.5 rounded-full bg-accent/50"></span>
                    <h4 class="text-xs font-mono font-semibold text-muted-foreground uppercase tracking-[0.15em]">Aperçu Global</h4>
                </div>
                
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6 md:gap-8">
                    <!-- Orders Stat -->
                    <a href="{{ route('admin.orders.index') }}" class="group block bg-card rounded-2xl border border-border/60 p-8 shadow-sm hover:shadow-xl hover:-translate-y-1 transition-smooth relative overflow-hidden">
                        <div class="absolute inset-0 bg-gradient-to-br from-accent/[0.03] to-transparent opacity-0 group-hover:opacity-100 transition-smooth"></div>
                        <div class="relative z-10">
                            <p class="text-xs text-muted-foreground font-mono uppercase font-semibold tracking-widest group-hover:text-accent transition-smooth">Commandes</p>
                            <div class="mt-4 flex items-baseline justify-between">
                                <h3 class="text-5xl font-serif tracking-tight text-foreground">{{ $stats['orders'] }}</h3>
                                <span class="text-[10px] font-mono font-bold uppercase tracking-widest text-muted-foreground group-hover:text-accent transition-smooth">Voir &rarr;</span>
                            </div>
                        </div>
                    </a>

                    <!-- Products Stat -->
                    <a href="{{ route('admin.products.index') }}" class="group block bg-card rounded-2xl border border-border/60 p-8 shadow-sm hover:shadow-xl hover:-translate-y-1 transition-smooth relative overflow-hidden">
                        <div class="absolute inset-0 bg-gradient-to-br from-accent/[0.03] to-transparent opacity-0 group-hover:opacity-100 transition-smooth"></div>
                        <div class="relative z-10">
                            <p class="text-xs text-muted-foreground font-mono uppercase font-semibold tracking-widest group-hover:text-accent transition-smooth">Produits</p>
                            <div class="mt-4 flex items-baseline justify-between">
                                <h3 class="text-5xl font-serif tracking-tight text-foreground">{{ $stats['products'] }}</h3>
                                <span class="text-[10px] font-mono font-bold uppercase tracking-widest text-muted-foreground group-hover:text-accent transition-smooth">Gérer &rarr;</span>
                            </div>
                        </div>
                    </a>

                    <!-- Collections Stat -->
                    <a href="{{ route('admin.collections.index') }}" class="group block bg-card rounded-2xl border border-border/60 p-8 shadow-sm hover:shadow-xl hover:-translate-y-1 transition-smooth relative overflow-hidden">
                        <div class="absolute inset-0 bg-gradient-to-br from-accent/[0.03] to-transparent opacity-0 group-hover:opacity-100 transition-smooth"></div>
                        <div class="relative z-10">
                            <p class="text-xs text-muted-foreground font-mono uppercase font-semibold tracking-widest group-hover:text-accent transition-smooth">Collections</p>
                            <div class="mt-4 flex items-baseline justify-between">
                                <h3 class="text-5xl font-serif tracking-tight text-foreground">{{ $stats['collections'] }}</h3>
                                <span class="text-[10px] font-mono font-bold uppercase tracking-widest text-muted-foreground group-hover:text-accent transition-smooth">Gérer &rarr;</span>
                            </div>
                        </div>
                    </a>
                </div>
            </div>

            <!-- Quick Navigation Grid -->
            <div>
                <div class="inline-flex items-center gap-3 mb-6">
                    <span class="h-1.5 w-1.5 rounded-full bg-accent/50"></span>
                    <h4 class="text-xs font-mono font-semibold text-muted-foreground uppercase tracking-[0.15em]">Accès Rapide</h4>
                </div>
                
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 md:gap-6">
                    <a href="{{ route('admin.orders.index') }}" class="group bg-card rounded-2xl border border-border/60 p-6 shadow-sm hover:shadow-lg hover:-translate-y-1 hover:border-accent/30 transition-smooth flex flex-col items-center justify-center gap-4 min-h-[140px]">
                        <div class="h-12 w-12 rounded-full bg-muted flex items-center justify-center group-hover:bg-gradient-to-br group-hover:from-accent group-hover:to-accent-secondary transition-smooth">
                            <span class="text-2xl group-hover:scale-110 transition-smooth group-hover:brightness-0 group-hover:invert">📦</span>
                        </div>
                        <span class="font-medium text-sm text-foreground">Commandes</span>
                    </a>
                    
                    <a href="{{ route('admin.products.index') }}" class="group bg-card rounded-2xl border border-border/60 p-6 shadow-sm hover:shadow-lg hover:-translate-y-1 hover:border-accent/30 transition-smooth flex flex-col items-center justify-center gap-4 min-h-[140px]">
                        <div class="h-12 w-12 rounded-full bg-muted flex items-center justify-center group-hover:bg-gradient-to-br group-hover:from-accent group-hover:to-accent-secondary transition-smooth">
                            <span class="text-2xl group-hover:scale-110 transition-smooth group-hover:brightness-0 group-hover:invert">💄</span>
                        </div>
                        <span class="font-medium text-sm text-foreground">Produits</span>
                    </a>
                    
                    <a href="{{ route('admin.collections.index') }}" class="group bg-card rounded-2xl border border-border/60 p-6 shadow-sm hover:shadow-lg hover:-translate-y-1 hover:border-accent/30 transition-smooth flex flex-col items-center justify-center gap-4 min-h-[140px]">
                        <div class="h-12 w-12 rounded-full bg-muted flex items-center justify-center group-hover:bg-gradient-to-br group-hover:from-accent group-hover:to-accent-secondary transition-smooth">
                            <span class="text-2xl group-hover:scale-110 transition-smooth group-hover:brightness-0 group-hover:invert">📂</span>
                        </div>
                        <span class="font-medium text-sm text-foreground">Collections</span>
                    </a>
                    
                    <a href="{{ route('admin.banners.index') }}" class="group bg-card rounded-2xl border border-border/60 p-6 shadow-sm hover:shadow-lg hover:-translate-y-1 hover:border-accent/30 transition-smooth flex flex-col items-center justify-center gap-4 min-h-[140px]">
                        <div class="h-12 w-12 rounded-full bg-muted flex items-center justify-center group-hover:bg-gradient-to-br group-hover:from-accent group-hover:to-accent-secondary transition-smooth">
                            <span class="text-2xl group-hover:scale-110 transition-smooth group-hover:brightness-0 group-hover:invert">🖼️</span>
                        </div>
                        <span class="font-medium text-sm text-foreground">Bannières</span>
                    </a>
                </div>
            </div>

        </div>
    </div>
</x-app-layout>
