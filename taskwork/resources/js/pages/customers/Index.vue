<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import TaskworkLayout from '@/layouts/TaskworkLayout.vue';
import { faNum } from '@/lib/fa';
import { Link, router, useForm } from '@inertiajs/vue3';
import { LayoutGrid, List, Plus } from 'lucide-vue-next';
import { ref, watch } from 'vue';

interface CustomerRow {
    id: number;
    name: string;
    avatar_text: string;
    color: string;
    contact_name: string | null;
    status: string;
    status_label: string;
    tags: string[];
    contracts_value: number;
    debt: number;
    last_contact: string | null;
}

const props = defineProps<{
    customers: CustomerRow[];
    filters: { status: string; q: string };
    labels?: { id: number; title: string; color: string }[];
}>();

/* workspace labels double as customer tags — matching tags pick up the color */
const labelColor = (title: string) => props.labels?.find((l) => l.title === title)?.color ?? 'var(--blue-600)';

const splitTags = (raw: string) =>
    raw
        .split('،')
        .flatMap((t) => t.split(','))
        .map((t) => t.trim())
        .filter(Boolean);

const view = ref<'list' | 'grid'>('list');

const STATUS_TABS = [
    { key: 'all', label: 'همه' },
    { key: 'active', label: 'فعال' },
    { key: 'pending', label: 'در حال مذاکره' },
    { key: 'inactive', label: 'غیرفعال' },
];

const STATUS_STYLE: Record<string, { bg: string; c: string }> = {
    active: { bg: 'var(--success-50)', c: 'var(--success-500)' },
    pending: { bg: 'var(--warning-50)', c: 'var(--warning-500)' },
    inactive: { bg: 'var(--slate-100)', c: 'var(--slate-500)' },
};

const q = ref(props.filters.q);
let qTimer: ReturnType<typeof setTimeout> | null = null;
watch(q, () => {
    if (qTimer) clearTimeout(qTimer);
    qTimer = setTimeout(() => apply({ q: q.value || null }), 350);
});

const apply = (patch: Record<string, unknown>) =>
    router.get(
        route('customers.index'),
        { status: props.filters.status === 'all' ? null : props.filters.status, q: q.value || null, ...patch },
        { preserveState: true, only: ['customers', 'filters'] },
    );

const money = (n: number) => faNum(n.toLocaleString('en-US')) + ' تومان';

/* create modal */
const createOpen = ref(false);
const form = useForm({
    name: '',
    contact_name: '',
    phone: '',
    mobile: '',
    website: '',
    email: '',
    address: '',
    status: 'pending',
    tags: '' as string,
});
const submit = () =>
    form
        .transform((d) => ({
            ...d,
            tags: d.tags
                .split('،')
                .flatMap((t) => t.split(','))
                .map((t) => t.trim())
                .filter(Boolean)
                .slice(0, 6),
        }))
        .post(route('customers.store'), {
            onSuccess: () => {
                createOpen.value = false;
                form.reset();
            },
        });
</script>

<template>
    <TaskworkLayout title="پرونده مشتریان">
        <!-- header -->
        <div class="mb-4 flex flex-wrap items-center gap-2.5">
            <h1 class="text-lg font-extrabold text-[var(--text-strong)]">پرونده مشتریان</h1>
            <Button size="sm" class="rounded-full" @click="createOpen = true">
                <Plus class="h-3.5 w-3.5" />
                مشتری جدید
            </Button>
            <Input v-model="q" placeholder="جستجوی مشتری..." class="h-8 w-48 rounded-full text-xs" />

            <div class="flex gap-0.5 rounded-full bg-[var(--slate-100)] p-0.5">
                <button
                    v-for="v in [
                        { key: 'list', label: 'لیست', icon: List },
                        { key: 'grid', label: 'کارتی', icon: LayoutGrid },
                    ]"
                    :key="v.key"
                    class="flex items-center gap-1 rounded-full px-3 py-1 text-[11.5px] font-bold transition-colors"
                    :class="view === v.key ? 'bg-white text-[var(--text-strong)] shadow-sm' : 'text-[var(--text-muted)]'"
                    @click="view = v.key as typeof view"
                >
                    <component :is="v.icon" class="h-3 w-3" />
                    {{ v.label }}
                </button>
            </div>

            <div class="ms-auto flex flex-wrap gap-1">
                <button
                    v-for="t in STATUS_TABS"
                    :key="t.key"
                    class="rounded-full px-3 py-1.5 text-[11.5px] font-bold transition-colors"
                    :class="filters.status === t.key
                        ? 'bg-[var(--blue-500)] text-white'
                        : 'bg-white text-[var(--text-muted)] hover:text-[var(--text-strong)]'"
                    @click="apply({ status: t.key === 'all' ? null : t.key })"
                >
                    {{ t.label }}
                </button>
            </div>
        </div>

        <div v-if="customers.length === 0" class="rounded-2xl border border-[var(--border-subtle)] bg-white py-16 text-center text-sm text-[var(--text-muted)]">
            مشتری‌ای یافت نشد. با «مشتری جدید» اولین پرونده را بسازید.
        </div>

        <!-- list view -->
        <div v-else-if="view === 'list'" class="overflow-hidden rounded-2xl border border-[var(--border-subtle)] bg-white shadow-sm">
            <Link
                v-for="c in customers"
                :key="c.id"
                :href="route('customers.show', c.id)"
                class="flex w-full items-center gap-2.5 border-b border-[var(--border-subtle)] px-3.5 py-2.5 text-start transition-colors hover:bg-[var(--slate-50)]"
            >
                <span class="grid h-9 w-9 flex-none place-items-center rounded-full text-[11.5px] font-extrabold text-white" :style="{ background: c.color }">
                    {{ c.avatar_text }}
                </span>
                <span class="min-w-0 flex-1">
                    <span class="flex items-center justify-between gap-2">
                        <b class="truncate text-[12.5px] text-[var(--text-strong)]">{{ c.name }}</b>
                        <span class="flex-none text-[10.5px] text-[var(--slate-400)]">{{ c.last_contact }}</span>
                    </span>
                    <span class="mt-0.5 flex items-center justify-between gap-2">
                        <span class="flex min-w-0 items-center gap-1.5">
                            <span class="flex-none text-[11px] text-[var(--text-muted)]">{{ c.contact_name }}</span>
                            <span
                                v-for="tag in c.tags"
                                :key="tag"
                                class="flex-none rounded-full border px-2 text-[9.5px] font-bold"
                                :style="{ borderColor: labelColor(tag), color: labelColor(tag) }"
                            >
                                {{ tag }}
                            </span>
                        </span>
                        <span
                            class="flex-none rounded-full px-2 py-px text-[10px] font-bold"
                            :style="{ background: STATUS_STYLE[c.status]?.bg, color: STATUS_STYLE[c.status]?.c }"
                        >
                            {{ c.status_label }}
                        </span>
                    </span>
                </span>
            </Link>
        </div>

        <!-- grid view -->
        <div v-else class="grid grid-cols-[repeat(auto-fill,minmax(230px,1fr))] gap-3">
            <Link
                v-for="c in customers"
                :key="c.id"
                :href="route('customers.show', c.id)"
                class="rounded-2xl border border-[var(--border-subtle)] bg-white p-3.5 text-start shadow-sm transition-all hover:-translate-y-1 hover:shadow-md"
            >
                <div class="mb-2.5 flex items-center gap-2.5">
                    <span class="grid h-10 w-10 flex-none place-items-center rounded-xl text-[13px] font-extrabold text-white" :style="{ background: c.color }">
                        {{ c.avatar_text }}
                    </span>
                    <span class="min-w-0 flex-1">
                        <b class="block truncate text-[13px] text-[var(--text-strong)]">{{ c.name }}</b>
                        <span class="text-[11px] text-[var(--text-muted)]">{{ c.contact_name }}</span>
                    </span>
                </div>
                <div class="flex items-center justify-between gap-1.5">
                    <span
                        class="rounded-full px-2.5 py-0.5 text-[10px] font-bold"
                        :style="{ background: STATUS_STYLE[c.status]?.bg, color: STATUS_STYLE[c.status]?.c }"
                    >
                        {{ c.status_label }}
                    </span>
                    <span class="text-[10.5px] text-[var(--slate-400)]">{{ c.last_contact }}</span>
                </div>
                <div v-if="c.tags.length" class="mt-2 flex flex-wrap gap-1">
                    <span
                        v-for="tag in c.tags"
                        :key="tag"
                        class="rounded-full border px-2 py-px text-[9.5px] font-bold"
                        :style="{ borderColor: labelColor(tag), color: labelColor(tag) }"
                    >
                        {{ tag }}
                    </span>
                </div>
                <div class="mt-2.5 border-t border-[var(--border-subtle)] pt-2 text-[11px] text-[var(--text-muted)]">
                    ارزش: <b class="text-[var(--text-body)]">{{ money(c.contracts_value) }}</b>
                    <template v-if="c.debt > 0">
                        · بدهی: <b class="text-[var(--danger-500)]">{{ money(c.debt) }}</b>
                    </template>
                </div>
            </Link>
        </div>

        <!-- create modal -->
        <Dialog :open="createOpen" @update:open="(v: boolean) => (createOpen = v)">
            <DialogContent class="max-w-lg" dir="rtl">
                <DialogTitle class="text-base font-extrabold text-[var(--text-strong)]">مشتری جدید</DialogTitle>
                <form class="mt-3 flex flex-col gap-3.5" @submit.prevent="submit">
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-[11.5px] font-bold text-[var(--text-muted)]">نام مشتری *</label>
                            <Input v-model="form.name" required placeholder="مثلاً: شرکت آریا تجارت" />
                            <p v-if="form.errors.name" class="mt-1 text-xs font-bold text-[var(--danger-500)]">{{ form.errors.name }}</p>
                        </div>
                        <div>
                            <label class="mb-1 block text-[11.5px] font-bold text-[var(--text-muted)]">شخص رابط</label>
                            <Input v-model="form.contact_name" />
                        </div>
                        <div>
                            <label class="mb-1 block text-[11.5px] font-bold text-[var(--text-muted)]">شماره تماس</label>
                            <Input v-model="form.phone" dir="ltr" />
                        </div>
                        <div>
                            <label class="mb-1 block text-[11.5px] font-bold text-[var(--text-muted)]">شماره همراه</label>
                            <Input v-model="form.mobile" dir="ltr" />
                        </div>
                        <div>
                            <label class="mb-1 block text-[11.5px] font-bold text-[var(--text-muted)]">آدرس سایت</label>
                            <Input v-model="form.website" dir="ltr" />
                        </div>
                        <div>
                            <label class="mb-1 block text-[11.5px] font-bold text-[var(--text-muted)]">آدرس ایمیل</label>
                            <Input v-model="form.email" dir="ltr" type="email" />
                            <p v-if="form.errors.email" class="mt-1 text-xs font-bold text-[var(--danger-500)]">{{ form.errors.email }}</p>
                        </div>
                    </div>
                    <div>
                        <label class="mb-1 block text-[11.5px] font-bold text-[var(--text-muted)]">آدرس</label>
                        <Input v-model="form.address" />
                    </div>
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-[11.5px] font-bold text-[var(--text-muted)]">وضعیت</label>
                            <select v-model="form.status" class="h-9 w-full rounded-lg border border-[var(--border-default)] bg-white px-2 text-xs font-bold">
                                <option value="pending">در حال مذاکره</option>
                                <option value="active">فعال</option>
                                <option value="inactive">غیرفعال</option>
                            </select>
                        </div>
                        <div>
                            <label class="mb-1 block text-[11.5px] font-bold text-[var(--text-muted)]">برچسب‌ها (با «،» جدا کنید)</label>
                            <Input v-model="form.tags" placeholder="عمده، تهران" />
                            <div v-if="labels?.length" class="mt-1.5 flex flex-wrap gap-1">
                                <button
                                    v-for="l in labels"
                                    :key="l.id"
                                    type="button"
                                    class="rounded-full border px-2 py-px text-[9.5px] font-bold"
                                    :style="splitTags(form.tags).includes(l.title)
                                        ? { borderColor: l.color, background: l.color, color: '#fff' }
                                        : { borderColor: l.color, color: l.color }"
                                    @click="form.tags = splitTags(form.tags).includes(l.title)
                                        ? splitTags(form.tags).filter((t) => t !== l.title).join('، ')
                                        : [...splitTags(form.tags), l.title].join('، ')"
                                >
                                    {{ l.title }}
                                </button>
                            </div>
                        </div>
                    </div>
                    <div class="flex gap-2">
                        <Button type="submit" :disabled="form.processing">ساخت پرونده</Button>
                        <Button type="button" variant="outline" @click="createOpen = false">انصراف</Button>
                    </div>
                </form>
            </DialogContent>
        </Dialog>
    </TaskworkLayout>
</template>
