<script setup lang="ts">
import AppContent from '@/components/AppContent.vue';
import AppShell from '@/components/AppShell.vue';
import AppSidebar from '@/components/AppSidebar.vue';
import Breadcrumbs from '@/components/Breadcrumbs.vue';
import { SidebarTrigger } from '@/components/ui/sidebar';
import { Toaster } from '@/components/ui/sonner';
import type { BreadcrumbItem } from '@/types';
import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

type Props = {
    breadcrumbs?: BreadcrumbItem[];
};

const props = withDefaults(defineProps<Props>(), {
    breadcrumbs: () => [],
});

const page = usePage();

// Falls back to the address, so the top bar is never blank
const crumbs = computed<BreadcrumbItem[]>(() => {
    if (props.breadcrumbs.length) return props.breadcrumbs;
    const url = page.url.split('?')[0];
    const title = url.startsWith('/admin/projects') ? 'Projects' : 'Dashboard';
    return [{ title, href: url }];
});
</script>

<template>
    <AppShell variant="sidebar">
        <AppSidebar />
        <AppContent
            variant="sidebar"
            class="min-w-0 overflow-x-clip bg-background md:rounded-none!"
        >
            <header class="sticky top-0 z-20 flex h-16 shrink-0 items-center gap-3 border-b bg-background px-4 text-foreground md:px-6">
                <SidebarTrigger class="-ml-1" />
                <span class="h-5 w-px bg-border" aria-hidden="true" />
                <Breadcrumbs :breadcrumbs="crumbs" />
            </header>

            <div class="flex w-full min-w-0 flex-1 flex-col">
                <slot />
            </div>
        </AppContent>
        <Toaster position="top-right" rich-colors close-button />
    </AppShell>
</template>

<!-- Not scoped: these target elements inside the sidebar components -->
<style>
[data-slot='sidebar-wrapper'] {
    --sidebar-width: 13rem !important; /* default is 16rem */
}

/* Gold taken from the portfolio, brighter on dark */
:root {
    --nav-accent: #8c6610;
}
.dark {
    --nav-accent: #d4af47;
}

/* Pure white in light mode, including the area around an inset sidebar */
html:not(.dark) [data-slot='sidebar-wrapper'],
html:not(.dark) [data-sidebar='sidebar'] {
    background: #ffffff !important;
}
[data-sidebar='header'] {
    border-bottom: 1px solid var(--border);
    font-weight: 700;
}
[data-sidebar='footer'] {
    border-top: 1px solid var(--border);
}
[data-sidebar='group-label'] {
    font-weight: 600;
    color: var(--muted-foreground);
}
[data-sidebar='menu'] {
    gap: 0.125rem;
}
[data-sidebar='menu-button'] {
    border-radius: 6px !important;
    font-weight: 500;
}
[data-sidebar='menu-button']:hover {
    background: color-mix(in srgb, var(--foreground) 5%, transparent);
}
[data-sidebar='menu-button'][data-active='true'] {
    background: color-mix(in srgb, var(--nav-accent) 10%, transparent) !important;
    color: var(--foreground) !important;
    box-shadow: inset 3px 0 0 var(--nav-accent);
    font-weight: 700;
}
[data-sidebar='menu-button'][data-active='true'] svg {
    color: var(--nav-accent);
}

/* Icons: one size, lighter stroke, quiet until active */
[data-sidebar='menu-button'] > svg {
    width: 18px;
    height: 18px;
    stroke-width: 1.75;
}
[data-sidebar='menu-button']:not([data-active='true']) > svg {
    color: var(--muted-foreground);
}
[data-sidebar='menu-button']:hover > svg {
    color: var(--foreground);
}

/* Roomier rows when open; collapsed sizing is left alone */
[data-slot='sidebar'][data-state='expanded'] [data-sidebar='menu-button']:not([data-size='lg']) {
    height: 2.5rem;
    gap: 0.75rem;
    padding-inline: 0.75rem;
}

/* Keyboard focus stays clearly visible */
[data-sidebar='menu-button']:focus-visible {
    outline: 2px solid var(--nav-accent);
    outline-offset: -2px;
}

/* The sidebar panel and the gap that pushes the page must move together */
[data-slot='sidebar'] > div {
    transition-duration: 320ms !important;
    transition-timing-function: cubic-bezier(0.32, 0.72, 0, 1) !important;
}

@media (prefers-reduced-motion: reduce) {
    [data-slot='sidebar'] > div {
        transition: none !important;
    }
}
</style>