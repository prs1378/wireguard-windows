<script setup lang="ts">
import TaskGroups from '@/components/taskwork/TaskGroups.vue';
import TaskModal from '@/components/taskwork/TaskModal.vue';
import { Button } from '@/components/ui/button';
import TaskworkLayout from '@/layouts/TaskworkLayout.vue';
import type { ProjectOption, TaskRowData } from '@/types/taskwork';
import { router } from '@inertiajs/vue3';
import RecurrencesModal from '@/components/taskwork/RecurrencesModal.vue';
import TaskRow from '@/components/taskwork/TaskRow.vue';
import { faNum } from '@/lib/fa';
import { Plus, Printer, Repeat2 } from 'lucide-vue-next';
import { computed, ref } from 'vue';

const props = defineProps<{
    tab: string;
    tasks: { data: TaskRowData[] } | TaskRowData[];
    projects: ProjectOption[];
    labels: { id: number; title: string; color: string }[];
    filters: { label: number | null; project: number | null; sort: string };
}>();

const tasks = computed<TaskRowData[]>(() => (Array.isArray(props.tasks) ? props.tasks : (props.tasks.data ?? [])));

const TABS = [
    { key: 'mine', label: 'کارهای من' },
    { key: 'followups', label: 'پیگیری از دیگران' },
    { key: 'daily', label: 'انجام شده روزانه' },
    { key: 'calendar', label: 'تقویم' },
];

const setTab = (key: string) => {
    if (key === 'calendar') return; // phase 6
    router.get(route('tasks.index'), { tab: key }, { preserveState: true, only: ['tasks', 'tab'] });
};

const applyFilter = (patch: Record<string, unknown>) => {
    router.get(
        route('tasks.index'),
        { tab: props.tab, label: props.filters.label, project: props.filters.project, sort: props.filters.sort, ...patch },
        { preserveState: true, only: ['tasks', 'filters'] },
    );
};

const recurrencesOpen = ref(false);

/** Daily-done grouping for the «انجام شده روزانه» tab. */
const dailyGroups = computed(() => {
    const groups: { label: string; tasks: TaskRowData[] }[] = [];
    for (const t of tasks.value) {
        const label = t.completed_day_label ?? '—';
        const last = groups[groups.length - 1];
        if (last && last.label === label) last.tasks.push(t);
        else groups.push({ label, tasks: [t] });
    }
    return groups;
});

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
                        : t.key === 'calendar'
                          ? 'cursor-not-allowed text-[var(--slate-300)]'
                          : 'text-[var(--text-muted)] hover:text-[var(--text-strong)]'"
                    :title="t.key === 'calendar' ? 'فاز ۶' : undefined"
                    @click="setTab(t.key)"
                >
                    {{ t.label }}
                </button>
            </div>

            <Button size="sm" @click="openCreate">
                <Plus class="h-3.5 w-3.5" />
                ایجاد وظیفه
            </Button>
            <Button size="sm" variant="outline" @click="recurrencesOpen = true">
                <Repeat2 class="h-3.5 w-3.5" />
                تکرارشونده‌ها
            </Button>

            <select
                class="h-8 rounded-lg border border-[var(--border-default)] bg-white px-2 text-[11px] font-bold"
                :value="filters.project ?? ''"
                @change="applyFilter({ project: ($event.target as HTMLSelectElement).value || null })"
            >
                <option value="">دسته‌بندی کارها: همه</option>
                <option v-for="p in projects" :key="p.id" :value="p.id">{{ p.name }}</option>
            </select>

            <select
                class="h-8 rounded-lg border border-[var(--border-default)] bg-white px-2 text-[11px] font-bold"
                :value="filters.label ?? ''"
                @change="applyFilter({ label: ($event.target as HTMLSelectElement).value || null })"
            >
                <option value="">برچسب‌ها: همه</option>
                <option v-for="l in labels" :key="l.id" :value="l.id">{{ l.title }}</option>
            </select>

            <select
                class="h-8 rounded-lg border border-[var(--border-default)] bg-white px-2 text-[11px] font-bold"
                :value="filters.sort"
                @change="applyFilter({ sort: ($event.target as HTMLSelectElement).value })"
            >
                <option value="default">مرتب‌سازی: پیش‌فرض</option>
                <option value="due">مرتب‌سازی: مهلت</option>
                <option value="weight">مرتب‌سازی: وزن</option>
            </select>

            <Printer class="ms-auto h-4 w-4 text-[var(--slate-300)]" />
        </div>

        <template v-if="tab === 'daily'">
            <div v-if="dailyGroups.length === 0" class="rounded-2xl border border-[var(--border-subtle)] bg-white py-16 text-center text-sm text-[var(--text-muted)]">
                هنوز وظیفه‌ی انجام‌شده‌ای ندارید.
            </div>
            <div v-else class="flex flex-col gap-4">
                <section v-for="g in dailyGroups" :key="g.label" class="overflow-hidden rounded-2xl border border-[var(--border-subtle)] bg-white">
                    <header class="border-b border-[var(--border-subtle)] bg-[var(--success-50)] px-3.5 py-2 text-[11.5px] font-extrabold text-[var(--success-500)]">
                        {{ g.label }} ({{ faNum(g.tasks.length) }} مورد)
                    </header>
                    <TaskRow v-for="t in g.tasks" :key="t.id" :task="t" show-project @open="openTask" />
                </section>
            </div>
        </template>
        <TaskGroups v-else :tasks="tasks" show-project @open="openTask" />

        <RecurrencesModal :open="recurrencesOpen" :projects="projects" @close="recurrencesOpen = false" />

        <TaskModal
            :open="modalOpen"
            :task-id="modalTaskId"
            :projects="projects"
            :labels="labels"
            @close="modalOpen = false"
            @saved="router.reload({ only: ['tasks'] })"
        />
    </TaskworkLayout>
</template>
