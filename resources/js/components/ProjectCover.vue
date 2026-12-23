<script setup lang="ts">
import { ChartColumn, Database, FolderKanban, Globe, Palette, Smartphone } from '@lucide/vue';
import { computed } from 'vue';

const props = defineProps<{ category?: string }>();

// First match wins, so more specific words come first. \b stops "ui" matching "build"
const kinds = [
    { match: /data ?base|sql|etl|pipeline/, icon: Database, motif: 'bars' },
    { match: /data|analy|intelligence|\bbi\b|dashboard|report/, icon: ChartColumn, motif: 'bars' },
    { match: /mobile|android|\bios\b|app dev/, icon: Smartphone, motif: 'code' },
    { match: /design|\bui\b|\bux\b|graphic/, icon: Palette, motif: 'dots' },
    { match: /web|site|laravel|vue/, icon: Globe, motif: 'code' },
];
const kind = computed(() => {
    const c = (props.category ?? '').toLowerCase();
    return kinds.find((k) => k.match.test(c)) ?? { icon: FolderKanban, motif: 'dots' };
});

// The soft light follows the pointer
function track(event: PointerEvent) {
    const el = event.currentTarget as HTMLElement;
    const box = el.getBoundingClientRect();
    el.style.setProperty('--mx', `${event.clientX - box.left}px`);
    el.style.setProperty('--my', `${event.clientY - box.top}px`);
}
</script>

<template>
    <span class="cover relative isolate flex size-full flex-col items-center justify-center gap-2 overflow-hidden text-primary" @pointermove="track">
        <span class="grid-lines absolute inset-0 -z-10" aria-hidden="true" />
        <span class="light absolute inset-0 -z-10" aria-hidden="true" />

        <span class="motif absolute inset-x-3 bottom-0 -z-10 flex h-2/5 items-end justify-center gap-1.5" :class="kind.motif" aria-hidden="true">
            <i v-for="n in 7" :key="n" :style="{ '--i': n }" />
        </span>

        <span class="tile flex items-center justify-center rounded-xl border bg-card p-2.5 shadow-sm">
            <component :is="kind.icon" class="size-6" :stroke-width="1.5" aria-hidden="true" />
        </span>
        <span class="max-w-[85%] truncate rounded-full bg-card/80 px-2.5 py-0.5 text-xs font-semibold text-foreground">{{ category || 'Uncategorized' }}</span>
    </span>
</template>

<style scoped>
.cover { background: linear-gradient(145deg, var(--card), color-mix(in srgb, var(--primary) 16%, var(--card))); }
.grid-lines {
    background-image: linear-gradient(color-mix(in srgb, var(--primary) 10%, transparent) 1px, transparent 1px),
        linear-gradient(90deg, color-mix(in srgb, var(--primary) 10%, transparent) 1px, transparent 1px);
    background-size: 20px 20px;
}
.light {
    background: radial-gradient(140px circle at var(--mx, 50%) var(--my, 40%), color-mix(in srgb, var(--primary) 28%, transparent), transparent 70%);
    opacity: 0;
    transition: opacity .3s;
}
.tile, .motif i { transition: transform .45s cubic-bezier(.34, 1.56, .64, 1), opacity .3s; }

.motif i { opacity: .25; background: currentColor; transition-delay: calc(var(--i) * 30ms); }
/* Chart bars that grow */
.bars i { width: 9%; height: calc(25% + var(--i) * 9%); border-radius: 3px 3px 0 0; transform: scaleY(.6); transform-origin: bottom; }
/* Code lines that slide into place */
.code { flex-direction: column; align-items: flex-start; justify-content: center; }
.code i { height: 3px; width: calc(12% + var(--i) * 5%); border-radius: 2px; transform: translateX(-8px); }
.code i:nth-child(n+5) { display: none; }
/* Dots that bounce */
.dots i { width: 7px; height: 7px; margin-bottom: 10px; border-radius: 50%; }

/* .group is the surrounding project card */
.group:hover .light, .group:focus-within .light { opacity: 1; }
.group:hover .tile, .group:focus-within .tile { transform: translateY(-4px) scale(1.08); }
.group:hover .motif i, .group:focus-within .motif i { opacity: .55; }
.group:hover .bars i, .group:focus-within .bars i { transform: scaleY(1); }
.group:hover .code i, .group:focus-within .code i { transform: translateX(0); }
.group:hover .dots i, .group:focus-within .dots i { transform: translateY(-6px); }

@media (prefers-reduced-motion: reduce) {
    .tile, .light, .motif i { transition: none; }
}
</style>