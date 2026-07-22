<script setup lang="ts">
import UserAvatar from '@/components/taskwork/UserAvatar.vue';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import TaskworkLayout from '@/layouts/TaskworkLayout.vue';
import { faNum } from '@/lib/fa';
import type { SharedData } from '@/types';
import type { ProjectData } from '@/types/taskwork';
import { Link, useForm, usePage } from '@inertiajs/vue3';
import { Check, LoaderCircle, Plus, Settings } from 'lucide-vue-next';
import { computed, ref } from 'vue';

const props = defineProps<{ projects: { data: ProjectData[] } | ProjectData[] }>();

const projects = computed<ProjectData[]>(() =>
    Array.isArray(props.projects) ? props.projects : (props.projects.data ?? []),
);

const page = usePage<SharedData>();
const coworkers = computed(() => page.props.coworkers ?? []);
const filter = ref('');

const filtered = computed(() =>
    projects.value.filter((p) => p.name.includes(filter.value.trim())),
);

// Weighted progress per spec §6; falls back to plain counts when absent.
const percent = (p: ProjectData & { weighted_percent?: number }) => {
    if (typeof p.weighted_percent === 'number') return p.weighted_percent;
    const total = p.tasks_total ?? 0;
    return total === 0 ? 0 : Math.round(((p.tasks_done ?? 0) / total) * 100);
};

/* create modal */
const PALETTE = ['#1a5f96', '#7c3aed', '#c026d3', '#ea580c', '#65a30d', '#0d9488', '#2b90d9', '#a16207', '#be123c', '#5d6577'];
const createOpen = ref(false);
const form = useForm({
    name: '',
    color: PALETTE[6],
    avatar_text: '',
    member_ids: [] as number[],
});

const toggleMember = (id: number) => {
    form.member_ids = form.member_ids.includes(id)
        ? form.member_ids.filter((x) => x !== id)
        : [...form.member_ids, id];
};

const submit = () => {
    form.post(route('projects.store'), {
        onSuccess: () => {
            createOpen.value = false;
            form.reset();
        },
    });
};

/* project settings modal */
const settingsProject = ref<ProjectData | null>(null);
const settingsForm = useForm({ name: '', color: PALETTE[6], avatar_text: '' });

const openSettings = (p: ProjectData) => {
    settingsProject.value = p;
    settingsForm.clearErrors();
    settingsForm.name = p.name;
    settingsForm.color = p.color;
    settingsForm.avatar_text = p.avatar_text ?? '';
};

const saveSettings = () => {
    if (!settingsProject.value) return;
    settingsForm.patch(route('projects.update', settingsProject.value.id), {
        preserveScroll: true,
        onSuccess: () => (settingsProject.value = null),
    });
};

const archiveProject = () => {
    if (!settingsProject.value) return;
    if (!confirm(`پروژه «${settingsProject.value.name}» بایگانی شود؟`)) return;
    useForm({}).post(route('projects.archive', settingsProject.value.id), {
        preserveScroll: true,
        onSuccess: () => (settingsProject.value = null),
    });
};
</script>

<template>
    <TaskworkLayout title="پروژه‌ها">
        <div class="mb-5 flex flex-wrap items-center gap-3">
            <h1 class="text-xl font-extrabold text-[var(--text-strong)]">پروژه‌ها</h1>
            <Button size="sm" @click="createOpen = true">
                <Plus class="h-4 w-4" />
                ایجاد پروژه جدید
            </Button>
            <Input v-model="filter" placeholder="فیلتر عنوان پروژه ..." class="h-9 w-56 text-xs" />
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <Link
                v-for="p in filtered"
                :key="p.id"
                :href="route('projects.show', p.id)"
                class="group rounded-2xl border border-[var(--border-subtle)] bg-white p-4 shadow-sm transition-shadow hover:shadow-md"
            >
                <div class="flex items-center gap-3">
                    <span class="grid h-11 w-11 flex-none place-items-center rounded-full text-sm font-extrabold text-white" :style="{ background: p.color }">
                        {{ p.avatar_text }}
                    </span>
                    <span class="flex-1 truncate text-sm font-extrabold text-[var(--text-strong)]">{{ p.name }}</span>
                    <button
                        class="grid h-7 w-7 place-items-center rounded-full text-[var(--slate-300)] opacity-0 transition-opacity hover:bg-[var(--slate-50)] hover:text-[var(--text-strong)] group-hover:opacity-100"
                        title="تنظیمات پروژه"
                        @click.prevent.stop="openSettings(p)"
                    >
                        <Settings class="h-4 w-4" />
                    </button>
                </div>

                <div class="mt-4">
                    <div class="mb-1 flex items-center justify-between text-[10.5px] font-bold text-[var(--text-muted)]">
                        <span>وضعیت کل پروژه:</span>
                        <span>{{ faNum(percent(p)) }}٪</span>
                    </div>
                    <div class="h-2 overflow-hidden rounded-full bg-[var(--slate-100)]">
                        <div class="h-full rounded-full bg-[var(--success-500)] transition-all" :style="{ width: percent(p) + '%' }"></div>
                    </div>
                </div>

                <div v-if="(p as any).my_tasks_total > 0" class="mt-2.5">
                    <div class="mb-1 flex items-center justify-between text-[10.5px] font-bold text-[var(--text-muted)]">
                        <span>کارهای من:</span>
                        <span>{{ faNum(Math.round(((p as any).my_tasks_done / (p as any).my_tasks_total) * 100)) }}٪ ({{ faNum((p as any).my_tasks_done) }} از {{ faNum((p as any).my_tasks_total) }})</span>
                    </div>
                    <div class="h-2 overflow-hidden rounded-full bg-[var(--slate-100)]">
                        <div
                            class="h-full rounded-full bg-[var(--blue-500)] transition-all"
                            :style="{ width: Math.round(((p as any).my_tasks_done / (p as any).my_tasks_total) * 100) + '%' }"
                        ></div>
                    </div>
                </div>

                <div class="mt-3 flex items-center justify-between text-[10.5px] text-[var(--text-muted)]">
                    <span v-if="p.last_done_relative">آخرین وظیفه انجام شده: {{ p.last_done_relative }}</span>
                    <span v-else class="inline-flex items-center gap-1 text-[var(--success-500)]"><Check class="h-3 w-3" /><Check class="-ms-2 h-3 w-3" /></span>
                    <span>وظایف انجام شده: {{ faNum(p.tasks_done ?? 0) }} از {{ faNum(p.tasks_total ?? 0) }}</span>
                </div>
            </Link>

            <!-- dashed create card -->
            <button
                class="grid min-h-36 place-items-center rounded-2xl border-2 border-dashed border-[var(--border-default)] text-[var(--slate-400)] transition-colors hover:border-[var(--blue-400)] hover:text-[var(--blue-500)]"
                @click="createOpen = true"
            >
                <Plus class="h-8 w-8" />
            </button>
        </div>

        <!-- project settings modal -->
        <Dialog :open="settingsProject !== null" @update:open="(v: boolean) => !v && (settingsProject = null)">
            <DialogContent class="max-w-md" dir="rtl">
                <DialogTitle class="text-base font-extrabold text-[var(--text-strong)]">تنظیمات پروژه «{{ settingsProject?.name }}»</DialogTitle>
                <form class="mt-3 flex flex-col gap-4" @submit.prevent="saveSettings">
                    <div>
                        <label class="mb-1 block text-xs font-bold text-[var(--text-muted)]">نام پروژه</label>
                        <Input v-model="settingsForm.name" required />
                        <p v-if="settingsForm.errors.name" class="mt-1 text-xs font-bold text-[var(--danger-500)]">{{ settingsForm.errors.name }}</p>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-bold text-[var(--text-muted)]">رنگ پروژه</label>
                        <div class="flex flex-wrap gap-1.5">
                            <button
                                v-for="c in PALETTE"
                                :key="c"
                                type="button"
                                class="grid h-7 w-7 place-items-center rounded-full text-white"
                                :style="{ background: c, outline: settingsForm.color === c ? '2px solid var(--slate-900)' : 'none', outlineOffset: '2px' }"
                                @click="settingsForm.color = c"
                            >
                                <Check v-if="settingsForm.color === c" class="h-3.5 w-3.5" />
                            </button>
                        </div>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-bold text-[var(--text-muted)]">حروف آواتار (حداکثر ۳ حرف)</label>
                        <Input v-model="settingsForm.avatar_text" maxlength="3" class="w-24 text-center" />
                    </div>
                    <div class="flex items-center gap-2 pt-1">
                        <Button type="submit" :disabled="settingsForm.processing">ذخیره</Button>
                        <Button type="button" variant="outline" @click="settingsProject = null">انصراف</Button>
                        <button
                            type="button"
                            class="ms-auto text-xs font-bold text-[var(--danger-500)] hover:underline"
                            @click="archiveProject"
                        >
                            بایگانی پروژه
                        </button>
                    </div>
                </form>
            </DialogContent>
        </Dialog>

        <!-- create project modal -->
        <Dialog :open="createOpen" @update:open="(v: boolean) => (createOpen = v)">
            <DialogContent class="max-w-md" dir="rtl">
                <DialogTitle class="text-base font-extrabold text-[var(--text-strong)]">ایجاد پروژه جدید</DialogTitle>

                <form class="mt-3 flex flex-col gap-4" @submit.prevent="submit">
                    <div>
                        <label class="mb-1 block text-xs font-bold text-[var(--text-muted)]">نام پروژه</label>
                        <Input v-model="form.name" required placeholder="مثلاً: فروش" />
                        <p v-if="form.errors.name" class="mt-1 text-xs font-bold text-[var(--danger-500)]">{{ form.errors.name }}</p>
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-bold text-[var(--text-muted)]">رنگ پروژه</label>
                        <div class="flex flex-wrap gap-1.5">
                            <button
                                v-for="c in PALETTE"
                                :key="c"
                                type="button"
                                class="grid h-7 w-7 place-items-center rounded-full text-white"
                                :style="{ background: c, outline: form.color === c ? '2px solid var(--slate-900)' : 'none', outlineOffset: '2px' }"
                                @click="form.color = c"
                            >
                                <Check v-if="form.color === c" class="h-3.5 w-3.5" />
                            </button>
                        </div>
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-bold text-[var(--text-muted)]">حروف آواتار (حداکثر ۳ حرف)</label>
                        <Input v-model="form.avatar_text" maxlength="3" :placeholder="form.name.slice(0, 2) || 'فر'" class="w-24 text-center" />
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-bold text-[var(--text-muted)]">اعضای پروژه</label>
                        <div class="flex max-h-40 flex-wrap gap-1.5 overflow-y-auto">
                            <button
                                v-for="c in coworkers"
                                :key="c.id"
                                type="button"
                                class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-1 text-[11px] font-bold transition-colors"
                                :style="{
                                    borderColor: form.member_ids.includes(c.id) ? 'var(--blue-400)' : 'var(--border-default)',
                                    background: form.member_ids.includes(c.id) ? 'var(--blue-50)' : '#fff',
                                    color: form.member_ids.includes(c.id) ? 'var(--blue-600)' : 'var(--text-body)',
                                }"
                                @click="toggleMember(c.id)"
                            >
                                <UserAvatar :initials="c.initials" :src="c.avatar_url" :color="c.avatar_color" :size="18" />
                                {{ c.name }}
                            </button>
                        </div>
                    </div>

                    <div class="flex items-center gap-2 pt-1">
                        <Button type="submit" :disabled="form.processing">
                            <LoaderCircle v-if="form.processing" class="h-4 w-4 animate-spin" />
                            ایجاد
                        </Button>
                        <Button type="button" variant="outline" @click="createOpen = false">انصراف</Button>
                    </div>
                </form>
            </DialogContent>
        </Dialog>
    </TaskworkLayout>
</template>
