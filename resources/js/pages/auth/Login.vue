<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import { ref } from 'vue';
import AuthShell from '@/components/AuthShell.vue';
import InputError from '@/components/InputError.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { store } from '@/routes/login';
import { request } from '@/routes/password';

defineProps<{
    status?: string;
    canResetPassword: boolean;
}>();

const capsLock = ref(false);
function checkCaps(event: KeyboardEvent) {
    capsLock.value = event.getModifierState?.('CapsLock') ?? false;
}
</script>

<template>
    <Head title="Log in" />

    <AuthShell title="Log in to your account" description="Sign in to manage your portfolio projects" :status="status">
        <Form v-bind="store.form()" :reset-on-success="['password']" v-slot="{ errors, processing }" class="grid gap-5">
            <div class="grid gap-2">
                <Label for="email">Email address</Label>
                <Input id="email" type="email" name="email" required v-focus autocomplete="email" placeholder="email@example.com" />
                <InputError :message="errors.email" />
            </div>

            <div class="grid gap-2" @keydown="checkCaps" @keyup="checkCaps">
                <Label for="password">Password</Label>
                <PasswordInput id="password" name="password" required autocomplete="current-password" placeholder="Password" />
                <p v-if="capsLock" role="status" class="text-sm font-medium text-primary">Caps Lock is on.</p>
                <InputError :message="errors.password" />
                <TextLink v-if="canResetPassword" :href="request()" class="justify-self-end text-sm">Forgot your password?</TextLink>
            </div>

            <Label for="remember" class="flex items-center gap-3">
                <Checkbox id="remember" name="remember" />
                <span>Remember me</span>
            </Label>

            <Button type="submit" :disabled="processing" data-test="login-button">
                <Spinner v-if="processing" />
                {{ processing ? 'Logging in…' : 'Log in' }}
            </Button>
        </Form>
    </AuthShell>
</template>