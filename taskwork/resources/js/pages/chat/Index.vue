<script setup lang="ts">
import BookmarkButton from '@/components/taskwork/BookmarkButton.vue';
import UserAvatar from '@/components/taskwork/UserAvatar.vue';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { getEcho } from '@/echo';
import TaskworkLayout from '@/layouts/TaskworkLayout.vue';
import { faNum } from '@/lib/fa';
import type { SharedData } from '@/types';
import { Link, router, useForm, usePage } from '@inertiajs/vue3';
import { ArrowRight, BarChart3, ClipboardList, LoaderCircle, Paperclip, Pin, Plus, Reply, Send, Settings2, Trash2, Users, Video, X } from 'lucide-vue-next';
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';

interface ConversationRow {
    id: number;
    type: 'direct' | 'group' | 'project';
    project_id: number | null;
    title: string;
    initials: string;
    color: string | null;
    subtitle: string | null;
    participants_count: number;
    last_message_time: string | null;
    unread: number;
}

interface MessageRow {
    id: number;
    conversation_id: number;
    type: string;
    body: string | null;
    meta: { path?: string; original_name?: string; mime?: string } | null;
    task_id: number | null;
    reply_to_id: number | null;
    reply_excerpt?: { id: number; body: string; author: string | null } | null;
    time: string | null;
    day_label: string | null;
    date_key: string;
    poll?: { options: { index: number; text: string; votes: number }[]; total: number; my_vote: number | null } | null;
    task?: { id: number; title: string; is_completed: boolean } | null;
    user: { id: number; name: string; initials: string; avatar_color: string | null } | null;
}

interface ActiveConversation extends ConversationRow {
    other_user_id?: number | null;
    pinned?: string | null;
    created_by?: number | null;
    participants?: { id: number; name: string; initials: string; avatar_color: string | null }[];
    reads: { user_id: number; last_read_message_id: number | null }[];
}

const props = defineProps<{
    conversations: ConversationRow[];
    active: ActiveConversation | null;
    messages: MessageRow[];
}>();

const page = usePage<SharedData>();
const me = computed(() => page.props.auth?.user);
const coworkers = computed(() => page.props.coworkers ?? []);

/* list state */
const listTab = ref<'all' | 'groups' | 'people'>('all');
const listFilter = ref('');
const filteredConversations = computed(() =>
    props.conversations.filter((c) => {
        if (listTab.value === 'groups' && c.type === 'direct') return false;
        if (listTab.value === 'people' && c.type !== 'direct') return false;
        return c.title.includes(listFilter.value.trim());
    }),
);

const open = (id: number) =>
    router.get(route('chat.index'), { c: id }, { preserveState: true, preserveScroll: true });

/* live message list */
const liveMessages = ref<MessageRow[]>([...props.messages]);
watch(
    () => props.messages,
    (m) => {
        liveMessages.value = [...m];
        scrollDown();
    },
);

const scroller = ref<HTMLElement | null>(null);
const scrollDown = () =>
    nextTick(() => scroller.value?.scrollTo({ top: scroller.value.scrollHeight }));

/* typing + realtime */
const typingName = ref<string | null>(null);
let typingTimer: ReturnType<typeof setTimeout> | null = null;
let channelName: string | null = null;

const subscribe = () => {
    const echo = getEcho();
    if (!echo || !props.active) return;

    channelName = `conversation.${props.active.id}`;
    echo.private(channelName)
        .listen('MessageSent', (payload: MessageRow) => {
            liveMessages.value.push(payload);
            scrollDown();
            router.reload({ only: ['conversations'] });
        })
        .listen('MessageRead', (e: { user_id: number; last_read_message_id: number }) => {
            const read = props.active?.reads.find((r) => r.user_id === e.user_id);
            if (read) read.last_read_message_id = e.last_read_message_id;
        })
        .listenForWhisper('typing', (e: { name: string }) => {
            typingName.value = e.name;
            if (typingTimer) clearTimeout(typingTimer);
            typingTimer = setTimeout(() => (typingName.value = null), 2500);
        });
};

const unsubscribe = () => {
    const echo = getEcho();
    if (echo && channelName) echo.leave(channelName);
    channelName = null;
};

watch(() => props.active?.id, () => {
    unsubscribe();
    subscribe();
    scrollDown();
});

/* messages landing in OTHER conversations refresh the list live */
const onChatPing = () => router.reload({ only: ['conversations'] });

onMounted(() => {
    subscribe();
    scrollDown();
    window.addEventListener('tw:chat-ping', onChatPing);
});
onBeforeUnmount(() => {
    unsubscribe();
    window.removeEventListener('tw:chat-ping', onChatPing);
});

/* composer */
const draft = ref('');
const replyTo = ref<MessageRow | null>(null);
const sending = ref(false);
const fileInput = ref<HTMLInputElement | null>(null);

let lastWhisper = 0;
const onType = () => {
    const echo = getEcho();
    if (!echo || !channelName || !me.value) return;
    const now = Date.now();
    if (now - lastWhisper > 1200) {
        lastWhisper = now;
        echo.private(channelName).whisper('typing', { name: me.value.name });
    }
};

const send = (file?: File) => {
    if (!props.active || sending.value) return;
    const body = draft.value.trim();
    if (!body && !file) return;

    sending.value = true;
    router.post(
        route('messages.store', props.active.id),
        { body: body || null, reply_to_id: replyTo.value?.id ?? null, file: file ?? null },
        {
            preserveScroll: true,
            forceFormData: !!file,
            onSuccess: () => {
                draft.value = '';
                replyTo.value = null;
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

/* read ticks: everyone else has read up to my message id? */
const toTask = (m: MessageRow) => {
    if (!props.active) return;
    router.post(route('messages.toTask', [props.active.id, m.id]), {}, { preserveScroll: true });
};

const seenByOthers = (m: MessageRow) =>
    (props.active?.reads ?? [])
        .filter((r) => r.user_id !== me.value?.id)
        .some((r) => (r.last_read_message_id ?? 0) >= m.id);

/* date separators */
const withSeparators = computed(() => {
    const out: (MessageRow & { separator?: string })[] = [];
    let lastDate = '';
    for (const m of liveMessages.value) {
        if (m.date_key !== lastDate) {
            lastDate = m.date_key;
            out.push({ ...m, separator: m.day_label ?? m.date_key });
        } else {
            out.push({ ...m });
        }
    }
    return out;
});

/* polls */
const pollOpen = ref(false);
const pollForm = useForm({ question: '', options: ['', ''] as string[] });
const addPollOption = () => {
    if (pollForm.options.length < 9) pollForm.options.push('');
};
const removePollOption = (i: number) => {
    if (pollForm.options.length > 2) pollForm.options.splice(i, 1);
};
const submitPoll = () => {
    if (!props.active) return;
    pollForm
        .transform((data) => ({ ...data, options: data.options.map((o) => o.trim()).filter(Boolean) }))
        .post(route('polls.store', props.active.id), {
            preserveScroll: true,
            onSuccess: () => {
                pollOpen.value = false;
                pollForm.reset();
                pollForm.options = ['', ''];
            },
        });
};
const vote = (m: MessageRow, index: number) => {
    if (!props.active) return;
    router.post(
        route('polls.vote', [props.active.id, m.id]),
        { option_index: index },
        { preserveScroll: true, only: ['messages'] },
    );
};
const pollPct = (m: MessageRow, votes: number) => Math.round((votes / Math.max(m.poll?.total ?? 0, 1)) * 100);

/* minutes («صورتجلسه») */
const minutesOpen = ref(false);
const minutesForm = useForm({ body: '' });
const submitMinutes = () => {
    if (!props.active) return;
    minutesForm.post(route('minutes.store', props.active.id), {
        preserveScroll: true,
        onSuccess: () => {
            minutesOpen.value = false;
            minutesForm.reset();
        },
    });
};

/* group management */
const manageOpen = ref(false);
const canManageGroup = computed(
    () => props.active?.type === 'group'
        && (props.active.created_by === me.value?.id || (page.props.currentWorkspace as { role?: string } | null)?.role !== 'member'),
);
const manageForm = useForm({ name: '', color: '#2b90d9' });
const GROUP_COLORS = ['#2b90d9', '#1f9d63', '#e0a020', '#d9482b', '#7c3aed', '#0d9488', '#be123c'];
const openManage = () => {
    if (!props.active) return;
    manageForm.name = props.active.title;
    manageForm.color = props.active.color ?? '#2b90d9';
    manageOpen.value = true;
};
const saveManage = () => {
    if (!props.active) return;
    manageForm.patch(route('conversations.update', props.active.id), { preserveScroll: true });
};
const addableMembers = computed(() =>
    coworkers.value.filter((c) => !(props.active?.participants ?? []).some((p) => p.id === c.id)),
);
const addMember = (id: number) =>
    router.post(route('conversations.participants.store', props.active!.id), { member_ids: [id] }, { preserveScroll: true });
const removeMember = (id: number) =>
    router.delete(route('conversations.participants.destroy', [props.active!.id, id]), { preserveScroll: true });
const leaveGroup = () => {
    if (!props.active || !me.value) return;
    if (!confirm('از این گروه خارج می‌شوید؟')) return;
    router.delete(route('conversations.participants.destroy', [props.active.id, me.value.id]));
};
const deleteGroup = () => {
    if (!props.active) return;
    if (!confirm(`گروه «${props.active.title}» با همه پیام‌هایش حذف شود؟`)) return;
    router.delete(route('conversations.destroy', props.active.id));
};

/* new group modal */
const groupOpen = ref(false);
const groupForm = useForm({ name: '', member_ids: [] as number[] });
const toggleGroupMember = (id: number) => {
    groupForm.member_ids = groupForm.member_ids.includes(id)
        ? groupForm.member_ids.filter((x) => x !== id)
        : [...groupForm.member_ids, id];
};
const submitGroup = () =>
    groupForm.post(route('chat.groups.store'), {
        onSuccess: () => {
            groupOpen.value = false;
            groupForm.reset();
        },
    });
</script>

<template>
    <TaskworkLayout title="گفتگو">
        <div class="flex h-[calc(100dvh-220px)] overflow-hidden rounded-2xl border border-[var(--border-subtle)] bg-white min-[780px]:h-[calc(100vh-160px)]">
            <!-- conversations column (inline start = right in RTL) -->
            <aside
                class="flex-col border-e border-[var(--border-subtle)] min-[780px]:flex min-[780px]:w-72 min-[780px]:flex-none"
                :class="active ? 'hidden' : 'flex w-full'"
            >
                <div class="flex items-center gap-1 border-b border-[var(--border-subtle)] p-2">
                    <button
                        v-for="t in [
                            { key: 'all', label: 'همه' },
                            { key: 'groups', label: 'گروه‌ها' },
                            { key: 'people', label: 'افراد' },
                        ]"
                        :key="t.key"
                        class="flex-1 rounded-full py-1.5 text-[11px] font-bold transition-colors"
                        :class="listTab === t.key ? 'bg-[var(--blue-500)] text-white' : 'text-[var(--text-muted)] hover:bg-[var(--slate-50)]'"
                        @click="listTab = t.key as typeof listTab"
                    >
                        {{ t.label }}
                    </button>
                    <button
                        class="grid h-7 w-7 flex-none place-items-center rounded-full bg-[var(--blue-50)] text-[var(--blue-600)]"
                        title="گروه جدید"
                        @click="groupOpen = true"
                    >
                        <Plus class="h-4 w-4" />
                    </button>
                </div>

                <div class="border-b border-[var(--border-subtle)] p-2">
                    <Input v-model="listFilter" placeholder="فیلتر" class="h-8 text-xs" />
                </div>

                <div class="flex-1 overflow-y-auto">
                    <button
                        v-for="c in filteredConversations"
                        :key="c.id"
                        class="flex w-full items-center gap-2.5 border-b border-[var(--border-subtle)] px-3 py-2.5 text-start transition-colors hover:bg-[var(--slate-50)]"
                        :class="{ 'bg-[var(--blue-50)]': active?.id === c.id }"
                        @click="open(c.id)"
                    >
                        <UserAvatar :initials="c.initials" :src="c.avatar_url" :color="c.color" :size="36" />
                        <span class="min-w-0 flex-1">
                            <span class="flex items-center justify-between gap-1">
                                <span class="truncate text-[12px] font-extrabold text-[var(--text-strong)]">{{ c.title }}</span>
                                <span class="flex-none text-[9.5px] text-[var(--slate-400)]">{{ c.last_message_time }}</span>
                            </span>
                            <span class="mt-0.5 flex items-center justify-between gap-1">
                                <span class="truncate text-[10.5px]" :class="c.type === 'direct' ? 'text-[var(--blue-500)]' : 'text-[var(--text-muted)]'">
                                    {{ c.subtitle ?? '' }}
                                </span>
                                <span
                                    v-if="c.unread > 0"
                                    class="grid h-4 min-w-4 flex-none place-items-center rounded-full bg-[var(--blue-500)] px-1 text-[9px] font-black text-white"
                                >
                                    {{ faNum(c.unread) }}
                                </span>
                            </span>
                        </span>
                    </button>

                    <div class="p-3 text-center">
                        <button class="text-[10.5px] font-bold text-[var(--blue-500)]" @click="groupOpen = true">+ گروه جدید</button>
                    </div>
                </div>
            </aside>

            <!-- chat window -->
            <section class="min-w-0 flex-1 flex-col bg-[var(--slate-50)] min-[780px]:flex" :class="active ? 'flex' : 'hidden'">
                <div v-if="!active" class="grid flex-1 place-items-center text-sm text-[var(--text-muted)]">
                    برای شروع مکالمه یک مخاطب را انتخاب کنید
                </div>

                <template v-else>
                    <!-- header -->
                    <header class="flex flex-none items-center gap-2.5 border-b border-[var(--border-subtle)] bg-white px-4 py-2.5">
                        <button
                            class="grid h-8 w-8 flex-none place-items-center rounded-full text-[var(--slate-400)] hover:bg-[var(--slate-50)] min-[780px]:hidden"
                            title="بازگشت به فهرست"
                            @click="router.get(route('chat.index'), {}, { preserveState: false })"
                        >
                            <ArrowRight class="h-4 w-4" />
                        </button>
                        <UserAvatar :initials="active.initials" :src="active.avatar_url" :color="active.color" :size="34" />
                        <div class="min-w-0 flex-1">
                            <div class="truncate text-[13px] font-extrabold text-[var(--text-strong)]">{{ active.title }}</div>
                            <div class="text-[10.5px] text-[var(--text-muted)]">
                                <span v-if="typingName" class="font-bold text-[var(--blue-500)]">در حال نوشتن...</span>
                                <span v-else-if="active.type !== 'direct'">
                                    <Users class="-mt-0.5 inline h-3 w-3" />
                                    {{ faNum(active.participants_count) }} عضو
                                </span>
                                <span v-else>{{ active.subtitle ?? '' }}</span>
                            </div>
                        </div>
                        <a
                            :href="route('conversations.meet', active.id)"
                            target="_blank"
                            rel="noopener"
                            class="grid h-8 w-8 flex-none place-items-center rounded-full bg-[var(--blue-50)] text-[var(--blue-600)] hover:bg-[var(--blue-100)]"
                            title="جلسه آنلاین"
                        >
                            <Video class="h-4 w-4" />
                        </a>
                        <button
                            v-if="active.type === 'group'"
                            class="grid h-8 w-8 flex-none place-items-center rounded-full bg-[var(--slate-50)] text-[var(--slate-500)] hover:bg-[var(--slate-100)]"
                            title="مدیریت گروه"
                            @click="openManage"
                        >
                            <Settings2 class="h-4 w-4" />
                        </button>
                    </header>

                    <!-- pinned minutes bar -->
                    <div
                        v-if="active.pinned"
                        class="flex flex-none items-center gap-2 border-b border-[var(--border-subtle)] bg-[var(--warning-50)] px-4 py-1.5"
                    >
                        <Pin class="h-3 w-3 flex-none text-[var(--warning-500)]" />
                        <span class="truncate text-[11px] font-bold text-[var(--text-body)]">{{ active.pinned }}</span>
                    </div>

                    <!-- messages -->
                    <div ref="scroller" class="flex flex-1 flex-col gap-2 overflow-y-auto p-4">
                        <template v-for="m in withSeparators" :key="m.id">
                            <div
                                v-if="m.separator"
                                class="self-center rounded-full border border-[var(--border-subtle)] bg-white px-3 py-0.5 text-[10px] font-bold text-[var(--text-muted)]"
                            >
                                {{ m.separator }}
                            </div>

                            <!-- system messages (e.g. صورتجلسه) -->
                            <div
                                v-if="m.type === 'system'"
                                class="max-w-[85%] self-center rounded-xl border border-[var(--blue-200)] bg-[var(--blue-50)] px-3 py-1.5 text-center text-[11px] font-bold leading-6 text-[var(--blue-700)]"
                            >
                                {{ m.body }}
                            </div>

                            <!-- task anchor card (project conversations) -->
                            <Link
                                v-else-if="m.type === 'task'"
                                :href="active.project_id ? route('projects.show', active.project_id) : '#'"
                                class="w-full max-w-[92%] self-center rounded-xl border border-[var(--blue-200)] bg-white px-3.5 py-2 text-start shadow-sm transition-colors hover:border-[var(--blue-400)]"
                            >
                                <div class="flex items-center gap-2">
                                    <span class="text-[13px]" :class="m.task?.is_completed ? 'text-[var(--success-500)]' : 'text-[var(--blue-500)]'">✓</span>
                                    <span
                                        class="min-w-0 flex-1 truncate text-[12px] font-extrabold"
                                        :class="m.task?.is_completed ? 'text-[var(--text-muted)] line-through' : 'text-[var(--text-strong)]'"
                                    >
                                        {{ m.task?.title ?? m.body }}
                                    </span>
                                    <span class="flex-none text-[9.5px] text-[var(--slate-400)]">{{ m.time }}</span>
                                </div>
                                <div class="mt-0.5 text-[10px] text-[var(--text-muted)]">وظیفه توسط {{ m.user?.name }} ایجاد شد</div>
                            </Link>

                            <!-- mine: inline-start (right in RTL), blue -->
                            <div v-else-if="m.user?.id === me?.id" class="max-w-[78%] self-start">
                                <div class="rounded-2xl rounded-es-md bg-[var(--blue-500)] px-3 py-2 text-white shadow-sm">
                                    <div v-if="m.reply_excerpt" class="mb-1 rounded-lg bg-white/15 px-2 py-1 text-[10px]">
                                        {{ m.reply_excerpt.author }}: {{ m.reply_excerpt.body }}
                                    </div>
                                    <p v-if="m.body" class="whitespace-pre-line text-[12.5px] leading-6">{{ m.body }}</p>
                                    <div v-if="m.poll" class="mt-2 flex w-56 max-w-full flex-col gap-1.5">
                                        <button
                                            v-for="opt in m.poll.options"
                                            :key="opt.index"
                                            class="relative overflow-hidden rounded-lg border border-white/30 px-2.5 py-1.5 text-start text-[11px] font-bold text-white"
                                            @click="vote(m, opt.index)"
                                        >
                                            <span class="absolute inset-y-0 start-0 bg-white/25" :style="{ width: pollPct(m, opt.votes) + '%' }" />
                                            <span class="relative flex items-center justify-between gap-2">
                                                <span class="truncate">{{ m.poll.my_vote === opt.index ? '✓ ' : '' }}{{ opt.text }}</span>
                                                <span class="flex-none text-[9.5px] text-white/80">{{ faNum(opt.votes) }}</span>
                                            </span>
                                        </button>
                                        <span class="text-[9.5px] text-white/75">{{ faNum(m.poll.total) }} رأی</span>
                                    </div>
                                    <a
                                        v-if="m.meta?.original_name && m.type !== 'poll'"
                                        :href="route('messages.download', [m.conversation_id, m.id])"
                                        class="mt-1 inline-flex items-center gap-1 text-[11px] font-bold underline"
                                    >
                                        <Paperclip class="h-3 w-3" />
                                        {{ m.meta.original_name }}
                                    </a>
                                    <div class="mt-0.5 text-end text-[9px] text-white/75">
                                        {{ m.time }}
                                        <span :class="seenByOthers(m) ? 'text-[var(--blue-100)]' : 'text-white/50'">✓✓</span>
                                    </div>
                                </div>
                                <span class="ms-2 inline-flex items-center gap-2">
                                    <BookmarkButton
                                        kind="message"
                                        :item-id="m.id"
                                        :title="m.body?.slice(0, 60) || m.meta?.original_name || 'پیام'"
                                        :url="`/chat?c=${m.conversation_id}`"
                                        :size="18"
                                    />
                                    <button
                                        v-if="active.type === 'project' && !m.task_id && m.body"
                                        class="mt-0.5 text-[9.5px] font-bold text-[var(--blue-500)] hover:text-[var(--blue-700)]"
                                        @click="toTask(m)"
                                    >+ وظیفه</button>
                                    <span v-if="m.task_id" class="mt-0.5 text-[9.5px] font-black text-[var(--success-500)]">✓ تبدیل به وظیفه شد</span>
                                </span>
                            </div>

                            <!-- others: inline-end, white -->
                            <div v-else class="flex max-w-[78%] items-end gap-1.5 self-end">
                                <div class="min-w-0">
                                    <div class="rounded-2xl rounded-ee-md border border-[var(--border-subtle)] bg-white px-3 py-2 shadow-sm">
                                        <div v-if="active.type !== 'direct' && m.user" class="mb-0.5 text-[10px] font-extrabold text-[var(--blue-600)]">
                                            {{ m.user.name }}
                                        </div>
                                        <div v-if="m.reply_excerpt" class="mb-1 rounded-lg bg-[var(--slate-50)] px-2 py-1 text-[10px] text-[var(--text-muted)]">
                                            {{ m.reply_excerpt.author }}: {{ m.reply_excerpt.body }}
                                        </div>
                                        <p v-if="m.body" class="whitespace-pre-line text-[12.5px] leading-6 text-[var(--text-body)]">{{ m.body }}</p>
                                        <div v-if="m.poll" class="mt-2 flex w-56 max-w-full flex-col gap-1.5">
                                            <button
                                                v-for="opt in m.poll.options"
                                                :key="opt.index"
                                                class="relative overflow-hidden rounded-lg border px-2.5 py-1.5 text-start text-[11px] font-bold text-[var(--text-body)]"
                                                :class="m.poll.my_vote === opt.index ? 'border-[var(--blue-400)]' : 'border-[var(--border-default)]'"
                                                @click="vote(m, opt.index)"
                                            >
                                                <span class="absolute inset-y-0 start-0 bg-[var(--blue-100)]" :style="{ width: pollPct(m, opt.votes) + '%' }" />
                                                <span class="relative flex items-center justify-between gap-2">
                                                    <span class="truncate">{{ m.poll.my_vote === opt.index ? '✓ ' : '' }}{{ opt.text }}</span>
                                                    <span class="flex-none text-[9.5px] text-[var(--text-muted)]">{{ faNum(opt.votes) }}</span>
                                                </span>
                                            </button>
                                            <span class="text-[9.5px] text-[var(--text-muted)]">{{ faNum(m.poll.total) }} رأی</span>
                                        </div>
                                        <a
                                            v-if="m.meta?.original_name && m.type !== 'poll'"
                                            :href="route('messages.download', [m.conversation_id, m.id])"
                                            class="mt-1 inline-flex items-center gap-1 text-[11px] font-bold text-[var(--blue-600)] underline"
                                        >
                                            <Paperclip class="h-3 w-3" />
                                            {{ m.meta.original_name }}
                                        </a>
                                        <div class="mt-0.5 text-end text-[9px] text-[var(--slate-400)]">{{ m.time }}</div>
                                    </div>
                                    <span class="inline-flex items-center gap-2">
                                        <button class="mt-0.5 text-[9.5px] font-bold text-[var(--slate-400)] hover:text-[var(--blue-500)]" @click="replyTo = m">
                                            پاسخ
                                        </button>
                                        <BookmarkButton
                                            kind="message"
                                            :item-id="m.id"
                                            :title="m.body?.slice(0, 60) || m.meta?.original_name || 'پیام'"
                                            :url="`/chat?c=${m.conversation_id}`"
                                            :size="18"
                                        />
                                        <button
                                            v-if="active.type === 'project' && !m.task_id && m.body"
                                            class="mt-0.5 text-[9.5px] font-bold text-[var(--blue-500)] hover:text-[var(--blue-700)]"
                                            @click="toTask(m)"
                                        >+ وظیفه</button>
                                        <span v-if="m.task_id" class="mt-0.5 text-[9.5px] font-black text-[var(--success-500)]">✓ وظیفه</span>
                                    </span>
                                </div>
                                <UserAvatar :initials="m.user?.initials" :src="m.user?.avatar_url" :color="m.user?.avatar_color" :size="24" />
                            </div>
                        </template>
                    </div>

                    <!-- composer -->
                    <footer class="flex-none border-t border-[var(--border-subtle)] bg-white p-3">
                        <div v-if="replyTo" class="mb-2 flex items-center gap-2 rounded-lg bg-[var(--blue-50)] px-3 py-1.5 text-[10.5px] text-[var(--blue-700)]">
                            <Reply class="h-3 w-3 flex-none" />
                            <span class="truncate">پاسخ به: {{ replyTo.body ?? replyTo.meta?.original_name }}</span>
                            <button class="ms-auto" @click="replyTo = null"><X class="h-3.5 w-3.5" /></button>
                        </div>
                        <div class="flex items-center gap-2">
                            <button
                                class="grid h-9 w-9 flex-none place-items-center rounded-full bg-[var(--slate-50)] text-[var(--slate-500)] hover:bg-[var(--slate-100)]"
                                title="پیوست"
                                @click="fileInput?.click()"
                            >
                                <Paperclip class="h-4 w-4" />
                            </button>
                            <input ref="fileInput" type="file" class="hidden" @change="pickFile" />
                            <button
                                v-if="active.type !== 'direct'"
                                class="grid h-9 w-9 flex-none place-items-center rounded-full bg-[var(--slate-50)] text-[var(--slate-500)] hover:bg-[var(--slate-100)]"
                                title="نظرسنجی"
                                @click="pollOpen = true"
                            >
                                <BarChart3 class="h-4 w-4" />
                            </button>
                            <button
                                v-if="active.type === 'project'"
                                class="grid h-9 w-9 flex-none place-items-center rounded-full bg-[var(--slate-50)] text-[var(--slate-500)] hover:bg-[var(--slate-100)]"
                                title="صورتجلسه"
                                @click="minutesOpen = true"
                            >
                                <ClipboardList class="h-4 w-4" />
                            </button>
                            <Input
                                v-model="draft"
                                placeholder="پیام خود را بگذارید..."
                                class="h-10 flex-1 rounded-full text-[12.5px]"
                                @input="onType"
                                @keydown.enter.exact.prevent="send()"
                            />
                            <button
                                class="grid h-10 w-10 flex-none place-items-center rounded-full bg-[var(--blue-500)] text-white shadow-sm hover:bg-[var(--blue-600)] disabled:opacity-50"
                                :disabled="sending"
                                title="ارسال"
                                @click="send()"
                            >
                                <LoaderCircle v-if="sending" class="h-4 w-4 animate-spin" />
                                <Send v-else class="h-4 w-4 -scale-x-100" />
                            </button>
                        </div>
                    </footer>
                </template>
            </section>
        </div>

        <!-- group management modal -->
        <Dialog :open="manageOpen" @update:open="(v: boolean) => (manageOpen = v)">
            <DialogContent v-if="active" class="max-h-[88vh] max-w-md overflow-y-auto" dir="rtl">
                <DialogTitle class="text-base font-extrabold text-[var(--text-strong)]">مدیریت گروه «{{ active.title }}»</DialogTitle>

                <form v-if="canManageGroup" class="mt-3 flex flex-col gap-3" @submit.prevent="saveManage">
                    <div>
                        <label class="mb-1 block text-xs font-bold text-[var(--text-muted)]">نام گروه</label>
                        <Input v-model="manageForm.name" required />
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-bold text-[var(--text-muted)]">رنگ گروه</label>
                        <div class="flex flex-wrap gap-1.5">
                            <button
                                v-for="c in GROUP_COLORS"
                                :key="c"
                                type="button"
                                class="h-6 w-6 rounded-full"
                                :style="{ background: c, outline: manageForm.color === c ? '2px solid var(--slate-900)' : 'none', outlineOffset: '2px' }"
                                @click="manageForm.color = c"
                            />
                        </div>
                    </div>
                    <Button type="submit" size="sm" class="self-start" :disabled="manageForm.processing">ذخیره</Button>
                </form>

                <div class="mt-4">
                    <div class="mb-1.5 text-xs font-extrabold text-[var(--text-strong)]">اعضا ({{ faNum((active.participants ?? []).length) }})</div>
                    <div class="flex flex-col gap-1">
                        <div v-for="p in active.participants ?? []" :key="p.id" class="flex items-center gap-2 rounded-lg px-1 py-1">
                            <UserAvatar :initials="p.initials" :src="p.avatar_url" :color="p.avatar_color" :size="24" />
                            <span class="flex-1 text-xs font-bold text-[var(--text-body)]">
                                {{ p.name }}
                                <span v-if="p.id === active.created_by" class="text-[9.5px] text-[var(--text-muted)]">(سازنده گروه)</span>
                            </span>
                            <button
                                v-if="canManageGroup && p.id !== active.created_by && p.id !== me?.id"
                                class="text-[var(--slate-300)] hover:text-[var(--danger-500)]"
                                title="حذف از گروه"
                                @click="removeMember(p.id)"
                            >
                                <X class="h-3.5 w-3.5" />
                            </button>
                        </div>
                    </div>
                </div>

                <div v-if="canManageGroup && addableMembers.length" class="mt-3">
                    <div class="mb-1.5 text-xs font-extrabold text-[var(--text-strong)]">افزودن عضو</div>
                    <div class="flex max-h-32 flex-wrap gap-1.5 overflow-y-auto">
                        <button
                            v-for="c in addableMembers"
                            :key="c.id"
                            class="inline-flex items-center gap-1.5 rounded-full border border-[var(--border-default)] px-2.5 py-1 text-[11px] font-bold hover:border-[var(--blue-400)]"
                            @click="addMember(c.id)"
                        >
                            <UserAvatar :initials="c.initials" :src="c.avatar_url" :color="c.avatar_color" :size="18" />
                            {{ c.name }} +
                        </button>
                    </div>
                </div>

                <div class="mt-5 flex items-center gap-3 border-t border-[var(--border-subtle)] pt-3">
                    <button class="text-xs font-bold text-[var(--warning-500)] hover:underline" @click="leaveGroup">خروج از گروه</button>
                    <button v-if="canManageGroup" class="ms-auto inline-flex items-center gap-1 text-xs font-bold text-[var(--danger-500)] hover:underline" @click="deleteGroup">
                        <Trash2 class="h-3.5 w-3.5" />
                        حذف گروه
                    </button>
                </div>
            </DialogContent>
        </Dialog>

        <!-- new poll modal -->
        <Dialog :open="pollOpen" @update:open="(v: boolean) => (pollOpen = v)">
            <DialogContent class="max-w-md" dir="rtl">
                <DialogTitle class="text-base font-extrabold text-[var(--text-strong)]">نظرسنجی جدید</DialogTitle>
                <form class="mt-3 flex flex-col gap-4" @submit.prevent="submitPoll">
                    <div>
                        <label class="mb-1 block text-xs font-bold text-[var(--text-muted)]">سؤال</label>
                        <Input v-model="pollForm.question" required placeholder="مثلاً: جلسه هفتگی چه روزی باشد؟" />
                        <p v-if="pollForm.errors.question" class="mt-1 text-xs font-bold text-[var(--danger-500)]">{{ pollForm.errors.question }}</p>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-bold text-[var(--text-muted)]">گزینه‌ها</label>
                        <div class="flex flex-col gap-1.5">
                            <div v-for="(_, i) in pollForm.options" :key="i" class="flex items-center gap-1.5">
                                <Input v-model="pollForm.options[i]" :placeholder="'گزینه ' + faNum(i + 1)" class="h-9 flex-1 text-xs" />
                                <button
                                    v-if="pollForm.options.length > 2"
                                    type="button"
                                    class="text-[var(--slate-400)] hover:text-[var(--danger-500)]"
                                    @click="removePollOption(i)"
                                >
                                    <X class="h-4 w-4" />
                                </button>
                            </div>
                        </div>
                        <button
                            v-if="pollForm.options.length < 9"
                            type="button"
                            class="mt-2 text-xs font-bold text-[var(--blue-500)]"
                            @click="addPollOption"
                        >
                            + افزودن گزینه
                        </button>
                        <p v-if="pollForm.errors.options" class="mt-1 text-xs font-bold text-[var(--danger-500)]">حداقل دو گزینه وارد کنید.</p>
                    </div>
                    <div class="flex gap-2">
                        <Button type="submit" :disabled="pollForm.processing">ارسال نظرسنجی</Button>
                        <Button type="button" variant="outline" @click="pollOpen = false">انصراف</Button>
                    </div>
                </form>
            </DialogContent>
        </Dialog>

        <!-- minutes modal -->
        <Dialog :open="minutesOpen" @update:open="(v: boolean) => (minutesOpen = v)">
            <DialogContent class="max-w-md" dir="rtl">
                <DialogTitle class="text-base font-extrabold text-[var(--text-strong)]">ثبت صورتجلسه</DialogTitle>
                <form class="mt-3 flex flex-col gap-4" @submit.prevent="submitMinutes">
                    <div>
                        <label class="mb-1 block text-xs font-bold text-[var(--text-muted)]">متن صورتجلسه</label>
                        <textarea
                            v-model="minutesForm.body"
                            required
                            rows="5"
                            class="w-full rounded-lg border border-[var(--border-default)] bg-white p-2.5 text-xs leading-6"
                            placeholder="خلاصه تصمیم‌های جلسه..."
                        />
                        <p v-if="minutesForm.errors.body" class="mt-1 text-xs font-bold text-[var(--danger-500)]">{{ minutesForm.errors.body }}</p>
                    </div>
                    <p class="text-[10.5px] leading-5 text-[var(--text-muted)]">صورتجلسه به‌صورت پیام سیستمی ارسال و بالای گفتگو سنجاق می‌شود.</p>
                    <div class="flex gap-2">
                        <Button type="submit" :disabled="minutesForm.processing">ثبت و سنجاق</Button>
                        <Button type="button" variant="outline" @click="minutesOpen = false">انصراف</Button>
                    </div>
                </form>
            </DialogContent>
        </Dialog>

        <!-- new group modal -->
        <Dialog :open="groupOpen" @update:open="(v: boolean) => (groupOpen = v)">
            <DialogContent class="max-w-md" dir="rtl">
                <DialogTitle class="text-base font-extrabold text-[var(--text-strong)]">گروه جدید</DialogTitle>
                <form class="mt-3 flex flex-col gap-4" @submit.prevent="submitGroup">
                    <div>
                        <label class="mb-1 block text-xs font-bold text-[var(--text-muted)]">نام گروه</label>
                        <Input v-model="groupForm.name" required placeholder="مثلاً: گزارش روزانه فروش" />
                        <p v-if="groupForm.errors.name" class="mt-1 text-xs font-bold text-[var(--danger-500)]">{{ groupForm.errors.name }}</p>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-bold text-[var(--text-muted)]">اعضا</label>
                        <div class="flex max-h-44 flex-wrap gap-1.5 overflow-y-auto">
                            <button
                                v-for="c in coworkers.filter((x) => x.id !== me?.id)"
                                :key="c.id"
                                type="button"
                                class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-1 text-[11px] font-bold"
                                :style="{
                                    borderColor: groupForm.member_ids.includes(c.id) ? 'var(--blue-400)' : 'var(--border-default)',
                                    background: groupForm.member_ids.includes(c.id) ? 'var(--blue-50)' : '#fff',
                                }"
                                @click="toggleGroupMember(c.id)"
                            >
                                <UserAvatar :initials="c.initials" :src="c.avatar_url" :color="c.avatar_color" :size="18" />
                                {{ c.name }}
                            </button>
                        </div>
                        <p v-if="groupForm.errors.member_ids" class="mt-1 text-xs font-bold text-[var(--danger-500)]">حداقل یک عضو انتخاب کنید.</p>
                    </div>
                    <div class="flex gap-2">
                        <Button type="submit" :disabled="groupForm.processing">ساخت گروه</Button>
                        <Button type="button" variant="outline" @click="groupOpen = false">انصراف</Button>
                    </div>
                </form>
            </DialogContent>
        </Dialog>
    </TaskworkLayout>
</template>
