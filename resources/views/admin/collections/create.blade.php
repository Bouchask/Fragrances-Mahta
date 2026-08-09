<x-app-layout>
    <x-slot name="header">
        <h2 class="font-serif text-3xl md:text-4xl tracking-tight text-foreground">
            Ajouter une <span class="gradient-text">Collection</span>
        </h2>
    </x-slot>

    <div class="py-12 bg-transparent">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-card shadow-md sm:rounded-2xl border border-border/60 p-8">
                <form action="{{ route('admin.collections.store') }}" method="POST" enctype="multipart/form-data" class="space-y-6">
                    @csrf
                    
                    <div class="inline-flex items-center gap-3 mb-2">
                        <span class="h-1.5 w-1.5 rounded-full bg-accent"></span>
                        <h4 class="text-xs font-mono font-semibold text-accent uppercase tracking-[0.15em]">Détails de la Collection</h4>
                    </div>

                    <div class="space-y-4">
                        <div class="space-y-2">
                            <label class="block text-sm font-semibold text-foreground">Nom de la collection</label>
                            <input type="text" name="name" class="w-full border-border rounded-xl focus:ring-2 focus:ring-accent focus:border-accent transition-smooth shadow-sm" required>
                        </div>
                        
                        <div class="space-y-2">
                            <label class="block text-sm font-semibold text-foreground">Description</label>
                            <textarea name="description" class="w-full border-border rounded-xl focus:ring-2 focus:ring-accent focus:border-accent transition-smooth shadow-sm" rows="4"></textarea>
                        </div>
                        
                        <div class="space-y-2">
                            <label class="block text-sm font-semibold text-foreground">Image</label>
                            <input type="file" name="image" class="w-full file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-xs file:font-semibold file:bg-accent/10 file:text-accent hover:file:bg-accent/20 transition-smooth" accept="image/*">
                        </div>
                    </div>

                    <div class="pt-6 border-t border-border/50 flex justify-end">
                        <button type="submit" class="inline-flex items-center justify-center px-8 h-12 rounded-xl bg-gradient-to-r from-accent to-accent-secondary text-white font-medium shadow-sm hover:shadow-accent-lg hover:-translate-y-0.5 transition-smooth">
                            Créer la collection
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
