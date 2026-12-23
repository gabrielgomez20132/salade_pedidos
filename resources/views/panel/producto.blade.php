@extends('layout')
@section('content')
@php
    $isNew = ! $product->exists;
    $ingText = old('ingredients', implode("\n", $product->ingredients ?? []));
    $choText = old('choices', collect($product->choices ?? [])->map(fn ($g) => $g['label'].': '.implode(', ', $g['options']))->implode("\n"));
@endphp
<header class="top">
    <h1><a class="brand" href="{{ route('panel') }}" title="Volver al panel"><img src="{{ asset('img/logo.png') }}" alt="Salade Gourmet"></a><span>{{ $isNew ? 'Nuevo producto' : 'Editar producto' }}</span></h1>
    <a class="btn ghost sm" href="{{ route('products') }}" style="text-decoration:none">← Carta y precios</a>
</header>

<div style="max-width:720px;margin:14px auto;padding:0 14px">
    @if ($errors->any())
        <div class="flash" style="background:#fde2e0;color:#9b1c13;margin-bottom:10px">@foreach ($errors->all() as $e)<div>⚠ {{ $e }}</div>@endforeach</div>
    @endif

    <form method="post" action="{{ $isNew ? route('products.store') : route('products.update', $product) }}" class="card">
        @csrf
        @unless ($isNew) @method('PUT') @endunless

        <div class="row">
            <label>Categoría
                <select name="category" required>
                    @foreach (\App\Models\Product::CATEGORIES as $k => $label)
                        <option value="{{ $k }}" @selected(old('category', $product->category) === $k)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <label>Precio ($)
                <input type="number" name="price" min="0" step="1" value="{{ old('price', $product->price) }}" placeholder="0">
            </label>
        </div>

        <label>Nombre del producto
            <input type="text" name="name" maxlength="120" required value="{{ old('name', $product->name) }}" placeholder="Ej.: Ensalada Mediterránea">
        </label>

        <label style="display:block;margin-top:10px">Descripción <span class="meta">(opcional: para tartas, postres, etc.)</span>
            <input type="text" name="description" maxlength="500" value="{{ old('description', $product->description) }}">
        </label>

        <label style="display:block;margin-top:10px">Ingredientes <span class="meta">(uno por línea: el cliente puede quitarlos)</span>
            <textarea name="ingredients" rows="6" placeholder="Pollo&#10;Queso&#10;Tomate cherry">{{ $ingText }}</textarea>
        </label>

        <label style="display:block;margin-top:10px">Opciones a elegir <span class="meta">(una por línea, con este formato: <code>Base: Arroz, Fideo</code>; la primera es la que viene marcada)</span>
            <textarea name="choices" rows="3" placeholder="Base: Arroz, Fideo&#10;Hojas: Lechuga, Rúcula">{{ $choText }}</textarea>
        </label>

        <details style="margin-top:10px">
            <summary class="meta" style="cursor:pointer">Avanzado: palabras para reconocerlo en un mensaje pegado</summary>
            <input type="text" name="aliases" maxlength="300" value="{{ old('aliases', $isNew ? '' : $product->aliases) }}" placeholder="Si lo dejás vacío se usa el nombre. Varias palabras separadas por |">
        </details>

        <label style="display:flex;align-items:center;gap:8px;margin-top:12px">
            <input type="checkbox" name="active" value="1" style="width:auto" @checked(old('active', $isNew ? true : $product->active))> Activo (se ve en la carta)
        </label>

        <p style="margin-top:14px"><button class="btn">{{ $isNew ? 'Crear producto' : 'Guardar cambios' }}</button>
            <a class="btn ghost" href="{{ route('products') }}" style="text-decoration:none">Cancelar</a></p>
        <p class="meta">La foto se sube en <strong>Configuraciones → Fotos de la carta</strong>. Si cambiás el nombre, la foto subida lo acompaña.</p>
    </form>

    @unless ($isNew)
        <form method="post" action="{{ route('products.destroy', $product) }}" class="card" onsubmit="return confirm('¿Eliminar «{{ addslashes($product->name) }}»? Los pedidos anteriores lo conservan. Si solo querés sacarlo de la carta por un tiempo, mejor desmarcá «Activo».')">
            @csrf @method('DELETE')
            <p class="meta" style="margin:0 0 8px">¿Ya no lo vendés más? Podés eliminarlo. Si solo querés sacarlo por un tiempo, desmarcá <strong>Activo</strong> arriba.</p>
            <button class="btn ghost sm" style="color:#9b1c13">🗑 Eliminar producto</button>
        </form>
    @endunless
</div>
@endsection
