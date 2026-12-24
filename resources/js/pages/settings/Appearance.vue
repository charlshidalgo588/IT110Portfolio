<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { Check, Monitor, Moon, Sun } from '@lucide/vue';
import SettingsCard from '@/components/SettingsCard.vue';
import { useAppearance } from '@/composables/useAppearance';
import { edit } from '@/routes/appearance';

defineOptions({
    layout: { breadcrumbs: [{ title: 'Appearance settings', href: edit() }] },
});

const { appearance, updateAppearance } = useAppearance();

const options = [
    { value: 'light', title: 'Light', hint: 'Bright and clear', icon: Sun, panes: ['light'] },
    { value: 'dark', title: 'Dark', hint: 'Easier on the eyes at night', icon: Moon, panes: ['dark'] },
    { value: 'system', title: 'System', hint: 'Matches your device', icon: Monitor, panes: ['light', 'dark half'] },
] as const;

// Pause transitions while the theme swaps, so everything changes at once.
function choose(value: 'light' | 'dark' | 'system') {
    const root = document.documentElement;
    root.classList.add('theme-switching');
    updateAppearance(value);
    requestAnimationFrame(() => requestAnimationFrame(() => root.classList.remove('theme-switching')));
}
</script>

<template>
    <Head title="Appearance settings" />
    <h1 class="sr-only">Appearance settings</h1>

    <SettingsCard title="Appearance" description="Choose how the admin panel looks.">
        <fieldset class="grid gap-4 p-5 sm:grid-cols-3 sm:p-6">
            <legend class="sr-only">Theme</legend>
            <label
                v-for="o in options"
                :key="o.value"
                class="option cursor-pointer overflow-hidden rounded-xl border-2 hover:shadow-lg has-focus-visible:outline-2 has-focus-visible:outline-offset-2 has-focus-visible:outline-[var(--nav-accent)]"
                :class="appearance === o.value ? 'selected border-[var(--nav-accent)]' : 'border-border'"
            >
                <input type="radio" name="theme" class="sr-only" :value="o.value" :checked="appearance === o.value" @change="choose(o.value)" />

                <!-- Miniature of the dashboard in that theme -->
                <div class="relative h-36" aria-hidden="true">
                    <div v-for="pane in o.panes" :key="pane" class="pane" :class="pane">
                        <div class="side"><i /><i /><i /></div>
                        <div class="main">
                            <div class="title" />
                            <div class="chart"><b style="height: 35%" /><b style="height: 60%" /><b style="height: 45%" /><b style="height: 90%" /></div>
                        </div>
                    </div>
                </div>

                <div class="flex items-center gap-3 border-t p-3">
                    <component :is="o.icon" class="size-5 shrink-0 text-[var(--nav-accent)]" aria-hidden="true" />
                    <span class="min-w-0 flex-1">
                        <span class="block text-sm font-semibold">{{ o.title }}</span>
                        <span class="block text-xs text-muted-foreground">{{ o.hint }}</span>
                    </span>
                    <span v-if="appearance === o.value" class="flex size-5 shrink-0 items-center justify-center rounded-full bg-[var(--nav-accent)] text-background" aria-hidden="true">
                        <Check class="size-3" />
                    </span>
                </div>
            </label>
        </fieldset>
    </SettingsCard>
</template>

<style scoped>
.option { transition: transform 200ms ease, box-shadow 200ms ease; }
.option:hover { transform: translateY(-3px); }

/* Fixed colours: each preview keeps its own theme */
.pane { position: absolute; inset: 0; display: flex; --bg: #f4f5f8; --card: #fff; --line: #d9dade; --gold: #8c6610; background: var(--bg); }
.pane.dark { --bg: #0f1012; --card: #1c1d21; --line: #3a3b40; --gold: #d4af47; }
.pane.half { clip-path: polygon(62% 0, 100% 0, 100% 100%, 38% 100%); }
.side { display: flex; flex-direction: column; gap: 6px; width: 22%; padding: 10px 8px; background: var(--card); }
.side i { height: 6px; border-radius: 3px; background: var(--line); }
.side i:first-child { background: var(--gold); }
.main { display: flex; flex: 1; flex-direction: column; gap: 8px; padding: 10px; }
.title { width: 55%; height: 8px; border-radius: 4px; background: var(--line); }
.chart { display: flex; flex: 1; align-items: flex-end; gap: 8px; padding: 10px; border-radius: 6px; background: var(--card); }
.chart b { flex: 1; border-radius: 3px 3px 0 0; background: var(--gold); transform-origin: bottom; }

/* Bars rise when a card is picked or hovered */
.selected .chart b, .option:hover .chart b { animation: rise 500ms ease-out; }
@keyframes rise { from { transform: scaleY(0.2); } }

@media (prefers-reduced-motion: reduce) {
    .option, .option:hover { transition: none; transform: none; }
    .chart b { animation: none !important; }
}
</style>