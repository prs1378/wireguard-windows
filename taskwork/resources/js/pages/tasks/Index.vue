<script setup lang="ts">
import TaskGroups from '@/components/taskwork/TaskGroups.vue';
import TaskModal from '@/components/taskwork/TaskModal.vue';
import { Button } from '@/components/ui/button';
import TaskworkLayout from '@/layouts/TaskworkLayout.vue';
import type { ProjectOption, TaskRowData } from '@/types/taskwork';
import { router } from '@inertiajs/vue3';
import { Plus, Printer } from 'lucide-vue-next';
import { computed, ref } from 'vue';

const props = defineProps<{
    tab: string;
    tasks: { data: TaskRowData[] } | TaskRowData[];
    projects: ProjectOption[];
}>();

const tasks = computed<TaskRowData[]>(() => (Array.isArray(props.tasks) ? props.tasks : (props.tasks.data ?? [])));

const TABS = [
    { key: 'mine', label: 'کارهای من' },
    { key: 'followups', label: 'پیگیری از دیگران' },
    { key: 'daily', label: 'انجام شده روزانه' },
    { key: 'calendar', label: 'تقویم' },
];

const setTab = (key: string) => {
    if (key === 'daily' || key === 'calendar') return; // phases 5-6
    router.get(route('tasks.index'), { tab: key }, { preserveState: true, only: ['tasks', 'tab'] });
};

const modalOpen = ref(false);
const modalTaskId = ref<number | null>(null);
const openCreate = () => {
    modalTaskId.value = null;
    modalOpen.value = true;
};
const openTask = (id: number) => {
    modalTaskId.value = id;
    modalOpen.value = true;
};
</script>

<template>
    <TaskworkLayout title="وظایف">
        <div class="mb-4 rounded-2xl bg-[var(--success-500)] px-5 py-3 text-white">
            <h1 class="text-lg font-extrabold">وظایف</h1>
        </div>

        <div class="mb-4 flex flex-wrap items-center gap-2">
            <div class="flex gap-1 rounded-full border border-[var(--border-subtle)] bg-white p-1">
                <button
                    v-for="t in TABS"
                    :key="t.key"
                    class="rounded-full px-3.5 py-1.5 text-[11.5px] font-bold transition-colors"
                    :class="tab === t.key
                        ? 'bg-[var(--blue-500)] text-white'
                        : t.key === 'daily' || t.key === 'calendar'
                          ? 'cursor-not-allowed text-[var(--slate-300)]'
                          : 'text-[var(--text-muted)] hover:text-[var(--text-strong)]'"
                    :title="t.key === 'daily' ? 'فاز ۵' : t.key === 'calendar' ? 'فاز ۶' : undefined"
                    @click="setTab(t.key)"
                >
                    {{ t.label }}
                </button>
            </div>

            <Button size="sm" @click="openCreate">
                <Plus class="h-3.5 w-3.5" />
                ایجاد وظیفه
            </Button>
            <Printer class="ms-auto h-4 w-4 text-[var(--slate-300)]" />
        </div>

        <TaskGroups :tasks="tasks" show-project @open="openTask" />

        <TaskModal
            :open="modalOpen"
            :task-id="modalTaskId"
            :projects="projects"
            @close="modalOpen = false"
            @saved="router.reload({ only: ['tasks'] })"
        />
    </TaskworkLayout>
</template>
