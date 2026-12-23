
import { plugin, defaultConfig } from '@formkit/vue';
import { createInertiaApp } from '@inertiajs/vue3';
import type { DefineComponent } from 'vue';

import { initializeTheme } from '@/composables/useAppearance';
import AppLayout from '@/layouts/AppLayout.vue';
import AuthLayout from '@/layouts/AuthLayout.vue';
import SettingsLayout from '@/layouts/settings/Layout.vue';
import { initializeFlashToast } from '@/lib/flashToast';

const appName = import.meta.env.VITE_APP_NAME || 'Laravel';

void createInertiaApp({
    title: (title) => (title ? `${title} - ${appName}` : appName),

    // Find and load the requested Vue page.
    resolve: async (name) => {
        const pages = import.meta.glob<DefineComponent>(
            './pages/**/*.vue',
        );

        const page = pages[`./pages/${name}.vue`];

        if (!page) {
            throw new Error(`Page not found: ${name}`);
        }

        return await page();
    },

    // Apply the appropriate layout.
    layout: (name) => {
    switch (true) {
        case name === 'Welcome':
        case name === 'Portfolio':
            return null;

        case name.startsWith('auth/'):
            return AuthLayout;

        case name.startsWith('settings/'):
            return [AppLayout, SettingsLayout];

        default:
            return AppLayout;
        }
    },

    // Register Vue plugins and directives.
    withApp: (app) => {
        app.use(plugin, defaultConfig);

        app.directive('focus', {
            mounted: (el: HTMLElement, shouldFocus) => {
                if (shouldFocus.value !== false) {
                    el.focus();
                }
            },
        });
    },

    progress: {
        color: '#4B5563',
    },
});

// Initialize light / dark mode.
initializeTheme();

// Initialize flash toast notifications.
initializeFlashToast();
