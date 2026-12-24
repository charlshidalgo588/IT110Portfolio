<script setup lang="ts">
import { useSidebar } from '@/components/ui/sidebar';
import { Menu, PanelLeftClose, PanelLeftOpen } from '@lucide/vue';
import { computed } from 'vue';

const { isMobile, state, toggleSidebar } = useSidebar();
const open = computed(() => state.value === 'expanded');
const label = computed(() => (isMobile.value ? 'Open menu' : open.value ? 'Close sidebar' : 'Open sidebar'));
</script>

<template>
    <button
        type="button"
        class="flex size-9 shrink-0 items-center justify-center rounded-lg border hover:border-[var(--nav-accent)] hover:text-[var(--nav-accent)] focus-visible:outline-2 focus-visible:outline-[var(--nav-accent)]"
        :aria-label="label"
        :aria-expanded="isMobile ? undefined : open"
        :title="isMobile ? label : `${label} (Ctrl+B)`"
        @click="toggleSidebar"
    >
        <Menu v-if="isMobile" class="size-4" aria-hidden="true" />
        <PanelLeftClose v-else-if="open" class="size-4" aria-hidden="true" />
        <PanelLeftOpen v-else class="size-4" aria-hidden="true" />
    </button>
</template>