<template>
    <!-- Constellation mark, matching the network on the welcome banner. The outer stars trace a "C". -->
    <div class="flex size-8 shrink-0 items-center justify-center">
        <svg viewBox="0 0 32 32" class="size-8 text-[var(--nav-accent)]" fill="none" stroke="currentColor" stroke-linecap="round" aria-hidden="true">
            <!-- faint inner web -->
            <path stroke-width="0.75" opacity="0.55" d="M12.5 15.5 27 7M12.5 15.5 16 3.5M12.5 15.5 5 9.5M12.5 15.5 4 21M12.5 15.5 14 28.5M12.5 15.5 26.5 25.5M16 3.5 4 21M5 9.5 14 28.5" />
            <!-- main outline -->
            <path stroke-width="1.4" stroke-linejoin="round" d="M27 7 16 3.5 5 9.5 4 21l10 7.5 12.5-3" />
            <!-- stars -->
            <g fill="currentColor" stroke="none">
                <circle cx="27" cy="7" r="2.8" />
                <circle cx="16" cy="3.5" r="2" />
                <circle cx="5" cy="9.5" r="2.4" />
                <circle cx="4" cy="21" r="2" />
                <circle cx="14" cy="28.5" r="2.4" />
                <circle cx="26.5" cy="25.5" r="2.8" />
                <circle cx="12.5" cy="15.5" r="1.8" />
            </g>
        </svg>
    </div>

    <!-- Wordmark, hidden when the sidebar is minimized -->
    <div class="grid min-w-0 flex-1 text-left leading-none group-data-[collapsible=icon]:hidden">
        <span class="truncate text-base font-bold tracking-tight">Portfolio</span>
        <span class="mt-1 truncate text-[11px] font-medium text-muted-foreground">Admin console</span>
    </div>
</template>