<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
            <h2 class="font-serif text-3xl md:text-4xl tracking-tight text-foreground">
                Gestion des <span class="gradient-text">Collections</span>
            </h2>
            <a href="{{ route('admin.collections.create') }}" class="inline-flex items-center justify-center gap-2 px-6 h-12 rounded-xl bg-gradient-to-r from-accent to-accent-secondary text-white font-medium shadow-sm hover:shadow-accent-lg hover:-translate-y-0.5 transition-smooth">
                <span>+ Ajouter une Collection</span>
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
                                <th class="py-4 px-6 font-mono text-xs uppercase tracking-widest text-muted-foreground font-semibold text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border/60">
                            @foreach($collections as $collection)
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
                                    <td class="py-3 px-6 text-right">
                                        <div class="flex items-center justify-end gap-3">
                                            <a href="{{ route('admin.collections.edit', $collection) }}" class="text-sm font-medium text-accent hover:text-accent-secondary transition-smooth">Modifier</a>
                                            <form action="{{ route('admin.collections.destroy', $collection) }}" method="POST" class="inline">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="text-sm font-medium text-red-500 hover:text-red-600 transition-smooth" onclick="return confirm('Supprimer cette collection ?')">Supprimer</button>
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
