<script setup lang="ts">
import JalaliDatePicker from '@/components/taskwork/JalaliDatePicker.vue';
import UserAvatar from '@/components/taskwork/UserAvatar.vue';
import TaskworkLayout from '@/layouts/TaskworkLayout.vue';
import { faNum } from '@/lib/fa';
import { router } from '@inertiajs/vue3';
import { Download, PhoneCall, Printer } from 'lucide-vue-next';
import { ref } from 'vue';

interface MemberPerf {
    name: string;
    initials: string;
    avatar_url: string | null;
    avatar_color: string | null;
    job_title: string | null;
    done: number;
    open: number;
    delayed: number;
}

interface CallPerf {
    name: string;
    initials: string;
    avatar_url: string | null;
    avatar_color: string | null;
    call_in: number;
    call_out: number;
    meeting: number;
    note: number;
    total: number;
    sales: number;
    invoice_sum: number;
}

const props = defineProps<{
    cards: { total: number; done: number; open: number; delayed: number };
    members: MemberPerf[];
    projects: { id: number; name: string; color: string; percent: number }[];
    calls: CallPerf[];
    callFilters: { from: string; to: string; from_fa: string | null; to_fa: string | null };
}>();

const CARDS = [
    { key: 'total', label: 'کل وظایف', color: 'var(--slate-500)' },
    { key: 'done', label: 'انجام شده', color: 'var(--success-500)' },
    { key: 'open', label: 'باز', color: 'var(--blue-500)' },
    { key: 'delayed', label: 'دارای تاخیر', color: 'var(--danger-500)' },
] as const;

const maxDone = Math.max(1, ...props.members.map((m) => m.done));

const print = () => window.print();

/* «گزارش عملکرد تماس» date-range filter (stored Gregorian, shown Jalali) */
const from = ref<string | null>(props.callFilters.from);
const to = ref<string | null>(props.callFilters.to);

const applyRange = () =>
    router.get(
        route('reports.index'),
        { from: from.value, to: to.value },
        { preserveState: true, preserveScroll: true, only: ['calls', 'callFilters'] },
    );

const exportUrl = (report: 'members' | 'calls') =>
    route('reports.export') + `?report=${report}&from=${from.value ?? ''}&to=${to.value ?? ''}`;

const toman = (n: number) => faNum(new Intl.NumberFormat('en-US').format(n).replace(/,/g, '،'));
</script>

<template>
    <TaskworkLayout title="گزارش‌گیری">
        <div class="print-hide mb-5 flex items-center gap-3">
            <h1 class="text-xl font-extrabold text-[var(--text-strong)]">گزارش‌گیری</h1>
            <button class="ms-auto inline-flex items-center gap-1 text-xs font-bold text-[var(--text-muted)]" @click="print">
                <Printer class="h-4 w-4" />
                چاپ گزارش
            </button>
        </div>

        <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
            <div v-for="c in CARDS" :key="c.key" class="rounded-2xl border border-[var(--border-subtle)] bg-white p-4 text-center shadow-sm">
                <div class="text-3xl font-black" :style="{ color: c.color }">{{ faNum(cards[c.key]) }}</div>
                <div class="mt-1 text-xs font-bold text-[var(--text-muted)]">{{ c.label }}</div>
            </div>
        </div>

        <!-- گزارش عملکرد تماس کارشناسان فروش -->
        <section class="mt-4 rounded-2xl border border-[var(--border-subtle)] bg-white p-4 shadow-sm">
            <div class="mb-3 flex flex-wrap items-center gap-2">
                <PhoneCall class="h-4 w-4 text-[var(--blue-500)]" />
                <h2 class="text-sm font-extrabold text-[var(--text-strong)]">گزارش عملکرد تماس کارشناسان فروش</h2>
                <div class="print-hide ms-auto flex flex-wrap items-center gap-2">
                    <span class="text-[11px] font-bold text-[var(--text-muted)]">از</span>
                    <div class="w-32"><JalaliDatePicker v-model="from" placeholder="از تاریخ" /></div>
                    <span class="text-[11px] font-bold text-[var(--text-muted)]">تا</span>
                    <div class="w-32"><JalaliDatePicker v-model="to" placeholder="تا تاریخ" /></div>
                    <button
                        class="h-9 rounded-lg bg-[var(--blue-500)] px-3 text-[11px] font-bold text-white hover:bg-[var(--blue-600)]"
                        @click="applyRange"
                    >
                        اعمال بازه
                    </button>
                    <a
                        :href="exportUrl('calls')"
                        class="inline-flex h-9 items-center gap-1 rounded-lg border border-[var(--border-default)] px-3 text-[11px] font-bold text-[var(--text-body)] hover:border-[var(--success-500)] hover:text-[var(--success-500)]"
                    >
                        <Download class="h-3.5 w-3.5" />
                        خروجی اکسل (CSV)
                    </a>
                </div>
            </div>

            <p class="mb-3 text-[10.5px] font-bold text-[var(--text-muted)]">
                بازه گزارش: {{ callFilters.from_fa }} تا {{ callFilters.to_fa }}
            </p>

            <div v-if="calls.length === 0" class="py-8 text-center text-xs text-[var(--text-muted)]">
                در این بازه هیچ فعالیتی برای مشتریان ثبت نشده است.
            </div>
            <div v-else class="overflow-x-auto">
                <table class="w-full min-w-[640px] text-[11.5px]">
                    <thead>
                        <tr class="border-b border-[var(--border-subtle)] text-[var(--text-muted)]">
                            <th class="py-2 text-start font-extrabold">کارشناس</th>
                            <th class="py-2 text-center font-extrabold">تماس ورودی</th>
                            <th class="py-2 text-center font-extrabold">تماس خروجی</th>
                            <th class="py-2 text-center font-extrabold">جلسه حضوری</th>
                            <th class="py-2 text-center font-extrabold">یادداشت</th>
                            <th class="py-2 text-center font-extrabold">مجموع</th>
                            <th class="py-2 text-center font-extrabold text-[var(--success-500)]">منجر به فروش</th>
                            <th class="py-2 text-center font-extrabold">جمع فاکتور (تومان)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="r in calls" :key="r.name" class="border-b border-[var(--border-subtle)] last:border-0">
                            <td class="py-2">
                                <span class="inline-flex items-center gap-2 font-bold text-[var(--text-strong)]">
                                    <UserAvatar :initials="r.initials" :src="r.avatar_url" :color="r.avatar_color" :size="24" />
                                    {{ r.name }}
                                </span>
                            </td>
                            <td class="py-2 text-center">{{ faNum(r.call_in) }}</td>
                            <td class="py-2 text-center">{{ faNum(r.call_out) }}</td>
                            <td class="py-2 text-center">{{ faNum(r.meeting) }}</td>
                            <td class="py-2 text-center">{{ faNum(r.note) }}</td>
                            <td class="py-2 text-center font-extrabold">{{ faNum(r.total) }}</td>
                            <td class="py-2 text-center font-extrabold text-[var(--success-500)]">{{ faNum(r.sales) }}</td>
                            <td class="py-2 text-center font-bold">{{ toman(r.invoice_sum) }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>

        <div class="mt-4 grid grid-cols-1 gap-4 lg:grid-cols-2">
            <!-- member performance -->
            <section class="rounded-2xl border border-[var(--border-subtle)] bg-white p-4 shadow-sm">
                <div class="mb-3 flex items-center gap-2">
                    <h2 class="text-sm font-extrabold text-[var(--text-strong)]">عملکرد اعضا</h2>
                    <a
                        :href="exportUrl('members')"
                        class="print-hide ms-auto inline-flex items-center gap-1 text-[10.5px] font-bold text-[var(--text-muted)] hover:text-[var(--success-500)]"
                    >
                        <Download class="h-3.5 w-3.5" />
                        خروجی CSV
                    </a>
                </div>
                <div class="flex flex-col gap-2.5">
                    <div v-for="m in members" :key="m.name" class="flex items-center gap-2.5">
                        <UserAvatar :initials="m.initials" :src="m.avatar_url" :color="m.avatar_color" :size="28" />
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center justify-between text-[11px]">
                                <b class="text-[var(--text-strong)]">{{ m.name }}</b>
                                <span class="text-[var(--text-muted)]">
                                    {{ faNum(m.done) }} انجام‌شده · {{ faNum(m.open) }} باز
                                    <b v-if="m.delayed > 0" class="text-[var(--danger-500)]">· {{ faNum(m.delayed) }} تاخیر</b>
                                </span>
                            </div>
                            <div class="mt-1 h-2 overflow-hidden rounded-full bg-[var(--slate-100)]">
                                <div class="h-full rounded-full bg-[var(--success-500)]" :style="{ width: (m.done / maxDone) * 100 + '%' }"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- weighted project progress -->
            <section class="rounded-2xl border border-[var(--border-subtle)] bg-white p-4 shadow-sm">
                <h2 class="mb-3 text-sm font-extrabold text-[var(--text-strong)]">پیشرفت پروژه‌ها (بر اساس وزن)</h2>
                <div class="flex flex-col gap-2.5">
                    <div v-for="p in projects" :key="p.id">
                        <div class="mb-1 flex items-center justify-between text-[11px] font-bold text-[var(--text-muted)]">
                            <span class="inline-flex items-center gap-1.5">
                                <span class="h-2 w-2 rounded-full" :style="{ background: p.color }"></span>
                                {{ p.name }}
                            </span>
                            <span>{{ faNum(p.percent) }}٪</span>
                        </div>
                        <div class="h-2 overflow-hidden rounded-full bg-[var(--slate-100)]">
                            <div class="h-full rounded-full" :style="{ width: p.percent + '%', background: p.color }"></div>
                        </div>
                    </div>
                </div>
            </section>
        </div>
    </TaskworkLayout>
</template>
