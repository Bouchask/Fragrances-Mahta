<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center gap-4">
            <a href="{{ route('admin.products.index') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-muted-foreground hover:text-accent transition-smooth" title="Retour">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
                Retour
            </a>
            <h2 class="font-serif text-3xl md:text-4xl tracking-tight text-foreground">
                Ajouter un <span class="gradient-text">Produit</span>
            </h2>
        </div>
    </x-slot>

    <div class="py-10 bg-transparent">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">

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
                <form action="{{ route('admin.products.store') }}" method="POST" enctype="multipart/form-data" class="space-y-6">
                    @csrf
                    
                    <div class="inline-flex items-center gap-3 mb-2">
                        <span class="h-1.5 w-1.5 rounded-full bg-accent"></span>
                        <h4 class="text-xs font-mono font-semibold text-accent uppercase tracking-[0.15em]">Informations Générales</h4>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div class="space-y-2">
                            <label class="block text-sm font-semibold text-foreground">Nom du produit</label>
                            <input type="text" name="name" value="{{ old('name') }}" class="w-full border-border rounded-xl focus:ring-2 focus:ring-accent focus:border-accent transition-smooth shadow-sm" required>
                            @error('name') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div class="space-y-2">
                            <label class="block text-sm font-semibold text-foreground">Collection</label>
                            <select name="collection_id" class="w-full border-border rounded-xl focus:ring-2 focus:ring-accent focus:border-accent transition-smooth shadow-sm" required>
                                <option value="">Sélectionner une collection</option>
                                @foreach($collections as $col)
                                    <option value="{{ $col->id }}" {{ old('collection_id') == $col->id ? 'selected' : '' }}>{{ $col->name }}</option>
                                @endforeach
                            </select>
                            @error('collection_id') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div class="space-y-2">
                            <label class="block text-sm font-semibold text-foreground">Prix (DH)</label>
                            <input type="number" step="0.01" name="price" value="{{ old('price') }}" class="w-full border-border rounded-xl focus:ring-2 focus:ring-accent focus:border-accent transition-smooth shadow-sm" required>
                            @error('price') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div class="space-y-2">
                            <label class="block text-sm font-semibold text-muted-foreground">Prix Original (DH - optionnel)</label>
                            <input type="number" step="0.01" name="original_price" value="{{ old('original_price') }}" class="w-full border-border/50 bg-muted/30 rounded-xl focus:ring-2 focus:ring-accent focus:border-accent transition-smooth">
                        </div>
                        <div class="space-y-2">
                            <label class="block text-sm font-semibold text-foreground">Quantité en stock</label>
                            <input type="number" name="quantity" value="{{ old('quantity', 0) }}" class="w-full border-border rounded-xl focus:ring-2 focus:ring-accent focus:border-accent transition-smooth shadow-sm" required>
                            @error('quantity') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div class="space-y-2">
                            <label class="block text-sm font-semibold text-foreground">Image Principale</label>
                            <input type="file" name="image" class="w-full file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-xs file:font-semibold file:bg-accent/10 file:text-accent hover:file:bg-accent/20 transition-smooth" accept="image/*">
                            @error('image') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                        </div>
                    </div>
                    
                    <div class="space-y-2 pt-4 border-t border-border/50">
                        <label class="block text-sm font-semibold text-foreground">Description</label>
                        <textarea name="description" class="w-full border-border rounded-xl focus:ring-2 focus:ring-accent focus:border-accent transition-smooth shadow-sm" rows="4">{{ old('description') }}</textarea>
                    </div>
                    
                    <div class="space-y-4 pt-4 border-t border-border/50">
                        <label class="block text-sm font-semibold text-foreground">Couleurs Disponibles</label>
                        <div class="flex flex-wrap gap-3" id="color-checkboxes">
                            @php
                                $presetColors = [
                                    'Noir' => '#000000', 'Blanc' => '#FFFFFF', 'Rouge' => '#EF4444', 
                                    'Bleu' => '#3B82F6', 'Rose' => '#EC4899', 'Gris' => '#6B7280', 
                                    'Or' => '#EAB308', 'Argent' => '#94A3B8'
                                ];
                            @endphp
                            @foreach($presetColors as $name => $hex)
                                <label class="inline-flex items-center cursor-pointer border border-border rounded-full px-4 py-2 hover:bg-muted/50 transition-smooth shadow-sm">
                                    <input type="checkbox" name="colors[]" value="{{ $name }}|{{ $hex }}" class="peer hidden" {{ is_array(old('colors')) && in_array($name.'|'.$hex, old('colors')) ? 'checked' : '' }}>
                                    <span class="w-4 h-4 rounded-full border border-border/50 mr-2 shadow-inner peer-checked:ring-2 peer-checked:ring-offset-2 peer-checked:ring-accent" style="background-color: {{ $hex }}"></span>
                                    <span class="text-sm text-muted-foreground select-none peer-checked:font-semibold peer-checked:text-foreground transition-smooth">{{ $name }}</span>
                                </label>
                            @endforeach
                        </div>
                        
                        <div class="mt-4 p-5 border border-border/50 rounded-2xl bg-muted/20 flex flex-wrap sm:flex-nowrap items-end gap-4 shadow-sm">
                            <div>
                                <label class="block text-[10px] font-mono font-bold uppercase tracking-wider text-muted-foreground mb-1.5">Sélecteur</label>
                                <input type="color" id="custom-color-hex" class="w-12 h-12 p-0 border-0 rounded-lg cursor-pointer shadow-sm" value="#4ade80">
                            </div>
                            <div class="flex-grow w-full sm:w-auto">
                                <label class="block text-[10px] font-mono font-bold uppercase tracking-wider text-muted-foreground mb-1.5">Nom de la couleur</label>
                                <input type="text" id="custom-color-name" class="w-full border-border rounded-xl text-sm px-4 h-12 focus:ring-2 focus:ring-accent focus:border-accent transition-smooth shadow-sm" placeholder="ex: Vert Menthe">
                            </div>
                            <button type="button" onclick="addCustomColor()" class="px-6 h-12 bg-white border border-border text-foreground text-xs font-semibold rounded-xl hover:bg-muted transition-smooth shadow-sm shrink-0">Ajouter</button>
                        </div>
                        
                        <script>
                            function addCustomColor() {
                                const hex = document.getElementById('custom-color-hex').value;
                                const name = document.getElementById('custom-color-name').value.trim();
                                const container = document.getElementById('color-checkboxes');
                                
                                if (!name) {
                                    alert('Veuillez saisir un nom pour la couleur.');
                                    return;
                                }
                                
                                const value = name + '|' + hex;
                                
                                // Check if already exists
                                if(document.querySelector(`input[value="${value}"]`)) return;

                                const label = document.createElement('label');
                                label.className = 'inline-flex items-center cursor-pointer border border-border rounded-full px-4 py-2 hover:bg-muted/50 transition-smooth shadow-sm';
                                label.innerHTML = `
                                    <input type="checkbox" name="colors[]" value="${value}" class="peer hidden" checked>
                                    <span class="w-4 h-4 rounded-full border border-border/50 mr-2 shadow-inner peer-checked:ring-2 peer-checked:ring-offset-2 peer-checked:ring-accent" style="background-color: ${hex}"></span>
                                    <span class="text-sm text-muted-foreground select-none peer-checked:font-semibold peer-checked:text-foreground transition-smooth">${name}</span>
                                `;
                                container.appendChild(label);
                                document.getElementById('custom-color-name').value = '';
                            }
                        </script>
                        <p class="text-xs text-muted-foreground font-medium">Cochez les couleurs pour les activer sur ce produit.</p>
                    </div>

                    <div class="pt-4 border-t border-border/50">
                        <label class="inline-flex items-center cursor-pointer">
                            <input type="checkbox" name="is_active" value="1" class="rounded border-border text-accent focus:ring-accent w-5 h-5 transition-smooth" {{ old('is_active', '1') ? 'checked' : '' }}>
                            <span class="ml-3 text-sm font-semibold text-foreground">Produit Actif (Visible sur le site)</span>
                        </label>
                    </div>

                    <div class="pt-6 flex justify-end">
                        <button type="submit" class="inline-flex items-center justify-center px-8 h-12 rounded-xl bg-gradient-to-r from-accent to-accent-secondary text-white font-medium shadow-sm hover:shadow-accent-lg hover:-translate-y-0.5 transition-smooth">
                            Enregistrer le produit
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
