<script setup lang="ts">
import { Link } from '@inertiajs/vue3';

defineProps<{
    title?: string;
    description?: string;
}>();
</script>

<template>
    <div dir="rtl" class="flex min-h-svh flex-col items-center justify-center gap-6 bg-[var(--bg-app)] p-6 text-[var(--text-body)] md:p-10">
        <div class="w-full max-w-sm">
            <div class="flex flex-col gap-6">
                <div class="flex flex-col items-center gap-3">
                    <Link :href="route('home')" class="flex flex-col items-center gap-2.5">
                        <span
                            class="grid h-12 w-12 place-items-center rounded-2xl bg-[var(--blue-500)] text-xl font-black text-white shadow-[var(--shadow-primary)]"
                        >
                            ت
                        </span>
                        <span class="text-lg font-black text-[var(--text-strong)]">تسک‌ورک</span>
                    </Link>
                    <div class="space-y-1.5 text-center">
                        <h1 class="text-base font-extrabold text-[var(--text-strong)]">{{ title }}</h1>
                        <p class="text-center text-xs leading-6 text-[var(--text-muted)]">{{ description }}</p>
                    </div>
                </div>

                <div class="rounded-2xl border border-[var(--border-subtle)] bg-white p-6 shadow-sm">
                    <slot />
                </div>
            </div>
        </div>
    </div>
</template>
