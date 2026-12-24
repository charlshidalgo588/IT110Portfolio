<script setup lang="ts">
import { Form, Head, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import ProfileController from '@/actions/App/Http/Controllers/Settings/ProfileController';
import DeleteUser from '@/components/DeleteUser.vue';
import InputError from '@/components/InputError.vue';
import SettingsCard from '@/components/SettingsCard.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { edit } from '@/routes/profile';

defineOptions({
    layout: { breadcrumbs: [{ title: 'Profile settings', href: edit() }] },
});

const page = usePage();
const user = computed(() => page.props.auth.user);
</script>

<template>
    <Head title="Profile settings" />
    <h1 class="sr-only">Profile settings</h1>

    <div class="grid items-start gap-6 lg:grid-cols-3">
        <SettingsCard class="lg:col-span-2" title="Profile" description="Update your name and email address.">
            <Form v-bind="ProfileController.update.form()" :options="{ preserveScroll: true }" v-slot="{ errors, processing, recentlySuccessful }">
                <div class="grid gap-5 p-5 sm:p-6">
                    <div class="grid gap-2">
                        <Label for="name">Name</Label>
                        <Input id="name" name="name" class="h-10" :default-value="user.name" required autocomplete="name" placeholder="Full name" :aria-invalid="!!errors.name" />
                        <InputError :message="errors.name" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="email">Email address</Label>
                        <Input id="email" type="email" name="email" class="h-10" :default-value="user.email" required autocomplete="username" placeholder="Email address" :aria-invalid="!!errors.email" />
                        <InputError :message="errors.email" />
                    </div>
                </div>
                <div class="flex items-center justify-end gap-4 border-t bg-muted/40 px-5 py-4 sm:px-6">
                    <p role="status" class="text-sm text-muted-foreground">{{ recentlySuccessful ? 'Profile saved' : '' }}</p>
                    <Button :disabled="processing" class="bg-[var(--nav-accent)] font-semibold text-background hover:bg-[var(--nav-accent)]/90" data-test="update-profile-button">
                        {{ processing ? 'Saving…' : 'Save profile' }}
                    </Button>
                </div>
            </Form>
        </SettingsCard>

        <aside class="grid gap-6">
            <div class="flex items-center gap-4 rounded-lg border bg-card p-5 shadow-md">
                <span class="flex size-14 shrink-0 items-center justify-center rounded-full bg-[var(--nav-accent)]/15 text-xl font-bold text-[var(--nav-accent)]" aria-hidden="true">{{ user.name.charAt(0).toUpperCase() }}</span>
                <div class="min-w-0">
                    <p class="truncate font-semibold">{{ user.name }}</p>
                    <p class="truncate text-sm text-muted-foreground">{{ user.email }}</p>
                </div>
            </div>
            <DeleteUser />
        </aside>
    </div>
</template>