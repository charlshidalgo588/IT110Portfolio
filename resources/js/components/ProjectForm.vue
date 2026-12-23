<script setup lang="ts">
import '@/admin.css';
import Constellation from '@/components/Constellation.vue';
import ProjectCover from '@/components/ProjectCover.vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { CircleCheck, Circle, ImageUp, Trash2 } from '@lucide/vue';
import { computed, ref } from 'vue';

type Project = { id: number; title?: string; description?: string; category?: string; project_url?: string; image_url?: string | null };
const props = defineProps<{ project?: Project }>();
const editing = Boolean(props.project);
const heading = editing ? 'Edit project' : 'New project';
const suggestions = ['Web Development', 'Data Analysis', 'Business Intelligence', 'Mobile App', 'UI/UX Design'];

const values = ref({
    title: props.project?.title ?? '',
    description: props.project?.description ?? '',
    category: props.project?.category ?? '',
    project_url: props.project?.project_url ?? '',
});

const page = usePage();
const errors = computed(() => page.props.errors as Record<string, string>);
const errorsFor = (field: string) => (errors.value[field] ? [errors.value[field]] : []);
const saving = ref(false);

const photo = ref<File | null>(null);
const preview = ref(props.project?.image_url ?? '');
const removeImage = ref(false);
const photoError = ref('');
const inputKey = ref(0);
const dragging = ref(false);

function usePhoto(file?: File) {
    dragging.value = false;
    if (!file) return;
    photoError.value = !['image/jpeg', 'image/png', 'image/webp'].includes(file.type) ? 'Choose a JPG, PNG or WebP photo.'
        : file.size > 2 * 1024 * 1024 ? 'Choose a photo under 2 MB.' : '';
    if (photoError.value) return;
    photo.value = file;
    removeImage.value = false;
    preview.value = URL.createObjectURL(file);
}
function clearPhoto() {
    photo.value = null;
    preview.value = '';
    removeImage.value = true;
    inputKey.value++;
}

const checks = computed(() => [
    { label: 'Photo', done: Boolean(preview.value) },
    { label: 'Title', done: Boolean(values.value.title.trim()) },
    { label: 'Description of 80+ characters', done: values.value.description.trim().length >= 80 },
    { label: 'Category', done: Boolean(values.value.category.trim()) },
    { label: 'Project link', done: Boolean(values.value.project_url.trim()) },
]);
const score = computed(() => (checks.value.filter((c) => c.done).length / checks.value.length) * 100);

function submit() {
    const options = { forceFormData: true, onStart: () => (saving.value = true), onFinish: () => (saving.value = false) };
    const data = { ...values.value, image: photo.value };
    if (!props.project) return router.post('/admin/projects', data, options);
    router.post(`/admin/projects/${props.project.id}`, { ...data, remove_image: removeImage.value ? 1 : 0, _method: 'put' }, options);
}
function glow(event: PointerEvent) {
    const el = (event.target as HTMLElement).closest<HTMLElement>('.panel, .hero');
    if (!el) return;
    const box = el.getBoundingClientRect();
    el.style.setProperty('--x', `${event.clientX - box.left}px`);
    el.style.setProperty('--y', `${event.clientY - box.top}px`);
}
</script>

<template>
    <Head :title="heading">
        <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@600;700&display=swap" />
    </Head>
    <div class="admin mx-auto w-full max-w-6xl space-y-3 p-3 md:px-6" @pointermove="glow">
        <header class="hero enter relative flex flex-wrap items-center justify-between gap-3 overflow-hidden rounded-xl border px-5 py-3">
            <Constellation />
            <div class="relative z-10 min-w-0">
                <h1 class="display text-2xl font-bold break-words">{{ heading }}</h1>
                <p class="text-sm text-muted-foreground">{{ editing ? 'Update what visitors see.' : 'Add your latest work to your portfolio.' }}</p>
            </div>
            <Link href="/admin/projects" class="relative z-10 rounded-lg border bg-card px-3 py-1.5 text-sm font-semibold hover:border-primary">Back to projects</Link>
        </header>

        <div class="grid items-start gap-3 lg:grid-cols-3">
            <section class="panel enter project-form p-4 lg:col-span-2" style="animation-delay: 80ms">
                <p v-if="Object.keys(errors).length" role="alert" class="mb-3 text-sm text-destructive">Check the highlighted fields, then save again.</p>
                <FormKit v-model="values" type="form" :submit-label="saving ? 'Saving…' : editing ? 'Save changes' : 'Save project'" :submit-attrs="{ disabled: saving }" @submit="submit">
                    <div class="grid gap-x-4 sm:grid-cols-2">
                        <FormKit type="text" name="title" label="Title" placeholder="Sales dashboard" validation="required|length:1,255" :errors="errorsFor('title')" />
                        <FormKit type="text" name="category" label="Category" list="category-options" placeholder="Data Analysis" validation="required|length:1,255" :errors="errorsFor('category')" />
                    </div>
                    <datalist id="category-options"><option v-for="s in suggestions" :key="s" :value="s" /></datalist>
                    <FormKit type="textarea" name="description" :label="`Description (${values.description.trim().length} characters, aim for 80+)`" rows="3" placeholder="What did you build or analyze, and what was your part?" validation="required" :errors="errorsFor('description')" />
                    <div class="grid gap-x-4 sm:grid-cols-2">
                        <FormKit type="url" name="project_url" label="Project URL (optional)" placeholder="https://example.com" validation="url" :errors="errorsFor('project_url')" />
                        <div class="mb-3">
                            <span class="mb-1.5 block text-sm font-semibold">Photo (optional, 2 MB max)</span>
                            <label class="drop flex cursor-pointer items-center justify-center gap-2 rounded-lg border-2 border-dashed px-3 py-2 text-sm transition hover:border-primary hover:bg-accent" :class="dragging ? 'border-primary bg-accent' : ''" @dragover.prevent="dragging = true" @dragleave="dragging = false" @drop.prevent="usePhoto($event.dataTransfer?.files[0])">
                                <ImageUp class="size-4 shrink-0 text-primary" aria-hidden="true" />
                                <span class="truncate">{{ photo?.name ?? (preview ? 'Replace photo' : 'Drop or choose a photo') }}</span>
                                <input :key="inputKey" type="file" accept="image/jpeg,image/png,image/webp" class="sr-only" @change="usePhoto(($event.target as HTMLInputElement).files?.[0])" />
                            </label>
                        </div>
                    </div>
                    <p v-if="photoError || errors.image" role="alert" class="mb-2 text-sm text-destructive">{{ photoError || errors.image }}</p>
                </FormKit>
            </section>

            <aside class="enter space-y-3" style="animation-delay: 160ms">
                <div class="panel group overflow-hidden">
                    <div class="h-28">
                        <img v-if="preview" :src="preview" alt="Project photo preview" class="size-full object-cover" />
                        <ProjectCover v-else :category="values.category" />
                    </div>
                    <div class="p-3">
                        <h2 class="truncate font-semibold">{{ values.title || 'Your project title' }}</h2>
                        <p class="truncate text-sm text-muted-foreground">{{ values.description || 'Your description appears here as you type.' }}</p>
                        <button v-if="preview" type="button" class="mt-2 inline-flex items-center gap-1.5 text-sm text-destructive hover:underline" @click="clearPhoto"><Trash2 class="size-3.5" aria-hidden="true" />Remove photo</button>
                    </div>
                </div>

                <div class="panel p-3">
                    <p class="flex justify-between font-semibold"><span>Listing strength</span><span class="tabular-nums">{{ score }}%</span></p>
                    <span class="mt-2 block h-2 rounded bg-muted"><span class="block h-2 rounded bg-primary transition-all duration-500" :style="{ width: `${score}%` }" /></span>
                    <ul class="mt-2 grid grid-cols-2 gap-x-3 gap-y-1 text-xs">
                        <li v-for="c in checks" :key="c.label" class="flex items-center gap-2" :class="c.done ? '' : 'text-muted-foreground'">
                            <component :is="c.done ? CircleCheck : Circle" class="size-4 shrink-0" :class="c.done ? 'text-primary' : ''" aria-hidden="true" />
                            {{ c.label }}<span class="sr-only">{{ c.done ? ', done' : ', missing' }}</span>
                        </li>
                    </ul>
                </div>
            </aside>
        </div>
    </div>
</template>

<style scoped>
.hero {
    background: radial-gradient(circle at 85% 0%, color-mix(in srgb, var(--primary) 16%, transparent), transparent 60%), var(--card);
    color: var(--foreground);
    border-left: 4px solid var(--primary);
}
.hero :deep(canvas) { position: absolute; inset: 0; width: 100%; height: 100%; pointer-events: none; }
.drop:focus-within { outline: 2px solid var(--primary); outline-offset: 2px; }
.project-form :deep(.formkit-outer), .project-form :deep(.formkit-wrapper) { max-width: none; }
.project-form :deep(.formkit-outer) { margin-bottom: .9rem; }
.project-form :deep(.formkit-label) { display: block; margin-bottom: .35rem; font-size: .875rem; font-weight: 600; }
.project-form :deep(.formkit-inner) { max-width: none; border: 1px solid var(--input); border-radius: .5rem; background: var(--background); box-shadow: none; }
.project-form :deep(.formkit-inner:focus-within) { border-color: var(--primary); box-shadow: 0 0 0 3px color-mix(in srgb, var(--primary) 20%, transparent); }
.project-form :deep(.formkit-input:is(input, textarea)) { width: 100%; border: 0; background: transparent; padding: .65rem .75rem; font-size: .9rem; color: var(--foreground); outline: none; }
.project-form :deep(.formkit-messages) { list-style: none; padding: 0; font-size: .8rem; color: var(--destructive); }
.project-form :deep(button[type='submit']) { cursor: pointer; border: 0; border-radius: .5rem; background: var(--primary); padding: .65rem 1.5rem; font-weight: 600; color: var(--primary-foreground); }
.project-form :deep(button[type='submit']:disabled) { opacity: .6; cursor: wait; }
</style>