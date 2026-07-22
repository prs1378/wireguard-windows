<script setup lang="ts">
import UserAvatar from '@/components/taskwork/UserAvatar.vue';
import TaskworkLayout from '@/layouts/TaskworkLayout.vue';
import { faNum } from '@/lib/fa';
import { Printer } from 'lucide-vue-next';

interface MemberPerf {
    name: string;
    initials: string;
    avatar_color: string | null;
    job_title: string | null;
    done: number;
    open: number;
    delayed: number;
}

const props = defineProps<{
    cards: { total: number; done: number; open: number; delayed: number };
    members: MemberPerf[];
    projects: { id: number; name: string; color: string; percent: number }[];
}>();

const CARDS = [
    { key: 'total', label: 'کل وظایف', color: 'var(--slate-500)' },
    { key: 'done', label: 'انجام شده', color: 'var(--success-500)' },
    { key: 'open', label: 'باز', color: 'var(--blue-500)' },
    { key: 'delayed', label: 'دارای تاخیر', color: 'var(--danger-500)' },
] as const;

const maxDone = Math.max(1, ...props.members.map((m) => m.done));

const print = () => window.print();
</script>

<template>
    <TaskworkLayout title="گزارش‌گیری">
        <div class="mb-5 flex items-center gap-3">
            <h1 class="text-xl font-extrabold text-[var(--text-strong)]">گزارش‌گیری</h1>
            <button class="ms-auto inline-flex items-center gap-1 text-xs font-bold text-[var(--text-muted)] print:hidden" @click="print">
                <Printer class="h-4 w-4" />
                چاپ گزارش
            </button>
        </div>

        <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
            <div v-for="c in CARDS" :key="c.key" class="rounded-2xl border border-[var(--border-subtle)] bg-white p-4 text-center shadow-sm">
                <div class="text-3xl font-black" :style="{ color: c.color }">{{ faNum(cards[c.key]) }}</div>
                <div class="mt-1 text-xs font-bold text-[var(--text-muted)]">{{ c.label }}</div>
            </div>
        </div>

        <div class="mt-4 grid grid-cols-1 gap-4 lg:grid-cols-2">
            <!-- member performance -->
            <section class="rounded-2xl border border-[var(--border-subtle)] bg-white p-4 shadow-sm">
                <h2 class="mb-3 text-sm font-extrabold text-[var(--text-strong)]">عملکرد اعضا</h2>
                <div class="flex flex-col gap-2.5">
                    <div v-for="m in members" :key="m.name" class="flex items-center gap-2.5">
                        <UserAvatar :initials="m.initials" :src="m.avatar_url" :color="m.avatar_color" :size="28" />
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center justify-between text-[11px]">
                                <b class="text-[var(--text-strong)]">{{ m.name }}</b>
                                <span class="text-[var(--text-muted)]">
                                    {{ faNum(m.done) }} انجام‌شده · {{ faNum(m.open) }} باز
                                    <b v-if="m.delayed > 0" class="text-[var(--danger-500)]">· {{ faNum(m.delayed) }} تاخیر</b>
                                </span>
                            </div>
                            <div class="mt-1 h-2 overflow-hidden rounded-full bg-[var(--slate-100)]">
                                <div class="h-full rounded-full bg-[var(--success-500)]" :style="{ width: (m.done / maxDone) * 100 + '%' }"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- weighted project progress -->
            <section class="rounded-2xl border border-[var(--border-subtle)] bg-white p-4 shadow-sm">
                <h2 class="mb-3 text-sm font-extrabold text-[var(--text-strong)]">پیشرفت پروژه‌ها (بر اساس وزن)</h2>
                <div class="flex flex-col gap-2.5">
                    <div v-for="p in projects" :key="p.id">
                        <div class="mb-1 flex items-center justify-between text-[11px] font-bold text-[var(--text-muted)]">
                            <span class="inline-flex items-center gap-1.5">
                                <span class="h-2 w-2 rounded-full" :style="{ background: p.color }"></span>
                                {{ p.name }}
                            </span>
                            <span>{{ faNum(p.percent) }}٪</span>
                        </div>
                        <div class="h-2 overflow-hidden rounded-full bg-[var(--slate-100)]">
                            <div class="h-full rounded-full" :style="{ width: p.percent + '%', background: p.color }"></div>
                        </div>
                    </div>
                </div>
            </section>
        </div>
    </TaskworkLayout>
</template>
