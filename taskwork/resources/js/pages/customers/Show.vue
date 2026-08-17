<script setup lang="ts">
import BookmarkButton from '@/components/taskwork/BookmarkButton.vue';
import JalaliDatePicker from '@/components/taskwork/JalaliDatePicker.vue';
import TaskModal from '@/components/taskwork/TaskModal.vue';
import UserAvatar from '@/components/taskwork/UserAvatar.vue';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import TaskworkLayout from '@/layouts/TaskworkLayout.vue';
import { faNum } from '@/lib/fa';
import type { SharedData } from '@/types';
import type { ProjectOption } from '@/types/taskwork';
import { Link, router, useForm, usePage } from '@inertiajs/vue3';
import { ArrowRight, BadgeCheck, Pencil, Phone, Send, Trash2 } from 'lucide-vue-next';
import { computed, nextTick, onMounted, ref, watch } from 'vue';

interface Person {
    id: number;
    name: string;
    initials: string;
    avatar_color: string | null;
}

interface TimelineItem {
    kind: 'message' | 'activity';
    id: string;
    body?: string | null;
    task?: { id: number; title: string } | null;
    type?: string;
    type_label?: string;
    report?: string;
    led_to_sale?: boolean;
    invoice_amount?: number | null;
    invoice_date?: string | null;
    user: Person | null;
    time: string | null;
    day_label: string | null;
    date_key: string;
}

interface ChequeRow {
    id: number;
    amount: number;
    due_date: string;
    due_date_jalali: string | null;
    status: 'pending' | 'passed' | 'bounced';
    description: string | null;
}

const props = defineProps<{
    customer: {
        id: number;
        name: string;
        avatar_text: string;
        color: string;
        contact_name: string | null;
        phone: string | null;
        mobile: string | null;
        website: string | null;
        email: string | null;
        address: string | null;
        status: string;
        status_label: string;
        tags: string[];
        contracts_value: number;
        debt: number;
        last_contact: string | null;
        owner: Person | null;
        access_ids: number[];
    };
    timeline: TimelineItem[];
    cheques: ChequeRow[];
    projects: ProjectOption[];
    labels?: { id: number; title: string; color: string }[];
    canUpdate: boolean;
}>();

const labelColor = (title: string) => props.labels?.find((l) => l.title === title)?.color ?? 'var(--blue-600)';
const splitTags = (raw: string) =>
    raw
        .split('،')
        .flatMap((t: string) => t.split(','))
        .map((t: string) => t.trim())
        .filter(Boolean);

const page = usePage<SharedData>();
const me = computed(() => page.props.auth?.user);
const coworkers = computed(() => page.props.coworkers ?? []);

const money = (n: number) => faNum(n.toLocaleString('en-US')) + ' تومان';

const STATUS_STYLE: Record<string, { bg: string; c: string }> = {
    active: { bg: 'var(--success-50)', c: 'var(--success-500)' },
    pending: { bg: 'var(--warning-50)', c: 'var(--warning-500)' },
    inactive: { bg: 'var(--slate-100)', c: 'var(--slate-500)' },
};

const accessPeople = computed(() =>
    coworkers.value.filter((c) => props.customer.access_ids.includes(c.id)),
);

/* timeline with date separators */
const scroller = ref<HTMLElement | null>(null);
const scrollDown = () => nextTick(() => scroller.value?.scrollTo({ top: scroller.value.scrollHeight }));
onMounted(scrollDown);
watch(() => props.timeline.length, scrollDown);

const withSeparators = computed(() => {
    const out: (TimelineItem & { separator?: string })[] = [];
    let lastDate = '';
    for (const item of props.timeline) {
        if (item.date_key !== lastDate) {
            lastDate = item.date_key;
            out.push({ ...item, separator: item.day_label ?? item.date_key });
        } else {
            out.push({ ...item });
        }
    }
    return out;
});

/* message composer */
const draft = ref('');
const sending = ref(false);
const sendMessage = () => {
    const body = draft.value.trim();
    if (!body || sending.value) return;
    sending.value = true;
    router.post(route('customers.messages.store', props.customer.id), { body }, {
        preserveScroll: true,
        onSuccess: () => (draft.value = ''),
        onFinish: () => (sending.value = false),
    });
};

/* «گزارش تماس» modal */
const activityOpen = ref(false);
const activityForm = useForm({
    type: 'call_out',
    report: '',
    led_to_sale: false,
    invoice_amount: null as number | null,
    invoice_date: null as string | null,
});
const ACTIVITY_TYPES = [
    { key: 'call_out', label: 'تماس خروجی' },
    { key: 'call_in', label: 'تماس ورودی' },
    { key: 'meeting', label: 'جلسه' },
    { key: 'note', label: 'یادداشت' },
];
const submitActivity = () =>
    activityForm.post(route('customers.activities.store', props.customer.id), {
        preserveScroll: true,
        onSuccess: () => {
            activityOpen.value = false;
            activityForm.reset();
        },
    });

/* cheques */
const chequeOpen = ref(false);
const chequeForm = useForm({
    amount: null as number | null,
    due_date: null as string | null,
    description: '',
});
const submitCheque = () =>
    chequeForm.post(route('customers.cheques.store', props.customer.id), {
        preserveScroll: true,
        onSuccess: () => {
            chequeOpen.value = false;
            chequeForm.reset();
        },
    });
const setChequeStatus = (cheque: ChequeRow, status: string) =>
    router.patch(route('cheques.update', cheque.id), { status }, { preserveScroll: true });
const removeCheque = (cheque: ChequeRow) =>
    router.delete(route('cheques.destroy', cheque.id), { preserveScroll: true });

const CHEQUE_STYLE: Record<string, { bg: string; c: string; label: string }> = {
    pending: { bg: 'var(--warning-50)', c: 'var(--warning-500)', label: 'در انتظار' },
    passed: { bg: 'var(--success-50)', c: 'var(--success-500)', label: 'پاس شده' },
    bounced: { bg: 'var(--danger-50)', c: 'var(--danger-500)', label: 'برگشتی' },
};

const totalPendingCheques = computed(() =>
    props.cheques.filter((c) => c.status === 'pending').reduce((sum, c) => sum + c.amount, 0),
);

/* «ویرایش پرونده» modal (info + debt + ACL) */
const editOpen = ref(false);
const editForm = useForm({
    name: props.customer.name,
    contact_name: props.customer.contact_name ?? '',
    phone: props.customer.phone ?? '',
    mobile: props.customer.mobile ?? '',
    website: props.customer.website ?? '',
    email: props.customer.email ?? '',
    address: props.customer.address ?? '',
    status: props.customer.status,
    debt: props.customer.debt,
    tags: (props.customer.tags ?? []).join('، '),
    access_ids: [...props.customer.access_ids] as number[],
});
const toggleAccess = (id: number) => {
    editForm.access_ids = editForm.access_ids.includes(id)
        ? editForm.access_ids.filter((x) => x !== id)
        : [...editForm.access_ids, id];
};
const submitEdit = () =>
    editForm
        .transform((d) => ({
            ...d,
            tags: d.tags
                .split('،')
                .flatMap((t: string) => t.split(','))
                .map((t: string) => t.trim())
                .filter(Boolean)
                .slice(0, 6),
        }))
        .patch(route('customers.update', props.customer.id), {
            preserveScroll: true,
            onSuccess: () => (editOpen.value = false),
        });

/* «+ وظیفه پیگیری» */
const taskOpen = ref(false);
const onTaskSaved = () => {
    router.post(
        route('customers.messages.store', props.customer.id),
        { body: `یک وظیفه پیگیری برای «${props.customer.name}» ثبت شد.` },
        { preserveScroll: true },
    );
};
</script>

<template>
    <TaskworkLayout :title="'مشتری: ' + customer.name">
        <div class="mb-3 flex items-center gap-2">
            <Link :href="route('customers.index')" class="flex items-center gap-1.5 text-[12.5px] font-bold text-[var(--text-muted)] hover:text-[var(--text-strong)]">
                <ArrowRight class="h-4 w-4" />
                بازگشت به مشتریان
            </Link>
        </div>

        <div class="flex flex-wrap items-stretch gap-3.5">
            <!-- info panel -->
            <div class="min-w-[min(300px,100%)] max-w-md flex-[1_1_300px]">
                <div class="rounded-2xl border border-[var(--border-subtle)] bg-white p-5 shadow-sm">
                    <div class="mb-3 flex flex-wrap items-center gap-3">
                        <span class="grid h-11 w-11 flex-none place-items-center rounded-xl text-[15px] font-extrabold text-white" :style="{ background: customer.color }">
                            {{ customer.avatar_text }}
                        </span>
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center gap-1 text-[15px] font-extrabold text-[var(--text-strong)]">
                                {{ customer.name }}
                                <BookmarkButton kind="customer" :item-id="customer.id" :title="customer.name" :url="`/customers/${customer.id}`" :size="24" />
                            </div>
                            <div class="text-[11.5px] text-[var(--text-muted)]">
                                {{ customer.contact_name }}
                                <template v-if="customer.phone"> · <bdi dir="ltr">{{ customer.phone }}</bdi></template>
                            </div>
                        </div>
                        <span
                            class="rounded-full px-3 py-1 text-[11px] font-bold"
                            :style="{ background: STATUS_STYLE[customer.status]?.bg, color: STATUS_STYLE[customer.status]?.c }"
                        >
                            {{ customer.status_label }}
                        </span>
                        <button
                            v-if="canUpdate"
                            class="flex items-center gap-1.5 rounded-full border border-[var(--border-default)] px-3.5 py-1.5 text-xs font-bold text-[var(--text-body)] hover:border-[var(--blue-400)]"
                            @click="editOpen = true"
                        >
                            <Pencil class="h-3 w-3" />
                            ویرایش پرونده
                        </button>
                    </div>

                    <div class="mb-3 flex flex-col gap-1.5 text-[11.5px] text-[var(--text-body)]">
                        <span v-if="customer.mobile">شماره همراه: <b><bdi dir="ltr">{{ customer.mobile }}</bdi></b></span>
                        <span v-if="customer.website">آدرس سایت: <b><bdi dir="ltr">{{ customer.website }}</bdi></b></span>
                        <span v-if="customer.email">آدرس ایمیل: <b><bdi dir="ltr">{{ customer.email }}</bdi></b></span>
                        <span v-if="customer.address">آدرس: <b>{{ customer.address }}</b></span>
                    </div>

                    <div v-if="customer.tags.length" class="mb-3 flex flex-wrap gap-1.5">
                        <span
                            v-for="tag in customer.tags"
                            :key="tag"
                            class="rounded-full border-[1.5px] px-2.5 py-0.5 text-[10.5px] font-bold"
                            :style="{ borderColor: labelColor(tag), color: labelColor(tag) }"
                        >
                            {{ tag }}
                        </span>
                    </div>

                    <div class="mb-3.5 flex flex-col gap-2">
                        <div class="rounded-xl bg-[var(--slate-50)] px-3 py-2">
                            <div class="text-[10.5px] font-bold text-[var(--text-muted)]">ارزش قراردادها</div>
                            <div class="text-[13.5px] font-extrabold text-[var(--text-strong)]">{{ money(customer.contracts_value) }}</div>
                        </div>
                        <div class="rounded-xl bg-[var(--slate-50)] px-3 py-2">
                            <div class="text-[10.5px] font-bold text-[var(--text-muted)]">بدهی</div>
                            <div class="text-[13.5px] font-extrabold" :class="customer.debt > 0 ? 'text-[var(--danger-500)]' : 'text-[var(--text-strong)]'">
                                {{ money(customer.debt) }}
                            </div>
                        </div>
                        <div class="rounded-xl bg-[var(--slate-50)] px-3 py-2">
                            <div class="text-[10.5px] font-bold text-[var(--text-muted)]">آخرین تماس</div>
                            <div class="text-[13.5px] font-extrabold text-[var(--text-strong)]">{{ customer.last_contact ?? '—' }}</div>
                        </div>
                        <div v-if="customer.owner" class="flex items-center gap-2 rounded-xl bg-[var(--slate-50)] px-3 py-2">
                            <UserAvatar :initials="customer.owner.initials" :src="customer.owner.avatar_url" :color="customer.owner.avatar_color" :size="26" />
                            <div>
                                <div class="text-[10.5px] font-bold text-[var(--text-muted)]">مسئول پرونده</div>
                                <div class="text-xs font-extrabold text-[var(--text-strong)]">{{ customer.owner.name }}</div>
                            </div>
                        </div>
                    </div>

                    <button
                        class="mb-3.5 rounded-full bg-[var(--blue-50)] px-4 py-1.5 text-xs font-bold text-[var(--blue-600)] hover:bg-[var(--blue-100)]"
                        @click="taskOpen = true"
                    >
                        + وظیفه پیگیری
                    </button>

                    <div class="flex flex-wrap items-center gap-2">
                        <span class="text-[11.5px] font-bold text-[var(--text-muted)]">قابل مشاهده برای:</span>
                        <div class="flex">
                            <UserAvatar
                                v-for="p in accessPeople"
                                :key="p.id"
                                :initials="p.initials" :src="p.avatar_url"
                                :color="p.avatar_color"
                                :size="24"
                                class="-ms-1.5 rounded-full border-2 border-white"
                                :title="p.name"
                            />
                        </div>
                        <span class="text-[10.5px] text-[var(--slate-400)]">
                            ({{ faNum(accessPeople.length) }} نفر<template v-if="canUpdate"> — از «ویرایش پرونده» تغییر دهید</template>)
                        </span>
                    </div>
                </div>

                <!-- cheques -->
                <div class="mt-3.5 rounded-2xl border border-[var(--border-subtle)] bg-white p-4 shadow-sm">
                    <div class="mb-2.5 flex items-center gap-2">
                        <b class="text-[12.5px] text-[var(--text-strong)]">چک‌ها</b>
                        <span v-if="totalPendingCheques > 0" class="text-[10.5px] text-[var(--text-muted)]">
                            در انتظار: {{ money(totalPendingCheques) }}
                        </span>
                        <button class="ms-auto text-[11px] font-bold text-[var(--blue-500)]" @click="chequeOpen = true">
                            + ثبت چک
                        </button>
                    </div>
                    <div v-if="cheques.length === 0" class="py-4 text-center text-[11px] text-[var(--text-muted)]">چکی ثبت نشده است.</div>
                    <div v-for="ch in cheques" :key="ch.id" class="mb-1.5 rounded-xl border border-[var(--border-subtle)] px-3 py-2">
                        <div class="flex items-center gap-2">
                            <b class="text-xs text-[var(--text-strong)]">{{ money(ch.amount) }}</b>
                            <span class="text-[10px] text-[var(--text-muted)]">سررسید: {{ ch.due_date_jalali }}</span>
                            <span
                                class="ms-auto rounded-full px-2 py-px text-[9.5px] font-bold"
                                :style="{ background: CHEQUE_STYLE[ch.status].bg, color: CHEQUE_STYLE[ch.status].c }"
                            >
                                {{ CHEQUE_STYLE[ch.status].label }}
                            </span>
                        </div>
                        <div v-if="ch.description" class="mt-0.5 text-[10.5px] text-[var(--text-muted)]">{{ ch.description }}</div>
                        <div class="mt-1 flex gap-2.5">
                            <button
                                v-if="ch.status !== 'passed'"
                                class="text-[9.5px] font-bold text-[var(--success-500)]"
                                @click="setChequeStatus(ch, 'passed')"
                            >پاس شد</button>
                            <button
                                v-if="ch.status !== 'bounced'"
                                class="text-[9.5px] font-bold text-[var(--danger-500)]"
                                @click="setChequeStatus(ch, 'bounced')"
                            >برگشت خورد</button>
                            <button
                                v-if="ch.status !== 'pending'"
                                class="text-[9.5px] font-bold text-[var(--text-muted)]"
                                @click="setChequeStatus(ch, 'pending')"
                            >در انتظار</button>
                            <button v-if="canUpdate" class="ms-auto text-[var(--slate-300)] hover:text-[var(--danger-500)]" title="حذف" @click="removeCheque(ch)">
                                <Trash2 class="h-3 w-3" />
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- timeline -->
            <div class="flex min-w-[min(380px,100%)] flex-[1.6_1_380px] flex-col rounded-2xl border border-[var(--border-subtle)] bg-white p-4 shadow-sm">
                <div class="mb-2.5 flex items-center gap-2">
                    <b class="text-[12.5px] text-[var(--text-strong)]">ثبت فعالیت و گفتگو</b>
                    <button
                        class="ms-auto flex items-center gap-1.5 rounded-full bg-[var(--blue-500)] px-3.5 py-1.5 text-[11px] font-bold text-white hover:bg-[var(--blue-600)]"
                        @click="activityOpen = true"
                    >
                        <Phone class="h-3 w-3" />
                        گزارش تماس
                    </button>
                </div>

                <div ref="scroller" class="flex min-h-[440px] flex-1 flex-col gap-2 overflow-y-auto rounded-xl border border-[var(--border-subtle)] bg-[var(--slate-50)] p-3.5">
                    <div class="self-center rounded-full border border-[var(--border-subtle)] bg-white px-3 py-0.5 text-[10px] font-bold text-[var(--text-muted)]">
                        پرونده مشتری — تاریخچه
                    </div>

                    <template v-for="item in withSeparators" :key="item.id">
                        <div
                            v-if="item.separator"
                            class="self-center rounded-full border border-[var(--border-subtle)] bg-white px-3 py-0.5 text-[10px] font-bold text-[var(--text-muted)]"
                        >
                            {{ item.separator }}
                        </div>

                        <!-- call report card -->
                        <div v-if="item.kind === 'activity'" class="max-w-[88%] self-center w-full rounded-xl border border-[var(--border-subtle)] bg-white px-3.5 py-2.5 shadow-sm">
                            <div class="flex flex-wrap items-center gap-2">
                                <UserAvatar :initials="item.user?.initials" :src="item.user?.avatar_url" :color="item.user?.avatar_color" :size="22" />
                                <b class="text-[11px] text-[var(--text-strong)]">{{ item.user?.name }}</b>
                                <span class="rounded-full bg-[var(--blue-50)] px-2 py-px text-[9.5px] font-bold text-[var(--blue-600)]">{{ item.type_label }}</span>
                                <span
                                    v-if="item.led_to_sale"
                                    class="flex items-center gap-1 rounded-full bg-[var(--success-50)] px-2 py-px text-[9.5px] font-bold text-[var(--success-500)]"
                                >
                                    <BadgeCheck class="h-3 w-3" />
                                    منجر به فروش
                                </span>
                                <span class="ms-auto text-[9.5px] text-[var(--slate-400)]">{{ item.time }}</span>
                            </div>
                            <p class="mt-1.5 whitespace-pre-line text-[12px] leading-6 text-[var(--text-body)]">{{ item.report }}</p>
                            <div v-if="item.led_to_sale && item.invoice_amount" class="mt-1 text-[10.5px] font-bold text-[var(--success-500)]">
                                مبلغ فاکتور: {{ money(item.invoice_amount) }}
                                <template v-if="item.invoice_date"> — تاریخ صورتحساب: {{ item.invoice_date }}</template>
                            </div>
                        </div>

                        <!-- my message -->
                        <div v-else-if="item.user?.id === me?.id" class="max-w-[78%] self-start">
                            <div class="rounded-2xl rounded-es-md bg-[var(--blue-500)] px-3 py-2 text-white shadow-sm">
                                <p class="whitespace-pre-line text-[12.5px] leading-6">{{ item.body }}</p>
                                <div class="mt-0.5 text-end text-[9px] text-white/75">{{ item.time }}</div>
                            </div>
                        </div>

                        <!-- others' message -->
                        <div v-else class="flex max-w-[78%] items-end gap-1.5 self-end">
                            <div class="min-w-0 rounded-2xl rounded-ee-md border border-[var(--border-subtle)] bg-white px-3 py-2 shadow-sm">
                                <div v-if="item.user" class="mb-0.5 text-[10px] font-extrabold text-[var(--blue-600)]">{{ item.user.name }}</div>
                                <p class="whitespace-pre-line text-[12.5px] leading-6 text-[var(--text-body)]">{{ item.body }}</p>
                                <div class="mt-0.5 text-end text-[9px] text-[var(--slate-400)]">{{ item.time }}</div>
                            </div>
                            <UserAvatar :initials="item.user?.initials" :src="item.user?.avatar_url" :color="item.user?.avatar_color" :size="24" />
                        </div>
                    </template>
                </div>

                <!-- composer -->
                <div class="mt-2.5 flex items-center gap-2">
                    <Input
                        v-model="draft"
                        placeholder="یادداشت یا پیام روی پرونده..."
                        class="h-10 flex-1 rounded-full text-[12.5px]"
                        @keydown.enter.exact.prevent="sendMessage"
                    />
                    <button
                        class="grid h-10 w-10 flex-none place-items-center rounded-full bg-[var(--blue-500)] text-white shadow-sm hover:bg-[var(--blue-600)] disabled:opacity-50"
                        :disabled="sending"
                        title="ارسال"
                        @click="sendMessage"
                    >
                        <Send class="h-4 w-4 -scale-x-100" />
                    </button>
                </div>
            </div>
        </div>

        <!-- «گزارش تماس» modal -->
        <Dialog :open="activityOpen" @update:open="(v: boolean) => (activityOpen = v)">
            <DialogContent class="max-w-md" dir="rtl">
                <DialogTitle class="text-base font-extrabold text-[var(--text-strong)]">گزارش تماس</DialogTitle>
                <form class="mt-3 flex flex-col gap-4" @submit.prevent="submitActivity">
                    <div>
                        <label class="mb-1 block text-[11.5px] font-bold text-[var(--text-muted)]">گزارش</label>
                        <textarea
                            v-model="activityForm.report"
                            required
                            rows="3"
                            placeholder="درج گزارش ..."
                            class="w-full rounded-lg border border-[var(--border-default)] bg-white p-2.5 text-xs leading-6"
                        />
                        <p v-if="activityForm.errors.report" class="mt-1 text-xs font-bold text-[var(--danger-500)]">این فیلد الزامی است.</p>
                    </div>
                    <div>
                        <label class="mb-1 block text-[11.5px] font-bold text-[var(--text-muted)]">نوع تماس</label>
                        <div class="flex flex-wrap gap-1">
                            <button
                                v-for="t in ACTIVITY_TYPES"
                                :key="t.key"
                                type="button"
                                class="rounded-full border-[1.5px] px-3 py-1 text-[11px] font-bold"
                                :class="activityForm.type === t.key
                                    ? 'border-[var(--blue-400)] bg-[var(--blue-50)] text-[var(--blue-600)]'
                                    : 'border-[var(--border-default)] text-[var(--text-muted)]'"
                                @click="activityForm.type = t.key"
                            >
                                {{ t.label }}
                            </button>
                        </div>
                    </div>
                    <div class="flex flex-wrap items-center gap-2.5">
                        <span class="text-xs font-bold text-[var(--text-body)]">منجر به فروش شد؟</span>
                        <button
                            type="button"
                            class="relative h-5 w-10 rounded-full transition-colors"
                            :style="{ background: activityForm.led_to_sale ? 'var(--success-500)' : 'var(--slate-200)' }"
                            @click="activityForm.led_to_sale = !activityForm.led_to_sale"
                        >
                            <span
                                class="absolute top-[3px] h-3.5 w-3.5 rounded-full bg-white shadow transition-all"
                                :style="{ insetInlineStart: activityForm.led_to_sale ? '22px' : '3px' }"
                            />
                        </button>
                    </div>
                    <div v-if="activityForm.led_to_sale" class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-[11.5px] font-bold text-[var(--text-muted)]">مبلغ فاکتور (تومان)</label>
                            <Input v-model.number="activityForm.invoice_amount" type="number" min="0" dir="ltr" />
                            <p v-if="activityForm.errors.invoice_amount" class="mt-1 text-xs font-bold text-[var(--danger-500)]">مبلغ فاکتور الزامی است.</p>
                        </div>
                        <div>
                            <label class="mb-1 block text-[11.5px] font-bold text-[var(--text-muted)]">تاریخ صورتحساب</label>
                            <JalaliDatePicker v-model="activityForm.invoice_date" />
                        </div>
                    </div>
                    <div class="flex gap-2">
                        <Button type="submit" :disabled="activityForm.processing">ارسال گزارش</Button>
                        <Button type="button" variant="outline" @click="activityOpen = false">انصراف</Button>
                    </div>
                </form>
            </DialogContent>
        </Dialog>

        <!-- «ثبت چک» modal -->
        <Dialog :open="chequeOpen" @update:open="(v: boolean) => (chequeOpen = v)">
            <DialogContent class="max-w-sm" dir="rtl">
                <DialogTitle class="text-base font-extrabold text-[var(--text-strong)]">ثبت چک</DialogTitle>
                <form class="mt-3 flex flex-col gap-3.5" @submit.prevent="submitCheque">
                    <div>
                        <label class="mb-1 block text-[11.5px] font-bold text-[var(--text-muted)]">مبلغ (تومان)</label>
                        <Input v-model.number="chequeForm.amount" required type="number" min="1" dir="ltr" />
                        <p v-if="chequeForm.errors.amount" class="mt-1 text-xs font-bold text-[var(--danger-500)]">{{ chequeForm.errors.amount }}</p>
                    </div>
                    <div>
                        <label class="mb-1 block text-[11.5px] font-bold text-[var(--text-muted)]">تاریخ سررسید</label>
                        <JalaliDatePicker v-model="chequeForm.due_date" />
                        <p v-if="chequeForm.errors.due_date" class="mt-1 text-xs font-bold text-[var(--danger-500)]">تاریخ سررسید الزامی است.</p>
                    </div>
                    <div>
                        <label class="mb-1 block text-[11.5px] font-bold text-[var(--text-muted)]">توضیح</label>
                        <Input v-model="chequeForm.description" placeholder="مثلاً: چک شماره ۴۵۱۲ بانک ملت" />
                    </div>
                    <div class="flex gap-2">
                        <Button type="submit" :disabled="chequeForm.processing">ثبت</Button>
                        <Button type="button" variant="outline" @click="chequeOpen = false">انصراف</Button>
                    </div>
                </form>
            </DialogContent>
        </Dialog>

        <!-- «ویرایش پرونده» modal -->
        <Dialog :open="editOpen" @update:open="(v: boolean) => (editOpen = v)">
            <DialogContent class="max-h-[92vh] max-w-xl overflow-y-auto" dir="rtl">
                <DialogTitle class="text-base font-extrabold text-[var(--text-strong)]">ویرایش پرونده مشتری</DialogTitle>
                <form class="mt-3 flex flex-col gap-3.5" @submit.prevent="submitEdit">
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-[11.5px] font-bold text-[var(--text-muted)]">نام مشتری</label>
                            <Input v-model="editForm.name" required />
                        </div>
                        <div>
                            <label class="mb-1 block text-[11.5px] font-bold text-[var(--text-muted)]">شخص رابط</label>
                            <Input v-model="editForm.contact_name" />
                        </div>
                        <div>
                            <label class="mb-1 block text-[11.5px] font-bold text-[var(--text-muted)]">شماره تماس</label>
                            <Input v-model="editForm.phone" dir="ltr" />
                        </div>
                        <div>
                            <label class="mb-1 block text-[11.5px] font-bold text-[var(--text-muted)]">شماره همراه</label>
                            <Input v-model="editForm.mobile" dir="ltr" />
                        </div>
                        <div>
                            <label class="mb-1 block text-[11.5px] font-bold text-[var(--text-muted)]">آدرس سایت</label>
                            <Input v-model="editForm.website" dir="ltr" />
                        </div>
                        <div>
                            <label class="mb-1 block text-[11.5px] font-bold text-[var(--text-muted)]">آدرس ایمیل</label>
                            <Input v-model="editForm.email" dir="ltr" type="email" />
                        </div>
                        <div>
                            <label class="mb-1 block text-[11.5px] font-bold text-[var(--text-muted)]">وضعیت</label>
                            <select v-model="editForm.status" class="h-9 w-full rounded-lg border border-[var(--border-default)] bg-white px-2 text-xs font-bold">
                                <option value="pending">در حال مذاکره</option>
                                <option value="active">فعال</option>
                                <option value="inactive">غیرفعال</option>
                            </select>
                        </div>
                        <div>
                            <label class="mb-1 block text-[11.5px] font-bold text-[var(--text-muted)]">بدهی (تومان)</label>
                            <Input v-model.number="editForm.debt" type="number" min="0" dir="ltr" />
                        </div>
                    </div>
                    <div>
                        <label class="mb-1 block text-[11.5px] font-bold text-[var(--text-muted)]">آدرس</label>
                        <Input v-model="editForm.address" />
                    </div>
                    <div>
                        <label class="mb-1 block text-[11.5px] font-bold text-[var(--text-muted)]">برچسب‌ها (با «،» جدا کنید)</label>
                        <Input v-model="editForm.tags" />
                        <div v-if="labels?.length" class="mt-1.5 flex flex-wrap gap-1">
                            <button
                                v-for="l in labels"
                                :key="l.id"
                                type="button"
                                class="rounded-full border px-2 py-px text-[9.5px] font-bold"
                                :style="splitTags(editForm.tags).includes(l.title)
                                    ? { borderColor: l.color, background: l.color, color: '#fff' }
                                    : { borderColor: l.color, color: l.color }"
                                @click="editForm.tags = splitTags(editForm.tags).includes(l.title)
                                    ? splitTags(editForm.tags).filter((t: string) => t !== l.title).join('، ')
                                    : [...splitTags(editForm.tags), l.title].join('، ')"
                            >
                                {{ l.title }}
                            </button>
                        </div>
                    </div>

                    <div class="border-t border-[var(--border-subtle)] pt-3">
                        <div class="mb-1 text-[12.5px] font-extrabold text-[var(--text-strong)]">
                            دسترسی همکاران ({{ faNum(editForm.access_ids.length) }} نفر)
                        </div>
                        <div class="mb-2 text-[10.5px] text-[var(--slate-400)]">
                            فقط افراد انتخاب‌شده این پرونده را می‌بینند — با کلیک دسترسی بدهید یا بگیرید
                        </div>
                        <div class="flex flex-wrap gap-1.5">
                            <button
                                v-for="c in coworkers.filter((x) => x.id !== me?.id)"
                                :key="c.id"
                                type="button"
                                class="inline-flex items-center gap-1.5 rounded-full border-[1.5px] py-0.5 pe-2.5 ps-1 text-[11.5px] font-semibold text-[var(--text-body)]"
                                :class="editForm.access_ids.includes(c.id)
                                    ? 'border-[var(--blue-400)] bg-[var(--blue-50)]'
                                    : 'border-[var(--border-default)] opacity-60 hover:opacity-100'"
                                @click="toggleAccess(c.id)"
                            >
                                <UserAvatar :initials="c.initials" :src="c.avatar_url" :color="c.avatar_color" :size="20" />
                                {{ c.name }}
                                <span v-if="editForm.access_ids.includes(c.id)" class="font-black text-[var(--blue-600)]">✓</span>
                            </button>
                        </div>
                    </div>

                    <div class="flex gap-2">
                        <Button type="submit" :disabled="editForm.processing">ذخیره تغییرات</Button>
                        <Button type="button" variant="outline" @click="editOpen = false">انصراف</Button>
                    </div>
                </form>
            </DialogContent>
        </Dialog>

        <TaskModal
            :open="taskOpen"
            :task-id="null"
            :projects="projects"
            @close="taskOpen = false"
            @saved="onTaskSaved"
        />
    </TaskworkLayout>
</template>
