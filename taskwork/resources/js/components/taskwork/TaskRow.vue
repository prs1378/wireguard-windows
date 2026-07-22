<script setup lang="ts">
import UserAvatar from '@/components/taskwork/UserAvatar.vue';
import { faNum } from '@/lib/fa';
import type { TaskRowData } from '@/types/taskwork';
import { router } from '@inertiajs/vue3';
import { FileText, MessageCircle, Paperclip, Repeat2 } from 'lucide-vue-next';

const props = defineProps<{
    task: TaskRowData;
    /** Show the project chip (global lists). */
    showProject?: boolean;
}>();

const emit = defineEmits<{ (e: 'open', taskId: number): void }>();

const toggle = () => {
    const routeName = props.task.is_completed ? 'tasks.reopen' : 'tasks.complete';
    router.post(route(routeName, props.task.id), {}, { preserveScroll: true });
};

const priorityChip = (): { label: string; bg: string; color: string } | null => {
    if (props.task.priority === 'very_urgent') return { label: 'خیلی فوری', bg: 'var(--danger-50)', color: 'var(--danger-500)' };
    if (props.task.priority === 'urgent') return { label: 'فوری', bg: 'var(--warning-50)', color: 'var(--warning-500)' };
    return null;
};
</script>

<template>
    <div
        class="flex cursor-pointer items-center gap-2.5 border-b border-[var(--border-subtle)] bg-white px-3.5 py-2 transition-colors hover:bg-[var(--slate-50)]"
        :class="{ 'opacity-60': task.is_completed }"
        @click="emit('open', task.id)"
    >
        <button
            class="grid h-[18px] w-[18px] flex-none cursor-pointer place-items-center rounded-md border-[1.5px] text-[10px] font-black text-white transition-colors"
            :style="{
                borderColor: task.is_completed ? 'var(--success-500)' : 'var(--border-strong)',
                background: task.is_completed ? 'var(--success-500)' : 'transparent',
            }"
            :title="task.is_completed ? 'بازگردانی' : 'تکمیل وظیفه'"
            @click.stop="toggle"
        >
            <span v-if="task.is_completed">✓</span>
        </button>

        <div class="min-w-0 flex-1">
            <div class="flex flex-wrap items-center gap-1.5">
                <span
                    class="text-[12.5px] font-bold"
                    :class="task.is_completed ? 'text-[var(--text-muted)] line-through' : 'text-[var(--text-strong)]'"
                >
                    {{ task.title }}
                </span>

                <span
                    v-if="task.is_recurring"
                    class="inline-flex items-center gap-1 rounded-full bg-[var(--blue-50)] px-2 py-px text-[10px] font-bold text-[var(--blue-600)]"
                >
                    <Repeat2 class="h-2.5 w-2.5" />
                    تکرارشونده
                </span>

                <FileText v-if="task.has_description" class="h-3 w-3 text-[var(--slate-400)]" />
                <Paperclip v-if="(task.attachments_count ?? 0) > 0" class="h-3 w-3 text-[var(--slate-400)]" />

                <span
                    v-if="(task.checklist_total ?? 0) > 0"
                    class="rounded-full bg-[var(--slate-50)] px-2 py-px text-[10.5px] font-bold text-[var(--text-muted)]"
                >
                    {{ faNum(task.checklist_done ?? 0) }}/{{ faNum(task.checklist_total ?? 0) }}
                </span>

                <span
                    v-if="task.last_comment"
                    class="inline-flex max-w-64 items-center gap-1 truncate rounded-full bg-[var(--blue-50)] px-2 py-px text-[10.5px] font-bold text-[var(--blue-700)]"
                    :title="task.last_comment.body"
                >
                    <MessageCircle class="h-2.5 w-2.5 flex-none" />
                    <span class="truncate">{{ task.last_comment.body }}</span>
                </span>
            </div>

            <div class="mt-0.5 flex flex-wrap items-center gap-1.5">
                <span
                    v-if="showProject && task.project"
                    class="inline-flex items-center gap-1 text-[10.5px] font-bold text-[var(--text-muted)]"
                >
                    <span class="h-[7px] w-[7px] rounded-full" :style="{ background: task.project.color }"></span>
                    {{ task.project.name }}
                </span>

                <span
                    v-for="l in task.labels ?? []"
                    :key="'lb' + l.id"
                    class="rounded-full px-2 py-px text-[10px] font-bold text-white"
                    :style="{ background: l.color }"
                >
                    {{ l.title }}
                </span>
                <span
                    v-if="task.is_delayed"
                    class="rounded-full bg-[var(--danger-50)] px-2 py-px text-[10px] font-bold text-[var(--danger-500)]"
                >
                    {{ faNum(task.days_delay) }} روز تاخیر
                </span>
                <span
                    v-if="task.due_date_jalali && !task.is_completed"
                    class="rounded-full px-2 py-px text-[10px] font-bold"
                    :style="{
                        background: task.is_delayed ? 'var(--danger-50)' : 'var(--slate-50)',
                        color: task.is_delayed ? 'var(--danger-500)' : 'var(--text-muted)',
                    }"
                >
                    مهلت: {{ task.due_date_jalali }}
                </span>
                <span
                    v-if="task.reminder_time && !task.is_completed"
                    class="rounded-full bg-[var(--warning-50)] px-2 py-px text-[10px] font-bold text-[var(--warning-500)]"
                >
                    یادآوری: {{ task.reminder_is_today ? task.reminder_time : task.reminder_at_jalali }}
                </span>
                <span
                    v-if="priorityChip()"
                    class="rounded-full px-2 py-px text-[10px] font-bold"
                    :style="{ background: priorityChip()!.bg, color: priorityChip()!.color }"
                >
                    {{ priorityChip()!.label }}
                </span>
                <span v-if="task.is_completed && task.completed_at_relative" class="text-[10px] text-[var(--text-muted)]">
                    انجام شده: {{ task.completed_at_relative }}
                </span>
            </div>
        </div>

        <div class="flex flex-none">
            <UserAvatar
                v-for="a in task.assignees ?? []"
                :key="a.id"
                :initials="a.initials" :src="a.avatar_url"
                :color="a.avatar_color"
                :size="24"
                class="-ms-1.5 rounded-full border-2 border-white"
                :title="a.name"
            />
        </div>
    </div>
</template>
