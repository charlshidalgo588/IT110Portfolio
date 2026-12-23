<script setup lang="ts">
import AppLogo from '@/components/AppLogo.vue';
import NavUser from '@/components/NavUser.vue';
import {
    Sidebar, SidebarContent, SidebarFooter, SidebarGroup, SidebarGroupLabel,
    SidebarHeader, SidebarMenu, SidebarMenuButton, SidebarMenuItem,
} from '@/components/ui/sidebar';
import { dashboard } from '@/routes';
import { Link, usePage } from '@inertiajs/vue3';
import { ExternalLink, FolderKanban, FolderPlus, LayoutDashboard } from '@lucide/vue';
import { computed } from 'vue';

const page = usePage();
const path = computed(() => page.url.split('?')[0]);

const groups = [
    { label: 'Overview', items: [{ title: 'Dashboard', href: dashboard().url, icon: LayoutDashboard }] },
    {
        label: 'Content',
        items: [
            { title: 'Projects', href: '/admin/projects', icon: FolderKanban },
            { title: 'New project', href: '/admin/projects/create', icon: FolderPlus },
        ],
    },
];

// "Projects" stays active on edit pages, but not on the create page
const isActive = (href: string) =>
    path.value === href ||
    (href === '/admin/projects' && path.value.startsWith(`${href}/`) && !path.value.endsWith('/create'));
</script>

<template>
    <Sidebar collapsible="icon" variant="sidebar">
        <SidebarHeader class="h-16 justify-center">
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton size="lg" as-child>
                        <Link :href="dashboard().url"><AppLogo /></Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarHeader>

        <SidebarContent class="pt-2">
            <SidebarGroup v-for="group in groups" :key="group.label">
                <SidebarGroupLabel>{{ group.label }}</SidebarGroupLabel>
                <SidebarMenu>
                    <SidebarMenuItem v-for="item in group.items" :key="item.href">
                        <SidebarMenuButton as-child :is-active="isActive(item.href)" :tooltip="item.title">
                            <Link :href="item.href" :aria-current="isActive(item.href) ? 'page' : undefined">
                                <component :is="item.icon" />
                                <span>{{ item.title }}</span>
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarGroup>

            <SidebarGroup class="mt-auto">
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton as-child tooltip="View portfolio">
                            <a href="/" target="_blank" rel="noopener">
                                <ExternalLink />
                                <span>View portfolio</span>
                            </a>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarGroup>
        </SidebarContent>

        <SidebarFooter>
            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>