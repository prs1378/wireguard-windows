<script setup lang="ts">
import UserAvatar from '@/components/taskwork/UserAvatar.vue';
import { Input } from '@/components/ui/input';
import { faNum } from '@/lib/fa';
import type { ProjectData, TaskRowData } from '@/types/taskwork';
import { router } from '@inertiajs/vue3';
import { Check, MoreVertical, Plus, X } from 'lucide-vue-next';
import { reactive, ref, watch } from 'vue';
import draggable from 'vuedraggable';

const props = defineProps<{
    project: ProjectData;
    tasks: TaskRowData[];
    canUpdate: boolean;
}>();

const emit = defineEmits<{
    (e: 'open', taskId: number): void;
    (e: 'create', columnId: number): void;
}>();

/** Local board state: columnId → cards, rebuilt when props change. */
const board = reactive<Record<number, TaskRowData[]>>({});

const rebuild = () => {
    for (const key of Object.keys(board)) delete board[Number(key)];
    for (const col of props.project.board_columns ?? []) {
        board[col.id] = props.tasks
            .filter((t) => t.board_column_id === col.id)
            .sort((a, b) => (a.position ?? 0) - (b.position ?? 0));
    }
};
watch(() => [props.tasks, props.project], rebuild, { immediate: true, deep: false });

interface DragEvent {
    added?: { element: TaskRowData; newIndex: number };
    moved?: { element: TaskRowData; newIndex: number };
}

const onChange = (columnId: number, event: DragEvent) => {
    const change = event.added ?? event.moved;
    if (!change) return; // `removed` is handled by the receiving column

    router.patch(
        route('tasks.move', change.element.id),
        { board_column_id: columnId, position: change.newIndex },
        { preserveScroll: true, only: ['tasks', 'stats'] },
    );
};

/* column management */
const addingColumn = ref(false);
const newColumnTitle = ref('');
const COLUMN_COLORS = ['#2b90d9', '#7c3aed', '#e0a020', '#0d9488', '#be123c', '#1f9d63', '#5d6577'];

const addColumn = () => {
    const title = newColumnTitle.value.trim();
    if (!title) return;
    router.post(
        route('columns.store', props.project.id),
        { title, color: COLUMN_COLORS[(props.project.board_columns?.length ?? 0) % COLUMN_COLORS.length] },
        {
            preserveScroll: true,
            only: ['project', 'tasks', 'stats'],
            onSuccess: () => {
                newColumnTitle.value = '';
                addingColumn.value = false;
            },
        },
    );
};

const menuFor = ref<number | null>(null);
const renamingId = ref<number | null>(null);
const renameDraft = ref('');

const startRename = (id: number, current: string) => {
    renamingId.value = id;
    renameDraft.value = current;
    menuFor.value = null;
};

const submitRename = (id: number) => {
    const title = renameDraft.value.trim();
    renamingId.value = null;
    if (!title) return;
    router.patch(route('columns.update', id), { title }, { preserveScroll: true, only: ['project'] });
};

const recolor = (id: number, color: string) => {
    router.patch(route('columns.update', id), { color }, { preserveScroll: true, only: ['project', 'stats'] });
    menuFor.value = null;
};

const removeColumn = (id: number) => {
    menuFor.value = null;
    if (confirm('ستون حذف شود؟ کارت‌ها به ستون پیش‌فرض منتقل می‌شوند.')) {
        router.delete(route('columns.destroy', id), { preserveScroll: true, only: ['project', 'tasks', 'stats'] });
    }
};
</script>

<template>
    <!-- RTL horizontal board: first column at the inline start (right). -->
    <div class="flex gap-3 overflow-x-auto pb-4" style="scrollbar-width: thin">
        <section
            v-for="col in project.board_columns ?? []"
            :key="col.id"
            class="flex w-64 flex-none flex-col rounded-2xl border border-[var(--border-subtle)] bg-[var(--slate-50)]"
        >
            <!-- column header -->
            <header
                class="flex items-center gap-2 rounded-t-2xl border-b-2 px-3 py-2"
                :style="{ borderBottomColor: col.color }"
            >
                <span class="h-2.5 w-2.5 rounded-full" :style="{ background: col.color }"></span>
                <Input
                    v-if="renamingId === col.id"
                    v-model="renameDraft"
                    class="h-6 flex-1 bg-white text-[11px]"
                    autofocus
                    @blur="submitRename(col.id)"
                    @keyup.enter="submitRename(col.id)"
                />
                <span v-else class="flex-1 truncate text-[11.5px] font-extrabold text-[var(--text-strong)]">
                    {{ col.title }} ({{ faNum(board[col.id]?.length ?? 0) }})
                </span>

                <div v-if="canUpdate" class="relative">
                    <button class="text-[var(--slate-300)] hover:text-[var(--text-strong)]" @click="menuFor = menuFor === col.id ? null : col.id">
                        <MoreVertical class="h-3.5 w-3.5" />
                    </button>
                    <div
                        v-if="menuFor === col.id"
                        class="absolute end-0 top-6 z-30 w-44 rounded-xl border border-[var(--border-subtle)] bg-white p-1.5 shadow-lg"
                    >
                        <button class="menu-item" @click="startRename(col.id, col.title)">تغییر نام</button>
                        <div class="flex gap-1 px-2 py-1.5">
                            <button
                                v-for="c in COLUMN_COLORS"
                                :key="c"
                                class="h-4 w-4 rounded-full"
                                :style="{ background: c, outline: col.color === c ? '2px solid var(--slate-900)' : 'none', outlineOffset: '1px' }"
                                @click="recolor(col.id, c)"
                            ></button>
                        </div>
                        <button v-if="!col.is_default" class="menu-item text-[var(--danger-500)]" @click="removeColumn(col.id)">
                            حذف ستون
                        </button>
                    </div>
                </div>
            </header>

            <button
                class="mx-3 mt-2 rounded-lg border border-dashed border-[var(--border-default)] py-1 text-[10.5px] font-bold text-[var(--slate-400)] hover:border-[var(--blue-400)] hover:text-[var(--blue-500)]"
                @click="emit('create', col.id)"
            >
                + وظیفه جدید
            </button>

            <!-- cards -->
            <draggable
                :list="board[col.id] ?? []"
                group="board"
                item-key="id"
                class="flex min-h-16 flex-1 flex-col gap-2 p-3"
                ghost-class="opacity-40"
                :animation="150"
                @change="onChange(col.id, $event)"
            >
                <template #item="{ element: t }">
                    <article
                        class="cursor-pointer rounded-xl border bg-white p-2.5 shadow-sm transition-shadow hover:shadow-md"
                        :class="t.is_completed ? 'opacity-60' : ''"
                        :style="{
                            borderColor: 'var(--border-subtle)',
                            borderInlineStartWidth: '3px',
                            borderInlineStartColor: t.is_delayed
                                ? 'var(--danger-500)'
                                : t.due_is_today || t.reminder_is_today
                                  ? 'var(--warning-500)'
                                  : 'var(--border-subtle)',
                        }"
                        @click="emit('open', t.id)"
                    >
                        <div class="flex items-start gap-1.5">
                            <span
                                class="flex-1 text-[11.5px] font-bold leading-5"
                                :class="t.is_completed ? 'text-[var(--text-muted)] line-through' : 'text-[var(--text-strong)]'"
                            >
                                <Check v-if="t.is_completed" class="-mt-0.5 me-0.5 inline h-3.5 w-3.5 text-[var(--success-500)]" />
                                {{ t.title }}
                            </span>
                            <span class="flex flex-none">
                                <UserAvatar
                                    v-for="a in (t.assignees ?? []).slice(0, 3)"
                                    :key="a.id"
                                    :initials="a.initials" :src="a.avatar_url"
                                    :color="a.avatar_color"
                                    :size="20"
                                    class="-ms-1"
                                    :title="a.name"
                                />
                            </span>
                        </div>

                        <p v-if="t.description" class="mt-1 line-clamp-2 text-[10px] leading-4 text-[var(--text-muted)]">
                            {{ t.description }}
                        </p>

                        <div class="mt-1.5 flex flex-wrap gap-1">
                            <span
                                v-if="(t.checklist_total ?? 0) > 0"
                                class="rounded-full bg-[var(--slate-50)] px-1.5 py-px text-[9.5px] font-bold text-[var(--text-muted)]"
                            >
                                ✓ {{ faNum(t.checklist_done ?? 0) }}/{{ faNum(t.checklist_total ?? 0) }}
                            </span>
                            <span
                                v-if="t.reminder_at_jalali && !t.is_completed"
                                class="rounded-full bg-[var(--warning-50)] px-1.5 py-px text-[9.5px] font-bold text-[var(--warning-500)]"
                            >
                                یادآوری: {{ t.reminder_at_jalali }}
                            </span>
                            <span
                                v-if="t.due_date_jalali && !t.is_completed"
                                class="rounded-full px-1.5 py-px text-[9.5px] font-bold"
                                :style="{
                                    background: t.is_delayed ? 'var(--danger-50)' : 'var(--slate-50)',
                                    color: t.is_delayed ? 'var(--danger-500)' : 'var(--text-muted)',
                                }"
                            >
                                مهلت: {{ t.due_date_jalali }}
                            </span>
                        </div>
                    </article>
                </template>
            </draggable>
        </section>

        <!-- add column -->
        <div class="w-56 flex-none">
            <div v-if="addingColumn" class="rounded-2xl border border-[var(--border-subtle)] bg-white p-2.5">
                <Input
                    v-model="newColumnTitle"
                    placeholder="عنوان ستون..."
                    class="mb-2 h-8 text-xs"
                    autofocus
                    @keyup.enter="addColumn"
                />
                <div class="flex items-center gap-1.5">
                    <button class="rounded-lg bg-[var(--blue-500)] px-3 py-1 text-[11px] font-bold text-white" @click="addColumn">افزودن</button>
                    <button class="text-[var(--slate-400)]" @click="addingColumn = false"><X class="h-4 w-4" /></button>
                </div>
            </div>
            <button
                v-else-if="canUpdate"
                class="flex w-full items-center justify-center gap-1 rounded-2xl border-2 border-dashed border-[var(--border-default)] py-3 text-[11.5px] font-bold text-[var(--slate-400)] hover:border-[var(--blue-400)] hover:text-[var(--blue-500)]"
                @click="addingColumn = true"
            >
                <Plus class="h-4 w-4" />
                ستون جدید
            </button>
        </div>
    </div>
</template>

<style scoped>
.menu-item {
    display: block;
    width: 100%;
    text-align: start;
    padding: 6px 10px;
    border-radius: 8px;
    font-size: 11px;
    font-weight: 700;
    color: var(--text-body);
}
.menu-item:hover {
    background: var(--slate-50);
}
</style>
