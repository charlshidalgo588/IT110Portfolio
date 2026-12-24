<script setup lang="ts">
import '@/admin.css';
import Constellation from '@/components/Constellation.vue';
import ProjectCover from '@/components/ProjectCover.vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { ExternalLink, FolderKanban, ImageOff, Link2Off, Pencil, Trash2 } from '@lucide/vue';
import { computed, ref } from 'vue';
import { useAdminMotion } from '@/composables/useAdminMotion';

type Project = { id: number; title: string; description: string; category: string; project_url?: string; image_url?: string | null };
const props = defineProps<{ projects: Project[] }>();

const page = usePage();
const success = computed(() => (page.props.flash as { success?: string } | undefined)?.success);

const search = ref('');
const category = ref('');
const missing = ref<'' | 'image_url' | 'project_url'>('');
const view = ref<'grid' | 'list'>('grid');
const categories = computed(() =>
    [...new Set(props.projects.map((p) => p.category).filter(Boolean))]
        .map((name) => ({ name, total: props.projects.filter((p) => p.category === name).length }))
        .sort((a, b) => b.total - a.total));
const filtered = computed(() => {
    const term = search.value.trim().toLowerCase();
    return props.projects.filter((p) =>
        (!category.value || p.category === category.value) &&
        (!missing.value || !p[missing.value]) &&
        `${p.title} ${p.description ?? ''}`.toLowerCase().includes(term));
});
const stats = computed(() => [
    { icon: FolderKanban, label: 'All projects', value: props.projects.length, key: '' as const },
    { icon: ImageOff, label: 'Missing a photo', value: props.projects.filter((p) => !p.image_url).length, key: 'image_url' as const },
    { icon: Link2Off, label: 'Missing a link', value: props.projects.filter((p) => !p.project_url).length, key: 'project_url' as const },
]);
function pickStat(key: '' | 'image_url' | 'project_url') {
    missing.value = key;
    if (!key) category.value = search.value = '';
}

const dialog = ref<HTMLDialogElement>();
const target = ref<Project | null>(null);
const deleting = ref(false);
function askDelete(project: Project) {
    target.value = project;
    dialog.value?.showModal();
}
function deleteProject() {
    if (!target.value) return;
    router.delete(`/admin/projects/${target.value.id}`, {
        preserveScroll: true,
        onStart: () => (deleting.value = true),
        onSuccess: () => dialog.value?.close(),
        onFinish: () => (deleting.value = false),
    });
}
function glow(event: PointerEvent) {
    const el = (event.target as HTMLElement).closest<HTMLElement>('.panel, .hero');
    if (!el) return;
    const box = el.getBoundingClientRect();
    el.style.setProperty('--x', `${event.clientX - box.left}px`);
    el.style.setProperty('--y', `${event.clientY - box.top}px`);
}
useAdminMotion();
</script>

<template>
    <Head title="Projects" />
    <div class="admin mx-auto w-full max-w-6xl space-y-3 p-3 sm:space-y-4 md:p-6" @pointermove="glow">
        <header class="hero enter relative flex flex-wrap items-end justify-between gap-3 overflow-hidden rounded-xl border px-5 py-10">
            <Constellation />
            <div class="relative z-10 min-w-0">
                <h1 class="display text-3xl font-bold break-words">Projects</h1>
                <p class="text-sm text-muted-foreground">{{ filtered.length }} of {{ projects.length }} shown</p>
            </div>
            <div class="relative z-10 flex flex-wrap gap-2">
                <a href="/" target="_blank" rel="noopener" class="rounded-lg border bg-card px-3 py-1.5 text-sm font-semibold hover:border-primary">View portfolio</a>
                <Link href="/admin/projects/create" class="rounded-lg bg-primary px-3 py-1.5 text-sm font-semibold text-primary-foreground transition hover:-translate-y-0.5">Add project</Link>
            </div>
        </header>
        <p v-if="success" role="status" class="panel px-4 py-3 text-sm">{{ success }}</p>

        <div class="enter grid gap-3 sm:grid-cols-3" style="animation-delay: 80ms">
            <button v-for="s in stats" :key="s.label" type="button" :aria-pressed="missing === s.key" class="panel relative px-3 py-2.5 text-left transition hover:-translate-y-0.5 hover:border-primary" :class="missing === s.key ? '!border-primary' : ''" @click="pickStat(s.key)">
                <component :is="s.icon" class="absolute top-3 right-3 size-8 rounded-lg bg-accent p-2 text-primary" aria-hidden="true" />
                <span class="block text-3xl font-bold tabular-nums">{{ s.value }}</span>
                <span class="block text-xs text-muted-foreground">{{ s.label }}</span>
            </button>
        </div>

        <div v-if="categories.length" class="panel enter p-4" style="animation-delay: 160ms">
            <h2 class="text-xl font-semibold">Categories</h2>
            <div class="mt-3 flex h-2.5 gap-0.5 overflow-hidden rounded">
                <span v-for="c in categories" :key="c.name" class="bg-primary transition-opacity" :class="category && category !== c.name ? 'opacity-20' : ''" :style="{ flex: c.total }" :title="`${c.name}: ${c.total}`" />
            </div>
            <div class="mt-3 flex flex-wrap gap-2 text-sm">
                <button v-for="c in categories" :key="c.name" type="button" :aria-pressed="category === c.name" class="rounded-full border px-3 py-1" :class="category === c.name ? 'border-primary bg-primary text-primary-foreground' : 'hover:border-primary'" @click="category = category === c.name ? '' : c.name">{{ c.name }} ({{ c.total }})</button>
            </div>
        </div>

        <div class="panel enter flex flex-wrap items-center justify-between gap-3 p-4" style="animation-delay: 240ms">
            <h2 class="text-xl font-semibold">All projects</h2>
            <div class="flex w-full flex-wrap gap-2 sm:w-auto">
                <input v-model="search" type="search" aria-label="Search projects" placeholder="Search projects" class="min-w-0 flex-1 rounded-md border border-input bg-background px-3 py-1.5 text-sm sm:w-56" />
                <div class="flex gap-1 rounded-lg bg-muted p-1 text-sm">
                    <button v-for="v in (['grid', 'list'] as const)" :key="v" type="button" :aria-pressed="view === v" class="rounded-md px-3 py-1 capitalize" :class="view === v ? 'bg-card font-semibold shadow-sm' : 'text-muted-foreground'" @click="view = v">{{ v }}</button>
                </div>
            </div>
        </div>

        <p v-if="!filtered.length" class="panel p-8 text-center text-muted-foreground">{{ projects.length ? 'No projects match. Choose "All projects" to reset.' : 'No projects yet. Add your first one to get started.' }}</p>
        <TransitionGroup name="item" tag="div" class="grid gap-3" :class="view === 'grid' ? 'sm:grid-cols-2 lg:grid-cols-4' : ''">
            <article v-for="p in filtered" :key="p.id" class="panel lift group flex cursor-pointer overflow-hidden focus-within:!border-primary" :class="view === 'grid' ? 'flex-col' : 'flex-wrap items-center'">
                <div class="overflow-hidden bg-muted" :class="view === 'grid' ? 'aspect-video w-full' : 'h-20 w-28 shrink-0'">
                    <img v-if="p.image_url" :src="p.image_url" alt="" class="size-full object-cover transition duration-500 group-hover:scale-105 motion-reduce:transform-none" />
                    <ProjectCover v-else :category="p.category" />
                </div>
                <div class="min-w-0 flex-1 p-3">
                    <h2 class="truncate font-semibold">
                        <Link :href="`/admin/projects/${p.id}/edit`" :aria-label="`Edit ${p.title}`" class="after:absolute after:inset-0">{{ p.title }}</Link>
                    </h2>
                    <p class="text-xs text-muted-foreground">{{ p.category }}</p>
                    <p class="mt-1 line-clamp-2 text-sm text-muted-foreground">{{ p.description }}</p>
                    <p class="mt-2 flex items-center gap-1 text-xs font-semibold opacity-60 transition group-focus-within:opacity-100 group-hover:opacity-100"><Pencil class="size-3" aria-hidden="true" />Click card to edit</p>
                </div>
                <div class="relative z-10 flex items-center gap-2 p-3" :class="view === 'grid' ? 'border-t' : ''">
                    <Link :href="`/admin/projects/${p.id}/edit`" class="inline-flex items-center gap-1.5 rounded-lg bg-primary px-3 py-1.5 text-sm font-semibold text-primary-foreground transition hover:-translate-y-0.5 hover:shadow-md"><Pencil class="size-3.5" aria-hidden="true" />Edit</Link>
                    <a v-if="p.project_url" :href="p.project_url" target="_blank" rel="noopener noreferrer" :aria-label="`Visit ${p.title}`" title="Visit project" class="rounded-lg border bg-card p-2 transition hover:border-primary"><ExternalLink class="size-4" aria-hidden="true" /></a>
                    <button type="button" :aria-label="`Delete ${p.title}`" title="Delete project" class="ml-auto inline-flex items-center gap-1.5 rounded-lg border border-destructive/40 bg-card px-2.5 py-1.5 text-sm text-destructive transition hover:bg-destructive/10" @click="askDelete(p)"><Trash2 class="size-3.5" aria-hidden="true" />Delete</button>
                </div>
            </article>
        </TransitionGroup>

        <dialog ref="dialog" class="m-auto w-[min(24rem,90vw)] rounded-xl border bg-card p-6 text-card-foreground backdrop:bg-black/70">
            <h2 class="text-lg font-semibold">Delete “{{ target?.title }}”?</h2>
            <p class="mt-2 text-sm text-muted-foreground">This can’t be undone from this page.</p>
            <div class="mt-6 flex justify-end gap-2">
                <button type="button" class="rounded-md border px-4 py-2 text-sm" @click="dialog?.close()">Keep project</button>
                <button type="button" :disabled="deleting" class="rounded-md bg-destructive px-4 py-2 text-sm font-semibold text-background disabled:opacity-60" @click="deleteProject">{{ deleting ? 'Deleting…' : 'Delete project' }}</button>
            </div>
        </dialog>
    </div>
</template>

<style scoped>
.hero {
    background: radial-gradient(circle at 85% 0%, color-mix(in srgb, var(--primary) 16%, transparent), transparent 60%), var(--card);
    color: var(--foreground);
    border-left: 4px solid var(--primary);
}
.hero :deep(canvas) { position: absolute; inset: 0; width: 100%; height: 100%; pointer-events: none; }
.item-enter-active, .item-leave-active, .item-move { transition: opacity .25s, transform .25s; }
.item-enter-from, .item-leave-to { opacity: 0; transform: scale(.96); }
.item-leave-active { display: none; }
@media (prefers-reduced-motion: reduce) { .item-enter-active, .item-move { transition: none; } }
</style>