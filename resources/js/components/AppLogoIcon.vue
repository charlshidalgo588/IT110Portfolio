<script setup lang="ts">
import type { HTMLAttributes } from 'vue';

defineOptions({ inheritAttrs: false });
defineProps<{ className?: HTMLAttributes['class'] }>();
</script>

<template>
    <svg viewBox="0 0 40 40" :class="className" v-bind="$attrs" aria-hidden="true">
        <rect width="40" height="40" rx="6" fill="#0c0c0c" />
        <text x="20" y="26" text-anchor="middle" font-family="Arial, sans-serif" font-size="17" font-weight="800" fill="#d4af4a">CB</text>
    </svg>
</template>