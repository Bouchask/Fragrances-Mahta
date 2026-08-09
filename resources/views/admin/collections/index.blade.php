<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
            <h2 class="font-serif text-3xl md:text-4xl tracking-tight text-foreground">
                Gestion des <span class="gradient-text">Collections</span>
            </h2>
            <a href="{{ route('admin.collections.create') }}" class="inline-flex items-center justify-center gap-2 px-6 h-12 rounded-xl bg-gradient-to-r from-accent to-accent-secondary text-white font-medium shadow-sm hover:shadow-accent-lg hover:-translate-y-0.5 transition-smooth">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"></path></svg>
                <span>Ajouter une Collection</span>
            </a>
        </div>
    </x-slot>

    <div class="py-10 bg-transparent">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">

            @if(session('success'))
                <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 5000)" x-transition:leave="transition ease-in duration-300" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0" class="mb-6 p-4 rounded-xl border border-emerald-500/30 bg-emerald-500/10 text-emerald-600 font-medium text-sm flex items-center gap-2 shadow-sm">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                    {{ session('success') }}
                </div>
            @endif

            <div class="bg-card shadow-sm rounded-2xl border border-border/60 overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-muted/50 border-b border-border">
                                <th class="py-4 px-6 font-mono text-xs uppercase tracking-widest text-muted-foreground font-semibold">Image</th>
                                <th class="py-4 px-6 font-mono text-xs uppercase tracking-widest text-muted-foreground font-semibold">Nom</th>
                                <th class="py-4 px-6 font-mono text-xs uppercase tracking-widest text-muted-foreground font-semibold">Description</th>
                                <th class="py-4 px-6 font-mono text-xs uppercase tracking-widest text-muted-foreground font-semibold text-center">Produits</th>
                                <th class="py-4 px-6 font-mono text-xs uppercase tracking-widest text-muted-foreground font-semibold text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border/60">
                            @forelse($collections as $collection)
                                <tr class="hover:bg-muted/30 transition-smooth group">
                                    <td class="py-3 px-6">
                                        @if($collection->image_data)
                                            <div class="h-12 w-12 rounded-lg bg-muted overflow-hidden border border-border/50 group-hover:border-accent/30 transition-smooth shadow-sm">
                                                <img src="{{ $collection->image_data }}" class="h-full w-full object-cover">
                                            </div>
                                        @else
                                            <div class="h-12 w-12 rounded-lg bg-muted flex items-center justify-center border border-border/50">
                                                <span class="text-muted-foreground text-xs">N/A</span>
                                            </div>
                                        @endif
                                    </td>
                                    <td class="py-3 px-6 font-medium text-foreground">{{ $collection->name }}</td>
                                    <td class="py-3 px-6 text-sm text-muted-foreground max-w-[200px] truncate">{{ $collection->description ?: '—' }}</td>
                                    <td class="py-3 px-6 text-center">
                                        <span class="inline-flex items-center justify-center min-w-[28px] px-2 py-0.5 rounded-full text-xs font-mono font-bold bg-accent/10 text-accent border border-accent/20">
                                            {{ $collection->products_count ?? $collection->products()->count() }}
                                        </span>
                                    </td>
                                    <td class="py-3 px-6 text-right">
                                        <div class="flex items-center justify-end gap-2">
                                            <a href="{{ route('admin.collections.edit', $collection) }}" class="p-2 bg-background hover:bg-accent/10 text-muted-foreground hover:text-accent border border-border rounded-lg shadow-sm transition-smooth" title="Modifier">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                                            </a>
                                            <form action="{{ route('admin.collections.destroy', $collection) }}" method="POST" class="inline" onsubmit="return confirm('Supprimer cette collection ?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="p-2 bg-background hover:bg-red-50 text-muted-foreground hover:text-red-500 border border-border rounded-lg shadow-sm transition-smooth" title="Supprimer">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="py-16 text-center">
                                        <div class="flex flex-col items-center gap-4">
                                            <div class="h-14 w-14 rounded-full bg-muted flex items-center justify-center border border-border/50">
                                                <svg class="w-7 h-7 text-muted-foreground" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12.75V12A2.25 2.25 0 014.5 9.75h15A2.25 2.25 0 0121.75 12v.75m-8.69-6.44l-2.12-2.12a1.5 1.5 0 00-1.061-.44H4.5A2.25 2.25 0 002.25 6v12a2.25 2.25 0 002.25 2.25h15A2.25 2.25 0 0021.75 18V9a2.25 2.25 0 00-2.25-2.25h-5.379a1.5 1.5 0 01-1.06-.44z"></path></svg>
                                            </div>
                                            <div>
                                                <p class="font-semibold text-foreground text-sm">Aucune collection trouvée</p>
                                                <p class="text-xs text-muted-foreground mt-1">Créez votre première collection pour organiser vos produits.</p>
                                            </div>
                                            <a href="{{ route('admin.collections.create') }}" class="inline-flex items-center gap-2 px-5 py-2 rounded-xl bg-gradient-to-r from-accent to-accent-secondary text-white text-xs font-medium shadow-sm hover:shadow-accent-lg transition-smooth">
                                                + Ajouter une Collection
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
