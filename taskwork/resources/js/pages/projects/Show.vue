<script setup lang="ts">
import ProjectBoard from '@/components/taskwork/ProjectBoard.vue';
import ProjectStatsPanel, { type ProjectStats } from '@/components/taskwork/ProjectStatsPanel.vue';
import TaskGroups from '@/components/taskwork/TaskGroups.vue';
import TaskModal from '@/components/taskwork/TaskModal.vue';
import UserAvatar from '@/components/taskwork/UserAvatar.vue';
import { Button } from '@/components/ui/button';
import TaskworkLayout from '@/layouts/TaskworkLayout.vue';
import { faNum } from '@/lib/fa';
import type { SharedData } from '@/types';
import type { ProjectData, TaskRowData } from '@/types/taskwork';
import { Link, router, usePage } from '@inertiajs/vue3';
import { ArrowRight, Plus, Printer, UserPlus, Video } from 'lucide-vue-next';
import { computed, ref } from 'vue';

const props = defineProps<{
    project: { data: ProjectData } | ProjectData;
    tasks: { data: TaskRowData[] } | TaskRowData[];
    filter: string;
    canUpdate: boolean;
    stats: ProjectStats;
}>();

const project = computed<ProjectData>(() => ('data' in props.project ? props.project.data : props.project));
const tasks = computed<TaskRowData[]>(() => (Array.isArray(props.tasks) ? props.tasks : (props.tasks.data ?? [])));

const page = usePage<SharedData>();
const coworkers = computed(() => page.props.coworkers ?? []);

type Tab = 'group' | 'tasks' | 'board';
const tab = ref<Tab>('tasks');

/* task modal */
const modalOpen = ref(false);
const modalTaskId = ref<number | null>(null);
const modalColumnId = ref<number | null>(null);
const openCreate = () => {
    modalTaskId.value = null;
    modalColumnId.value = null;
    modalOpen.value = true;
};
const openCreateInColumn = (columnId: number) => {
    modalTaskId.value = null;
    modalColumnId.value = columnId;
    modalOpen.value = true;
};
const openTask = (id: number) => {
    modalTaskId.value = id;
    modalOpen.value = true;
};

const projectOption = computed(() => [{
    id: project.value.id,
    name: project.value.name,
    color: project.value.color,
    default_column_id: project.value.board_columns?.find((c) => c.is_default)?.id ?? null,
}]);

const setFilter = (value: string) =>
    router.get(route('projects.show', project.value.id), { filter: value }, { preserveState: true, preserveScroll: true, only: ['tasks', 'filter'] });

/* add member */
const addingMember = ref(false);
const addMember = (userId: number) => {
    router.post(route('projects.members.store', project.value.id), { user_id: userId }, {
        preserveScroll: true,
        onSuccess: () => (addingMember.value = false),
    });
};
const nonMembers = computed(() =>
    coworkers.value.filter((c) => !(project.value.members ?? []).some((m) => m.user_id === c.id)),
);

const FILTERS: { value: string; label: string }[] = [
    { value: 'open', label: 'کارهای انجام نشده' },
    { value: 'done', label: 'انجام شده' },
    { value: 'all', label: 'همه' },
];
</script>

<template>
    <TaskworkLayout :title="project.name">
        <!-- header -->
        <div class="mb-4 flex flex-wrap items-center gap-3">
            <Link :href="route('projects.index')" class="text-[var(--slate-400)] hover:text-[var(--text-strong)]">
                <ArrowRight class="h-5 w-5" />
            </Link>
            <span class="grid h-10 w-10 place-items-center rounded-full text-sm font-extrabold text-white" :style="{ background: project.color }">
                {{ project.avatar_text }}
            </span>
            <h1 class="text-lg font-extrabold text-[var(--text-strong)]">{{ project.name }}</h1>

            <div class="ms-auto flex items-center gap-2">
                <span class="text-[11px] font-bold text-[var(--text-muted)]">اعضا:</span>
                <div class="flex">
                    <UserAvatar
                        v-for="m in project.members ?? []"
                        :key="m.id"
                        :initials="m.initials ?? ''"
                        :color="m.avatar_color"
                        :size="28"
                        class="-ms-1.5 rounded-full border-2 border-white"
                        :title="(m.name ?? '') + (m.role === 'manager' ? ' (مدیر)' : '')"
                    />
                </div>
                <div v-if="canUpdate" class="relative">
                    <button
                        class="grid h-7 w-7 place-items-center rounded-full border border-dashed border-[var(--border-default)] text-[var(--slate-400)] hover:border-[var(--blue-400)] hover:text-[var(--blue-500)]"
                        title="افزودن عضو"
                        @click="addingMember = !addingMember"
                    >
                        <UserPlus class="h-3.5 w-3.5" />
                    </button>
                    <div
                        v-if="addingMember"
                        class="absolute end-0 top-9 z-30 w-56 rounded-xl border border-[var(--border-subtle)] bg-white p-2 shadow-lg"
                    >
                        <div v-if="nonMembers.length === 0" class="p-2 text-[11px] text-[var(--text-muted)]">همه اعضای میزکار عضو این پروژه‌اند.</div>
                        <button
                            v-for="c in nonMembers"
                            :key="c.id"
                            class="flex w-full items-center gap-2 rounded-lg px-2 py-1.5 text-start text-xs font-bold hover:bg-[var(--blue-50)]"
                            @click="addMember(c.id)"
                        >
                            <UserAvatar :initials="c.initials" :color="c.avatar_color" :size="22" />
                            {{ c.name }}
                        </button>
                    </div>
                </div>
                <Button variant="outline" size="sm" disabled title="فاز ۶">
                    <Video class="h-3.5 w-3.5" />
                    جلسه آنلاین
                </Button>
            </div>
        </div>

        <!-- tabs -->
        <div class="mb-4 flex gap-1 border-b border-[var(--border-subtle)]">
            <button
                v-for="t in [
                    { key: 'group', label: 'گروه پروژه' },
                    { key: 'tasks', label: 'وظایف پروژه' },
                    { key: 'board', label: 'بورد پروژه' },
                ]"
                :key="t.key"
                class="-mb-px border-b-2 px-4 py-2 text-[12.5px] font-bold transition-colors"
                :class="tab === t.key
                    ? 'border-[var(--blue-500)] text-[var(--blue-600)]'
                    : 'border-transparent text-[var(--text-muted)] hover:text-[var(--text-strong)]'"
                @click="tab = t.key as Tab"
            >
                {{ t.label }}
            </button>
        </div>

        <!-- tab: گروه پروژه — chat (phase 3) + live stats panel -->
        <div v-if="tab === 'group'" class="grid grid-cols-1 gap-4 lg:grid-cols-3">
            <div class="rounded-2xl border border-[var(--border-subtle)] bg-white py-20 text-center text-sm text-[var(--text-muted)] lg:col-span-2">
                چتِ گروه پروژه در فاز ۳ (Real-time) فعال می‌شود.
            </div>
            <ProjectStatsPanel :stats="stats" />
        </div>

        <!-- tab: وظایف پروژه -->
        <template v-else-if="tab === 'tasks'">
            <div class="mb-3 flex flex-wrap items-center gap-2">
                <span class="text-[11px] font-bold text-[var(--text-muted)]">نمایش:</span>
                <select
                    :value="filter"
                    class="h-8 rounded-lg border border-[var(--border-default)] bg-white px-2 text-[11px] font-bold"
                    @change="setFilter(($event.target as HTMLSelectElement).value)"
                >
                    <option v-for="f in FILTERS" :key="f.value" :value="f.value">{{ f.label }}</option>
                </select>
                <Button size="sm" @click="openCreate">
                    <Plus class="h-3.5 w-3.5" />
                    ایجاد وظیفه
                </Button>
                <span class="ms-auto text-[11px] text-[var(--text-muted)]">{{ faNum(tasks.length) }} وظیفه</span>
                <Printer class="h-4 w-4 text-[var(--slate-300)]" />
            </div>

            <TaskGroups :tasks="tasks" @open="openTask" />
        </template>

        <!-- tab: بورد پروژه -->
        <ProjectBoard
            v-else
            :project="project"
            :tasks="tasks"
            :can-update="canUpdate"
            @open="openTask"
            @create="openCreateInColumn"
        />

        <TaskModal
            :open="modalOpen"
            :task-id="modalTaskId"
            :projects="projectOption"
            :default-project-id="project.id"
            :default-column-id="modalColumnId"
            @close="modalOpen = false"
            @saved="router.reload({ only: ['tasks', 'project', 'stats'] })"
        />
    </TaskworkLayout>
</template>
