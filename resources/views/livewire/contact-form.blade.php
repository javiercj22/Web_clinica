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
                <div><label for="c-name" class="field-label">Nombre</label><input id="c-name" wire:model.blur="name" @error('name') aria-invalid="true" aria-describedby="err-name" @enderror class="field">@error('name')<p id="err-name" class="field-error" role="alert">{{ $message }}</p>@enderror</div>
                <div><label for="c-email" class="field-label">Correo</label><input id="c-email" type="email" wire:model.blur="email" @error('email') aria-invalid="true" aria-describedby="err-email" @enderror class="field">@error('email')<p id="err-email" class="field-error" role="alert">{{ $message }}</p>@enderror</div>
            </div>
            <div><label for="c-subject" class="field-label">Asunto</label><input id="c-subject" wire:model.blur="subject" @error('subject') aria-invalid="true" aria-describedby="err-subject" @enderror class="field">@error('subject')<p id="err-subject" class="field-error" role="alert">{{ $message }}</p>@enderror</div>
            <div><label for="c-message" class="field-label">Mensaje</label><textarea id="c-message" wire:model.blur="message" @error('message') aria-invalid="true" aria-describedby="err-message" @enderror rows="4" class="field resize-none" placeholder="No incluyas información médica sensible."></textarea>@error('message')<p id="err-message" class="field-error" role="alert">{{ $message }}</p>@enderror</div>
            <p class="text-xs text-muted">Al enviar aceptas el tratamiento de tus datos para responder tu consulta, según nuestro <a href="{{ route('privacy') }}" class="font-medium text-accent underline">aviso de privacidad</a>.</p>
            <button type="submit" class="btn-primary w-full sm:w-auto" wire:loading.attr="disabled"><span wire:loading.remove wire:target="send" class="inline-flex items-center gap-2"><x-icon name="send" :size="16" /> Enviar mensaje</span><span wire:loading wire:target="send">Enviando…</span></button>
        </form>
    @endif
</div>
