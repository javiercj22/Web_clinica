@props(['cols', 'text' => 'Prueba con otro término o filtro.'])
<tr><td colspan="{{ $cols }}" class="px-5 py-16 text-center"><x-icon name="search-x" :size="28" class="mx-auto text-muted" /><p class="mt-3 font-medium">Sin resultados</p><p class="text-sm text-muted">{{ $text }}</p></td></tr>
