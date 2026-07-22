<script setup lang="ts">
import TaskModal from '@/components/taskwork/TaskModal.vue';
import TaskRow from '@/components/taskwork/TaskRow.vue';
import UserAvatar from '@/components/taskwork/UserAvatar.vue';
import TaskworkLayout from '@/layouts/TaskworkLayout.vue';
import { faNum, timeGreeting } from '@/lib/fa';
import type { SharedData } from '@/types';
import type { TaskRowData } from '@/types/taskwork';
import { Link, router, usePage } from '@inertiajs/vue3';
import { AlarmClock, CalendarCheck, Eye } from 'lucide-vue-next';
import { computed, ref } from 'vue';

const props = defineProps<{
    counters: { today: number; delayed: number; followups: number };
    myTasks: { data: TaskRowData[] } | TaskRowData[];
    myTasksTotal: number;
    followupTasks: { data: TaskRowData[] } | TaskRowData[];
}>();

const myTasks = computed<TaskRowData[]>(() =>
    Array.isArray(props.myTasks) ? props.myTasks : (props.myTasks.data ?? []),
);
const followupTasks = computed<TaskRowData[]>(() =>
    Array.isArray(props.followupTasks) ? props.followupTasks : (props.followupTasks.data ?? []),
);

const page = usePage<SharedData>();
const user = computed(() => page.props.auth?.user);
const workspace = computed(() => page.props.currentWorkspace ?? null);
const workspaces = computed(() => page.props.workspaces ?? []);
const coworkers = computed(() => page.props.coworkers ?? []);

const jalaliToday = computed(() =>
    new Intl.DateTimeFormat('fa-IR-u-ca-persian', { weekday: 'long', day: 'numeric', month: 'long' }).format(new Date()),
);

const modalOpen = ref(false);
const modalTaskId = ref<number | null>(null);
const openTask = (id: number) => {
    modalTaskId.value = id;
    modalOpen.value = true;
};

const CARDS = computed(() => [
    { icon: CalendarCheck, label: 'کارهای امروز من', value: props.counters.today, color: 'var(--blue-500)', href: route('tasks.index', { tab: 'mine' }) },
    { icon: AlarmClock, label: 'کارهای دارای تاخیر', value: props.counters.delayed, color: 'var(--danger-500)', href: route('tasks.index', { tab: 'mine' }) },
    { icon: Eye, label: 'کارهای قابل پیگیری', value: props.counters.followups, color: 'var(--warning-500)', href: route('tasks.index', { tab: 'followups' }) },
]);
</script>

<template>
    <TaskworkLayout title="داشبورد">
        <div class="mb-5 flex items-center gap-3">
            <h1 class="text-xl font-extrabold text-[var(--text-strong)]">میزکار «{{ workspace?.name ?? '' }}»</h1>
        </div>

        <!-- profile card -->
        <div class="rounded-2xl border border-[var(--border-subtle)] bg-white p-5 shadow-sm">
            <div class="flex flex-wrap items-center gap-4">
                <UserAvatar v-if="user" :initials="user.initials" :color="user.avatar_color" :src="(user as any)?.avatar_url" :size="56" />
                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="text-base font-extrabold text-[var(--text-strong)]">{{ user?.name }}</span>
                        <span class="inline-flex items-center gap-1 rounded-full bg-[var(--success-50)] px-2 py-0.5 text-xs font-bold text-[var(--success-500)]">● آنلاین</span>
                    </div>
                    <div v-if="workspace?.job_title" class="mt-0.5 text-sm text-[var(--text-muted)]">{{ workspace.job_title }}</div>
                    <div class="mt-0.5 text-sm font-semibold text-[var(--text-body)]">{{ timeGreeting() }} {{ jalaliToday }}</div>
                </div>
                <div v-if="workspaces.length > 1" class="text-xs text-[var(--text-muted)]">
                    سایر میزکارهای شما:
                    <button
                        v-for="w in workspaces.filter((x) => x.id !== workspace?.id)"
                        :key="w.id"
                        class="ms-1 font-bold text-[var(--text-link)] hover:text-[var(--text-link-hover)]"
                        @click="router.post(route('workspaces.switch', w.id))"
                    >
                        {{ w.name }}
                    </button>
                </div>
            </div>
        </div>

        <!-- stat cards -->
        <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-3">
            <Link
                v-for="c in CARDS"
                :key="c.label"
                :href="c.href"
                class="flex items-center gap-4 rounded-2xl border border-[var(--border-subtle)] bg-white p-4 shadow-sm transition-shadow hover:shadow-md"
            >
                <span class="grid h-11 w-11 flex-none place-items-center rounded-xl" :style="{ background: 'color-mix(in srgb, ' + c.color + ' 12%, white)' }">
                    <component :is="c.icon" class="h-5 w-5" :style="{ color: c.color }" />
                </span>
                <span class="flex-1 text-sm font-bold text-[var(--text-body)]">{{ c.label }}</span>
                <span class="text-2xl font-black" :style="{ color: c.color }">{{ faNum(c.value) }}</span>
            </Link>
        </div>

        <!-- coworkers row -->
        <div class="mt-4 flex items-center gap-2 rounded-2xl border border-[var(--border-subtle)] bg-white px-4 py-3 shadow-sm">
            <span class="text-xs font-bold text-[var(--text-muted)]">همکاران من:</span>
            <div class="flex flex-wrap">
                <UserAvatar
                    v-for="c in coworkers"
                    :key="c.id"
                    :initials="c.initials" :src="c.avatar_url"
                    :color="c.avatar_color"
                    :online="c.online"
                    :size="30"
                    class="-ms-1.5 rounded-full border-2 border-white"
                    :title="c.name"
                />
            </div>
        </div>

        <!-- two lists -->
        <div class="mt-4 grid grid-cols-1 gap-4 lg:grid-cols-2">
            <section class="overflow-hidden rounded-2xl border border-[var(--border-subtle)] bg-white shadow-sm">
                <header class="bg-[var(--success-500)] px-4 py-2.5 text-[12.5px] font-extrabold text-white">
                    کارهای من ({{ faNum(myTasksTotal) }} مورد)
                </header>
                <TaskRow v-for="t in myTasks" :key="t.id" :task="t" show-project @open="openTask" />
                <div v-if="myTasks.length === 0" class="py-10 text-center text-xs text-[var(--text-muted)]">کاری برای امروز ندارید 🎉</div>
                <div class="p-3 text-center">
                    <Link :href="route('tasks.index', { tab: 'mine' })" class="text-xs font-bold text-[var(--text-link)]">مشاهده همه</Link>
                </div>
            </section>

            <section class="overflow-hidden rounded-2xl border border-[var(--border-subtle)] bg-white shadow-sm">
                <header class="bg-[var(--danger-500)] px-4 py-2.5 text-[12.5px] font-extrabold text-white">
                    پیگیری از دیگران ({{ faNum(counters.followups) }} مورد)
                </header>
                <TaskRow v-for="t in followupTasks" :key="t.id" :task="t" show-project @open="openTask" />
                <div v-if="followupTasks.length === 0" class="py-10 text-center text-xs text-[var(--text-muted)]">موردی برای پیگیری نیست.</div>
                <div class="p-3 text-center">
                    <Link :href="route('tasks.index', { tab: 'followups' })" class="text-xs font-bold text-[var(--text-link)]">مشاهده همه</Link>
                </div>
            </section>
        </div>

        <TaskModal
            :open="modalOpen"
            :task-id="modalTaskId"
            @close="modalOpen = false"
            @saved="router.reload()"
        />
    </TaskworkLayout>
</template>
