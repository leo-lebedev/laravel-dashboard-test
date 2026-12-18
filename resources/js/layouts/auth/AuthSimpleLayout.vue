<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import AppLogoIcon from '@/components/AppLogoIcon.vue';
import { home } from '@/routes';

defineProps<{
    title?: string;
    description?: string;
}>();
</script>

<template>
    <div
        class="relative flex min-h-svh flex-col items-center justify-center gap-6 overflow-hidden bg-background p-6 md:p-10"
    >
        <div
            class="pointer-events-none absolute -top-32 left-1/4 h-80 w-80 rounded-full bg-cyan-500/10 blur-3xl dark:bg-cyan-400/15"
        />
        <div
            class="pointer-events-none absolute right-1/4 -bottom-32 h-80 w-80 rounded-full bg-violet-500/10 blur-3xl dark:bg-violet-400/15"
        />

        <div class="relative w-full max-w-sm">
            <div class="flex flex-col gap-8">
                <div class="flex flex-col items-center gap-4">
                    <Link
                        :href="home()"
                        class="flex flex-col items-center gap-2 font-medium"
                    >
                        <div
                            class="mb-1 flex h-11 w-11 items-center justify-center rounded-xl bg-gradient-to-br from-cyan-400 to-violet-500 shadow-lg shadow-cyan-500/20"
                        >
                            <AppLogoIcon
                                class="size-6 fill-current text-white"
                            />
                        </div>
                        <span class="sr-only">{{ title }}</span>
                    </Link>
                    <div class="space-y-2 text-center">
                        <h1
                            class="font-display text-2xl font-semibold tracking-tight"
                        >
                            {{ title }}
                        </h1>
                        <p class="text-center text-sm text-muted-foreground">
                            {{ description }}
                        </p>
                    </div>
                </div>
                <div
                    class="rounded-2xl border border-border/50 bg-card/70 p-6 shadow-xl shadow-black/5 backdrop-blur-xl sm:p-8 dark:shadow-black/30"
                >
                    <slot />
                </div>
            </div>
        </div>
    </div>
</template>
