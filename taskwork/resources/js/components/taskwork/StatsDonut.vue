<script setup lang="ts">
import { faNum } from '@/lib/fa';
import { computed } from 'vue';

export interface DonutSegments {
    done: number;
    in_progress: number;
    delayed: number;
    remaining: number;
}

const props = defineProps<{
    title: string;
    segments: DonutSegments;
}>();

const COLORS: Record<keyof DonutSegments, string> = {
    done: 'var(--success-500)',
    in_progress: 'var(--blue-400)',
    delayed: 'var(--danger-500)',
    remaining: 'var(--slate-200)',
};

const LABELS: Record<keyof DonutSegments, string> = {
    done: 'انجام شده',
    in_progress: 'دارای پیشرفت',
    delayed: 'دارای تاخیر',
    remaining: 'باقیمانده',
};

const CIRCUMFERENCE = 2 * Math.PI * 15.9155; // ≈ 100

const arcs = computed(() => {
    let offset = 25; // start at 12 o'clock
    return (Object.keys(COLORS) as (keyof DonutSegments)[]).map((key) => {
        const value = props.segments[key] ?? 0;
        const arc = {
            key,
            color: COLORS[key],
            dash: `${value} ${100 - value}`,
            offset,
        };
        offset -= value;
        return arc;
    });
});
</script>

<template>
    <div class="rounded-2xl border border-[var(--border-subtle)] bg-white p-3 shadow-sm">
        <div class="mb-2 text-xs font-extrabold text-[var(--text-strong)]">{{ title }}</div>

        <div class="relative mb-2 flex justify-center">
            <svg width="86" height="86" viewBox="0 0 42 42">
                <circle cx="21" cy="21" r="15.9155" fill="none" stroke="var(--slate-100)" stroke-width="5" />
                <circle
                    v-for="a in arcs"
                    :key="a.key"
                    cx="21"
                    cy="21"
                    r="15.9155"
                    fill="none"
                    :stroke="a.color"
                    stroke-width="5"
                    :stroke-dasharray="a.dash"
                    :stroke-dashoffset="a.offset"
                    :style="{ transition: 'stroke-dasharray .3s' }"
                />
            </svg>
            <div class="absolute inset-0 grid place-items-center text-[13px] font-black text-[var(--text-strong)]">
                {{ faNum(segments.done) }}٪
            </div>
        </div>

        <div class="flex flex-col gap-1">
            <div v-for="a in arcs" :key="'l' + a.key" class="flex items-center gap-1.5 text-[10.5px] text-[var(--text-body)]">
                <span class="h-2 w-2 flex-none rounded-sm" :style="{ background: a.color }"></span>
                {{ LABELS[a.key] }}
                <b class="ms-auto text-[var(--text-strong)]">{{ faNum(segments[a.key] ?? 0) }}٪</b>
            </div>
        </div>
    </div>
</template>
