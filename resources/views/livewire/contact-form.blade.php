<div class="card p-6 sm:p-8">
    @if($sent)
        <div class="py-8 text-center">
            <span class="mx-auto grid size-14 place-items-center rounded-full bg-emerald-100 text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-300"><x-icon name="check" :size="26" /></span>
            <h2 class="mt-4 text-xl font-semibold" role="status">Mensaje recibido</h2>
            <p class="mt-2 text-sm text-muted">Gracias por escribirnos. Nuestro equipo te responderá al correo indicado.</p>
            <button type="button" wire:click="$set('sent', false)" class="btn-ghost mt-6">Escribir otro mensaje</button>
        </div>
    @else
        <div class="flex items-center justify-between gap-3"><h2 class="text-xl font-semibold">Envíanos un mensaje</h2></div>
        <form wire:submit="send" class="mt-6 space-y-4" novalidate>
            <div class="absolute -left-[9999px]" aria-hidden="true"><label for="c-website">No completar</label><input id="c-website" wire:model="website" tabindex="-1" autocomplete="off"></div>
            <div class="grid gap-4 sm:grid-cols-2">
                <div><label for="c-name" class="field-label">Nombre</label><input id="c-name" wire:model.blur="name" class="field">@error('name')<p class="field-error">{{ $message }}</p>@enderror</div>
                <div><label for="c-email" class="field-label">Correo</label><input id="c-email" type="email" wire:model.blur="email" class="field">@error('email')<p class="field-error">{{ $message }}</p>@enderror</div>
            </div>
            <div><label for="c-subject" class="field-label">Asunto</label><input id="c-subject" wire:model.blur="subject" class="field">@error('subject')<p class="field-error">{{ $message }}</p>@enderror</div>
            <div><label for="c-message" class="field-label">Mensaje</label><textarea id="c-message" wire:model.blur="message" rows="4" class="field resize-none" placeholder="No incluyas información médica sensible."></textarea>@error('message')<p class="field-error">{{ $message }}</p>@enderror</div>
            <button type="submit" class="btn-primary w-full sm:w-auto" wire:loading.attr="disabled"><span wire:loading.remove wire:target="send" class="inline-flex items-center gap-2"><x-icon name="send" :size="16" /> Enviar mensaje</span><span wire:loading wire:target="send">Enviando…</span></button>
        </form>
    @endif
</div>
