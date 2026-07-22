<script setup lang="ts">
import TaskworkLayout from '@/layouts/TaskworkLayout.vue';
import { Construction } from 'lucide-vue-next';

defineProps<{
    title: string;
}>();
</script>

<template>
    <TaskworkLayout :title="title">
        <h1 class="mb-6 text-xl font-extrabold text-[var(--text-strong)]">{{ title }}</h1>

        <div
            class="flex flex-col items-center justify-center gap-3 rounded-2xl border border-[var(--border-subtle)] bg-white py-20 text-[var(--text-muted)]"
        >
            <Construction class="h-10 w-10 text-[var(--slate-300)]" />
            <p class="text-sm font-semibold">این بخش در فازهای بعدی ساخته می‌شود.</p>
        </div>
    </TaskworkLayout>
</template>
