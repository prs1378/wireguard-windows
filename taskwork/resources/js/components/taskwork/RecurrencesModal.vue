<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { faNum } from '@/lib/fa';
import type { SharedData } from '@/types';
import type { ProjectOption } from '@/types/taskwork';
import { router, useForm, usePage } from '@inertiajs/vue3';
import { Pause, Play, Repeat2, Trash2 } from 'lucide-vue-next';
import { ref, watch } from 'vue';

interface RecurrenceRow {
    id: number;
    title: string;
    frequency: 'daily' | 'weekly' | 'monthly';
    time: string;
    day_of_month: number | null;
    is_active: boolean;
    next_run_jalali: string | null;
    project: { id: number; name: string; color: string } | null;
    assignees_count: number;
}

const props = defineProps<{ open: boolean; projects?: ProjectOption[] }>();
const emit = defineEmits<{ (e: 'close'): void }>();

const page = usePage<SharedData>();
const coworkers = () => page.props.coworkers ?? [];

const items = ref<RecurrenceRow[]>([]);
const loading = ref(false);

const fetchItems = async () => {
    loading.value = true;
    try {
        const res = await fetch(route('recurrences.index'), { headers: { Accept: 'application/json' } });
        if (res.ok) items.value = await res.json();
    } finally {
        loading.value = false;
    }
};

watch(() => props.open, (open) => open && fetchItems());

const FREQ_LABEL: Record<string, string> = { daily: 'روزانه', weekly: 'هفتگی', monthly: 'ماهانه' };

const creating = ref(false);
const form = useForm({
    title: '',
    frequency: 'daily' as 'daily' | 'weekly' | 'monthly',
    time: '08:00',
    day_of_month: 1,
    project_id: null as number | null,
    assignee_ids: [] as number[],
    weight: 1,
});

const submit = () =>
    form.post(route('recurrences.store'), {
        preserveScroll: true,
        onSuccess: () => {
            creating.value = false;
            form.reset();
            fetchItems();
        },
    });

const toggle = (r: RecurrenceRow) =>
    router.post(route('recurrences.toggle', r.id), {}, { preserveScroll: true, onSuccess: fetchItems });

const remove = (r: RecurrenceRow) => {
    if (confirm(`الگوی «${r.title}» حذف شود؟`)) {
        router.delete(route('recurrences.destroy', r.id), { preserveScroll: true, onSuccess: fetchItems });
    }
};

const toggleAssignee = (id: number) => {
    form.assignee_ids = form.assignee_ids.includes(id)
        ? form.assignee_ids.filter((x) => x !== id)
        : [...form.assignee_ids, id];
};
</script>

<template>
    <Dialog :open="open" @update:open="(v: boolean) => !v && emit('close')">
        <DialogContent class="max-h-[85vh] max-w-lg overflow-y-auto" dir="rtl">
            <DialogTitle class="flex items-center gap-2 text-base font-extrabold text-[var(--text-strong)]">
                <Repeat2 class="h-4 w-4 text-[var(--blue-500)]" />
                وظایف تکرارشونده
            </DialogTitle>

            <div class="mt-3 flex flex-col gap-2">
                <div v-if="items.length === 0 && !loading" class="py-8 text-center text-xs text-[var(--text-muted)]">
                    هنوز الگوی تکرارشونده‌ای نساخته‌اید.
                </div>

                <div
                    v-for="r in items"
                    :key="r.id"
                    class="flex items-center gap-2 rounded-xl border border-[var(--border-subtle)] p-2.5"
                    :class="{ 'opacity-50': !r.is_active }"
                >
                    <div class="min-w-0 flex-1">
                        <div class="text-[12px] font-extrabold text-[var(--text-strong)]">{{ r.title }}</div>
                        <div class="mt-0.5 flex flex-wrap items-center gap-1.5 text-[10px] text-[var(--text-muted)]">
                            <span class="rounded-full bg-[var(--blue-50)] px-2 py-px font-bold text-[var(--blue-600)]">
                                {{ FREQ_LABEL[r.frequency] }} - {{ r.time }}
                            </span>
                            <span v-if="r.project" class="inline-flex items-center gap-1">
                                <span class="h-2 w-2 rounded-full" :style="{ background: r.project.color }"></span>
                                {{ r.project.name }}
                            </span>
                            <span v-if="r.next_run_jalali">اجرای بعدی: {{ r.next_run_jalali }}</span>
                        </div>
                    </div>
                    <button class="text-[var(--slate-400)] hover:text-[var(--blue-500)]" :title="r.is_active ? 'توقف' : 'فعال‌سازی'" @click="toggle(r)">
                        <Pause v-if="r.is_active" class="h-4 w-4" />
                        <Play v-else class="h-4 w-4" />
                    </button>
                    <button class="text-[var(--slate-400)] hover:text-[var(--danger-500)]" title="حذف" @click="remove(r)">
                        <Trash2 class="h-4 w-4" />
                    </button>
                </div>
            </div>

            <div class="mt-3 border-t border-[var(--border-subtle)] pt-3">
                <Button v-if="!creating" variant="outline" size="sm" @click="creating = true">+ الگوی جدید</Button>

                <form v-else class="flex flex-col gap-3" @submit.prevent="submit">
                    <Input v-model="form.title" required placeholder="عنوان وظیفه (مثلاً: پیگیری مجدد)" class="text-xs" />
                    <div class="grid grid-cols-3 gap-2">
                        <select v-model="form.frequency" class="h-9 rounded-lg border border-[var(--border-default)] bg-white px-2 text-xs font-bold">
                            <option value="daily">روزانه</option>
                            <option value="weekly">هفتگی</option>
                            <option value="monthly">ماهانه</option>
                        </select>
                        <Input v-model="form.time" type="time" class="text-xs" dir="ltr" />
                        <Input v-if="form.frequency === 'monthly'" v-model.number="form.day_of_month" type="number" min="1" max="31" class="text-xs" title="روز ماه" />
                        <Input v-else v-model.number="form.weight" type="number" min="1" max="5" class="text-xs" title="وزن" />
                    </div>
                    <div v-if="projects?.length" class="flex flex-wrap gap-1.5">
                        <button type="button" class="chip" :class="{ active: form.project_id === null }" @click="form.project_id = null">کار شخصی</button>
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
                    <div class="flex flex-wrap gap-1.5">
                        <button
                            v-for="c in coworkers()"
                            :key="c.id"
                            type="button"
                            class="chip"
                            :class="{ active: form.assignee_ids.includes(c.id) }"
                            @click="toggleAssignee(c.id)"
                        >
                            {{ c.name }}
                        </button>
                    </div>
                    <div class="flex gap-2">
                        <Button type="submit" size="sm" :disabled="form.processing">ذخیره الگو</Button>
                        <Button type="button" size="sm" variant="outline" @click="creating = false">انصراف</Button>
                    </div>
                </form>
            </div>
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
    padding: 3px 10px;
    font-size: 10.5px;
    font-weight: 700;
    cursor: pointer;
}
.chip.active {
    background: var(--blue-50);
    border-color: var(--blue-400);
    color: var(--blue-600);
}
</style>
