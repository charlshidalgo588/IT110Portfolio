<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import AuthShell from '@/components/AuthShell.vue';
import InputError from '@/components/InputError.vue';
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { login } from '@/routes';
import { email } from '@/routes/password';

defineProps<{
    status?: string;
}>();
</script>

<template>
    <Head title="Forgot password" />

    <AuthShell title="Forgot your password?" description="Enter your email and we’ll send you a reset link." :status="status">
        <Form v-bind="email.form()" v-slot="{ errors, processing }" class="grid gap-5">
            <div class="grid gap-2">
                <Label for="email">Email address</Label>
                <Input id="email" type="email" name="email" autocomplete="email" required v-focus placeholder="email@example.com" />
                <InputError :message="errors.email" />
            </div>

            <Button type="submit" :disabled="processing" data-test="email-password-reset-link-button">
                <Spinner v-if="processing" />
                {{ processing ? 'Sending…' : 'Send reset link' }}
            </Button>
        </Form>

        <p class="mt-6 text-center text-sm text-muted-foreground">
            Remembered it? <TextLink :href="login()">Back to log in</TextLink>
        </p>
    </AuthShell>
</template>