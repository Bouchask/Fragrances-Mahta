<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
            <h2 class="font-serif text-3xl md:text-4xl tracking-tight text-foreground">
                Gestion du <span class="gradient-text">Carrousel</span>
            </h2>
            <span class="text-xs font-mono font-semibold text-muted-foreground uppercase tracking-widest bg-muted/50 px-3 py-1.5 rounded-full border border-border/50">
                Page d'Accueil
            </span>
        </div>
    </x-slot>

    <div class="py-12 bg-transparent">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-8">

            @if(session('success'))
                <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 5000)" x-transition:leave="transition ease-in duration-300" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0" class="p-4 rounded-xl border border-emerald-500/30 bg-emerald-500/10 text-emerald-600 font-medium text-sm flex items-center gap-2 shadow-sm">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                    {{ session('success') }}
                </div>
            @endif

            @if($errors->any())
                <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 8000)" x-transition:leave="transition ease-in duration-300" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0" class="p-4 rounded-xl border border-red-500/30 bg-red-500/10 text-red-600 font-medium text-sm shadow-sm space-y-2">
                    <div class="flex items-center gap-2 font-bold">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                        Erreur(s) :
                    </div>
                    <ul class="list-disc pl-8 space-y-1 text-xs">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <!-- Upload Box -->
            <div class="bg-card border border-border/60 rounded-2xl p-8 shadow-sm relative overflow-hidden">
                <div class="absolute -right-16 -top-16 w-64 h-64 bg-accent/5 rounded-full blur-3xl pointer-events-none"></div>
                
                <div class="inline-flex items-center gap-3 mb-4">
                    <span class="h-1.5 w-1.5 rounded-full bg-accent"></span>
                    <h3 class="text-xs font-mono font-semibold text-accent uppercase tracking-[0.15em]">Nouvelles Images</h3>
                </div>
                
                <p class="text-sm text-muted-foreground mb-8 max-w-3xl leading-relaxed">
                    Vous pouvez sélectionner et importer <strong>une ou plusieurs images/vidéos simultanément</strong>. Si votre carrousel contient 2 fichiers ou plus, les flèches de navigation et le défilement automatique s'activeront sur la page d'accueil. (Note: Limite de 4 Mo par fichier pour les vidéos)
                </p>

                <form action="{{ route('admin.banners.store') }}" method="POST" enctype="multipart/form-data" class="space-y-6 relative z-10">
                    @csrf
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div class="space-y-2">
                            <label class="block text-[11px] font-mono font-bold uppercase tracking-wider text-muted-foreground">Sélectionner les fichiers (Photos/Vidéos autorisées)</label>
                            <input type="file" name="images[]" accept="image/*,video/mp4,video/webm,video/quicktime" multiple required
                                   class="w-full file:mr-4 file:py-3 file:px-6 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-accent/10 file:text-accent hover:file:bg-accent/20 border border-border rounded-xl bg-background text-sm text-muted-foreground cursor-pointer transition-smooth shadow-sm">
                            <p class="text-[10px] text-muted-foreground mt-1.5">Maintenez `Ctrl` (ou `Cmd`) lors du clic pour choisir plusieurs fichiers.</p>
                        </div>
                        <div class="space-y-2">
                            <label class="block text-[11px] font-mono font-bold uppercase tracking-wider text-muted-foreground">Titre ou badge (Optionnel)</label>
                            <input type="text" name="title" placeholder="ex: Nouveautés"
                                   class="w-full border-border bg-background rounded-xl focus:ring-2 focus:ring-accent focus:border-accent transition-smooth shadow-sm py-3 px-4 text-sm text-foreground">
                            <p class="text-[10px] text-muted-foreground mt-1.5">Sert de description ou badge au survol.</p>
                        </div>
                    </div>

                    <div class="pt-4 border-t border-border/50">
                        <button type="submit" class="inline-flex items-center justify-center gap-2 px-8 h-12 rounded-xl bg-gradient-to-r from-accent to-accent-secondary text-white font-medium shadow-sm hover:shadow-accent-lg hover:-translate-y-0.5 transition-smooth">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"></path></svg>
                            Importer & Enregistrer
                        </button>
                    </div>
                </form>
            </div>

            <!-- Active Banners List -->
            <div class="bg-card border border-border/60 rounded-2xl p-8 shadow-sm">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-8 pb-4 border-b border-border/50">
                    <div class="inline-flex items-center gap-3">
                        <span class="h-1.5 w-1.5 rounded-full bg-accent"></span>
                        <h3 class="text-xs font-mono font-semibold text-accent uppercase tracking-[0.15em]">Bannières en Ligne ({{ $banners->count() }})</h3>
                    </div>
                    
                    @if($banners->count() >= 2)
                        <span class="inline-flex items-center px-3 py-1.5 rounded-full text-[10px] font-mono font-bold uppercase tracking-wider bg-emerald-500/10 text-emerald-600 border border-emerald-500/20">
                            ✨ Carrousel Actif
                        </span>
                    @elseif($banners->count() == 1)
                        <span class="inline-flex items-center px-3 py-1.5 rounded-full text-[10px] font-mono font-bold uppercase tracking-wider bg-accent/10 text-accent border border-accent/20">
                            🖼️ Image Fixe
                        </span>
                    @else
                        <span class="inline-flex items-center px-3 py-1.5 rounded-full text-[10px] font-mono font-bold uppercase tracking-wider bg-muted text-muted-foreground border border-border">
                            Par défaut (accuel.webp)
                        </span>
                    @endif
                </div>

                @if($banners->isEmpty())
                    <div class="text-center py-16 bg-muted/30 rounded-xl border border-dashed border-border/60">
                        <div class="inline-flex items-center justify-center w-16 h-16 rounded-full bg-muted mb-4 shadow-sm border border-border/50 text-muted-foreground">
                            <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                            </svg>
                        </div>
                        <p class="text-sm font-semibold text-foreground mb-1">Aucune bannière personnalisée</p>
                        <p class="text-xs text-muted-foreground">L'image d'origine (accuel.webp) est affichée sur la boutique.</p>
                    </div>
                @else
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                        @foreach($banners as $banner)
                            <div class="group border border-border/60 rounded-xl overflow-hidden shadow-sm hover:shadow-md transition-smooth bg-background flex flex-col">
                                <div class="relative h-48 w-full bg-muted overflow-hidden">
                                    @if(str_starts_with($banner->image_data, 'data:video'))
                                        <video src="{{ route('banner.media', $banner->id) }}" class="w-full h-full object-cover" autoplay loop muted playsinline></video>
                                    @else
                                        <img src="{{ route('banner.media', $banner->id) }}" alt="{{ $banner->title ?? 'Bannière' }}" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-700 ease-out">
                                    @endif
                                    <div class="absolute top-3 right-3 bg-background/90 backdrop-blur-md border border-border/50 text-foreground font-mono text-[10px] uppercase font-bold tracking-wider px-3 py-1.5 rounded-full shadow-sm">
                                        Ordre: #{{ $banner->sort_order }}
                                    </div>
                                    @if(!$banner->is_active)
                                        <div class="absolute inset-0 bg-background/80 backdrop-blur-sm flex items-center justify-center">
                                            <span class="px-4 py-1.5 rounded-full bg-red-500/10 text-red-600 border border-red-500/20 text-xs font-bold uppercase tracking-widest shadow-sm">
                                                Désactivée
                                            </span>
                                        </div>
                                    @endif
                                </div>

                                <div class="p-5 flex-grow flex flex-col justify-between bg-card border-t border-border/50">
                                    <form action="{{ route('admin.banners.update', $banner) }}" method="POST" class="space-y-4 mb-4">
                                        @csrf
                                        @method('PUT')
                                        <div class="space-y-1.5">
                                            <label class="block text-[10px] font-mono font-bold uppercase tracking-wider text-muted-foreground">Titre</label>
                                            <input type="text" name="title" value="{{ $banner->title }}" placeholder="Sans titre"
                                                   class="w-full text-sm border-border bg-background rounded-lg py-2 focus:ring-2 focus:ring-accent focus:border-accent transition-smooth shadow-sm text-foreground">
                                        </div>
                                        <div class="flex items-start justify-between gap-3">
                                            <div class="w-1/2 space-y-1.5">
                                                <label class="block text-[10px] font-mono font-bold uppercase tracking-wider text-muted-foreground">Ordre</label>
                                                <input type="number" name="sort_order" value="{{ $banner->sort_order }}" min="1"
                                                       class="w-full text-sm border-border bg-background rounded-lg py-2 focus:ring-2 focus:ring-accent focus:border-accent transition-smooth shadow-sm text-foreground">
                                            </div>
                                            <div class="w-1/2 flex items-center pt-6">
                                                <label class="inline-flex items-center cursor-pointer">
                                                    <input type="checkbox" name="is_active" value="1" {{ $banner->is_active ? 'checked' : '' }} class="rounded border-border text-accent focus:ring-accent w-4 h-4 transition-smooth">
                                                    <span class="ml-2 text-xs font-semibold text-foreground">En ligne</span>
                                                </label>
                                            </div>
                                        </div>
                                        <button type="submit" class="w-full inline-flex items-center justify-center gap-2 bg-muted text-foreground text-xs py-2.5 rounded-lg font-semibold hover:bg-muted/80 transition-smooth border border-border shadow-sm">
                                            Mettre à jour
                                        </button>
                                    </form>

                                    <form action="{{ route('admin.banners.destroy', $banner) }}" method="POST" onsubmit="return confirm('Voulez-vous vraiment supprimer cet élément du carrousel ?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="w-full inline-flex items-center justify-center gap-2 text-red-600 bg-red-50 hover:bg-red-100 border border-red-200 text-xs py-2 rounded-lg font-semibold transition-smooth shadow-sm">
                                            Supprimer
                                        </button>
                                    </form>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

        </div>
    </div>
</x-app-layout>
