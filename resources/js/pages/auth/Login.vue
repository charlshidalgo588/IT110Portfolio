<script setup lang="ts">
import { Form, Head, router } from '@inertiajs/vue3';
import { onBeforeUnmount, ref } from 'vue';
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

// Show our own pop-up when a signed-in account isn't the owner (403).
const denied = ref<HTMLDialogElement>();
const stopListening = router.on('httpException', (event) => {
    if (event.detail.response.status !== 403) return;
    event.preventDefault();
    denied.value?.showModal();
});
onBeforeUnmount(stopListening);

function logout(next: string) {
    router.post('/logout', {}, { onSuccess: () => router.visit(next) });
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

        <dialog ref="denied" aria-labelledby="denied-title" class="m-auto w-[min(24rem,92vw)] rounded-2xl border bg-card p-6 text-center text-foreground shadow-xl backdrop:bg-black/70" @cancel.prevent>
            <p class="mx-auto flex size-12 items-center justify-center rounded-full bg-primary text-2xl font-bold text-primary-foreground" aria-hidden="true">!</p>
            <h2 id="denied-title" class="mt-4 text-xl font-bold">Access denied</h2>
            <p class="mt-2 text-sm text-muted-foreground">This account can’t manage the portfolio. Only the owner has access.</p>
            <div class="mt-5 grid gap-2">
                <button type="button" class="rounded-lg bg-primary px-4 py-2 font-semibold text-primary-foreground" @click="logout('/login')">Use another account</button>
                <button type="button" class="rounded-lg border px-4 py-2 font-semibold hover:border-primary" @click="logout('/')">Back to portfolio</button>
            </div>
        </dialog>
    </AuthShell>
</template>