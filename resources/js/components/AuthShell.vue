<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { onBeforeUnmount, onMounted, ref } from 'vue';
import Constellation from '@/components/Constellation.vue';
import { useAppearance } from '@/composables/useAppearance';
import { home } from '@/routes';

defineProps<{ title: string; description: string; status?: string }>();

// Same tools and logos as the portfolio marquee.
const tools = ['PostgreSQL', 'Apache Hop', 'Power BI', 'Python', 'Data Analytics', 'MySQL', 'SQLite', 'HTML', 'CSS', 'JavaScript', 'Vue.js', 'Laravel', 'PHP', 'Jira', 'Trello', 'Notion', 'GitHub'];
const devicon: Record<string, string> = { PostgreSQL: 'postgresql', Python: 'python', MySQL: 'mysql', SQLite: 'sqlite', HTML: 'html5', CSS: 'css3', JavaScript: 'javascript', 'Vue.js': 'vuejs', Laravel: 'laravel', PHP: 'php', Jira: 'jira', Trello: 'trello', Notion: 'notion', GitHub: 'github' };
const official: Record<string, string> = {
    'Apache Hop': 'https://hop.apache.org/img/hop-logo.svg',
    'Power BI': 'https://raw.githubusercontent.com/microsoft/PowerBI-Icons/main/SVG/Power-BI.svg',
};
const logo = (name: string) => official[name] ?? (devicon[name] ? `https://cdn.jsdelivr.net/npm/devicon@2.16.0/icons/${devicon[name]}/${devicon[name]}-original.svg` : '');
const broken = ref<string[]>([]);
const marqueePaused = ref(false);

const code = `<h1>Data analyst</h1>
<p>BI and web developer</p>
<p>Project management</p>`;
const typed = ref(0);
let typing = 0;
const reduced = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;
onMounted(() => {
    if (reduced()) return void (typed.value = code.length);
    typing = window.setInterval(() => {
        typed.value = Math.min(code.length, typed.value + 2);
        if (typed.value === code.length) clearInterval(typing);
    }, 50);
});
onBeforeUnmount(() => clearInterval(typing));

function glow(event: PointerEvent) {
    const card = (event.target as HTMLElement).closest<HTMLElement>('.panel');
    if (!card) return;
    const box = card.getBoundingClientRect();
    card.style.setProperty('--mx', `${event.clientX - box.left}px`);
    card.style.setProperty('--my', `${event.clientY - box.top}px`);
}

const { updateAppearance } = useAppearance();
function toggleTheme() {
    const root = document.documentElement;
    root.classList.add('theme-switching');
    updateAppearance(root.classList.contains('dark') ? 'light' : 'dark');
    // Turn transitions back on once the new colours have been painted.
    requestAnimationFrame(() => requestAnimationFrame(() => root.classList.remove('theme-switching')));
}
</script>

<template>
    <!-- Full screen, so it covers the starter kit layout behind it. -->
    <div class="auth fixed inset-0 z-50 flex flex-col overflow-x-hidden overflow-y-auto bg-background text-foreground" @pointermove="glow">
        <nav class="shrink-0 border-b bg-card">
            <div class="mx-auto flex max-w-6xl items-center justify-between gap-3 px-4 py-3">
                <Link :href="home()" class="min-w-0 truncate font-bold tracking-tight">Charls Benedict Hidalgo</Link>
                <div class="flex shrink-0 items-center gap-3 text-sm">
                    <button type="button" class="relative h-7 w-14 shrink-0 rounded-full border bg-muted hover:border-primary" aria-label="Switch between light and dark mode" title="Light / dark mode" @click="toggleTheme">
                        <span class="absolute top-0.5 left-0.5 flex size-5.5 items-center justify-center rounded-full bg-primary text-primary-foreground transition-transform duration-300 dark:translate-x-7">
                            <svg class="size-3.5 dark:hidden" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="4" /><path d="M12 2v2M12 20v2M2 12h2M20 12h2M5 5l1.5 1.5M17.5 17.5L19 19M5 19l1.5-1.5M17.5 6.5L19 5" /></svg>
                            <svg class="hidden size-3.5 dark:block" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round" aria-hidden="true"><path d="M21 13A9 9 0 1 1 11 3a7 7 0 0 0 10 10z" /></svg>
                        </span>
                    </button>
                    <Link :href="home()" class="py-1 hover:text-primary"><span class="hidden sm:inline">Back to portfolio</span><span class="sm:hidden">Back</span></Link>
                </div>
            </div>
        </nav>

        <div class="marquee shrink-0 overflow-hidden border-b bg-card py-2" :class="{ paused: marqueePaused }" aria-hidden="true" @click="marqueePaused = !marqueePaused">
            <div class="track flex w-max">
                <ul v-for="n in 2" :key="n" class="flex shrink-0 gap-12 pr-12 text-sm font-semibold text-muted-foreground">
                    <li v-for="(tool, i) in [...tools, ...tools]" :key="i" class="flex items-center gap-2 whitespace-nowrap">
                        <span v-if="logo(tool) && !broken.includes(tool)" class="flex size-6 items-center justify-center rounded bg-white">
                            <img :src="logo(tool)" alt="" class="size-4 object-contain" @error="broken.push(tool)" />
                        </span>
                        {{ tool }}
                    </li>
                </ul>
            </div>
        </div>

        <!-- Grows to fill the screen but never shrinks below the card, so nothing is cut off. -->
        <main class="hero relative flex shrink-0 grow basis-auto items-center overflow-hidden px-4 py-6 sm:py-10">
            <Constellation />
            <div class="relative mx-auto grid w-full max-w-6xl grid-cols-1 items-center gap-10 lg:grid-cols-[1.1fr_1fr]">
                <section class="hidden lg:block">
                    <div class="flex items-center gap-4">
                        <img src="/images/charls.png" alt="" class="size-16 rounded-full border-2 border-primary bg-white object-cover object-top p-0.5 shadow-lg" />
                        <div>
                            <p class="text-xl font-bold">Charls Benedict Hidalgo</p>
                            <p class="text-sm text-muted-foreground">BS in Information Systems</p>
                        </div>
                    </div>
                    <p class="mt-3 text-5xl font-bold tracking-tight">Data Analyst</p>
                    <p class="mt-1 text-lg font-semibold text-primary">Business intelligence, web development and project management</p>
                    <figure class="panel mt-6 max-w-md overflow-hidden rounded-2xl border bg-card">
                        <figcaption class="flex items-center gap-1.5 bg-[#11151f] px-4 py-3 text-xs text-white/60">
                            <span v-for="n in 3" :key="n" class="size-2.5 rounded-full bg-white/20" />
                            <span class="ml-2">Portfolio.vue</span>
                        </figcaption>
                        <pre class="h-24 bg-[#11151f] px-4 text-sm leading-6 text-[#d7deeb]" :aria-label="code"><code aria-hidden="true">{{ code.slice(0, typed) }}<span class="caret" /></code></pre>
                    </figure>
                </section>

                <div class="panel card mx-auto w-full max-w-md rounded-2xl border bg-card p-5 sm:p-8">
                    <h1 class="text-2xl font-bold tracking-tight">{{ title }}</h1>
                    <p class="mt-1 mb-6 text-sm text-muted-foreground">{{ description }}</p>
                    <p v-if="status" role="status" class="mb-4 rounded-lg border border-green-600/40 bg-green-600/10 px-3 py-2 text-sm font-medium text-green-700 dark:text-green-400">{{ status }}</p>
                    <slot />
                </div>
            </div>
        </main>

        <footer class="shrink-0 border-t bg-card px-4 py-4 text-center text-xs text-muted-foreground sm:py-6 sm:text-sm">
            <p>© {{ new Date().getFullYear() }} Charls Benedict Hidalgo. All rights reserved.</p>
            <p class="mt-1">Built with Laravel, Vue.js, Inertia.js and SQLite.</p>
        </footer>
    </div>
</template>

<style scoped>
.auth :deep(:is(a, button):focus-visible) { outline: 2px solid var(--primary); outline-offset: 2px; }
nav :is(a, button):active { scale: .96; }
.hero { background: radial-gradient(60rem 30rem at 85% 0%, color-mix(in srgb, var(--primary) 14%, transparent), transparent 70%); }
.hero :deep(canvas) { position: absolute; inset: 0; width: 100%; height: 100%; pointer-events: none; }
.track { animation: slide-left 55s linear infinite; }
.marquee.paused .track { animation-play-state: paused; }
.panel { position: relative; box-shadow: var(--shadow); }
.panel::after { content: ''; position: absolute; inset: 0; pointer-events: none; border-radius: inherit; opacity: 0; transition: opacity .3s; background: radial-gradient(16rem circle at var(--mx, 50%) var(--my, 50%), color-mix(in srgb, var(--primary) 14%, transparent), transparent 70%); }
@media (hover: hover) {
    .marquee:hover .track { animation-play-state: paused; }
    .panel:hover::after { opacity: 1; }
}
@media (max-width: 639px) { .track { animation-duration: 40s; } }
.card:focus-within { border-color: var(--primary); }
.caret { display: inline-block; width: 2px; height: 1em; margin-left: 2px; vertical-align: text-bottom; background: #d4af4a; animation: blink 1s steps(1) infinite; }
.auth :deep([data-slot='input']) { height: 2.75rem; }
.auth :deep(button[type='submit']) { height: 2.75rem; width: 100%; font-weight: 600; }
@keyframes blink { 50% { opacity: 0; } }
@keyframes slide-left { to { transform: translateX(-50%); } }
/* The logo strip keeps moving on purpose; tap it to pause. */
@media (prefers-reduced-motion: reduce) { .caret { animation: none; } }
</style>

<style>
/* Same light palette as the public portfolio. */
html:not(.dark) .auth {
    --background: #f6f5f1; --foreground: #17171a; --card: #ffffff; --card-foreground: #17171a;
    --primary: #8c6710; --primary-foreground: #ffffff; --muted: #efede6; --muted-foreground: #57554f;
    --accent: #f5ecd2; --accent-foreground: #4a3706; --border: #e2ded2; --input: #d8d3c4; --ring: #8c6710;
    --shadow: 0 1px 2px rgb(60 45 10 / .06), 0 12px 28px -16px rgb(60 45 10 / .28);
}
html:not(.dark) .auth .hero { background-color: #fffefb; }
.theme-switching *, .theme-switching *::before, .theme-switching *::after { transition: none !important; }
</style>