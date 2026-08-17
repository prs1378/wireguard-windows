<script setup lang="ts">
import UserAvatar from '@/components/taskwork/UserAvatar.vue';
import TaskworkLayout from '@/layouts/TaskworkLayout.vue';
import { getEcho } from '@/echo';
import { faNum } from '@/lib/fa';
import { router } from '@inertiajs/vue3';
import { onBeforeUnmount, onMounted } from 'vue';

interface MonitorProject {
    id: number;
    name: string;
    color: string;
    avatar_text: string;
    segments: { done: number; in_progress: number; delayed: number; remaining: number };
    delayed_count: number;
}

interface MemberProgress {
    name: string;
    initials: string;
    avatar_url: string | null;
    avatar_color: string | null;
    done: number;
    open: number;
    delayed: number;
    total: number;
    percent: number;
}

interface PresenceRow {
    name: string;
    initials: string;
    avatar_url: string | null;
    avatar_color: string | null;
    online: boolean;
    last_seen: string | null;
    spans: { from: string; to: string; from_h: number; to_h: number }[];
}

const props = defineProps<{ projects: MonitorProject[]; presence: PresenceRow[]; memberProgress: MemberProgress[] }>();

const SEGMENTS = [
    { key: 'done', label: 'انجام شده', color: 'var(--success-500)' },
    { key: 'in_progress', label: 'در حال انجام', color: 'var(--blue-400)' },
    { key: 'delayed', label: 'تاخیرخورده', color: 'var(--danger-500)' },
    { key: 'remaining', label: 'باقی‌مانده', color: 'var(--slate-200)' },
] as const;

// 8:00 → 17:00 window
const DAY_START = 8;
const DAY_END = 17;
const pct = (h: number) => Math.min(100, Math.max(0, ((h - DAY_START) / (DAY_END - DAY_START)) * 100));

/* live refresh: any project activity (task tick, move, checklist…) reloads
 * the stats; a slow poll covers presence updates. */
const channels: string[] = [];
let pollTimer: ReturnType<typeof setInterval> | null = null;
const refresh = () => router.reload({ only: ['projects', 'memberProgress', 'presence'] });

onMounted(() => {
    const echo = getEcho();
    if (echo) {
        for (const p of props.projects) {
            const name = `project.${p.id}`;
            channels.push(name);
            echo.private(name).listen('TaskMoved', refresh).listen('ProjectActivity', refresh);
        }
    }
    pollTimer = setInterval(refresh, 60_000);
});

onBeforeUnmount(() => {
    const echo = getEcho();
    if (echo) for (const name of channels) echo.leave(name);
    if (pollTimer) clearInterval(pollTimer);
});
</script>

<template>
    <TaskworkLayout title="مانیتورینگ">
        <h1 class="mb-5 text-xl font-extrabold text-[var(--text-strong)]">مانیتورینگ</h1>

        <section class="rounded-2xl border border-[var(--border-subtle)] bg-white p-4 shadow-sm">
            <div class="mb-3 flex flex-wrap items-center gap-3">
                <h2 class="text-sm font-extrabold text-[var(--text-strong)]">وضعیت پروژه‌ها (بر اساس وزن وظایف)</h2>
                <div class="ms-auto flex flex-wrap items-center gap-3">
                    <span v-for="s in SEGMENTS" :key="s.key" class="inline-flex items-center gap-1 text-[10px] font-bold text-[var(--text-muted)]">
                        <span class="h-2.5 w-2.5 rounded-full" :style="{ background: s.color }"></span>
                        {{ s.label }}
                    </span>
                </div>
            </div>
            <div class="flex flex-col gap-3">
                <div v-for="p in projects" :key="p.id" class="flex items-center gap-3">
                    <span class="grid h-8 w-8 flex-none place-items-center rounded-full text-[11px] font-extrabold text-white" :style="{ background: p.color }">
                        {{ p.avatar_text }}
                    </span>
                    <div class="min-w-0 flex-1">
                        <div class="mb-1 flex items-center justify-between text-[11px] font-bold">
                            <span class="text-[var(--text-strong)]">{{ p.name }}</span>
                            <span v-if="p.delayed_count > 0" class="rounded-full bg-[var(--danger-50)] px-2 py-px text-[10px] text-[var(--danger-500)]">
                                {{ faNum(p.delayed_count) }} تاخیر
                            </span>
                        </div>
                        <div class="flex h-2.5 overflow-hidden rounded-full bg-[var(--slate-100)]" dir="rtl">
                            <div
                                v-for="s in SEGMENTS"
                                :key="s.key"
                                class="h-full"
                                :style="{ width: (p.segments[s.key] ?? 0) + '%', background: s.color }"
                                :title="s.label + ': ' + faNum(p.segments[s.key] ?? 0) + '٪'"
                            ></div>
                        </div>
                    </div>
                    <b class="w-10 flex-none text-end text-[12px] text-[var(--success-500)]">{{ faNum(p.segments.done) }}٪</b>
                </div>
                <div v-if="projects.length === 0" class="py-6 text-center text-xs text-[var(--text-muted)]">پروژه فعالی وجود ندارد.</div>
            </div>
        </section>

        <!-- روند پیشرفت اعضا — updates live as tasks get ticked -->
        <section class="mt-4 rounded-2xl border border-[var(--border-subtle)] bg-white p-4 shadow-sm">
            <h2 class="mb-3 text-sm font-extrabold text-[var(--text-strong)]">روند پیشرفت اعضا</h2>
            <div class="flex flex-col gap-2.5">
                <div v-for="m in memberProgress" :key="m.name" class="flex items-center gap-2.5">
                    <UserAvatar :initials="m.initials" :src="m.avatar_url" :color="m.avatar_color" :size="28" />
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center justify-between text-[11px]">
                            <b class="text-[var(--text-strong)]">{{ m.name }}</b>
                            <span class="text-[var(--text-muted)]">
                                {{ faNum(m.done) }} از {{ faNum(m.total) }} وظیفه
                                <b v-if="m.delayed > 0" class="text-[var(--danger-500)]">· {{ faNum(m.delayed) }} تاخیر</b>
                            </span>
                        </div>
                        <div class="mt-1 h-2 overflow-hidden rounded-full bg-[var(--slate-100)]">
                            <div class="h-full rounded-full bg-[var(--success-500)] transition-all" :style="{ width: m.percent + '%' }"></div>
                        </div>
                    </div>
                    <b class="w-10 flex-none text-end text-[11.5px] text-[var(--success-500)]">{{ faNum(m.percent) }}٪</b>
                </div>
                <div v-if="memberProgress.length === 0" class="py-6 text-center text-xs text-[var(--text-muted)]">عضوی یافت نشد.</div>
            </div>
        </section>

        <section class="mt-4 rounded-2xl border border-[var(--border-subtle)] bg-white p-4 shadow-sm">
            <h2 class="mb-1 text-sm font-extrabold text-[var(--text-strong)]">حضور آنلاین اعضا</h2>
            <p class="mb-3 text-[10.5px] text-[var(--text-muted)]">بازه‌ی ۸:۰۰ تا ۱۷:۰۰ امروز</p>
            <div class="flex flex-col gap-2">
                <div v-for="m in presence" :key="m.name" class="flex items-center gap-2.5">
                    <UserAvatar :initials="m.initials" :src="m.avatar_url" :color="m.avatar_color" :online="m.online" :size="26" />
                    <span class="w-32 flex-none truncate text-[11px] font-bold text-[var(--text-strong)]">{{ m.name }}</span>
                    <div class="relative h-3 flex-1 rounded-full bg-[var(--slate-50)]" dir="ltr">
                        <div
                            v-for="(s, i) in m.spans"
                            :key="i"
                            class="absolute top-0 h-full rounded-full bg-[var(--success-500)]/70"
                            :style="{ left: pct(s.from_h) + '%', width: Math.max(1, pct(s.to_h) - pct(s.from_h)) + '%' }"
                            :title="s.from + ' تا ' + s.to"
                        ></div>
                    </div>
                    <span class="w-24 flex-none text-end text-[9.5px] text-[var(--text-muted)]">
                        {{ m.online ? 'آنلاین' : m.last_seen }}
                    </span>
                </div>
            </div>
        </section>
    </TaskworkLayout>
</template>
