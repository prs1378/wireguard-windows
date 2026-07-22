<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import TaskworkLayout from '@/layouts/TaskworkLayout.vue';
import { router, useForm } from '@inertiajs/vue3';
import { Pin, Trash2 } from 'lucide-vue-next';

interface NoteRow {
    id: number;
    title: string | null;
    body: string;
    color: string;
    is_pinned: boolean;
    time: string | null;
}

defineProps<{ notes: NoteRow[] }>();

const COLORS = ['#fbf3e1', '#e6f5ee', '#eef6fc', '#fbe9e5'];
const form = useForm({ title: '', body: '', color: COLORS[0] });

const submit = () => form.post(route('notes.store'), { preserveScroll: true, onSuccess: () => form.reset() });
const togglePin = (id: number) => router.post(route('notes.pin', id), {}, { preserveScroll: true });
const remove = (id: number) => confirm('یادداشت حذف شود؟') && router.delete(route('notes.destroy', id), { preserveScroll: true });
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
                    rows="4"
                    required
                    placeholder="یادداشت جدید..."
                    class="w-full rounded-xl border border-[var(--border-default)] bg-white p-2.5 text-xs leading-6 outline-none focus:border-[var(--border-focus)]"
                ></textarea>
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
                <p class="flex-1 whitespace-pre-line text-[11.5px] leading-6 text-[var(--text-body)]">{{ n.body }}</p>
                <div class="mt-2 flex items-center justify-between text-[9.5px] text-[var(--text-muted)]">
                    <span>{{ n.time }}</span>
                    <span class="flex gap-2 opacity-0 transition-opacity group-hover:opacity-100">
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
