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
        <Form v-bind="store.form()" :reset-on-success="['password']" v-slot="{ errors, processing }" class="login w-full min-w-0">
            <div class="grid gap-5" :class="{ shake: Object.keys(errors).length }">
                <div class="rise grid gap-2" style="animation-delay: 300ms">
                    <Label for="email">Email address</Label>
                    <Input id="email" type="email" name="email" required v-focus autocomplete="email" inputmode="email" autocapitalize="none" placeholder="email@example.com" class="field" />
                    <InputError :message="errors.email" />
                </div>

                <div class="rise grid gap-2" style="animation-delay: 450ms" @keydown="checkCaps" @keyup="checkCaps">
                    <Label for="password">Password</Label>
                    <PasswordInput id="password" name="password" required autocomplete="current-password" placeholder="Password" class="field" />
                    <Transition name="drop">
                        <p v-if="capsLock" role="status" class="text-sm font-medium text-primary">Caps Lock is on.</p>
                    </Transition>
                    <InputError :message="errors.password" />
                    <TextLink v-if="canResetPassword" :href="request()" class="justify-self-end py-1 text-sm">Forgot your password?</TextLink>
                </div>

                <Label for="remember" class="rise flex min-h-11 items-center gap-3" style="animation-delay: 600ms">
                    <Checkbox id="remember" name="remember" />
                    <span>Remember me</span>
                </Label>

                <Button type="submit" :disabled="processing" data-test="login-button" class="submit rise h-12 w-full text-base sm:h-10 sm:text-sm" style="animation-delay: 750ms">
                    <Spinner v-if="processing" />
                    {{ processing ? 'Logging in…' : 'Log in' }}
                </Button>
            </div>
        </Form>

        <dialog ref="denied" aria-labelledby="denied-title" class="denied m-auto max-h-[90dvh] w-[min(24rem,92vw)] overflow-y-auto rounded-2xl border bg-card p-6 text-center text-foreground shadow-xl backdrop:bg-black/70" @cancel.prevent>
            <p class="mx-auto flex size-12 items-center justify-center rounded-full bg-primary text-2xl font-bold text-primary-foreground" aria-hidden="true">!</p>
            <h2 id="denied-title" class="mt-4 text-xl font-bold">Access denied</h2>
            <p class="mt-2 text-sm text-muted-foreground">This account can’t manage the portfolio. Only the owner has access.</p>
            <div class="mt-5 grid gap-2">
                <button type="button" class="min-h-11 rounded-lg bg-primary px-4 py-2 font-semibold text-primary-foreground transition active:scale-95" @click="logout('/login')">Use another account</button>
                <button type="button" class="min-h-11 rounded-lg border px-4 py-2 font-semibold transition hover:border-primary active:scale-95" @click="logout('/')">Back to portfolio</button>
            </div>
        </dialog>
    </AuthShell>
</template>

<style scoped>
/* 16px text stops iPhones zooming in when a field is tapped. */
@media (max-width: 639px) {
    .login :deep(input:not([type='checkbox'])) { height: 3rem; font-size: 1rem; }
}
.rise { animation: rise .9s cubic-bezier(.2,.7,.2,1) backwards; }
/* The button slides in, then keeps pulsing. */
.submit.rise { animation: rise .9s ease-out backwards, pulse 2.2s ease-in-out 1.8s infinite; }
.submit:active { scale: .97; }
.shake { animation: shake .4s ease; }
.denied[open] { animation: pop .3s ease-out; }
.drop-enter-active, .drop-leave-active { transition: opacity .2s, transform .2s; }
.drop-enter-from, .drop-leave-to { opacity: 0; transform: translateY(-6px); }
@keyframes rise { from { opacity: 0; transform: translateY(32px); } }
@keyframes pulse { 50% { box-shadow: 0 0 0 8px color-mix(in srgb, var(--primary) 25%, transparent); } }
@keyframes pop { from { opacity: 0; transform: scale(.92); } }
@keyframes shake { 25% { transform: translateX(-6px); } 75% { transform: translateX(6px); } }
@media (prefers-reduced-motion: reduce) {
    .shake, .denied[open] { animation: none; }
}
</style>