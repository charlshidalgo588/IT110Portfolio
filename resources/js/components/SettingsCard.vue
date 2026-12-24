<script setup lang="ts">
defineProps<{ title: string; description: string }>();
</script>

<template>
    <section class="w-full overflow-hidden rounded-lg border bg-card text-card-foreground shadow-md">
        <header class="px-5 pt-4 sm:px-6">
            <h2 class="text-2xl font-bold uppercase" style="font-family: var(--font-display, 'Barlow Condensed', sans-serif)">{{ title }}</h2>
            <span class="mt-1 block h-1 w-14 bg-[var(--nav-accent)]" aria-hidden="true" />
            <p class="mt-2 text-sm text-muted-foreground">{{ description }}</p>
        </header>
        <slot />
    </section>
</template>