<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

const form = useForm({ name: '', email: '', body: '' });
const sent = ref(false);

function submit() {
    sent.value = false;
    form.post('/contact', {
        preserveScroll: true,
        onSuccess: () => {
            form.reset();
            sent.value = true;
        },
    });
}

const topics = [
    { title: 'Data and BI', text: 'Reports, dashboards and data cleanup.' },
    { title: 'Web development', text: 'A web app to replace manual work.' },
    { title: 'Project management', text: 'Planning and tracking a project.' },
];

const field = 'w-full rounded-lg border bg-background px-4 py-3 text-base font-normal outline-none transition focus:border-primary focus:ring-2 focus:ring-primary/30 aria-invalid:border-destructive';
</script>

<template>
    <section id="contact" class="scroll-mt-24 border-t pt-16 pb-6">
        <div class="grid gap-10 lg:grid-cols-[1fr_1.4fr] lg:gap-16">
            <div>
                <h2 class="text-3xl font-bold tracking-tight md:text-4xl">Let’s work together</h2>
                <p class="mt-4 max-w-md leading-7 text-muted-foreground">Have a project or a question? Tell me what you need and I’ll read your message in my inbox.</p>

                <ul class="mt-8 space-y-5 border-l-2 border-primary pl-5">
                    <li v-for="topic in topics" :key="topic.title">
                        <p class="font-semibold">{{ topic.title }}</p>
                        <p class="text-sm text-muted-foreground">{{ topic.text }}</p>
                    </li>
                </ul>

                <a href="https://github.com/charlshidalgo588" target="_blank" rel="noopener noreferrer" class="mt-8 inline-block text-sm font-semibold text-primary hover:underline">See my work on GitHub →</a>
            </div>

            <form class="grid content-start gap-6 rounded-2xl border bg-card p-6 shadow-lg shadow-black/5 sm:grid-cols-2 sm:p-8" @submit.prevent="submit" @input="sent = false">
                <label class="grid content-start gap-2 text-sm font-semibold">
                    Name
                    <input v-model="form.name" type="text" maxlength="100" autocomplete="name" placeholder="Your name" required :aria-invalid="Boolean(form.errors.name)" :class="field" />
                    <span v-if="form.errors.name" role="alert" class="font-normal text-destructive">{{ form.errors.name }}</span>
                </label>
                <label class="grid content-start gap-2 text-sm font-semibold">
                    Email address
                    <input v-model="form.email" type="email" maxlength="255" autocomplete="email" placeholder="you@example.com" required :aria-invalid="Boolean(form.errors.email)" :class="field" />
                    <span v-if="form.errors.email" role="alert" class="font-normal text-destructive">{{ form.errors.email }}</span>
                </label>
                <label class="grid gap-2 text-sm font-semibold sm:col-span-2">
                    Message
                    <textarea v-model="form.body" rows="7" maxlength="2000" placeholder="What can I help you with?" required :aria-invalid="Boolean(form.errors.body)" :class="field" />
                    <span class="flex justify-between gap-3 font-normal">
                        <span role="alert" class="text-destructive">{{ form.errors.body }}</span>
                        <span class="text-xs tabular-nums text-muted-foreground">{{ form.body.length }}/2000</span>
                    </span>
                </label>

                <p v-if="sent" role="status" class="rounded-lg border border-primary bg-primary/10 px-4 py-3 text-sm font-semibold sm:col-span-2">
                    ✓ Thank you! Your message was sent.
                </p>

                <button type="submit" :disabled="form.processing" class="rounded-lg bg-primary px-6 py-3 font-semibold text-primary-foreground transition hover:-translate-y-0.5 disabled:opacity-60 sm:col-span-2">
                    {{ form.processing ? 'Sending…' : 'Send message' }}
                </button>
            </form>
        </div>
    </section>
</template>