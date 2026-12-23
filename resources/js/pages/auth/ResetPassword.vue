<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import AuthShell from '@/components/AuthShell.vue';
import InputError from '@/components/InputError.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { login } from '@/routes';
import { update } from '@/routes/password';

const props = defineProps<{
    token: string;
    email: string;
    passwordRules: string;
}>();

const password = ref('');
const confirmation = ref('');
const matches = computed(() => password.value === confirmation.value);
function track(event: Event) {
    const input = event.target as HTMLInputElement;
    if (input.name === 'password') password.value = input.value;
    if (input.name === 'password_confirmation') confirmation.value = input.value;
}
</script>

<template>
    <Head title="Reset password" />

    <AuthShell title="Reset password" description="Choose a new password and type it twice.">
        <Form
            v-bind="update.form()"
            :transform="(data) => ({ ...data, token: props.token, email: props.email })"
            :reset-on-success="['password', 'password_confirmation']"
            v-slot="{ errors, processing }"
            class="grid gap-5"
            @input="track"
        >
            <div class="grid gap-2">
                <Label for="email">Email address</Label>
                <Input id="email" type="email" name="email" autocomplete="email" :model-value="props.email" class="bg-muted text-muted-foreground" readonly />
                <InputError :message="errors.email" />
            </div>

            <div class="grid gap-2">
                <Label for="password">New password</Label>
                <PasswordInput id="password" name="password" required autocomplete="new-password" autofocus placeholder="New password" :passwordrules="passwordRules" />
                <InputError :message="errors.password" />
            </div>

            <div class="grid gap-2">
                <Label for="password_confirmation">Confirm new password</Label>
                <PasswordInput id="password_confirmation" name="password_confirmation" required autocomplete="new-password" placeholder="Type it again" :passwordrules="passwordRules" />
                <p v-if="confirmation" role="status" class="text-sm font-medium" :class="matches ? 'text-green-700 dark:text-green-400' : 'text-muted-foreground'">
                    {{ matches ? 'Passwords match.' : 'Passwords don’t match yet.' }}
                </p>
                <InputError :message="errors.password_confirmation" />
            </div>

            <Button type="submit" :disabled="processing" data-test="reset-password-button">
                <Spinner v-if="processing" />
                {{ processing ? 'Resetting…' : 'Reset password' }}
            </Button>
        </Form>

        <p class="mt-6 text-center text-sm text-muted-foreground">
            <TextLink :href="login()">Back to log in</TextLink>
        </p>
    </AuthShell>
</template>