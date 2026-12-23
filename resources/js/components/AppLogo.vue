<template>
    <!-- Monogram tile: stays visible when the sidebar is collapsed -->
    <div
        class="flex aspect-square size-8 shrink-0 items-center justify-center rounded-md bg-[#8c6610]/10 ring-1 ring-[#8c6610]/35 ring-inset dark:bg-neutral-950 dark:ring-[#d4af47]/60"
        aria-hidden="true"
    >
        <span class="text-[13px] font-extrabold tracking-tight text-[#8c6610] dark:text-[#d4af47]">CB</span>
    </div>
    <div class="ml-1 grid min-w-0 flex-1 text-left leading-tight">
        <span class="truncate text-sm font-bold">Charls Hidalgo</span>
        <span class="truncate text-xs font-medium text-muted-foreground">Portfolio admin</span>
    </div>
</template>