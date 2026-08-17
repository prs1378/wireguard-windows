<script setup lang="ts">
import TaskGroups from '@/components/taskwork/TaskGroups.vue';
import TaskModal from '@/components/taskwork/TaskModal.vue';
import { Button } from '@/components/ui/button';
import TaskworkLayout from '@/layouts/TaskworkLayout.vue';
import type { ProjectOption, TaskRowData } from '@/types/taskwork';
import { router } from '@inertiajs/vue3';
import LabelsManagerModal from '@/components/taskwork/LabelsManagerModal.vue';
import RecurrencesModal from '@/components/taskwork/RecurrencesModal.vue';
import TaskRow from '@/components/taskwork/TaskRow.vue';
import { faNum } from '@/lib/fa';
import { addMonths, eachDayOfInterval, endOfMonth, endOfWeek, isSameMonth, startOfMonth, startOfWeek } from 'date-fns-jalali';
import { ChevronLeft, ChevronRight, Plus, Printer, Repeat2 } from 'lucide-vue-next';
import { computed, onMounted, ref } from 'vue';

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
    if (key === 'calendar') {
        loadCalendar(calCursor.value);
        return;
    }
    router.get(route('tasks.index'), { tab: key }, { preserveState: true, only: ['tasks', 'tab'] });
};

/* «تقویم» — Jalali month grid */
const calCursor = ref(new Date());
const gregKey = (d: Date) =>
    `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
const todayKey = gregKey(new Date());
const calDays = computed(() =>
    eachDayOfInterval({
        start: startOfWeek(startOfMonth(calCursor.value), { weekStartsOn: 6 }),
        end: endOfWeek(endOfMonth(calCursor.value), { weekStartsOn: 6 }),
    }),
);
const calTitle = computed(() =>
    new Intl.DateTimeFormat('fa-IR-u-ca-persian', { month: 'long', year: 'numeric' }).format(calCursor.value),
);
const dayNum = (d: Date) => new Intl.DateTimeFormat('fa-IR-u-ca-persian', { day: 'numeric' }).format(d);
const WEEKDAYS = ['شنبه', 'یکشنبه', 'دوشنبه', 'سه‌شنبه', 'چهارشنبه', 'پنجشنبه', 'جمعه'];
const tasksByDate = computed(() => {
    const map: Record<string, TaskRowData[]> = {};
    for (const t of tasks.value) {
        if (!t.due_date) continue;
        (map[t.due_date] ??= []).push(t);
    }
    return map;
});
const loadCalendar = (cursor: Date) => {
    calCursor.value = cursor;
    router.get(
        route('tasks.index'),
        {
            tab: 'calendar',
            from: gregKey(startOfMonth(cursor)),
            to: gregKey(endOfMonth(cursor)),
            label: props.filters.label,
            project: props.filters.project,
        },
        { preserveState: true, only: ['tasks', 'tab'] },
    );
};

const applyFilter = (patch: Record<string, unknown>) => {
    router.get(
        route('tasks.index'),
        { tab: props.tab, label: props.filters.label, project: props.filters.project, sort: props.filters.sort, ...patch },
        { preserveState: true, only: ['tasks', 'filters'] },
    );
};

const recurrencesOpen = ref(false);
const labelsOpen = ref(false);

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
const createDueDate = ref<string | null>(null);
const openCreate = () => {
    modalTaskId.value = null;
    createDueDate.value = null;
    modalOpen.value = true;
};
/** «تقویم»: click on a day → create a task pre-dated to it. */
const openCreateOn = (d: Date) => {
    modalTaskId.value = null;
    createDueDate.value = gregKey(d);
    modalOpen.value = true;
};
const openTask = (id: number) => {
    modalTaskId.value = id;
    modalOpen.value = true;
};

const printPage = () => window.print();

onMounted(() => {
    // Deep link from bookmarks/notifications: /tasks?task=ID opens the modal.
    const id = Number(new URLSearchParams(window.location.search).get('task'));
    if (id > 0) openTask(id);
});
</script>

<template>
    <TaskworkLayout title="وظایف">
        <div class="mb-4 rounded-2xl bg-[var(--success-500)] px-5 py-3 text-white">
            <h1 class="text-lg font-extrabold">وظایف</h1>
        </div>

        <div class="print-hide mb-4 flex flex-wrap items-center gap-2">
            <div class="flex gap-1 rounded-full border border-[var(--border-subtle)] bg-white p-1">
                <button
                    v-for="t in TABS"
                    :key="t.key"
                    class="rounded-full px-3.5 py-1.5 text-[11.5px] font-bold transition-colors"
                    :class="tab === t.key
                        ? 'bg-[var(--blue-500)] text-white'
                        : 'text-[var(--text-muted)] hover:text-[var(--text-strong)]'"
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
            <button
                class="h-8 rounded-lg border border-dashed border-[var(--border-default)] px-2.5 text-[11px] font-bold text-[var(--text-muted)] hover:border-[var(--blue-400)] hover:text-[var(--blue-600)]"
                @click="labelsOpen = true"
            >
                مدیریت برچسب‌ها
            </button>

            <select
                class="h-8 rounded-lg border border-[var(--border-default)] bg-white px-2 text-[11px] font-bold"
                :value="filters.sort"
                @change="applyFilter({ sort: ($event.target as HTMLSelectElement).value })"
            >
                <option value="default">مرتب‌سازی: پیش‌فرض</option>
                <option value="due">مرتب‌سازی: مهلت</option>
                <option value="weight">مرتب‌سازی: وزن</option>
            </select>

            <button
                type="button"
                title="پرینت وظایف"
                class="ms-auto grid h-8 w-8 place-items-center rounded-lg text-[var(--slate-400)] hover:bg-[var(--slate-50)] hover:text-[var(--text-strong)]"
                @click="printPage"
            >
                <Printer class="h-4 w-4" />
            </button>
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
        <div v-else-if="tab === 'calendar'" class="overflow-hidden rounded-2xl border border-[var(--border-subtle)] bg-white">
            <header class="flex items-center gap-2 border-b border-[var(--border-subtle)] px-4 py-2.5">
                <button
                    class="grid h-7 w-7 place-items-center rounded-full text-[var(--slate-400)] hover:bg-[var(--slate-50)]"
                    title="ماه قبل"
                    @click="loadCalendar(addMonths(calCursor, -1))"
                >
                    <ChevronRight class="h-4 w-4" />
                </button>
                <b class="min-w-28 text-center text-[13px] text-[var(--text-strong)]">{{ calTitle }}</b>
                <button
                    class="grid h-7 w-7 place-items-center rounded-full text-[var(--slate-400)] hover:bg-[var(--slate-50)]"
                    title="ماه بعد"
                    @click="loadCalendar(addMonths(calCursor, 1))"
                >
                    <ChevronLeft class="h-4 w-4" />
                </button>
                <button class="ms-auto text-[11px] font-bold text-[var(--blue-500)]" @click="loadCalendar(new Date())">امروز</button>
            </header>

            <div class="border-b border-[var(--border-subtle)] bg-[var(--blue-50)] px-4 py-2 text-[10.5px] font-bold leading-5 text-[var(--blue-600)]">
                وظیفه‌ها بر اساس «مهلت انجام» روی تقویم شمسی نمایش داده می‌شوند — روی هر روز کلیک کنید تا وظیفه‌ای با همان مهلت بسازید، و روی هر وظیفه کلیک کنید تا جزئیاتش باز شود.
            </div>

            <div class="grid grid-cols-7 border-b border-[var(--border-subtle)] bg-[var(--slate-50)]">
                <div v-for="w in WEEKDAYS" :key="w" class="py-1.5 text-center text-[10px] font-extrabold text-[var(--text-muted)]">{{ w }}</div>
            </div>

            <div class="grid grid-cols-7">
                <div
                    v-for="d in calDays"
                    :key="gregKey(d)"
                    class="min-h-24 cursor-pointer border-b border-e border-[var(--border-subtle)] p-1.5 transition-colors hover:bg-[var(--blue-50)]/50"
                    :class="{ 'bg-[var(--slate-50)]/60': !isSameMonth(d, calCursor) }"
                    :title="'ایجاد وظیفه برای این روز'"
                    @click.self="openCreateOn(d)"
                >
                    <span
                        class="mb-1 grid h-6 w-6 place-items-center rounded-full text-[10.5px] font-bold"
                        :class="gregKey(d) === todayKey
                            ? 'bg-[var(--blue-500)] text-white'
                            : isSameMonth(d, calCursor) ? 'text-[var(--text-body)]' : 'text-[var(--slate-300)]'"
                        @click="openCreateOn(d)"
                    >
                        {{ dayNum(d) }}
                    </span>
                    <button
                        v-for="t in tasksByDate[gregKey(d)] ?? []"
                        :key="t.id"
                        class="mb-1 block w-full truncate rounded-md px-1.5 py-1 text-start text-[9.5px] font-bold"
                        :class="t.is_completed
                            ? 'bg-[var(--success-50)] text-[var(--success-500)] line-through'
                            : t.is_delayed
                              ? 'bg-[var(--danger-50)] text-[var(--danger-500)]'
                              : 'text-white'"
                        :style="!t.is_completed && !t.is_delayed ? { background: t.project?.color ?? 'var(--blue-500)' } : {}"
                        :title="t.title"
                        @click="openTask(t.id)"
                    >
                        {{ t.title }}
                    </button>
                </div>
            </div>
        </div>
        <TaskGroups v-else :tasks="tasks" show-project @open="openTask" />

        <RecurrencesModal :open="recurrencesOpen" :projects="projects" @close="recurrencesOpen = false" />
        <LabelsManagerModal :open="labelsOpen" :labels="labels" @close="labelsOpen = false" />

        <TaskModal
            :open="modalOpen"
            :task-id="modalTaskId"
            :projects="projects"
            :labels="labels"
            :default-due-date="createDueDate"
            @close="modalOpen = false"
            @saved="router.reload({ only: ['tasks'] })"
        />
    </TaskworkLayout>
</template>
