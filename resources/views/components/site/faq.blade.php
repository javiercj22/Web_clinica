@props(['faqs'])
<div x-data="{ open: 0 }" class="divide-y divide-line rounded-3xl border border-line bg-surface">
    @foreach($faqs as $i => $faq)
        <div>
            <h3>
                <button type="button" @click="open = open === {{ $i }} ? null : {{ $i }}" :aria-expanded="open === {{ $i }}" aria-controls="faq-{{ $faq->id }}"
                        class="flex w-full items-center justify-between gap-6 px-6 py-5 text-left font-display text-[15px] font-medium text-ink transition hover:text-accent sm:px-8">
                    {{ $faq->question }}
                    <span class="grid size-8 shrink-0 place-items-center rounded-full border border-line transition duration-300" :class="open === {{ $i }} && 'rotate-45 bg-brand-600 border-brand-600 text-white'"><x-icon name="plus" :size="16" /></span>
                </button>
            </h3>
            <div id="faq-{{ $faq->id }}" x-show="open === {{ $i }}" x-collapse x-cloak>
                <p class="px-6 pb-6 text-sm leading-relaxed text-muted sm:px-8">{{ $faq->answer }}</p>
            </div>
        </div>
    @endforeach
</div>
