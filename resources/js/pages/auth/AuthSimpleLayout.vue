<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { onBeforeUnmount, onMounted, ref } from 'vue';
import Constellation from '@/components/Constellation.vue';
import { useAppearance } from '@/composables/useAppearance';
import { home } from '@/routes';

defineProps<{
    title?: string;
    description?: string;
}>();

const tools = ['PostgreSQL', 'Apache Hop', 'Power BI', 'Python', 'Vue.js', 'Laravel', 'MySQL', 'Jira'];

// Same self-typing code window as the portfolio.
const code = `<h1>Data analyst</h1>
<p>BI and web developer</p>
<p>Project management</p>`;
const typed = ref(0);
let typing = 0;
onMounted(() => {
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return void (typed.value = code.length);
    typing = window.setInterval(() => {
        typed.value = Math.min(code.length, typed.value + 2);
        if (typed.value === code.length) clearInterval(typing);
    }, 50);
});
onBeforeUnmount(() => clearInterval(typing));

// A soft light follows the cursor across the cards.
function glow(event: PointerEvent) {
    const card = (event.target as HTMLElement).closest<HTMLElement>('.panel');
    if (!card) return;
    const box = card.getBoundingClientRect();
    card.style.setProperty('--mx', `${event.clientX - box.left}px`);
    card.style.setProperty('--my', `${event.clientY - box.top}px`);
}

const { updateAppearance } = useAppearance();
function toggleTheme() {
    const apply = () => updateAppearance(document.documentElement.classList.contains('dark') ? 'light' : 'dark');
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches || !document.startViewTransition) return apply();
    document.startViewTransition(apply);
}
</script>

<template>
    <div class="auth flex min-h-svh flex-col bg-background text-foreground" @pointermove="glow">
        <nav class="flex items-center justify-between gap-3 border-b bg-card px-4 py-3 sm:px-8">
            <Link :href="home()" class="font-bold tracking-tight hover:text-primary">Charls Benedict Hidalgo</Link>
            <div class="flex items-center gap-4 text-sm">
                <Link :href="home()" class="hidden hover:text-primary sm:inline">Back to portfolio</Link>
                <button type="button" class="relative h-7 w-14 shrink-0 rounded-full border bg-muted hover:border-primary" aria-label="Switch between light and dark mode" @click="toggleTheme">
                    <span class="absolute top-0.5 left-0.5 flex size-5.5 items-center justify-center rounded-full bg-primary text-xs text-primary-foreground transition-transform duration-300 dark:translate-x-7" aria-hidden="true">
                        <span class="dark:hidden">☀</span><span class="hidden dark:inline">☾</span>
                    </span>
                </button>
            </div>
        </nav>

        <div class="marquee overflow-hidden border-b bg-card py-2" aria-hidden="true">
            <div class="track flex w-max">
                <ul v-for="n in 2" :key="n" class="flex shrink-0 gap-12 pr-12 text-sm font-semibold text-muted-foreground">
                    <li v-for="tool in [...tools, ...tools]" :key="tool" class="whitespace-nowrap">{{ tool }}</li>
                </ul>
            </div>
        </div>

        <main class="hero relative flex flex-1 items-center overflow-hidden px-4 py-10">
            <Constellation />
            <div class="relative mx-auto grid w-full max-w-6xl items-center gap-10 lg:grid-cols-[1.1fr_1fr]">
                <section class="slide hidden lg:block">
                    <div class="flex items-center gap-4">
                        <img src="/images/charls.png" alt="Charls Benedict Hidalgo" class="size-20 rounded-full border-2 border-primary bg-white object-cover object-top p-0.5 shadow-lg" />
                        <p class="text-muted-foreground">BS in Information Systems</p>
                    </div>
                    <p class="mt-4 text-5xl font-bold tracking-tight">Data Analyst</p>
                    <p class="mt-2 max-w-md text-lg font-semibold text-primary">Business intelligence, web development and project management</p>
                    <figure class="panel mt-6 max-w-md overflow-hidden rounded-2xl border bg-card">
                        <figcaption class="flex items-center gap-1.5 bg-[#11151f] px-4 py-3 text-xs text-white/60">
                            <span v-for="n in 3" :key="n" class="size-2.5 rounded-full bg-white/20" />
                            <span class="ml-2">Portfolio.vue</span>
                        </figcaption>
                        <pre class="h-24 bg-[#11151f] px-4 text-sm leading-6 text-[#d7deeb]" :aria-label="code"><code aria-hidden="true">{{ code.slice(0, typed) }}<span class="caret" /></code></pre>
                        <ul class="grid grid-cols-3 divide-x text-center text-xs font-semibold">
                            <li v-for="item in ['Data and BI', 'Web development', 'Project management']" :key="item" class="px-2 py-3">{{ item }}</li>
                        </ul>
                    </figure>
                </section>

                <div :key="title" class="card panel mx-auto w-full max-w-md rounded-2xl border bg-card p-6 sm:p-8">
                    <Link :href="home()" class="mb-4 inline-block text-sm font-semibold text-primary sm:hidden">Back to portfolio</Link>
                    <h1 class="text-2xl font-bold tracking-tight">{{ title }}</h1>
                    <p class="mt-1 mb-6 text-sm text-muted-foreground">{{ description }}</p>
                    <slot />
                </div>
            </div>
        </main>

        <footer class="border-t bg-card px-4 py-4 text-center text-sm text-muted-foreground">
            © {{ new Date().getFullYear() }} Charls Benedict Hidalgo
        </footer>
    </div>
</template>

<style scoped>
.hero { background: radial-gradient(60rem 30rem at 85% 0%, color-mix(in srgb, var(--primary) 14%, transparent), transparent 70%); }
.hero :deep(canvas) { position: absolute; inset: 0; width: 100%; height: 100%; pointer-events: none; }
.track { animation: slide-left 55s linear infinite; }
.marquee:hover .track { animation-play-state: paused; }
.card { box-shadow: var(--shadow); animation: rise .5s .1s ease-out both; transition: border-color .3s; }
.card:focus-within { border-color: var(--primary); }
.slide { animation: rise .6s ease-out both; }
.panel { position: relative; }
.panel::after { content: ''; position: absolute; inset: 0; pointer-events: none; border-radius: inherit; opacity: 0; transition: opacity .3s; background: radial-gradient(16rem circle at var(--mx, 50%) var(--my, 50%), color-mix(in srgb, var(--primary) 14%, transparent), transparent 70%); }
.panel:hover::after { opacity: 1; }
figure.panel { box-shadow: var(--shadow); }
.caret { display: inline-block; width: 2px; height: 1em; margin-left: 2px; vertical-align: text-bottom; background: #d4af4a; animation: blink 1s steps(1) infinite; }
@keyframes blink { 50% { opacity: 0; } }
.auth :deep([data-slot='input']) { height: 2.75rem; }
.auth :deep(form .grid > *) { animation: rise .45s ease-out both; }
.auth :deep(form .grid > :nth-child(2)) { animation-delay: .08s; }
.auth :deep(form .grid > :nth-child(3)) { animation-delay: .16s; }
.auth :deep(form .grid > :nth-child(4)) { animation-delay: .24s; }
.auth :deep(button[type='submit']) { height: 2.75rem; font-weight: 600; transition: translate .2s, box-shadow .2s; }
.auth :deep(button[type='submit']:hover) { translate: 0 -2px; box-shadow: 0 10px 20px -10px var(--primary); }
@keyframes rise { from { opacity: 0; transform: translateY(14px); } }
@keyframes slide-left { to { transform: translateX(-50%); } }
@media (prefers-reduced-motion: reduce) {
    .track, .slide, .card, .caret, .auth :deep(form .grid > *) { animation: none; }
    .auth :deep(button[type='submit']) { transition: none; }
}
</style>

<style>
/* Same light palette as the public portfolio. */
html:not(.dark) .auth {
    --background: #f6f5f1; --foreground: #17171a; --card: #ffffff; --card-foreground: #17171a;
    --primary: #8c6710; --primary-foreground: #ffffff; --muted: #efede6; --muted-foreground: #57554f;
    --accent: #f5ecd2; --accent-foreground: #4a3706; --border: #e2ded2; --input: #d8d3c4; --ring: #8c6710;
    --shadow: 0 1px 2px rgb(60 45 10 / .06), 0 12px 28px -16px rgb(60 45 10 / .28);
}
</style>