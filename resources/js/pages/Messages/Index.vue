<script setup lang="ts">
import '@/admin.css';
import { Head, router } from '@inertiajs/vue3';
import { ChevronDown, Mail, Search } from '@lucide/vue';
import { computed, ref } from 'vue';

type Message = { id: number; name: string; email: string; body: string; read_at: string | null; created_at: string };
const props = defineProps<{ messages: Message[] }>();

const filter = ref<'all' | 'unread'>('all');
const query = ref('');
const openId = ref<number | null>(null);
const busy = ref<number | null>(null);

const unread = computed(() => props.messages.filter((m) => !m.read_at).length);
const shown = computed(() => {
    const term = query.value.trim().toLowerCase();
    return props.messages.filter((m) =>
        // Keep the open message visible after it is marked as read.
        (filter.value === 'all' || !m.read_at || m.id === openId.value) &&
        `${m.name} ${m.email} ${m.body}`.toLowerCase().includes(term));
});

const toggle = (id: number) => (openId.value = openId.value === id ? null : id);
function setFilter(value: 'all' | 'unread') {
    filter.value = value;
    openId.value = null;
}
function markAsRead(message: Message) {
    router.patch(`/admin/messages/${message.id}/read`, {}, {
        preserveScroll: true,
        preserveState: true,
        onStart: () => (busy.value = message.id),
        onFinish: () => (busy.value = null),
    });
}
const date = (value: string) => new Date(value).toLocaleString('en', { dateStyle: 'medium', timeStyle: 'short' });
</script>

<template>
    <Head title="Inbox" />

    <div class="admin mx-auto w-full max-w-6xl space-y-4 p-3 md:px-6">
        <header class="panel flex flex-wrap items-center justify-between gap-4 p-5">
            <div>
                <h1 class="text-2xl font-bold">Inbox</h1>
                <p class="text-sm text-muted-foreground" aria-live="polite">{{ unread }} unread of {{ messages.length }}</p>
            </div>
            <div class="flex w-full flex-wrap items-center gap-2 sm:w-auto">
                <label class="relative min-w-0 flex-1 sm:w-64">
                    <Search class="absolute top-2.5 left-3 size-4 text-muted-foreground" aria-hidden="true" />
                    <input v-model="query" type="search" aria-label="Search messages" placeholder="Search messages" class="w-full rounded-lg border bg-background py-2 pr-3 pl-9 text-sm outline-none focus:border-primary" />
                </label>
                <button v-for="f in (['all', 'unread'] as const)" :key="f" type="button" :aria-pressed="filter === f" class="rounded-lg border px-4 py-2 text-sm font-semibold capitalize hover:border-primary" :class="filter === f ? 'border-primary bg-primary text-primary-foreground' : ''" @click="setFilter(f)">
                    {{ f }}
                </button>
            </div>
        </header>

        <p v-if="!shown.length" class="panel p-10 text-center text-muted-foreground">
            {{ !messages.length ? 'No messages yet.' : query ? 'No messages match your search.' : 'You have read all your messages.' }}
        </p>

        <ul v-else class="space-y-2">
            <li v-for="m in shown" :key="m.id" class="panel overflow-hidden" :class="m.read_at ? '' : 'border-l-4 border-l-primary'">
                <button type="button" :aria-expanded="openId === m.id" :aria-controls="`message-${m.id}`" class="flex w-full items-center gap-3 p-4 text-left hover:bg-muted/50" @click="toggle(m.id)">
                    <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-muted font-bold text-primary" aria-hidden="true">{{ m.name.charAt(0).toUpperCase() }}</span>
                    <span class="min-w-0 flex-1">
                        <span class="flex flex-wrap items-center gap-x-2">
                            <span class="break-all" :class="m.read_at ? 'font-medium' : 'font-bold'">{{ m.name }}</span>
                            <span v-if="!m.read_at" class="rounded-full bg-primary px-2 py-0.5 text-xs font-semibold text-primary-foreground">New</span>
                            <time class="ml-auto text-xs text-muted-foreground">{{ date(m.created_at) }}</time>
                        </span>
                        <span v-if="openId !== m.id" class="mt-1 line-clamp-1 text-sm break-all text-muted-foreground">{{ m.body }}</span>
                        <span v-else class="mt-1 block text-sm break-all text-muted-foreground">{{ m.email }}</span>
                    </span>
                    <ChevronDown class="size-4 shrink-0 transition-transform" :class="openId === m.id ? 'rotate-180' : ''" aria-hidden="true" />
                </button>

                <div v-if="openId === m.id" :id="`message-${m.id}`" class="border-t px-4 py-4 sm:pl-17">
                    <p class="max-w-3xl leading-7 break-words whitespace-pre-line">{{ m.body }}</p>
                    <div class="mt-5 flex flex-wrap gap-2">
                        <a :href="`mailto:${m.email}`" class="inline-flex items-center gap-2 rounded-lg bg-primary px-4 py-2 text-sm font-semibold text-primary-foreground">
                            <Mail class="size-4" aria-hidden="true" />Reply by email
                        </a>
                        <button v-if="!m.read_at" type="button" :disabled="busy === m.id" class="rounded-lg border px-4 py-2 text-sm font-semibold hover:border-primary disabled:opacity-60" @click="markAsRead(m)">
                            Mark as read
                        </button>
                    </div>
                </div>
            </li>
        </ul>
    </div>
</template>