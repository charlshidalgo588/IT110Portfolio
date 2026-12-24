<script setup lang="ts">
import AppContent from '@/components/AppContent.vue';
import AppShell from '@/components/AppShell.vue';
import AppSidebar from '@/components/AppSidebar.vue';
import Breadcrumbs from '@/components/Breadcrumbs.vue';
import SidebarToggle from '@/components/SidebarToggle.vue';
import { Toaster } from '@/components/ui/sonner';
import { useAppearance } from '@/composables/useAppearance';
import type { BreadcrumbItem } from '@/types';
import { Link, usePage } from '@inertiajs/vue3';
import { ExternalLink, Inbox, Moon, Sun } from '@lucide/vue';
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';

type Props = {
    breadcrumbs?: BreadcrumbItem[];
};

const props = withDefaults(defineProps<Props>(), {
    breadcrumbs: () => [],
});

const page = usePage();
const unread = computed(() => Number(page.props.unreadMessages ?? 0));
const onInbox = computed(() => page.url.startsWith('/admin/messages'));

// Build the title trail from the address when a page doesn't give one.
const crumbs = computed<BreadcrumbItem[]>(() => {
    if (props.breadcrumbs.length) return props.breadcrumbs;
    const url = page.url.split('?')[0];
    if (url.startsWith('/admin/messages')) return [{ title: 'Inbox', href: '/admin/messages' }];
    if (url.startsWith('/admin/projects')) {
        const trail = [{ title: 'Projects', href: '/admin/projects' }];
        if (url.endsWith('/create')) trail.push({ title: 'New project', href: url });
        if (url.endsWith('/edit')) trail.push({ title: 'Edit project', href: url });
        return trail;
    }
    return [{ title: 'Dashboard', href: url }];
});

// The header only gets its line once content has scrolled under it.
const scrolled = ref(false);
function onScroll() {
    scrolled.value = window.scrollY > 4;
}
onMounted(() => {
    onScroll();
    window.addEventListener('scroll', onScroll, { passive: true });
});
onBeforeUnmount(() => window.removeEventListener('scroll', onScroll));

const { updateAppearance } = useAppearance();
function toggleTheme() {
    const root = document.documentElement;
    root.classList.add('theme-switching');
    updateAppearance(root.classList.contains('dark') ? 'light' : 'dark');
    requestAnimationFrame(() => requestAnimationFrame(() => root.classList.remove('theme-switching')));
}

const action = 'relative flex size-9 shrink-0 items-center justify-center rounded-lg text-muted-foreground transition-colors hover:bg-foreground/5 hover:text-foreground focus-visible:outline-2 focus-visible:outline-[var(--nav-accent)]';
</script>

<template>
    <AppShell variant="sidebar">
        <a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-50 focus:rounded-lg focus:border focus:bg-background focus:px-3 focus:py-2 focus:text-sm focus:font-semibold">Skip to content</a>
        <AppSidebar />
        <AppContent variant="sidebar" class="min-w-0 overflow-x-clip bg-background md:rounded-none!">
            <header
                class="sticky top-0 z-20 flex h-14 shrink-0 items-center gap-3 border-b px-4 text-foreground transition-[border-color,background-color,box-shadow] duration-200 motion-reduce:transition-none md:px-6"
                :class="scrolled ? 'border-border bg-background/85 shadow-xs backdrop-blur-md' : 'border-transparent bg-background'"
            >
                <SidebarToggle />
                <span class="h-4 w-px bg-border" aria-hidden="true" />
                <div class="min-w-0 flex-1 overflow-hidden">
                    <Breadcrumbs :breadcrumbs="crumbs" />
                </div>

                <div class="flex items-center gap-1">
                    <a href="/" target="_blank" rel="noopener" :class="action" class="sm:w-auto sm:gap-2 sm:px-3" aria-label="View portfolio" title="View portfolio">
                        <ExternalLink class="size-4" aria-hidden="true" />
                        <span class="hidden text-sm font-medium sm:inline">View portfolio</span>
                    </a>
                    <Link href="/admin/messages" :class="[action, onInbox && 'bg-[var(--nav-accent)]/10 !text-[var(--nav-accent)]']" :aria-label="`Inbox, ${unread} unread`" :aria-current="onInbox ? 'page' : undefined" title="Inbox">
                        <Inbox class="size-4" aria-hidden="true" />
                        <span v-if="unread" class="absolute -top-0.5 -right-0.5 min-w-4 rounded-full bg-[var(--nav-accent)] px-1 text-center text-[10px] leading-4 font-bold text-background ring-2 ring-background" aria-hidden="true">{{ unread > 9 ? '9+' : unread }}</span>
                    </Link>
                    <button type="button" :class="action" aria-label="Switch between light and dark mode" title="Light / dark mode" @click="toggleTheme">
                        <Moon class="size-4 dark:hidden" aria-hidden="true" />
                        <Sun class="hidden size-4 dark:block" aria-hidden="true" />
                    </button>
                </div>
            </header>

            <div id="main-content" tabindex="-1" class="flex w-full min-w-0 flex-1 scroll-mt-14 flex-col outline-none">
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
    border-radius: 8px !important;
    font-weight: 500;
    transition: background-color 120ms ease, color 120ms ease;
}
[data-sidebar='menu-button']:hover {
    background: color-mix(in srgb, var(--foreground) 6%, transparent);
}
[data-sidebar='menu-button'][data-active='true'] {
    background: color-mix(in srgb, var(--nav-accent) 12%, transparent) !important;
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
[data-sidebar='menu-button']:not([data-active='true']):hover > svg {
    color: var(--foreground);
}

/* Compact rows when open; collapsed sizing is left alone */
[data-slot='sidebar'][data-state='expanded'] [data-sidebar='menu-button']:not([data-size='lg']) {
    height: 2.25rem;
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
    transition-duration: 220ms !important;
    transition-timing-function: cubic-bezier(0.32, 0.72, 0, 1) !important;
}

/* Labels fade instead of snapping while the sidebar opens and closes */
a[data-sidebar='menu-button'] > span {
    transition: opacity 160ms ease;
}
[data-sidebar='group-label'] {
    transition: margin 220ms cubic-bezier(0.32, 0.72, 0, 1), opacity 160ms ease;
}
[data-slot='sidebar'][data-state='collapsed'] a[data-sidebar='menu-button'] > span {
    opacity: 0;
}

/* FIX: a hidden group label slides up over the item above it
   ("Content" covers "Dashboard"), so it must not catch the mouse */
[data-slot='sidebar'][data-state='collapsed'] [data-sidebar='group-label'] {
    pointer-events: none;
}

@media (prefers-reduced-motion: reduce) {
    a[data-sidebar='menu-button'] > span,
    [data-sidebar='group-label'],
    [data-sidebar='menu-button'],
    [data-slot='sidebar'] > div {
        transition: none !important;
    }
}

.theme-switching *, .theme-switching *::before, .theme-switching *::after { transition: none !important; }
</style>