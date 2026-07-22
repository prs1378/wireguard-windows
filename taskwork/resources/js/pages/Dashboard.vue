<script setup lang="ts">
import UserAvatar from '@/components/taskwork/UserAvatar.vue';
import TaskworkLayout from '@/layouts/TaskworkLayout.vue';
import type { SharedData } from '@/types';
import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

const page = usePage<SharedData>();

const user = computed(() => page.props.auth?.user);
const workspace = computed(() => page.props.currentWorkspace ?? null);

const greeting = computed(() => {
    const h = new Date().getHours();
    if (h < 12) return 'صبح بخیر!';
    if (h < 15) return 'ظهر بخیر!';
    if (h < 19) return 'عصر بخیر!';
    return 'شب بخیر!';
});

const jalaliToday = computed(() =>
    new Intl.DateTimeFormat('fa-IR-u-ca-persian', {
        weekday: 'long',
        day: 'numeric',
        month: 'long',
    }).format(new Date()),
);
</script>

<template>
    <TaskworkLayout title="داشبورد">
        <h1 class="mb-6 text-xl font-extrabold text-[var(--text-strong)]">
            میزکار «{{ workspace?.name ?? '' }}»
        </h1>

        <div class="rounded-2xl border border-[var(--border-subtle)] bg-white p-5 shadow-sm">
            <div class="flex items-center gap-4">
                <UserAvatar v-if="user" :initials="user.initials" :color="user.avatar_color" :size="56" />
                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="text-base font-extrabold text-[var(--text-strong)]">{{ user?.name }}</span>
                        <span
                            class="inline-flex items-center gap-1 rounded-full bg-[var(--success-50)] px-2 py-0.5 text-xs font-bold text-[var(--success-500)]"
                        >
                            ● آنلاین
                        </span>
                    </div>
                    <div v-if="workspace?.job_title" class="mt-1 text-sm text-[var(--text-muted)]">
                        {{ workspace.job_title }}
                    </div>
                    <div class="mt-1 text-sm font-semibold text-[var(--text-body)]">{{ greeting }} {{ jalaliToday }}</div>
                </div>
            </div>
        </div>

        <div
            class="mt-6 flex flex-col items-center justify-center gap-2 rounded-2xl border border-dashed border-[var(--border-default)] bg-white/60 py-16 text-[var(--text-muted)]"
        >
            <p class="text-sm font-semibold">کارت‌های آمار و لیست کارها در فاز ۴ ساخته می‌شوند.</p>
        </div>
    </TaskworkLayout>
</template>
