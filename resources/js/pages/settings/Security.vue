<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import SecurityController from '@/actions/App/Http/Controllers/Settings/SecurityController';
import InputError from '@/components/InputError.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import SettingsCard from '@/components/SettingsCard.vue';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { edit } from '@/routes/security';

// oxfmt-ignore
type Props = {
    passwordRules: string;
};

const props = defineProps<Props>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'Security settings', href: edit() }] },
});
</script>

<template>
    <Head title="Security settings" />
    <h1 class="sr-only">Security settings</h1>

    <div class="grid items-start gap-6 lg:grid-cols-3">
        <SettingsCard class="lg:col-span-2" title="Password" description="Use a long, unique password to keep your account secure.">
            <Form
                v-bind="SecurityController.update.form()"
                :options="{ preserveScroll: true }"
                reset-on-success
                :reset-on-error="['password', 'password_confirmation', 'current_password']"
                v-slot="{ errors, processing, recentlySuccessful }"
            >
                <div class="grid gap-4 px-5 py-4 sm:grid-cols-2 sm:px-6">
                    <div class="grid gap-2 sm:col-span-2">
                        <Label for="current_password">Current password</Label>
                        <PasswordInput id="current_password" name="current_password" class="h-10" autocomplete="current-password" />
                        <InputError :message="errors.current_password" />
                    </div>
                    <div class="grid content-start gap-2">
                        <Label for="password">New password</Label>
                        <PasswordInput id="password" name="password" class="h-10" autocomplete="new-password" :passwordrules="props.passwordRules" />
                        <InputError :message="errors.password" />
                    </div>
                    <div class="grid content-start gap-2">
                        <Label for="password_confirmation">Confirm new password</Label>
                        <PasswordInput id="password_confirmation" name="password_confirmation" class="h-10" autocomplete="new-password" :passwordrules="props.passwordRules" />
                        <InputError :message="errors.password_confirmation" />
                    </div>
                </div>
                <div class="flex items-center justify-end gap-4 border-t bg-muted/40 px-5 py-3 sm:px-6">
                    <p role="status" class="text-sm text-muted-foreground">{{ recentlySuccessful ? 'Password updated' : '' }}</p>
                    <Button :disabled="processing" class="bg-[var(--nav-accent)] font-semibold text-background hover:bg-[var(--nav-accent)]/90" data-test="update-password-button">
                        {{ processing ? 'Saving…' : 'Update password' }}
                    </Button>
                </div>
            </Form>
        </SettingsCard>
        <aside class="rounded-lg border bg-card p-5 shadow-md">
            <h2 class="font-semibold">Choosing a strong password</h2>
            <ul class="mt-3 list-disc space-y-2 pl-4 text-sm text-muted-foreground marker:text-[var(--nav-accent)]">
                <li>Make it long. A few unrelated words work well.</li>
                <li>Don’t reuse a password from another site.</li>
                <li>A password manager can create and remember it for you.</li>
            </ul>
        </aside>
    </div>
</template>