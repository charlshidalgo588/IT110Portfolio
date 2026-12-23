<script setup lang="ts">
import ProjectForm from '@/components/ProjectForm.vue';

defineProps<{
    project: { id: number; title?: string; description?: string; category?: string; project_url?: string; image_url?: string | null };
}>();
</script>

<template>
    <ProjectForm :key="project.id" :project="project" />
</template>