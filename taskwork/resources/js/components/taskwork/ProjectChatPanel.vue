<script setup lang="ts">
import UserAvatar from '@/components/taskwork/UserAvatar.vue';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { getEcho } from '@/echo';
import { faNum } from '@/lib/fa';
import type { SharedData } from '@/types';
import { Link, router, useForm, usePage } from '@inertiajs/vue3';
import { BarChart3, CheckSquare, LoaderCircle, Paperclip, Pin, Send, X } from 'lucide-vue-next';
import { computed, nextTick, onBeforeUnmount, onMounted, ref } from 'vue';

const props = defineProps<{ projectId: number }>();
const emit = defineEmits<{ (e: 'open-task', id: number): void }>();

interface PanelMessage {
    id: number;
    type: string;
    body: string | null;
    meta: { original_name?: string; mime?: string } | null;
    task?: { id: number; title: string; is_completed: boolean } | null;
    poll?: { options: { index: number; text: string; votes: number }[]; total: number; my_vote: number | null } | null;
    reply_excerpt?: { id: number; body: string; author: string | null } | null;
    time: string | null;
    day_label: string | null;
    date_key: string;
    conversation_id?: number;
    user: { id: number; name: string; initials: string; avatar_color: string | null } | null;
}

const page = usePage<SharedData>();
const me = computed(() => page.props.auth?.user);

const loading = ref(true);
const conversationId = ref<number | null>(null);
const pinned = ref<string | null>(null);
const messages = ref<PanelMessage[]>([]);

const scroller = ref<HTMLElement | null>(null);
const scrollDown = () => nextTick(() => scroller.value?.scrollTo({ top: scroller.value.scrollHeight }));

let channelName: string | null = null;

const load = async () => {
    try {
        const res = await fetch(route('projects.chat', props.projectId), { headers: { Accept: 'application/json' } });
        if (!res.ok) return;
        const data = await res.json();
        conversationId.value = data.id;
        pinned.value = data.pinned;
        messages.value = data.messages ?? [];
        scrollDown();
        subscribe();
    } finally {
        loading.value = false;
    }
};

const subscribe = () => {
    const echo = getEcho();
    if (!echo || !conversationId.value || channelName) return;
    channelName = `conversation.${conversationId.value}`;
    echo.private(channelName).listen('MessageSent', (m: PanelMessage) => {
        messages.value.push(m);
        scrollDown();
    });
};

onMounted(load);
onBeforeUnmount(() => {
    const echo = getEcho();
    if (echo && channelName) echo.leave(channelName);
});

/* ---- چهار فیلتر: همه / گفتگو / وظیفه‌ها / فایل‌ها ---- */
type Filter = 'all' | 'talk' | 'tasks' | 'files';
const filter = ref<Filter>('all');
const FILTERS: { key: Filter; label: string }[] = [
    { key: 'all', label: 'همه' },
    { key: 'talk', label: 'گفتگو' },
    { key: 'tasks', label: 'وظیفه‌ها' },
    { key: 'files', label: 'فایل‌ها' },
];

const filtered = computed(() =>
    messages.value.filter((m) => {
        if (filter.value === 'tasks') return m.type === 'task';
        if (filter.value === 'files') return Boolean(m.meta?.original_name);
        if (filter.value === 'talk') return m.type !== 'task' && !m.meta?.original_name;
        return true;
    }),
);

/* date separators over the filtered list */
const withSeparators = computed(() => {
    const out: (PanelMessage & { separator?: string })[] = [];
    let lastDate = '';
    for (const m of filtered.value) {
        if (m.date_key !== lastDate) {
            lastDate = m.date_key;
            out.push({ ...m, separator: m.day_label ?? m.date_key });
        } else {
            out.push({ ...m });
        }
    }
    return out;
});

/* ---- composer: text + file + poll ---- */
const draft = ref('');
const sending = ref(false);
const fileInput = ref<HTMLInputElement | null>(null);

const send = (file?: File) => {
    const body = draft.value.trim();
    if ((!body && !file) || !conversationId.value || sending.value) return;
    sending.value = true;
    router.post(
        route('messages.store', conversationId.value),
        { body: body || null, file: file ?? null },
        {
            preserveScroll: true,
            preserveState: true,
            forceFormData: !!file,
            only: [],
            onSuccess: () => {
                draft.value = '';
                load();
            },
            onFinish: () => (sending.value = false),
        },
    );
};

const pickFile = (event: Event) => {
    const file = (event.target as HTMLInputElement).files?.[0];
    if (file) send(file);
    (event.target as HTMLInputElement).value = '';
};

/* polls */
const pollOpen = ref(false);
const pollForm = useForm({ question: '', options: ['', ''] as string[] });
const submitPoll = () => {
    if (!conversationId.value) return;
    pollForm
        .transform((d) => ({ ...d, options: d.options.map((o) => o.trim()).filter(Boolean) }))
        .post(route('polls.store', conversationId.value), {
            preserveScroll: true,
            onSuccess: () => {
                pollOpen.value = false;
                pollForm.reset();
                pollForm.options = ['', ''];
                load();
            },
        });
};
const vote = (m: PanelMessage, index: number) => {
    if (!conversationId.value) return;
    router.post(route('polls.vote', [conversationId.value, m.id]), { option_index: index }, {
        preserveScroll: true,
        preserveState: true,
        only: [],
        onSuccess: load,
    });
};
const pollPct = (m: PanelMessage, votes: number) => Math.round((votes / Math.max(m.poll?.total ?? 0, 1)) * 100);
</script>

<template>
    <div class="flex h-[560px] flex-col rounded-2xl border border-[var(--border-subtle)] bg-white shadow-sm">
        <div class="flex flex-none flex-wrap items-center gap-2 border-b border-[var(--border-subtle)] px-4 py-2">
            <b class="text-[12.5px] text-[var(--text-strong)]">گروه پروژه</b>
            <div class="flex gap-0.5 rounded-full bg-[var(--slate-100)] p-0.5">
                <button
                    v-for="f in FILTERS"
                    :key="f.key"
                    class="rounded-full px-2.5 py-0.5 text-[10.5px] font-bold transition-colors"
                    :class="filter === f.key ? 'bg-white text-[var(--text-strong)] shadow-sm' : 'text-[var(--text-muted)]'"
                    @click="filter = f.key"
                >
                    {{ f.label }}
                </button>
            </div>
            <Link
                v-if="conversationId"
                :href="route('chat.index', { c: conversationId })"
                class="ms-auto text-[10.5px] font-bold text-[var(--text-link)]"
            >
                گفتگوی کامل
            </Link>
        </div>

        <div v-if="pinned" class="flex flex-none items-center gap-2 border-b border-[var(--border-subtle)] bg-[var(--warning-50)] px-4 py-1.5">
            <Pin class="h-3 w-3 flex-none text-[var(--warning-500)]" />
            <span class="truncate text-[11px] font-bold text-[var(--text-body)]">{{ pinned }}</span>
        </div>

        <div ref="scroller" class="flex flex-1 flex-col gap-2 overflow-y-auto bg-[var(--slate-50)] p-3.5">
            <div v-if="loading" class="grid flex-1 place-items-center">
                <LoaderCircle class="h-5 w-5 animate-spin text-[var(--slate-300)]" />
            </div>
            <div v-else-if="filtered.length === 0" class="grid flex-1 place-items-center text-xs text-[var(--text-muted)]">
                {{ filter === 'all' ? 'اولین پیام گروه پروژه را بنویسید 👋' : 'موردی در این فیلتر نیست.' }}
            </div>

            <template v-for="m in withSeparators" :key="m.id">
                <div
                    v-if="m.separator"
                    class="self-center rounded-full border border-[var(--border-subtle)] bg-white px-3 py-0.5 text-[10px] font-bold text-[var(--text-muted)]"
                >
                    {{ m.separator }}
                </div>

                <!-- task anchor card -->
                <button
                    v-if="m.type === 'task'"
                    class="w-full max-w-[92%] self-center rounded-xl border border-[var(--blue-200)] bg-white px-3.5 py-2 text-start shadow-sm transition-colors hover:border-[var(--blue-400)]"
                    @click="m.task && emit('open-task', m.task.id)"
                >
                    <div class="flex items-center gap-2">
                        <CheckSquare class="h-4 w-4 flex-none" :class="m.task?.is_completed ? 'text-[var(--success-500)]' : 'text-[var(--blue-500)]'" />
                        <span class="min-w-0 flex-1 truncate text-[12px] font-extrabold" :class="m.task?.is_completed ? 'text-[var(--text-muted)] line-through' : 'text-[var(--text-strong)]'">
                            {{ m.task?.title ?? m.body }}
                        </span>
                        <span class="flex-none text-[9.5px] text-[var(--slate-400)]">{{ m.time }}</span>
                    </div>
                    <div class="mt-0.5 text-[10px] text-[var(--text-muted)]">
                        وظیفه توسط {{ m.user?.name }} ایجاد شد — برای جزئیات و کامنت کلیک کنید
                    </div>
                </button>

                <div
                    v-else-if="m.type === 'system'"
                    class="max-w-[85%] self-center rounded-xl border border-[var(--blue-200)] bg-[var(--blue-50)] px-3 py-1.5 text-center text-[11px] font-bold leading-6 text-[var(--blue-700)]"
                >
                    {{ m.body }}
                </div>

                <div v-else :class="m.user?.id === me?.id ? 'max-w-[80%] self-start' : 'flex max-w-[80%] items-end gap-1.5 self-end'">
                    <div
                        class="min-w-0 rounded-2xl px-3 py-2 shadow-sm"
                        :class="m.user?.id === me?.id
                            ? 'rounded-es-md bg-[var(--blue-500)] text-white'
                            : 'rounded-ee-md border border-[var(--border-subtle)] bg-white text-[var(--text-body)]'"
                    >
                        <div v-if="m.user && m.user.id !== me?.id" class="mb-0.5 text-[10px] font-extrabold text-[var(--blue-600)]">{{ m.user.name }}</div>
                        <div
                            v-if="m.reply_excerpt"
                            class="mb-1 rounded-lg px-2 py-1 text-[10px]"
                            :class="m.user?.id === me?.id ? 'bg-white/15' : 'bg-[var(--slate-50)] text-[var(--text-muted)]'"
                        >
                            {{ m.reply_excerpt.author }}: {{ m.reply_excerpt.body }}
                        </div>
                        <p v-if="m.body" class="whitespace-pre-line text-[12px] leading-6">{{ m.body }}</p>

                        <!-- poll -->
                        <div v-if="m.poll" class="mt-2 flex w-52 max-w-full flex-col gap-1.5">
                            <button
                                v-for="opt in m.poll.options"
                                :key="opt.index"
                                class="relative overflow-hidden rounded-lg border px-2.5 py-1.5 text-start text-[11px] font-bold"
                                :class="m.user?.id === me?.id ? 'border-white/30 text-white' : 'border-[var(--border-default)] text-[var(--text-body)]'"
                                @click="vote(m, opt.index)"
                            >
                                <span
                                    class="absolute inset-y-0 start-0"
                                    :class="m.user?.id === me?.id ? 'bg-white/25' : 'bg-[var(--blue-100)]'"
                                    :style="{ width: pollPct(m, opt.votes) + '%' }"
                                />
                                <span class="relative flex items-center justify-between gap-2">
                                    <span class="truncate">{{ m.poll.my_vote === opt.index ? '✓ ' : '' }}{{ opt.text }}</span>
                                    <span class="flex-none text-[9.5px] opacity-75">{{ faNum(opt.votes) }}</span>
                                </span>
                            </button>
                            <span class="text-[9.5px] opacity-75">{{ faNum(m.poll.total) }} رأی</span>
                        </div>

                        <a
                            v-if="m.meta?.original_name && conversationId"
                            :href="route('messages.download', [conversationId, m.id])"
                            class="mt-1 inline-flex items-center gap-1 text-[11px] font-bold underline"
                        >
                            <Paperclip class="h-3 w-3" />
                            {{ m.meta.original_name }}
                        </a>
                        <div class="mt-0.5 text-end text-[9px] opacity-70">{{ m.time }}</div>
                    </div>
                    <UserAvatar v-if="m.user && m.user.id !== me?.id" :initials="m.user.initials" :src="m.user.avatar_url" :color="m.user.avatar_color" :size="22" />
                </div>
            </template>
        </div>

        <div class="flex flex-none items-center gap-1.5 border-t border-[var(--border-subtle)] p-2.5">
            <button
                class="grid h-9 w-9 flex-none place-items-center rounded-full bg-[var(--slate-50)] text-[var(--slate-500)] hover:bg-[var(--slate-100)]"
                title="پیوست عکس/فایل"
                @click="fileInput?.click()"
            >
                <Paperclip class="h-4 w-4" />
            </button>
            <input ref="fileInput" type="file" class="hidden" @change="pickFile" />
            <button
                class="grid h-9 w-9 flex-none place-items-center rounded-full bg-[var(--slate-50)] text-[var(--slate-500)] hover:bg-[var(--slate-100)]"
                title="نظرسنجی"
                @click="pollOpen = true"
            >
                <BarChart3 class="h-4 w-4" />
            </button>
            <Input
                v-model="draft"
                placeholder="پیام به گروه پروژه..."
                class="h-9 flex-1 rounded-full text-[12px]"
                @keydown.enter.exact.prevent="send()"
            />
            <button
                class="grid h-9 w-9 flex-none place-items-center rounded-full bg-[var(--blue-500)] text-white shadow-sm hover:bg-[var(--blue-600)] disabled:opacity-50"
                :disabled="sending"
                title="ارسال"
                @click="send()"
            >
                <LoaderCircle v-if="sending" class="h-4 w-4 animate-spin" />
                <Send v-else class="h-4 w-4 -scale-x-100" />
            </button>
        </div>

        <!-- poll modal -->
        <Dialog :open="pollOpen" @update:open="(v: boolean) => (pollOpen = v)">
            <DialogContent class="max-w-md" dir="rtl">
                <DialogTitle class="text-base font-extrabold text-[var(--text-strong)]">نظرسنجی جدید</DialogTitle>
                <form class="mt-3 flex flex-col gap-4" @submit.prevent="submitPoll">
                    <div>
                        <label class="mb-1 block text-xs font-bold text-[var(--text-muted)]">سؤال</label>
                        <Input v-model="pollForm.question" required />
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-bold text-[var(--text-muted)]">گزینه‌ها</label>
                        <div class="flex flex-col gap-1.5">
                            <div v-for="(_, i) in pollForm.options" :key="i" class="flex items-center gap-1.5">
                                <Input v-model="pollForm.options[i]" :placeholder="'گزینه ' + faNum(i + 1)" class="h-9 flex-1 text-xs" />
                                <button v-if="pollForm.options.length > 2" type="button" class="text-[var(--slate-400)]" @click="pollForm.options.splice(i, 1)">
                                    <X class="h-4 w-4" />
                                </button>
                            </div>
                        </div>
                        <button v-if="pollForm.options.length < 9" type="button" class="mt-2 text-xs font-bold text-[var(--blue-500)]" @click="pollForm.options.push('')">
                            + افزودن گزینه
                        </button>
                    </div>
                    <div class="flex gap-2">
                        <Button type="submit" :disabled="pollForm.processing">ارسال نظرسنجی</Button>
                        <Button type="button" variant="outline" @click="pollOpen = false">انصراف</Button>
                    </div>
                </form>
            </DialogContent>
        </Dialog>
    </div>
</template>
