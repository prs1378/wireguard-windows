<script setup lang="ts">
import BookmarkButton from '@/components/taskwork/BookmarkButton.vue';
import JalaliDatePicker from '@/components/taskwork/JalaliDatePicker.vue';
import UserAvatar from '@/components/taskwork/UserAvatar.vue';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { faNum } from '@/lib/fa';
import type { SharedData } from '@/types';
import type { ProjectOption, TaskDetailData } from '@/types/taskwork';
import { router, useForm, usePage } from '@inertiajs/vue3';
import {
    CheckSquare,
    ListChecks,
    LoaderCircle,
    Paperclip,
    Pencil,
    Plus,
    Reply,
    Trash2,
    X,
} from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';

const props = defineProps<{
    open: boolean;
    /** null → create mode */
    taskId: number | null;
    projects?: ProjectOption[];
    /** Preselected target for create mode. */
    defaultProjectId?: number | null;
    /** Preselected board column (create-from-column on the board). */
    defaultColumnId?: number | null;
    /** Preselected due date (create-from-calendar), Y-m-d. */
    defaultDueDate?: string | null;
    labels?: { id: number; title: string; color: string }[];
}>();

const emit = defineEmits<{ (e: 'close'): void; (e: 'saved'): void }>();

const page = usePage<SharedData>();
const me = computed(() => page.props.auth?.user);
const coworkers = computed(() => page.props.coworkers ?? []);

/* ---------- create mode ---------- */

const form = useForm({
    title: '',
    description: '',
    weight: 1,
    start_date: null as string | null,
    due_date: null as string | null,
    reminder_at: null as string | null,
    project_id: null as number | null,
    board_column_id: null as number | null,
    assignee_ids: [] as number[],
    completer_ids: [] as number[],
    checklist: [] as string[],
    attachments: [] as File[],
    label_ids: [] as number[],
});

const showDescription = ref(false);
const showChecklist = ref(false);
const showAssignees = ref(false);
const showReminder = ref(false);
const checklistDraft = ref('');

const resetCreateForm = () => {
    form.reset();
    form.clearErrors();
    form.project_id = props.defaultProjectId ?? null;
    form.board_column_id = props.defaultColumnId ?? null;
    form.due_date = props.defaultDueDate ?? null;
    showDescription.value = false;
    showChecklist.value = false;
    showAssignees.value = false;
    showReminder.value = false;
    checklistDraft.value = '';
};

const addChecklistDraft = () => {
    const value = checklistDraft.value.trim();
    if (!value) return;
    form.checklist.push(value);
    checklistDraft.value = '';
};

const onFilesPicked = (event: Event) => {
    const input = event.target as HTMLInputElement;
    if (input.files) form.attachments = [...form.attachments, ...Array.from(input.files)];
    // Allow re-picking the same file after removing it from the list.
    input.value = '';
};

const removeAttachment = (index: number) => {
    form.attachments = form.attachments.filter((_, i) => i !== index);
};

const toggleAssignee = (id: number) => {
    form.assignee_ids = form.assignee_ids.includes(id)
        ? form.assignee_ids.filter((x) => x !== id)
        : [...form.assignee_ids, id];
};

const toggleCompleter = (id: number) => {
    form.completer_ids = form.completer_ids.includes(id)
        ? form.completer_ids.filter((x) => x !== id)
        : [...form.completer_ids, id];
};

const selectedProject = computed(() => props.projects?.find((p) => p.id === form.project_id) ?? null);

const submitCreate = () => {
    if (form.project_id === null) {
        form.board_column_id = null;
    } else if (form.board_column_id === null && selectedProject.value?.default_column_id) {
        form.board_column_id = selectedProject.value.default_column_id;
    }

    form.post(route('tasks.store'), {
        preserveScroll: true,
        onSuccess: () => {
            emit('saved');
            emit('close');
            resetCreateForm();
        },
    });
};

/* ---------- view mode ---------- */

const detail = ref<TaskDetailData | null>(null);
const loading = ref(false);
const commentBody = ref('');
const replyTo = ref<number | null>(null);
const viewChecklistDraft = ref('');

const fetchDetail = async () => {
    if (props.taskId === null) return;
    loading.value = true;
    try {
        const response = await fetch(route('tasks.show', props.taskId), {
            headers: { Accept: 'application/json' },
        });
        if (response.ok) detail.value = await response.json();
    } finally {
        loading.value = false;
    }
};

const refreshAll = () => {
    fetchDetail();
    router.reload({ only: ['tasks'] });
    emit('saved');
};

const act = (routeName: string, params: unknown, data: Record<string, unknown> = {}, method: 'post' | 'patch' | 'delete' = 'post') => {
    router[method](route(routeName, params as never), data, {
        preserveScroll: true,
        onSuccess: refreshAll,
    });
};

const toggleComplete = () => {
    if (!detail.value) return;
    act(detail.value.is_completed ? 'tasks.reopen' : 'tasks.complete', detail.value.id);
};

const submitComment = () => {
    const body = commentBody.value.trim();
    if (!body || !detail.value) return;
    act('tasks.comments.store', detail.value.id, { body, reply_to_id: replyTo.value });
    commentBody.value = '';
    replyTo.value = null;
};

const checklistPercent = computed(() => {
    const items = detail.value?.checklist ?? [];
    if (items.length === 0) return 0;
    return Math.round((items.filter((i) => i.is_done).length / items.length) * 100);
});

/* ---------- edit mode (creator / project manager / workspace manager) ---------- */

const editing = ref(false);

const editForm = useForm({
    title: '',
    description: '',
    weight: 1,
    start_date: null as string | null,
    due_date: null as string | null,
    reminder_at: null as string | null,
    assignee_ids: [] as number[],
    label_ids: [] as number[],
});

const labelOptions = computed(() => props.labels ?? (detail.value?.labels ?? []));

const startEdit = () => {
    const d = detail.value;
    if (!d) return;
    editForm.clearErrors();
    editForm.title = d.title;
    editForm.description = d.description ?? '';
    editForm.weight = d.weight;
    editForm.start_date = (d as { start_date?: string | null }).start_date ?? null;
    editForm.due_date = (d as { due_date?: string | null }).due_date ?? null;
    const reminder = (d as { reminder_at?: string | null }).reminder_at;
    editForm.reminder_at = reminder ? reminder.replace('T', ' ').slice(0, 16) : null;
    editForm.assignee_ids = (d.assignees ?? []).map((a) => a.id);
    editForm.label_ids = ((d as { labels?: { id: number }[] }).labels ?? []).map((l) => l.id);
    editing.value = true;
};

const toggleEditAssignee = (id: number) => {
    editForm.assignee_ids = editForm.assignee_ids.includes(id)
        ? editForm.assignee_ids.filter((x) => x !== id)
        : [...editForm.assignee_ids, id];
};

const toggleEditLabel = (id: number) => {
    editForm.label_ids = editForm.label_ids.includes(id)
        ? editForm.label_ids.filter((x) => x !== id)
        : [...editForm.label_ids, id];
};

const submitEdit = () => {
    if (!detail.value) return;
    editForm.patch(route('tasks.update', detail.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            editing.value = false;
            refreshAll();
        },
    });
};

watch(
    () => [props.open, props.taskId] as const,
    ([open, id]) => {
        if (open && id !== null) {
            detail.value = null;
            fetchDetail();
        } else if (open) {
            resetCreateForm();
        }
    },
);

const isCreate = computed(() => props.taskId === null);
</script>

<template>
    <Dialog :open="open" @update:open="(v: boolean) => !v && emit('close')">
        <DialogContent class="max-h-[88vh] max-w-2xl overflow-y-auto p-0" dir="rtl">
            <!-- ===================== CREATE ===================== -->
            <template v-if="isCreate">
                <div class="border-b border-[var(--border-subtle)] px-5 py-4">
                    <DialogTitle class="text-base font-extrabold text-[var(--text-strong)]">ایجاد وظیفه</DialogTitle>
                </div>

                <form class="flex flex-col gap-4 px-5 pb-5" @submit.prevent="submitCreate">
                    <div>
                        <label class="mb-1 block text-xs font-bold text-[var(--text-muted)]">عنوان فعالیت</label>
                        <Input v-model="form.title" placeholder="عنوان فعالیت جدید..." autofocus class="h-11 text-sm font-semibold" />
                        <p v-if="form.errors.title" class="mt-1 border-b-2 border-[var(--danger-500)] pb-1 text-xs font-bold text-[var(--danger-500)]">
                            {{ form.errors.title }}
                        </p>
                    </div>

                    <!-- tool row -->
                    <div class="flex flex-wrap items-center gap-2 rounded-xl border border-dashed border-[var(--border-default)] p-2.5">
                        <button type="button" class="chip" :class="{ active: showDescription }" @click="showDescription = !showDescription">
                            افزودن توضیحات
                        </button>
                        <button type="button" class="chip" :class="{ active: showChecklist }" @click="showChecklist = !showChecklist">
                            <ListChecks class="h-3.5 w-3.5" />
                            چک‌لیست
                        </button>
                        <label class="chip cursor-pointer">
                            <Paperclip class="h-3.5 w-3.5" />
                            پیوست {{ form.attachments.length ? `(${faNum(form.attachments.length)})` : '' }}
                            <input type="file" multiple class="hidden" @change="onFilesPicked" />
                        </label>
                        <button type="button" class="chip" :class="{ active: showReminder }" @click="showReminder = !showReminder">
                            {{ form.reminder_at ? 'یادآوری تنظیم شد' : 'بدون زمان یادآوری' }}
                        </button>
                        <button type="button" class="chip" :class="{ active: showAssignees }" @click="showAssignees = !showAssignees">
                            مسؤول انجام:
                            {{ form.assignee_ids.length === 0 ? 'خودم' : faNum(form.assignee_ids.length) + ' نفر' }}
                        </button>
                    </div>

                    <!-- picked attachments (removable) -->
                    <div v-if="form.attachments.length" class="flex flex-wrap gap-2">
                        <span
                            v-for="(f, i) in form.attachments"
                            :key="i + f.name"
                            class="inline-flex items-center gap-1.5 rounded-full border border-[var(--border-default)] bg-[var(--slate-50)] px-3 py-1 text-[10.5px] font-bold text-[var(--text-body)]"
                        >
                            <Paperclip class="h-3 w-3" />
                            {{ f.name }}
                            <button type="button" class="text-[var(--slate-400)] hover:text-[var(--danger-500)]" title="حذف پیوست" @click="removeAttachment(i)">
                                <X class="h-3 w-3" />
                            </button>
                        </span>
                    </div>

                    <textarea
                        v-if="showDescription"
                        v-model="form.description"
                        rows="3"
                        placeholder="توضیحات وظیفه..."
                        class="w-full rounded-xl border border-[var(--border-default)] p-3 text-xs leading-6 outline-none focus:border-[var(--border-focus)]"
                    ></textarea>

                    <div v-if="showChecklist" class="rounded-xl border border-[var(--border-subtle)] p-3">
                        <div class="mb-2 flex items-center gap-2">
                            <Input
                                v-model="checklistDraft"
                                placeholder="آیتم چک‌لیست..."
                                class="h-8 flex-1 text-xs"
                                @keydown.enter.prevent="addChecklistDraft"
                            />
                            <Button type="button" size="sm" variant="outline" @click="addChecklistDraft">
                                <Plus class="h-3.5 w-3.5" />
                            </Button>
                        </div>
                        <ul class="flex flex-col gap-1">
                            <li v-for="(item, i) in form.checklist" :key="i" class="flex items-center gap-2 text-xs text-[var(--text-body)]">
                                <CheckSquare class="h-3.5 w-3.5 text-[var(--slate-300)]" />
                                <span class="flex-1">{{ item }}</span>
                                <button type="button" class="text-[var(--slate-300)] hover:text-[var(--danger-500)]" @click="form.checklist.splice(i, 1)">
                                    <X class="h-3.5 w-3.5" />
                                </button>
                            </li>
                        </ul>
                    </div>

                    <div v-if="showReminder">
                        <label class="mb-1 block text-xs font-bold text-[var(--text-muted)]">زمان یادآوری</label>
                        <JalaliDatePicker v-model="form.reminder_at" type="datetime" placeholder="انتخاب زمان یادآوری" />
                    </div>

                    <div v-if="showAssignees" class="rounded-xl border border-[var(--border-subtle)] p-3">
                        <div class="mb-2 text-xs font-bold text-[var(--text-muted)]">مسؤولین انجام:</div>
                        <div class="flex flex-wrap gap-1.5">
                            <button
                                v-for="c in coworkers"
                                :key="c.id"
                                type="button"
                                class="chip"
                                :class="{ active: form.assignee_ids.includes(c.id) || (form.assignee_ids.length === 0 && c.id === me?.id) }"
                                @click="toggleAssignee(c.id)"
                            >
                                {{ c.name }}
                            </button>
                        </div>
                        <div class="mb-2 mt-3 text-xs font-bold text-[var(--text-muted)]">
                            چه کسانی می‌توانند تکمیل کنند؟ (خالی = قواعد پیش‌فرض)
                        </div>
                        <div class="flex flex-wrap gap-1.5">
                            <button
                                v-for="c in coworkers"
                                :key="'c' + c.id"
                                type="button"
                                class="chip"
                                :class="{ active: form.completer_ids.includes(c.id) }"
                                @click="toggleCompleter(c.id)"
                            >
                                {{ c.name }}
                            </button>
                        </div>
                    </div>

                    <!-- second row: weight + dates + project -->
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                        <div>
                            <label class="mb-1 block text-xs font-bold text-[var(--text-muted)]">وزن وظیفه:</label>
                            <Input v-model.number="form.weight" type="number" min="1" max="5" class="h-9 text-xs" />
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-bold text-[var(--text-muted)]">شروع انجام از</label>
                            <JalaliDatePicker v-model="form.start_date" />
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-bold text-[var(--text-muted)]">مهلت انجام</label>
                            <JalaliDatePicker v-model="form.due_date" />
                        </div>
                    </div>

                    <div v-if="labels?.length" class="flex flex-wrap items-center gap-1.5">
                        <span class="text-xs font-bold text-[var(--text-muted)]">برچسب‌ها:</span>
                        <button
                            v-for="l in labels"
                            :key="'lbl' + l.id"
                            type="button"
                            class="chip"
                            :class="{ active: form.label_ids.includes(l.id) }"
                            @click="form.label_ids = form.label_ids.includes(l.id) ? form.label_ids.filter((x) => x !== l.id) : [...form.label_ids, l.id]"
                        >
                            <span class="h-2 w-2 rounded-full" :style="{ background: l.color }"></span>
                            {{ l.title }}
                        </button>
                    </div>

                    <div v-if="projects?.length" class="flex flex-wrap items-center gap-1.5">
                        <span class="text-xs font-bold text-[var(--text-muted)]">پروژه:</span>
                        <button type="button" class="chip" :class="{ active: form.project_id === null }" @click="form.project_id = null">
                            کار شخصی
                        </button>
                        <button
                            v-for="p in projects"
                            :key="p.id"
                            type="button"
                            class="chip"
                            :class="{ active: form.project_id === p.id }"
                            @click="form.project_id = p.id"
                        >
                            <span class="h-2 w-2 rounded-full" :style="{ background: p.color }"></span>
                            {{ p.name }}
                        </button>
                    </div>

                    <div class="flex items-center gap-2 border-t border-[var(--border-subtle)] pt-4">
                        <Button type="submit" :disabled="form.processing">
                            <LoaderCircle v-if="form.processing" class="h-4 w-4 animate-spin" />
                            ایجاد
                        </Button>
                        <Button type="button" variant="outline" @click="emit('close')">انصراف</Button>
                    </div>
                </form>
            </template>

            <!-- ===================== VIEW ===================== -->
            <template v-else>
                <div v-if="loading || !detail" class="grid place-items-center py-24">
                    <LoaderCircle class="h-6 w-6 animate-spin text-[var(--blue-500)]" />
                </div>

                <template v-else>
                    <div class="flex items-start justify-between gap-3 border-b border-[var(--border-subtle)] py-4 pe-14 ps-5">
                        <DialogTitle
                            class="text-base font-extrabold leading-7"
                            :class="detail.is_completed ? 'text-[var(--text-muted)] line-through' : 'text-[var(--text-strong)]'"
                        >
                            {{ detail.title }}
                        </DialogTitle>
                        <div class="flex flex-none items-center gap-1">
                            <BookmarkButton kind="task" :item-id="detail.id" :title="detail.title" :url="`/tasks?task=${detail.id}`" />
                            <Button
                                v-if="detail.can?.update && !editing"
                                variant="ghost"
                                size="sm"
                                class="text-[var(--slate-400)] hover:text-[var(--blue-600)]"
                                title="ویرایش وظیفه"
                                @click="startEdit"
                            >
                                <Pencil class="h-4 w-4" />
                            </Button>
                            <Button
                                v-if="detail.can?.delete"
                                variant="ghost"
                                size="sm"
                                class="text-[var(--slate-400)] hover:text-[var(--danger-500)]"
                                @click="act('tasks.destroy', detail.id, {}, 'delete'); emit('close')"
                            >
                                <Trash2 class="h-4 w-4" />
                            </Button>
                        </div>
                    </div>

                    <!-- edit form -->
                    <form v-if="editing" class="flex flex-col gap-4 px-5 pb-5 pt-4" @submit.prevent="submitEdit">
                        <div>
                            <label class="mb-1 block text-xs font-bold text-[var(--text-muted)]">عنوان فعالیت</label>
                            <Input v-model="editForm.title" required class="h-10 text-sm font-semibold" />
                            <p v-if="editForm.errors.title" class="mt-1 text-xs font-bold text-[var(--danger-500)]">{{ editForm.errors.title }}</p>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-bold text-[var(--text-muted)]">توضیحات</label>
                            <textarea
                                v-model="editForm.description"
                                rows="3"
                                class="w-full rounded-lg border border-[var(--border-default)] bg-white p-2.5 text-xs leading-6"
                            />
                        </div>
                        <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                            <div>
                                <label class="mb-1 block text-xs font-bold text-[var(--text-muted)]">وزن (۱-۱۰)</label>
                                <Input v-model.number="editForm.weight" type="number" min="1" max="10" dir="ltr" class="h-9" />
                            </div>
                            <div>
                                <label class="mb-1 block text-xs font-bold text-[var(--text-muted)]">تاریخ شروع</label>
                                <JalaliDatePicker v-model="editForm.start_date" />
                            </div>
                            <div>
                                <label class="mb-1 block text-xs font-bold text-[var(--text-muted)]">مهلت انجام</label>
                                <JalaliDatePicker v-model="editForm.due_date" />
                            </div>
                            <div>
                                <label class="mb-1 block text-xs font-bold text-[var(--text-muted)]">یادآوری</label>
                                <JalaliDatePicker v-model="editForm.reminder_at" type="datetime" />
                            </div>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-bold text-[var(--text-muted)]">مسؤولین انجام</label>
                            <div class="flex flex-wrap gap-1.5">
                                <button
                                    v-for="c in coworkers"
                                    :key="c.id"
                                    type="button"
                                    class="inline-flex items-center gap-1.5 rounded-full border-[1.5px] py-0.5 pe-2.5 ps-1 text-[11.5px] font-semibold"
                                    :class="editForm.assignee_ids.includes(c.id)
                                        ? 'border-[var(--blue-400)] bg-[var(--blue-50)] text-[var(--blue-700)]'
                                        : 'border-[var(--border-default)] text-[var(--text-body)] opacity-70 hover:opacity-100'"
                                    @click="toggleEditAssignee(c.id)"
                                >
                                    <UserAvatar :initials="c.initials" :src="c.avatar_url" :color="c.avatar_color" :size="18" />
                                    {{ c.name }}
                                </button>
                            </div>
                        </div>
                        <div v-if="labelOptions.length">
                            <label class="mb-1 block text-xs font-bold text-[var(--text-muted)]">برچسب‌ها</label>
                            <div class="flex flex-wrap gap-1.5">
                                <button
                                    v-for="l in labelOptions"
                                    :key="l.id"
                                    type="button"
                                    class="rounded-full border-[1.5px] px-2.5 py-0.5 text-[10.5px] font-bold"
                                    :style="editForm.label_ids.includes(l.id)
                                        ? { borderColor: l.color, background: l.color, color: '#fff' }
                                        : { borderColor: l.color, color: l.color }"
                                    @click="toggleEditLabel(l.id)"
                                >
                                    {{ l.title }}
                                </button>
                            </div>
                        </div>
                        <div class="flex items-center gap-2 border-t border-[var(--border-subtle)] pt-4">
                            <Button type="submit" :disabled="editForm.processing">
                                <LoaderCircle v-if="editForm.processing" class="h-4 w-4 animate-spin" />
                                ذخیره تغییرات
                            </Button>
                            <Button type="button" variant="outline" @click="editing = false">انصراف</Button>
                        </div>
                    </form>

                    <div v-if="!editing" class="flex flex-col gap-4 px-5 pb-5 pt-4">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <span v-if="detail.project" class="inline-flex items-center gap-1 rounded-full bg-[var(--slate-50)] px-2.5 py-0.5 text-[10.5px] font-bold text-[var(--text-body)]">
                                <span class="h-2 w-2 rounded-full" :style="{ background: detail.project.color }"></span>
                                {{ detail.project.name }}
                            </span>
                            <span v-if="detail.is_delayed" class="rounded-full bg-[var(--danger-50)] px-2.5 py-0.5 text-[10.5px] font-bold text-[var(--danger-500)]">
                                {{ faNum(detail.days_delay) }} روز تاخیر
                            </span>
                            <span v-if="detail.due_date_jalali" class="rounded-full bg-[var(--slate-50)] px-2.5 py-0.5 text-[10.5px] font-bold text-[var(--text-muted)]">
                                مهلت: {{ detail.due_date_jalali }}
                            </span>
                            <span v-if="detail.reminder_at_jalali" class="rounded-full bg-[var(--warning-50)] px-2.5 py-0.5 text-[10.5px] font-bold text-[var(--warning-500)]">
                                یادآوری: {{ detail.reminder_at_jalali }}
                            </span>
                            <span class="rounded-full bg-[var(--blue-50)] px-2.5 py-0.5 text-[10.5px] font-bold text-[var(--blue-600)]">
                                وزن: {{ faNum(detail.weight) }}
                            </span>
                        </div>

                        <p v-if="detail.description" class="whitespace-pre-line rounded-xl bg-[var(--slate-50)] p-3 text-xs leading-6 text-[var(--text-body)]">
                            {{ detail.description }}
                        </p>

                        <div class="flex items-center gap-2">
                            <span class="text-xs font-bold text-[var(--text-muted)]">مسؤولین:</span>
                            <div class="flex">
                                <UserAvatar
                                    v-for="a in detail.assignees ?? []"
                                    :key="a.id"
                                    :initials="a.initials" :src="a.avatar_url"
                                    :color="a.avatar_color"
                                    :size="26"
                                    class="-ms-1.5"
                                    :title="a.name"
                                />
                            </div>
                            <span v-if="(detail.completers ?? []).length > 0" class="text-[10.5px] text-[var(--text-muted)]">
                                — فقط {{ (detail.completers ?? []).map((c) => c.name).join('، ') }} می‌تواند تکمیل کند
                            </span>
                        </div>

                        <!-- checklist -->
                        <div v-if="(detail.checklist ?? []).length > 0 || detail.can?.update" class="rounded-xl border border-[var(--border-subtle)] p-3">
                            <div class="mb-2 flex items-center justify-between">
                                <span class="text-xs font-extrabold text-[var(--text-strong)]">چک‌لیست</span>
                                <span class="text-[10.5px] font-bold text-[var(--text-muted)]">{{ faNum(checklistPercent) }}٪</span>
                            </div>
                            <ul class="flex flex-col gap-1.5">
                                <li v-for="item in detail.checklist ?? []" :key="item.id" class="flex items-center gap-2">
                                    <button
                                        class="grid h-4 w-4 flex-none place-items-center rounded border-[1.5px] text-[9px] font-black text-white"
                                        :style="{
                                            borderColor: item.is_done ? 'var(--success-500)' : 'var(--border-strong)',
                                            background: item.is_done ? 'var(--success-500)' : 'transparent',
                                        }"
                                        :disabled="!detail.can?.update"
                                        @click="act('checklist.update', item.id, { is_done: !item.is_done }, 'patch')"
                                    >
                                        <span v-if="item.is_done">✓</span>
                                    </button>
                                    <span class="flex-1 text-xs" :class="{ 'text-[var(--text-muted)] line-through': item.is_done }">{{ item.title }}</span>
                                    <button
                                        v-if="detail.can?.update"
                                        class="text-[var(--slate-300)] hover:text-[var(--danger-500)]"
                                        @click="act('checklist.destroy', item.id, {}, 'delete')"
                                    >
                                        <X class="h-3.5 w-3.5" />
                                    </button>
                                </li>
                            </ul>
                            <div v-if="detail.can?.update" class="mt-2 flex items-center gap-2">
                                <Input
                                    v-model="viewChecklistDraft"
                                    placeholder="آیتم جدید..."
                                    class="h-8 flex-1 text-xs"
                                    @keydown.enter.prevent="viewChecklistDraft.trim() && (act('tasks.checklist.store', detail.id, { title: viewChecklistDraft.trim() }), (viewChecklistDraft = ''))"
                                />
                            </div>
                        </div>

                        <!-- attachments -->
                        <div v-if="(detail.attachments ?? []).length > 0" class="flex flex-wrap gap-2">
                            <span
                                v-for="a in detail.attachments ?? []"
                                :key="a.id"
                                class="inline-flex items-center gap-1.5 rounded-full border border-[var(--border-default)] px-3 py-1 text-[10.5px] font-bold text-[var(--text-body)]"
                            >
                                <a :href="a.url" class="inline-flex items-center gap-1.5 hover:text-[var(--blue-600)]">
                                    <Paperclip class="h-3 w-3" />
                                    {{ a.original_name }}
                                </a>
                                <button
                                    v-if="detail.can?.update"
                                    type="button"
                                    class="text-[var(--slate-400)] hover:text-[var(--danger-500)]"
                                    title="حذف پیوست"
                                    @click="act('attachments.destroy', a.id, {}, 'delete')"
                                >
                                    <X class="h-3 w-3" />
                                </button>
                            </span>
                        </div>

                        <!-- comments -->
                        <div class="rounded-xl border border-[var(--border-subtle)] p-3">
                            <div class="mb-2 text-xs font-extrabold text-[var(--text-strong)]">
                                کامنت‌ها ({{ faNum((detail.comments ?? []).length) }})
                            </div>
                            <ul class="flex flex-col gap-2.5">
                                <li v-for="c in detail.comments ?? []" :key="c.id" class="flex gap-2" :class="{ 'ms-6': c.reply_to_id !== null }">
                                    <UserAvatar :initials="c.user?.initials" :src="c.user?.avatar_url" :color="c.user?.avatar_color" :size="24" />
                                    <div class="min-w-0 flex-1 rounded-xl bg-[var(--slate-50)] px-3 py-2">
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="text-[10.5px] font-extrabold text-[var(--blue-600)]">{{ c.user?.name }}</span>
                                            <span class="text-[9.5px] text-[var(--slate-400)]">{{ c.created_at_relative }}</span>
                                        </div>
                                        <p class="mt-0.5 text-xs leading-6 text-[var(--text-body)]">{{ c.body }}</p>
                                        <button class="mt-1 inline-flex items-center gap-1 text-[10px] font-bold text-[var(--blue-500)]" @click="replyTo = c.id">
                                            <Reply class="h-3 w-3" />
                                            پاسخ
                                        </button>
                                    </div>
                                </li>
                            </ul>
                            <div class="mt-3">
                                <div v-if="replyTo !== null" class="mb-1 flex items-center gap-2 text-[10px] text-[var(--text-muted)]">
                                    در پاسخ به کامنت #{{ faNum(replyTo) }}
                                    <button class="text-[var(--danger-500)]" @click="replyTo = null">لغو</button>
                                </div>
                                <div class="flex items-center gap-2">
                                    <Input v-model="commentBody" placeholder="کامنت بگذارید..." class="h-9 flex-1 text-xs" @keydown.enter.prevent="submitComment" />
                                    <Button size="sm" @click="submitComment">ارسال</Button>
                                </div>
                            </div>
                        </div>

                        <div class="flex items-center gap-2 border-t border-[var(--border-subtle)] pt-4">
                            <Button
                                v-if="detail.can?.complete"
                                :variant="detail.is_completed ? 'outline' : 'default'"
                                @click="toggleComplete"
                            >
                                {{ detail.is_completed ? 'بازگردانی وظیفه' : 'تکمیل وظیفه' }}
                            </Button>
                            <span v-else class="text-[10.5px] text-[var(--text-muted)]">شما مجاز به تکمیل این وظیفه نیستید.</span>
                            <Button variant="outline" class="ms-auto" @click="emit('close')">بستن</Button>
                        </div>
                    </div>
                </template>
            </template>
        </DialogContent>
    </Dialog>
</template>

<style scoped>
.chip {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    border: 1.5px solid var(--border-default);
    background: #fff;
    color: var(--text-body);
    border-radius: 999px;
    padding: 4px 12px;
    font-size: 11px;
    font-weight: 700;
    cursor: pointer;
    transition: all 0.14s;
}
.chip:hover {
    border-color: var(--blue-400);
}
.chip.active {
    background: var(--blue-50);
    border-color: var(--blue-400);
    color: var(--blue-600);
}
</style>
