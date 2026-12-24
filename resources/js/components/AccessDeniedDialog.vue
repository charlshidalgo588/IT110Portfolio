<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { onBeforeUnmount, ref } from 'vue';

const dialog = ref<HTMLDialogElement>();
const stopListening = router.on('httpException', (event) => {
    if (event.detail.response.status !== 403) return;
    event.preventDefault();
    dialog.value?.showModal();
});
onBeforeUnmount(stopListening);

function logout(next: string) {
    dialog.value?.close();
    router.post('/logout', {}, { onSuccess: () => router.visit(next) });
}
</script>

<template>
    <dialog ref="dialog" aria-labelledby="denied-title" class="m-auto w-[min(24rem,92vw)] rounded-2xl border bg-card p-6 text-center text-foreground shadow-xl backdrop:bg-black/70" @cancel.prevent>
        <p class="mx-auto flex size-12 items-center justify-center rounded-full bg-primary text-2xl font-bold text-primary-foreground" aria-hidden="true">!</p>
        <h2 id="denied-title" class="mt-4 text-xl font-bold">Access denied</h2>
        <p class="mt-2 text-sm text-muted-foreground">This account can’t manage the portfolio. Only the owner has access.</p>
        <div class="mt-5 grid gap-2">
            <button type="button" class="rounded-lg bg-primary px-4 py-2 font-semibold text-primary-foreground" @click="logout('/login')">Use another account</button>
            <button type="button" class="rounded-lg border px-4 py-2 font-semibold hover:border-primary" @click="logout('/')">Back to portfolio</button>
        </div>
    </dialog>
</template>