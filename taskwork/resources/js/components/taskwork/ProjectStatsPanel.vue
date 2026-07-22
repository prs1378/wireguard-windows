<script setup lang="ts">
import StatsDonut, { type DonutSegments } from '@/components/taskwork/StatsDonut.vue';
import { faNum } from '@/lib/fa';

export interface ProjectStats {
    overall: DonutSegments & { total_weight: number };
    mine: DonutSegments & { total_weight: number };
    others: DonutSegments & { total_weight: number };
    columns: { id: number; title: string; color: string; percent: number; count: number }[];
}

defineProps<{ stats: ProjectStats }>();

const SEGMENTS = [
    { key: 'done', label: 'انجام شده', color: 'var(--success-500)' },
    { key: 'in_progress', label: 'دارای پیشرفت', color: 'var(--blue-400)' },
    { key: 'delayed', label: 'دارای تاخیر', color: 'var(--danger-500)' },
    { key: 'remaining', label: 'باقیمانده', color: 'var(--slate-200)' },
] as const;
</script>

<template>
    <div class="flex flex-col gap-4">
        <!-- stacked bar -->
        <div class="rounded-2xl border border-[var(--border-subtle)] bg-white p-4 shadow-sm">
            <div class="mb-3 text-xs font-extrabold text-[var(--text-strong)]">
                وضعیت کلی پروژه (بر اساس وزن وظایف)
            </div>
            <div class="flex h-3 overflow-hidden rounded-full bg-[var(--slate-100)]" dir="rtl">
                <div
                    v-for="s in SEGMENTS"
                    :key="s.key"
                    class="h-full transition-all"
                    :style="{ width: (stats.overall[s.key] ?? 0) + '%', background: s.color }"
                ></div>
            </div>
            <div class="mt-3 flex flex-wrap gap-x-4 gap-y-1">
                <span v-for="s in SEGMENTS" :key="'lg' + s.key" class="inline-flex items-center gap-1.5 text-[10.5px] text-[var(--text-body)]">
                    <span class="h-2 w-2 rounded-sm" :style="{ background: s.color }"></span>
                    {{ s.label }} {{ faNum(stats.overall[s.key] ?? 0) }}٪
                </span>
            </div>
        </div>

        <!-- donuts -->
        <div class="grid grid-cols-2 gap-4">
            <StatsDonut title="کارهای من" :segments="stats.mine" />
            <StatsDonut title="کارهای دیگران" :segments="stats.others" />
        </div>

        <!-- column bars -->
        <div class="rounded-2xl border border-[var(--border-subtle)] bg-white p-4 shadow-sm">
            <div class="mb-3 text-xs font-extrabold text-[var(--text-strong)]">وضعیت پیشرفت بورد پروژه</div>
            <div class="flex flex-col gap-2.5">
                <div v-for="c in stats.columns" :key="c.id">
                    <div class="mb-1 flex items-center justify-between text-[10.5px] font-bold text-[var(--text-muted)]">
                        <span class="inline-flex items-center gap-1.5">
                            <span class="h-2 w-2 rounded-full" :style="{ background: c.color }"></span>
                            {{ c.title }} ({{ faNum(c.count) }})
                        </span>
                        <span>{{ faNum(c.percent) }}٪</span>
                    </div>
                    <div class="h-2 overflow-hidden rounded-full bg-[var(--slate-100)]">
                        <div class="h-full rounded-full transition-all" :style="{ width: c.percent + '%', background: c.color }"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
