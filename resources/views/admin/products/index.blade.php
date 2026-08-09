<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
            <h2 class="font-serif text-3xl md:text-4xl tracking-tight text-foreground">
                <span class="gradient-text">Catalogue</span> de Produits
            </h2>
            <a href="{{ route('admin.products.create') }}" class="inline-flex items-center justify-center gap-2 px-6 h-12 rounded-xl bg-gradient-to-r from-accent to-accent-secondary text-white font-medium shadow-sm hover:shadow-accent-lg hover:-translate-y-0.5 transition-smooth">
                <span>+ Ajouter un Produit</span>
            </a>
        </div>
    </x-slot>

    <div class="py-12 bg-transparent">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-card shadow-sm rounded-2xl border border-border/60 overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-muted/50 border-b border-border">
                                <th class="py-4 px-6 font-mono text-xs uppercase tracking-widest text-muted-foreground font-semibold">Image</th>
                                <th class="py-4 px-6 font-mono text-xs uppercase tracking-widest text-muted-foreground font-semibold">Nom</th>
                                <th class="py-4 px-6 font-mono text-xs uppercase tracking-widest text-muted-foreground font-semibold">Collection</th>
                                <th class="py-4 px-6 font-mono text-xs uppercase tracking-widest text-muted-foreground font-semibold">Prix</th>
                                <th class="py-4 px-6 font-mono text-xs uppercase tracking-widest text-muted-foreground font-semibold">Stock</th>
                                <th class="py-4 px-6 font-mono text-xs uppercase tracking-widest text-muted-foreground font-semibold">Statut</th>
                                <th class="py-4 px-6 font-mono text-xs uppercase tracking-widest text-muted-foreground font-semibold text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border/60">
                            @foreach($products as $product)
                                <tr class="hover:bg-muted/30 transition-smooth group">
                                    <td class="py-3 px-6">
                                        @if($product->image_data)
                                            <div class="h-12 w-12 rounded-lg bg-muted overflow-hidden border border-border/50 group-hover:border-accent/30 transition-smooth shadow-sm">
                                                <img src="{{ $product->image_data }}" class="h-full w-full object-cover">
                                            </div>
                                        @else
                                            <div class="h-12 w-12 rounded-lg bg-muted flex items-center justify-center border border-border/50">
                                                <span class="text-muted-foreground text-xs">N/A</span>
                                            </div>
                                        @endif
                                    </td>
                                    <td class="py-3 px-6 font-medium text-foreground">{{ $product->name }}</td>
                                    <td class="py-3 px-6 text-muted-foreground">{{ optional($product->collection)->name ?: '---' }}</td>
                                    <td class="py-3 px-6 font-semibold">{{ $product->price }} dh</td>
                                    <td class="py-3 px-6">
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-muted text-muted-foreground">
                                            {{ $product->quantity }}
                                        </span>
                                    </td>
                                    <td class="py-3 px-6">
                                        @if($product->is_active)
                                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[10px] font-mono font-bold uppercase tracking-wider bg-emerald-50 text-emerald-600 border border-emerald-200">
                                                <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span> Actif
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[10px] font-mono font-bold uppercase tracking-wider bg-slate-50 text-slate-500 border border-slate-200">
                                                <span class="h-1.5 w-1.5 rounded-full bg-slate-400"></span> Inactif
                                            </span>
                                        @endif
                                    </td>
                                    <td class="py-3 px-6 text-right">
                                        <div class="flex items-center justify-end gap-3">
                                            <a href="{{ route('admin.products.edit', $product) }}" class="text-sm font-medium text-accent hover:text-accent-secondary transition-smooth">Modifier</a>
                                            <form action="{{ route('admin.products.destroy', $product) }}" method="POST" class="inline">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="text-sm font-medium text-red-500 hover:text-red-600 transition-smooth" onclick="return confirm('Supprimer ce produit définitivement ?')">Supprimer</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
