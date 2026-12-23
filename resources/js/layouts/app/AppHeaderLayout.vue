<script setup lang="ts">
import AppContent from '@/components/AppContent.vue';
import AppHeader from '@/components/AppHeader.vue';
import AppShell from '@/components/AppShell.vue';
import { Toaster } from '@/components/ui/sonner';
import type { BreadcrumbItem } from '@/types';

type Props = {
    breadcrumbs?: BreadcrumbItem[];
};

withDefaults(defineProps<Props>(), {
    breadcrumbs: () => [],
});
</script>

<template>
    <AppShell variant="header">
        <!-- Follows the light or dark theme -->
        <div
            class="sticky top-0 z-40 border-b bg-background text-foreground"
        >
            <AppHeader :breadcrumbs="breadcrumbs" />
        </div>

        <div class="flex w-full flex-1 flex-col bg-background">
            <AppContent variant="header">
                <div class="flex min-w-0 flex-1 flex-col">
                    <slot />
                </div>
            </AppContent>
        </div>

        <Toaster position="top-right" rich-colors close-button />
    </AppShell>
</template>