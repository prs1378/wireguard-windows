<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { router, useForm } from '@inertiajs/vue3';
import { Check, Pencil, Trash2 } from 'lucide-vue-next';
import { ref } from 'vue';

interface LabelRow {
    id: number;
    title: string;
    color: string;
}

defineProps<{
    open: boolean;
    labels: LabelRow[];
}>();

const emit = defineEmits<{ (e: 'close'): void }>();

const PALETTE = ['#2b90d9', '#1f9d63', '#e0a020', '#d9482b', '#7c3aed', '#c026d3', '#0d9488', '#a16207', '#be123c', '#5d6577'];

const reloadLabels = () => router.reload({ only: ['labels'] });

/* create */
const createForm = useForm({ title: '', color: PALETTE[0] });
const submitCreate = () =>
    createForm.post(route('labels.store'), {
        preserveScroll: true,
        onSuccess: () => {
            createForm.reset();
            createForm.color = PALETTE[0];
            reloadLabels();
        },
    });

/* edit */
const editingId = ref<number | null>(null);
const editForm = useForm({ title: '', color: PALETTE[0] });
const startEdit = (l: LabelRow) => {
    editingId.value = l.id;
    editForm.title = l.title;
    editForm.color = l.color;
};
const submitEdit = () => {
    if (editingId.value === null) return;
    editForm.patch(route('labels.update', editingId.value), {
        preserveScroll: true,
        onSuccess: () => {
            editingId.value = null;
            reloadLabels();
        },
    });
};

const remove = (l: LabelRow) => {
    if (!confirm(`برچسب «${l.title}» حذف شود؟ (از همه وظایف برداشته می‌شود)`)) return;
    router.delete(route('labels.destroy', l.id), { preserveScroll: true, onSuccess: reloadLabels });
};
</script>

<template>
    <Dialog :open="open" @update:open="(v: boolean) => !v && emit('close')">
        <DialogContent class="max-w-md" dir="rtl">
            <DialogTitle class="text-base font-extrabold text-[var(--text-strong)]">مدیریت برچسب‌ها</DialogTitle>

            <!-- create -->
            <form class="mt-3 flex flex-col gap-2 rounded-xl border border-dashed border-[var(--border-default)] p-3" @submit.prevent="submitCreate">
                <div class="flex items-center gap-2">
                    <Input v-model="createForm.title" required placeholder="برچسب جدید..." class="h-9 flex-1 text-xs" />
                    <Button type="submit" size="sm" :disabled="createForm.processing">افزودن</Button>
                </div>
                <div class="flex flex-wrap gap-1.5">
                    <button
                        v-for="c in PALETTE"
                        :key="c"
                        type="button"
                        class="grid h-6 w-6 place-items-center rounded-full text-white"
                        :style="{ background: c, outline: createForm.color === c ? '2px solid var(--slate-900)' : 'none', outlineOffset: '2px' }"
                        @click="createForm.color = c"
                    >
                        <Check v-if="createForm.color === c" class="h-3 w-3" />
                    </button>
                </div>
            </form>

            <!-- list -->
            <div class="mt-3 flex max-h-72 flex-col gap-1.5 overflow-y-auto">
                <div v-if="labels.length === 0" class="py-6 text-center text-xs text-[var(--text-muted)]">هنوز برچسبی ساخته نشده.</div>

                <div v-for="l in labels" :key="l.id" class="rounded-xl border border-[var(--border-subtle)] px-3 py-2">
                    <template v-if="editingId !== l.id">
                        <div class="flex items-center gap-2">
                            <span class="rounded-full px-2.5 py-0.5 text-[10.5px] font-bold text-white" :style="{ background: l.color }">
                                {{ l.title }}
                            </span>
                            <button class="ms-auto text-[var(--slate-400)] hover:text-[var(--blue-600)]" title="ویرایش" @click="startEdit(l)">
                                <Pencil class="h-3.5 w-3.5" />
                            </button>
                            <button class="text-[var(--slate-400)] hover:text-[var(--danger-500)]" title="حذف" @click="remove(l)">
                                <Trash2 class="h-3.5 w-3.5" />
                            </button>
                        </div>
                    </template>

                    <form v-else class="flex flex-col gap-2" @submit.prevent="submitEdit">
                        <div class="flex items-center gap-2">
                            <Input v-model="editForm.title" required class="h-8 flex-1 text-xs" />
                            <Button type="submit" size="sm" :disabled="editForm.processing">ذخیره</Button>
                            <Button type="button" size="sm" variant="outline" @click="editingId = null">لغو</Button>
                        </div>
                        <div class="flex flex-wrap gap-1.5">
                            <button
                                v-for="c in PALETTE"
                                :key="c"
                                type="button"
                                class="grid h-5 w-5 place-items-center rounded-full text-white"
                                :style="{ background: c, outline: editForm.color === c ? '2px solid var(--slate-900)' : 'none', outlineOffset: '1.5px' }"
                                @click="editForm.color = c"
                            >
                                <Check v-if="editForm.color === c" class="h-2.5 w-2.5" />
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </DialogContent>
    </Dialog>
</template>
