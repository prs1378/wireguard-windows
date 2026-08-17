<script setup lang="ts">
import TaskworkLayout from '@/layouts/TaskworkLayout.vue';
import { Link, router } from '@inertiajs/vue3';
import { Star, X } from 'lucide-vue-next';

defineProps<{
    bookmarks: { id: number; kind: string; kind_label: string; title: string; url: string; time: string | null }[];
}>();

const KIND_COLORS: Record<string, string> = {
    task: 'var(--blue-500)',
    project: 'var(--success-500)',
    customer: 'var(--warning-500)',
    letter: 'var(--danger-500)',
    note: '#7c3aed',
    message: '#0d9488',
    conversation: '#0d9488',
};

const remove = (id: number) => router.delete(route('bookmarks.destroy', id), { preserveScroll: true });
</script>

<template>
    <TaskworkLayout title="نشان‌شده‌ها">
        <div class="mb-4 flex items-center gap-2">
            <Star class="h-5 w-5 text-[var(--warning-500)]" />
            <h1 class="text-lg font-extrabold text-[var(--text-strong)]">نشان‌شده‌ها</h1>
        </div>

        <div v-if="bookmarks.length === 0" class="rounded-2xl border border-[var(--border-subtle)] bg-white py-16 text-center text-sm text-[var(--text-muted)]">
            هنوز چیزی نشان نکرده‌اید — آیکن ⭐ کنار هر وظیفه، پروژه، مشتری، نامه یا پیام را بزنید.
        </div>

        <div v-else class="overflow-hidden rounded-2xl border border-[var(--border-subtle)] bg-white shadow-sm">
            <div v-for="b in bookmarks" :key="b.id" class="flex items-center gap-3 border-b border-[var(--border-subtle)] px-4 py-2.5">
                <span
                    class="flex-none rounded-full px-2.5 py-0.5 text-[10px] font-bold text-white"
                    :style="{ background: KIND_COLORS[b.kind] ?? 'var(--slate-500)' }"
                >
                    {{ b.kind_label }}
                </span>
                <Link :href="b.url" class="min-w-0 flex-1 truncate text-[12.5px] font-bold text-[var(--text-body)] hover:text-[var(--blue-600)]">
                    {{ b.title }}
                </Link>
                <span class="flex-none text-[10px] text-[var(--slate-400)]">{{ b.time }}</span>
                <button class="flex-none text-[var(--slate-300)] hover:text-[var(--danger-500)]" title="برداشتن نشان" @click="remove(b.id)">
                    <X class="h-4 w-4" />
                </button>
            </div>
        </div>
    </TaskworkLayout>
</template>
