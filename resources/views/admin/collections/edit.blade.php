<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center gap-4">
            <a href="{{ route('admin.collections.index') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-muted-foreground hover:text-accent transition-smooth" title="Retour">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
                Retour
            </a>
            <h2 class="font-serif text-3xl md:text-4xl tracking-tight text-foreground">
                Modifier la <span class="gradient-text">Collection</span>
            </h2>
        </div>
    </x-slot>

    <div class="py-10 bg-transparent">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">

            @if($errors->any())
                <div class="mb-6 p-4 rounded-xl border border-red-500/30 bg-red-500/10 text-red-600 font-medium text-sm shadow-sm space-y-2">
                    <div class="flex items-center gap-2 font-bold">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                        Veuillez corriger les erreurs suivantes :
                    </div>
                    <ul class="list-disc pl-8 space-y-1 text-xs">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="bg-card shadow-md sm:rounded-2xl border border-border/60 p-8">
                <form action="{{ route('admin.collections.update', $collection) }}" method="POST" enctype="multipart/form-data" class="space-y-6">
                    @csrf
                    @method('PUT')
                    
                    <div class="inline-flex items-center gap-3 mb-2">
                        <span class="h-1.5 w-1.5 rounded-full bg-accent"></span>
                        <h4 class="text-xs font-mono font-semibold text-accent uppercase tracking-[0.15em]">Détails de la Collection</h4>
                    </div>

                    <div class="space-y-4">
                        <div class="space-y-2">
                            <label class="block text-sm font-semibold text-foreground">Nom de la collection</label>
                            <input type="text" name="name" value="{{ $collection->name }}" class="w-full border-border rounded-xl focus:ring-2 focus:ring-accent focus:border-accent transition-smooth shadow-sm" required>
                        </div>
                        
                        <div class="space-y-2">
                            <label class="block text-sm font-semibold text-foreground">Description</label>
                            <textarea name="description" class="w-full border-border rounded-xl focus:ring-2 focus:ring-accent focus:border-accent transition-smooth shadow-sm" rows="4">{{ $collection->description }}</textarea>
                        </div>
                        
                        <div class="space-y-2">
                            <label class="block text-sm font-semibold text-foreground">Image</label>
                            @if($collection->image_data)
                                <div class="mb-3 h-24 w-24 rounded-xl border border-border/50 overflow-hidden shadow-sm">
                                    <img src="{{ $collection->image_data }}" class="h-full w-full object-cover">
                                </div>
                            @endif
                            <input type="file" name="image" class="w-full file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-xs file:font-semibold file:bg-accent/10 file:text-accent hover:file:bg-accent/20 transition-smooth" accept="image/*">
                        </div>
                    </div>

                    <div class="pt-6 border-t border-border/50 flex justify-end">
                        <button type="submit" class="inline-flex items-center justify-center px-8 h-12 rounded-xl bg-gradient-to-r from-accent to-accent-secondary text-white font-medium shadow-sm hover:shadow-accent-lg hover:-translate-y-0.5 transition-smooth">
                            Mettre à jour
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
