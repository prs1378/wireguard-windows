<script setup lang="ts">
import TaskRow from '@/components/taskwork/TaskRow.vue';
import { faNum } from '@/lib/fa';
import type { TaskRowData } from '@/types/taskwork';
import { computed } from 'vue';

const props = defineProps<{
    tasks: TaskRowData[];
    showProject?: boolean;
    /** Hide the group headers and show one flat list. */
    flat?: boolean;
}>();

const emit = defineEmits<{ (e: 'open', taskId: number): void }>();

interface Group {
    key: string;
    title: string;
    edge: string;
    tasks: TaskRowData[];
}

/** Spec §8.5-ب grouping: delayed / today / scheduled / no-date (+ done at the end). */
const groups = computed<Group[]>(() => {
    const open = props.tasks.filter((t) => !t.is_completed);
    const done = props.tasks.filter((t) => t.is_completed);

    const delayed = open.filter((t) => t.is_delayed);
    const today = open.filter((t) => !t.is_delayed && (t.due_is_today || t.reminder_is_today));
    const scheduled = open.filter((t) => !t.is_delayed && !t.due_is_today && !t.reminder_is_today && t.due_date);
    const dateless = open.filter((t) => !t.is_delayed && !t.due_is_today && !t.reminder_is_today && !t.due_date);

    return [
        { key: 'delayed', title: 'وظایف دارای تاخیر', edge: 'var(--danger-500)', tasks: delayed },
        { key: 'today', title: 'وظایف امروز', edge: 'var(--warning-500)', tasks: today },
        { key: 'scheduled', title: 'وظایف زمان‌دار', edge: 'var(--blue-400)', tasks: scheduled },
        { key: 'dateless', title: 'وظایف بدون زمان', edge: 'var(--slate-300)', tasks: dateless },
        { key: 'done', title: 'انجام‌شده', edge: 'var(--success-500)', tasks: done },
    ].filter((g) => g.tasks.length > 0);
});
</script>

<template>
    <div v-if="tasks.length === 0" class="rounded-2xl border border-[var(--border-subtle)] bg-white py-16 text-center text-sm text-[var(--text-muted)]">
        وظیفه‌ای برای نمایش وجود ندارد.
    </div>

    <div v-else-if="flat" class="overflow-hidden rounded-2xl border border-[var(--border-subtle)]">
        <TaskRow v-for="t in tasks" :key="t.id" :task="t" :show-project="showProject" @open="(id) => emit('open', id)" />
    </div>

    <div v-else class="flex flex-col gap-4">
        <section
            v-for="g in groups"
            :key="g.key"
            class="overflow-hidden rounded-2xl border border-[var(--border-subtle)] bg-white"
            :style="{ borderInlineStartWidth: '3px', borderInlineStartColor: g.edge }"
        >
            <header class="border-b border-[var(--border-subtle)] bg-[var(--slate-50)] px-3.5 py-2 text-[11.5px] font-extrabold text-[var(--text-strong)]">
                {{ g.title }} ({{ faNum(g.tasks.length) }} مورد)
            </header>
            <TaskRow v-for="t in g.tasks" :key="t.id" :task="t" :show-project="showProject" @open="(id) => emit('open', id)" />
        </section>
    </div>
</template>
