<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { Palette, ShieldCheck, UserRound } from '@lucide/vue';
import { edit as appearance } from '@/routes/appearance';
import { edit as profile } from '@/routes/profile';
import { edit as security } from '@/routes/security';

const page = usePage();
const tabs = [
    { title: 'Profile', href: profile().url, icon: UserRound },
    { title: 'Security', href: security().url, icon: ShieldCheck },
    { title: 'Appearance', href: appearance().url, icon: Palette },
];
const isActive = (href: string) => page.url.split('?')[0] === href;
</script>

<template>
    <div class="mx-auto w-full max-w-6xl px-4 py-4 md:px-8">
        <p class="text-3xl font-bold uppercase" style="font-family: var(--font-display, 'Barlow Condensed', sans-serif)">Settings</p>

        <nav aria-label="Settings" class="mt-2 mb-4 flex gap-1 overflow-x-auto border-b">
            <Link
                v-for="tab in tabs"
                :key="tab.href"
                :href="tab.href"
                :aria-current="isActive(tab.href) ? 'page' : undefined"
                class="flex shrink-0 items-center gap-2 border-b-2 px-4 py-2.5 text-sm font-semibold focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-[var(--nav-accent)]"
                :class="isActive(tab.href) ? 'border-[var(--nav-accent)] text-foreground' : 'border-transparent text-muted-foreground hover:text-foreground'"
            >
                <component :is="tab.icon" class="size-4" aria-hidden="true" />
                {{ tab.title }}
            </Link>
        </nav>

        <slot />
    </div>
</template>