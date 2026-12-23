<script setup lang="ts">
import '@/admin.css';
import Constellation from '@/components/Constellation.vue';
import ProjectCover from '@/components/ProjectCover.vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { CalendarPlus, FolderKanban, Tags, Users } from '@lucide/vue';
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';

type Project = { id: number; title: string; description: string; category: string; created_at: string; updated_at: string; image_url?: string | null };
const props = defineProps<{ projects: Project[]; userCount: number; system: Record<string, string> }>();

const monthKey = (value: string | Date) => `${new Date(value).getFullYear()}-${new Date(value).getMonth()}`;
const nameOf = (p: Project) => p.category || 'Uncategorized';

const range = ref(6);
const month = ref('');
const category = ref('');
const sort = ref<'created_at' | 'updated_at'>('created_at');
const search = ref('');
const mode = ref<'added' | 'total'>('added');
const age = ref('');

const progress = ref(0);
const DAY = 86_400_000;
const ageOf = (p: Project) => {
    const days = (Date.now() - Date.parse(p.updated_at)) / DAY;
    return days <= 30 ? 'fresh' : days <= 90 ? 'aging' : 'stale';
};
const freshness = computed(() =>
    [
        { key: 'fresh', label: 'Updated in the last 30 days', color: 'var(--primary)' },
        { key: 'aging', label: '31 to 90 days ago', color: 'color-mix(in srgb, var(--primary) 55%, var(--card))' },
        { key: 'stale', label: 'Over 90 days ago', color: 'color-mix(in srgb, var(--foreground) 25%, var(--card))' },
    ].map((a) => ({ ...a, total: props.projects.filter((p) => ageOf(p) === a.key).length })));

// 26 weeks of activity, one column per week, starting on a Sunday
const activity = computed(() => {
    const counts: Record<string, number> = {};
    props.projects.forEach((p) => {
        const days = new Set([p.created_at, p.updated_at].map((d) => new Date(d).toDateString()));
        days.forEach((d) => (counts[d] = (counts[d] ?? 0) + 1));
    });
    const today = new Date();
    const first = new Date(today.getFullYear(), today.getMonth(), today.getDate() - today.getDay() - 25 * 7);
    return Array.from({ length: 25 * 7 + today.getDay() + 1 }, (_, i) => {
        const date = new Date(first.getFullYear(), first.getMonth(), first.getDate() + i);
        return { label: date.toDateString(), count: counts[date.toDateString()] ?? 0 };
    });
});
const heat = (count: number) =>
    count ? `color-mix(in srgb, var(--primary) ${Math.min(100, 35 + count * 25)}%, var(--card))` : 'var(--muted)';

const months = computed(() => {
    const now = new Date();
    return Array.from({ length: range.value }, (_, i) => {
        const date = new Date(now.getFullYear(), now.getMonth() - range.value + 1 + i, 1);
        const key = monthKey(date);
        return {
            key,
            short: date.toLocaleString('en', { month: 'short' }),
            long: date.toLocaleString('en', { month: 'long', year: 'numeric' }),
            count: props.projects.filter((p) => monthKey(p.created_at) === key).length,
        };
    });
});
const peak = computed(() => Math.max(1, ...months.value.map((m) => m.count)));
const average = computed(() => months.value.reduce((sum, m) => sum + m.count, 0) / range.value);
const busiest = computed(() => months.value.reduce((a, b) => (b.count > a.count ? b : a)));
const selectedMonth = computed(() => months.value.find((m) => m.key === month.value));
const categories = computed(() => {
    const totals: Record<string, number> = {};
    props.projects.forEach((p) => (totals[nameOf(p)] = (totals[nameOf(p)] ?? 0) + 1));
    return Object.entries(totals).sort((a, b) => b[1] - a[1]);
});
const results = computed(() =>
    props.projects
        .filter((p) =>
            (!month.value || monthKey(p.created_at) === month.value) &&
            (!category.value || nameOf(p) === category.value) &&
            (!age.value || ageOf(p) === age.value) &&
            p.title.toLowerCase().includes(search.value.trim().toLowerCase()))
        .sort((a, b) => Date.parse(b[sort.value]) - Date.parse(a[sort.value])));
const trend = computed(() => {
    const now = new Date();
    return months.value.map((m, i) => {
        const end = new Date(now.getFullYear(), now.getMonth() - range.value + 2 + i, 1).getTime();
        return { ...m, total: props.projects.filter((p) => Date.parse(p.created_at) < end).length };
    });
});
const line = computed(() => {
    const top = Math.max(1, ...trend.value.map((t) => t.total));
    return trend.value
        .map((t, i) => `${((i + 0.5) / range.value) * 100},${38 - (t.total / top) * 34 * progress.value}`)
        .join(' ');
});
const donut = computed(() => {
    let offset = 0;
    return categories.value.map(([name, total], i) => {
        const share = (total / props.projects.length) * 100;
        const slice = { name, total, share, offset, color: `color-mix(in srgb, var(--primary) ${Math.max(25, 100 - i * 25)}%, var(--card))` };
        offset += share;
        return slice;
    });
});
const filtering = computed(() => Boolean(month.value || category.value || age.value || search.value));

function setRange(value: number) {
    range.value = value;
    month.value = '';
}
function clearFilters() {
    month.value = category.value = age.value = search.value = '';
}

const page = usePage();
const firstName = computed(() => (page.props.auth as { user?: { name: string } }).user?.name.split(' ')[0] ?? '');

const searchBox = ref<HTMLInputElement>();
function onKey(event: KeyboardEvent) {
    const typing = (event.target as HTMLElement).closest('input, textarea, select, [contenteditable]');
    if (event.key === '/' && !typing) {
        event.preventDefault();
        searchBox.value?.focus();
    }
}
function showThisMonth() {
    clearFilters();
    month.value = months.value[months.value.length - 1].key;
    searchBox.value?.scrollIntoView({ block: 'center' });
}

let frame = 0;
onMounted(() => {
    window.addEventListener('keydown', onKey);
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        progress.value = 1;
        return;
    }
    const start = performance.now();
    const tick = (now: number) => {
        const t = Math.min(1, Math.max(0, (now - start) / 800));
        progress.value = 1 - (1 - t) ** 3;
        if (t < 1) frame = requestAnimationFrame(tick);
    };
    frame = requestAnimationFrame(tick);
});
onBeforeUnmount(() => {
    window.removeEventListener('keydown', onKey);
    cancelAnimationFrame(frame);
});

const stats = computed(() => [
    { label: 'Total projects', value: props.projects.length, icon: FolderKanban, href: '/admin/projects' },
    { label: 'Added this month', value: months.value[months.value.length - 1].count, icon: CalendarPlus, action: showThisMonth },
    { label: 'Categories', value: categories.value.length, icon: Tags },
    { label: 'Registered users', value: props.userCount, icon: Users },
]);

function trackPointer(event: PointerEvent) {
    const el = (event.target as HTMLElement).closest<HTMLElement>('.panel, .hero');
    if (!el) return;
    const box = el.getBoundingClientRect();
    el.style.setProperty('--x', `${event.clientX - box.left}px`);
    el.style.setProperty('--y', `${event.clientY - box.top}px`);
}
const formatDate = (value: string) => new Date(value).toLocaleDateString('en', { month: 'short', day: 'numeric', year: 'numeric' });

</script>

<template>
    <Head title="Dashboard" />
    <div class="admin mx-auto w-full max-w-6xl space-y-3 p-3 sm:space-y-4 md:p-6" @pointermove="trackPointer">
        <header class="hero enter relative flex flex-wrap items-end justify-between gap-3 overflow-hidden rounded-xl border px-5 py-7">
            <Constellation />
            <div class="relative z-10 min-w-0">
                <h1 class="display text-3xl font-bold break-words">Welcome back<template v-if="firstName">, {{ firstName }}</template></h1>
                <p class="text-sm text-muted-foreground">Click a month or category to explore your projects.</p>
            </div>
            <div class="relative z-10 flex flex-wrap gap-2">
                <a href="/" target="_blank" rel="noopener" class="rounded-lg border bg-card px-3 py-1.5 text-sm font-semibold hover:border-primary">View portfolio</a>
                <Link href="/admin/projects/create" class="rounded-lg bg-primary px-3 py-1.5 text-sm font-semibold text-primary-foreground transition hover:-translate-y-0.5">Add project</Link>
            </div>
        </header>

        <div class="enter grid grid-cols-2 gap-3 lg:grid-cols-4" style="animation-delay: 80ms">
            <component :is="s.href ? Link : s.action ? 'button' : 'div'" v-for="s in stats" :key="s.label" :href="s.href" :type="s.action ? 'button' : undefined" class="panel relative px-3 py-2.5 text-left" :class="s.href || s.action ? 'transition hover:-translate-y-0.5 hover:border-primary' : ''" @click="s.action?.()">
                <component :is="s.icon" class="absolute top-3 right-3 size-8 rounded-lg bg-accent p-2 text-primary" aria-hidden="true" />
                <span class="block text-3xl font-bold tabular-nums">{{ Math.round(s.value * progress) }}</span>
                <span class="block text-xs text-muted-foreground">{{ s.label }}</span>
            </component>
        </div>

        <div class="enter grid gap-3 sm:gap-4 lg:grid-cols-3" style="animation-delay: 160ms">
            <section class="panel min-w-0 p-4 lg:col-span-2">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h2 class="text-xl font-semibold">{{ mode === 'added' ? 'Projects added' : 'Portfolio growth' }}</h2>
                    <div class="ml-auto flex gap-1 rounded-lg bg-muted p-1 text-sm">
                        <button v-for="v in (['added', 'total'] as const)" :key="v" type="button" :aria-pressed="mode === v" class="rounded-md px-3 py-1 capitalize" :class="mode === v ? 'bg-card font-semibold shadow-sm' : 'text-muted-foreground'" @click="mode = v">{{ v === 'added' ? 'Monthly' : 'Total' }}</button>
                    </div>
                    <div class="flex gap-1 rounded-lg bg-muted p-1 text-sm">
                        <button v-for="n in [6, 12]" :key="n" type="button" :aria-pressed="range === n" class="rounded-md px-3 py-1" :class="range === n ? 'bg-card font-semibold shadow-sm' : 'text-muted-foreground'" @click="setRange(n)">{{ n }} months</button>
                    </div>
                </div>
                <p class="mt-1 text-xs text-muted-foreground">Average {{ average.toFixed(1) }} per month<template v-if="busiest.count">. Busiest: {{ busiest.long }} with {{ busiest.count }}</template>.</p>
                <div v-if="mode === 'total'" class="mt-3">
                    <svg viewBox="0 0 100 40" preserveAspectRatio="none" class="h-32 w-full text-primary" role="img" :aria-label="trend.map((t) => `${t.long}: ${t.total}`).join(', ')">
                        <polygon :points="`${50 / range},40 ${line} ${100 - 50 / range},40`" fill="currentColor" opacity="0.12" />
                        <polyline :points="line" fill="none" stroke="currentColor" stroke-width="2.5" vector-effect="non-scaling-stroke" />
                    </svg>
                    <div class="flex text-center text-xs">
                        <span v-for="t in trend" :key="t.key" class="min-w-0 flex-1"><b class="block tabular-nums">{{ t.total }}</b><span class="text-muted-foreground">{{ t.short }}</span></span>
                    </div>
                </div>
                <div v-else class="mt-3 overflow-x-auto">
                    <div class="flex h-40 items-end gap-1 sm:gap-3" :class="range === 12 ? 'min-w-[30rem]' : ''">
                        <button v-for="m in months" :key="m.key" type="button" :aria-label="`${m.long}: ${m.count} added`" :aria-pressed="month === m.key" :title="`${m.long}: ${m.count}`" class="group flex h-full min-w-0 flex-1 flex-col items-center justify-end gap-2 text-xs" @click="month = month === m.key ? '' : m.key">
                            <span class="tabular-nums">{{ m.count }}</span>
                            <span class="flex w-full flex-1 items-end justify-center rounded-md bg-muted/60 group-hover:bg-accent">
                                <span class="bar w-full max-w-12 rounded-t-md transition-all duration-700 motion-reduce:transition-none" :class="month && month !== m.key ? 'opacity-30' : ''" :style="{ height: `${(m.count / peak) * 100 * progress}%`, minHeight: '3px' }" />
                            </span>
                            <span class="text-muted-foreground">{{ m.short }}</span>
                        </button>
                    </div>
                </div>
            </section>

            <section class="panel p-4">
                <h2 class="text-xl font-semibold">Categories</h2>
                <p v-if="!categories.length" class="mt-4 text-sm text-muted-foreground">Categories appear once you add a project.</p>
                <template v-else>
                    <div class="relative mx-auto mt-3 size-32">
                        <svg viewBox="0 0 42 42" class="size-full -rotate-90" aria-hidden="true">
                            <circle v-for="d in donut" :key="d.name" cx="21" cy="21" r="16" fill="none" stroke-width="6" pathLength="100" :stroke="d.color" :stroke-dasharray="`${d.share * progress} 100`" :stroke-dashoffset="-d.offset * progress" :opacity="category && category !== d.name ? 0.3 : 1" />
                        </svg>
                        <span class="absolute inset-0 flex flex-col items-center justify-center">
                            <b class="text-2xl tabular-nums">{{ projects.length }}</b>
                            <span class="text-xs text-muted-foreground">projects</span>
                        </span>
                    </div>
                    <div class="mt-3 max-h-32 overflow-y-auto">
                        <button v-for="d in donut" :key="d.name" type="button" :aria-pressed="category === d.name" class="flex w-full items-center gap-2 rounded-md px-2 py-1.5 text-left text-sm hover:bg-accent" :class="category === d.name ? 'bg-accent' : ''" @click="category = category === d.name ? '' : d.name">
                            <span class="size-2.5 shrink-0 rounded-sm" :style="{ background: d.color }" />
                            <span class="min-w-0 flex-1 truncate">{{ d.name }}</span>
                            <span class="tabular-nums">{{ d.total }} ({{ Math.round(d.share) }}%)</span>
                        </button>
                    </div>
                </template>
            </section>
        </div>

        <div class="enter grid gap-3 sm:gap-4 lg:grid-cols-3" style="animation-delay: 200ms">
            <section class="panel min-w-0 p-4 lg:col-span-2">
                <h2 class="text-xl font-semibold">Activity</h2>
                <p class="mt-1 text-xs text-muted-foreground">Days you added or last updated a project, over 26 weeks.</p>
                <div class="mt-4 overflow-x-auto">
                    <div class="grid w-max grid-flow-col grid-rows-7 gap-1">
                        <span v-for="d in activity" :key="d.label" class="size-3.5 rounded-[3px]" :style="{ background: heat(d.count) }" :title="`${d.label}: ${d.count}`" />
                    </div>
                </div>
            </section>

            <section class="panel p-4">
                <h2 class="text-xl font-semibold">Freshness</h2>
                <p class="mt-1 text-xs text-muted-foreground">Select a group to see which projects need attention.</p>
                <div class="mt-4 flex h-3 overflow-hidden rounded bg-muted" aria-hidden="true">
                    <span v-for="f in freshness" :key="f.key" :style="{ width: `${(f.total / Math.max(1, projects.length)) * 100 * progress}%`, background: f.color }" />
                </div>
                <div class="mt-3 space-y-1">
                    <button v-for="f in freshness" :key="f.key" type="button" :aria-pressed="age === f.key" class="flex w-full items-center gap-2 rounded-md px-2 py-1.5 text-left text-sm hover:bg-accent" :class="age === f.key ? 'bg-accent' : ''" @click="age = age === f.key ? '' : f.key">
                        <span class="size-2.5 shrink-0 rounded-sm" :style="{ background: f.color }" />
                        <span class="flex-1">{{ f.label }}</span>
                        <b class="tabular-nums">{{ f.total }}</b>
                    </button>
                </div>
            </section>
        </div>

        <section class="enter overflow-hidden rounded-xl border bg-card" style="animation-delay: 240ms">
            <div class="flex flex-wrap items-center gap-3 p-4">
                <div class="mr-auto flex gap-4 text-sm">
                    <button type="button" class="border-b-2 py-1" :class="sort === 'created_at' ? 'border-primary font-semibold' : 'border-transparent text-muted-foreground'" @click="sort = 'created_at'">Recently added</button>
                    <button type="button" class="border-b-2 py-1" :class="sort === 'updated_at' ? 'border-primary font-semibold' : 'border-transparent text-muted-foreground'" @click="sort = 'updated_at'">Recently updated</button>
                </div>
                <input ref="searchBox" v-model="search" type="search" aria-label="Search projects by title" placeholder="Search by title (press /)" class="w-full rounded-md border border-input bg-background px-3 py-1.5 text-sm sm:w-56" />
            </div>
            <div v-if="filtering" class="flex items-center justify-between gap-3 border-t px-4 py-2 text-sm">
                <p role="status">{{ results.length }} found<template v-if="selectedMonth"> in {{ selectedMonth.long }}</template><template v-if="category"> under {{ category }}</template><template v-if="age"> ({{ freshness.find((f) => f.key === age)?.label.toLowerCase() }})</template></p>
                <button type="button" class="text-primary hover:underline" @click="clearFilters">Clear filters</button>
            </div>
            <TransitionGroup name="row" tag="div" class="grid gap-3 px-4 pb-4 sm:grid-cols-2 lg:grid-cols-3">
                <Link v-for="p in results.slice(0, 6)" :key="p.id" :href="`/admin/projects/${p.id}/edit`" class="group flex min-w-0 flex-col overflow-hidden rounded-lg border bg-card text-sm transition hover:-translate-y-0.5 hover:border-primary hover:shadow-md">
                    <span class="block aspect-video overflow-hidden bg-muted">
                        <img v-if="p.image_url" :src="p.image_url" alt="" class="size-full object-cover transition duration-500 group-hover:scale-105 motion-reduce:transform-none" />
                        <ProjectCover v-else :category="p.category" />
                    </span>
                    <span class="flex flex-1 flex-col gap-1 p-3">
                        <span class="truncate text-base font-semibold">{{ p.title }}</span>
                        <span class="w-fit max-w-full truncate rounded-full bg-accent px-2 py-0.5 text-xs font-medium">{{ nameOf(p) }}</span>
                        <span class="line-clamp-2 text-muted-foreground">{{ p.description }}</span>
                        <span class="mt-auto pt-2 text-xs text-muted-foreground">{{ sort === 'created_at' ? 'Added' : 'Updated' }} {{ formatDate(p[sort]) }}</span>
                    </span>
                </Link>
            </TransitionGroup>
            <p v-if="!results.length" class="border-t p-6 text-sm text-muted-foreground">{{ projects.length ? 'No projects match these filters.' : 'No projects yet. Add your first one to get started.' }}</p>
            <Link href="/admin/projects" class="block border-t px-4 py-3 text-sm text-primary hover:underline">View all projects</Link>
        </section>

        <details class="rounded-xl border bg-card p-4 text-sm">
            <summary class="cursor-pointer font-semibold">System details</summary>
            <dl class="mt-4 grid grid-cols-2 gap-4 sm:grid-cols-4">
                <div v-for="(value, name) in system" :key="name">
                    <dt class="text-muted-foreground">{{ name }}</dt>
                    <dd>{{ value }}</dd>
                </div>
            </dl>
        </details>
    </div>
</template>

<style scoped>
.hero {
    background: radial-gradient(circle at 85% 0%, color-mix(in srgb, var(--primary) 16%, transparent), transparent 60%), var(--card);
    color: var(--foreground);
    border-left: 4px solid var(--primary);
}
.hero :deep(canvas) { position: absolute; inset: 0; width: 100%; height: 100%; pointer-events: none; }
.bar { background: var(--primary); }
.row-enter-active, .row-leave-active, .row-move { transition: opacity .25s, transform .25s; }
.row-enter-from, .row-leave-to { opacity: 0; transform: translateX(-12px); }
.row-leave-active { display: none; }
@media (prefers-reduced-motion: reduce) { .row-enter-active, .row-leave-active, .row-move { transition: none; } }
</style>