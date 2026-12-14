@props(['photo', 'current' => null, 'label' => 'Imagen'])
<div>
    <span class="field-label">{{ $label }}</span>
    <label class="flex cursor-pointer items-center gap-4 rounded-2xl border border-dashed border-line p-4 transition focus-within:border-brand-500 hover:border-brand-500">
        @if($photo && method_exists($photo, 'temporaryUrl') && $photo->isPreviewable())<img src="{{ $photo->temporaryUrl() }}" class="size-16 rounded-xl object-cover" alt="">
        @elseif($current)<img src="{{ asset($current) }}" class="size-16 rounded-xl object-cover" alt="">
        @else<span class="grid size-16 place-items-center rounded-xl bg-surface-2 text-muted"><x-icon name="image-plus" :size="22" /></span>@endif
        <span class="text-sm"><span class="font-medium text-accent">{{ $current ? 'Reemplazar imagen' : 'Seleccionar imagen' }}</span><span class="block text-xs text-muted">JPG, PNG o WEBP · máx. 2 MB · usa sólo fotos autorizadas</span></span>
        <input type="file" wire:model="photo" accept="image/jpeg,image/png,image/webp" class="sr-only">
    </label>
    <div wire:loading wire:target="photo" class="mt-2 text-xs text-muted">Cargando imagen…</div>
    @error('photo')<p class="field-error">{{ $message }}</p>@enderror
</div>
