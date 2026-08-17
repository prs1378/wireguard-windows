<script setup lang="ts">
import BookmarkButton from '@/components/taskwork/BookmarkButton.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import TaskworkLayout from '@/layouts/TaskworkLayout.vue';
import { faNum } from '@/lib/fa';
import { router, useForm } from '@inertiajs/vue3';
import { ListChecks, Pin, Plus, Trash2, X } from 'lucide-vue-next';
import { ref } from 'vue';

interface ChecklistItem {
    text: string;
    done: boolean;
}

interface NoteRow {
    id: number;
    title: string | null;
    body: string;
    checklist: ChecklistItem[];
    color: string;
    is_pinned: boolean;
    time: string | null;
}

defineProps<{ notes: NoteRow[] }>();

const COLORS = ['#fbf3e1', '#e6f5ee', '#eef6fc', '#fbe9e5'];
const form = useForm({ title: '', body: '', checklist: [] as string[], color: COLORS[0] });
const checklistDraft = ref('');

const addDraftItem = () => {
    const text = checklistDraft.value.trim();
    if (!text) return;
    form.checklist.push(text);
    checklistDraft.value = '';
};

const submit = () =>
    form.post(route('notes.store'), {
        preserveScroll: true,
        onSuccess: () => {
            form.reset();
            checklistDraft.value = '';
        },
    });
const togglePin = (id: number) => router.post(route('notes.pin', id), {}, { preserveScroll: true });
const remove = (id: number) => confirm('یادداشت حذف شود؟') && router.delete(route('notes.destroy', id), { preserveScroll: true });

/* checklist edits on existing cards: send the whole updated list */
const saveChecklist = (note: NoteRow, items: ChecklistItem[]) =>
    router.patch(route('notes.checklist', note.id), { items }, { preserveScroll: true, preserveState: true });

const toggleItem = (note: NoteRow, index: number) =>
    saveChecklist(
        note,
        note.checklist.map((it, i) => (i === index ? { ...it, done: !it.done } : it)),
    );

const removeItem = (note: NoteRow, index: number) =>
    saveChecklist(
        note,
        note.checklist.filter((_, i) => i !== index),
    );

const itemDrafts = ref<Record<number, string>>({});
const addItem = (note: NoteRow) => {
    const text = (itemDrafts.value[note.id] ?? '').trim();
    if (!text) return;
    saveChecklist(note, [...note.checklist, { text, done: false }]);
    itemDrafts.value[note.id] = '';
};

const doneCount = (n: NoteRow) => n.checklist.filter((it) => it.done).length;
</script>

<template>
    <TaskworkLayout title="یادداشت‌های من">
        <h1 class="mb-5 text-xl font-extrabold text-[var(--text-strong)]">یادداشت‌های من</h1>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
            <!-- create card -->
            <form class="flex flex-col gap-2 rounded-2xl border-2 border-dashed border-[var(--border-default)] p-3" @submit.prevent="submit">
                <Input v-model="form.title" placeholder="عنوان (اختیاری)" class="h-8 bg-white text-xs" />
                <textarea
                    v-model="form.body"
                    rows="3"
                    placeholder="یادداشت جدید..."
                    class="w-full rounded-xl border border-[var(--border-default)] bg-white p-2.5 text-xs leading-6 outline-none focus:border-[var(--border-focus)]"
                ></textarea>

                <!-- checklist builder -->
                <div class="rounded-xl border border-[var(--border-subtle)] bg-white p-2">
                    <div class="mb-1.5 flex items-center gap-1 text-[10.5px] font-extrabold text-[var(--text-muted)]">
                        <ListChecks class="h-3.5 w-3.5" />
                        چک‌لیست (اختیاری)
                    </div>
                    <ul v-if="form.checklist.length" class="mb-1.5 flex flex-col gap-1">
                        <li v-for="(item, i) in form.checklist" :key="i" class="flex items-center gap-1.5 text-[11px] text-[var(--text-body)]">
                            <span class="h-1.5 w-1.5 flex-none rounded-full bg-[var(--slate-300)]"></span>
                            <span class="min-w-0 flex-1 truncate">{{ item }}</span>
                            <button type="button" class="text-[var(--slate-300)] hover:text-[var(--danger-500)]" @click="form.checklist.splice(i, 1)">
                                <X class="h-3 w-3" />
                            </button>
                        </li>
                    </ul>
                    <div class="flex items-center gap-1.5">
                        <input
                            v-model="checklistDraft"
                            placeholder="آیتم جدید…"
                            class="h-7 w-full rounded-lg border border-[var(--border-default)] px-2 text-[11px] outline-none focus:border-[var(--border-focus)]"
                            @keydown.enter.prevent="addDraftItem"
                        />
                        <button type="button" class="grid h-7 w-7 flex-none place-items-center rounded-lg border border-[var(--border-default)] text-[var(--slate-400)] hover:text-[var(--blue-500)]" @click="addDraftItem">
                            <Plus class="h-3.5 w-3.5" />
                        </button>
                    </div>
                </div>

                <p v-if="form.errors.body" class="text-[10px] font-bold text-[var(--danger-500)]">متن یا حداقل یک آیتم چک‌لیست لازم است.</p>

                <div class="flex items-center gap-1.5">
                    <button
                        v-for="c in COLORS"
                        :key="c"
                        type="button"
                        class="h-6 w-6 rounded-full border"
                        :style="{ background: c, borderColor: form.color === c ? 'var(--slate-900)' : 'var(--border-default)' }"
                        @click="form.color = c"
                    ></button>
                    <Button type="submit" size="sm" class="ms-auto" :disabled="form.processing">افزودن</Button>
                </div>
            </form>

            <!-- notes -->
            <article
                v-for="n in notes"
                :key="n.id"
                class="group relative flex flex-col rounded-2xl border border-[var(--border-subtle)] p-3.5 shadow-sm"
                :style="{ background: n.color }"
            >
                <Pin
                    v-if="n.is_pinned"
                    class="absolute -top-1.5 start-3 h-4 w-4 rotate-45 text-[var(--danger-500)]"
                />
                <b v-if="n.title" class="mb-1 text-[12.5px] text-[var(--text-strong)]">{{ n.title }}</b>
                <p v-if="n.body" class="whitespace-pre-line text-[11.5px] leading-6 text-[var(--text-body)]">{{ n.body }}</p>

                <!-- checklist -->
                <div v-if="n.checklist.length" class="mt-2">
                    <div class="mb-1 text-[9.5px] font-extrabold text-[var(--text-muted)]">
                        چک‌لیست ({{ faNum(doneCount(n)) }}/{{ faNum(n.checklist.length) }})
                    </div>
                    <ul class="flex flex-col gap-1">
                        <li v-for="(item, i) in n.checklist" :key="i" class="flex items-center gap-1.5">
                            <input
                                type="checkbox"
                                :checked="item.done"
                                class="h-3.5 w-3.5 flex-none accent-[var(--success-500)]"
                                @change="toggleItem(n, i)"
                            />
                            <span
                                class="min-w-0 flex-1 text-[11px] leading-5"
                                :class="item.done ? 'text-[var(--text-muted)] line-through' : 'text-[var(--text-body)]'"
                            >{{ item.text }}</span>
                            <button
                                class="flex-none text-[var(--slate-300)] opacity-0 transition-opacity hover:text-[var(--danger-500)] group-hover:opacity-100"
                                title="حذف آیتم"
                                @click="removeItem(n, i)"
                            >
                                <X class="h-3 w-3" />
                            </button>
                        </li>
                    </ul>
                </div>

                <!-- quick add item -->
                <div class="mt-2 flex items-center gap-1.5 opacity-0 transition-opacity group-hover:opacity-100">
                    <input
                        v-model="itemDrafts[n.id]"
                        placeholder="+ آیتم چک‌لیست…"
                        class="h-6 w-full rounded-lg border border-transparent bg-white/60 px-2 text-[10.5px] outline-none focus:border-[var(--border-default)] focus:bg-white"
                        @keydown.enter.prevent="addItem(n)"
                    />
                </div>

                <div class="mt-2 flex items-center justify-between text-[9.5px] text-[var(--text-muted)]">
                    <span>{{ n.time }}</span>
                    <span class="flex items-center gap-2 opacity-0 transition-opacity group-hover:opacity-100">
                        <BookmarkButton kind="note" :item-id="n.id" :title="n.title || n.body.slice(0, 60) || 'یادداشت'" url="/notes" :size="20" />
                        <button :title="n.is_pinned ? 'برداشتن سنجاق' : 'سنجاق'" @click="togglePin(n.id)">
                            <Pin class="h-3.5 w-3.5" :class="n.is_pinned ? 'text-[var(--danger-500)]' : ''" />
                        </button>
                        <button title="حذف" @click="remove(n.id)"><Trash2 class="h-3.5 w-3.5" /></button>
                    </span>
                </div>
            </article>
        </div>

        <div v-if="notes.length === 0" class="mt-6 text-center text-sm text-[var(--text-muted)]">هنوز یادداشتی ندارید.</div>
    </TaskworkLayout>
</template>
