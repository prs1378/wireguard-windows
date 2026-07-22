<script setup lang="ts">
import UserAvatar from '@/components/taskwork/UserAvatar.vue';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { getEcho } from '@/echo';
import TaskworkLayout from '@/layouts/TaskworkLayout.vue';
import { faNum } from '@/lib/fa';
import type { SharedData } from '@/types';
import { router, useForm, usePage } from '@inertiajs/vue3';
import { LoaderCircle, Paperclip, Plus, Reply, Send, Users, X } from 'lucide-vue-next';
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
    user: { id: number; name: string; initials: string; avatar_color: string | null } | null;
}

interface ActiveConversation extends ConversationRow {
    other_user_id?: number | null;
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
onMounted(() => {
    subscribe();
    scrollDown();
});
onBeforeUnmount(unsubscribe);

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
        <div class="flex h-[calc(100vh-160px)] overflow-hidden rounded-2xl border border-[var(--border-subtle)] bg-white">
            <!-- conversations column (inline start = right in RTL) -->
            <aside class="flex w-72 flex-none flex-col border-e border-[var(--border-subtle)]">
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
                        <UserAvatar :initials="c.initials" :color="c.color" :size="36" />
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
            <section class="flex min-w-0 flex-1 flex-col bg-[var(--slate-50)]">
                <div v-if="!active" class="grid flex-1 place-items-center text-sm text-[var(--text-muted)]">
                    برای شروع مکالمه یک مخاطب را انتخاب کنید
                </div>

                <template v-else>
                    <!-- header -->
                    <header class="flex flex-none items-center gap-2.5 border-b border-[var(--border-subtle)] bg-white px-4 py-2.5">
                        <UserAvatar :initials="active.initials" :color="active.color" :size="34" />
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
                    </header>

                    <!-- messages -->
                    <div ref="scroller" class="flex flex-1 flex-col gap-2 overflow-y-auto p-4">
                        <template v-for="m in withSeparators" :key="m.id">
                            <div
                                v-if="m.separator"
                                class="self-center rounded-full border border-[var(--border-subtle)] bg-white px-3 py-0.5 text-[10px] font-bold text-[var(--text-muted)]"
                            >
                                {{ m.separator }}
                            </div>

                            <!-- mine: inline-start (right in RTL), blue -->
                            <div v-if="m.user?.id === me?.id" class="max-w-[78%] self-start">
                                <div class="rounded-2xl rounded-es-md bg-[var(--blue-500)] px-3 py-2 text-white shadow-sm">
                                    <div v-if="m.reply_excerpt" class="mb-1 rounded-lg bg-white/15 px-2 py-1 text-[10px]">
                                        {{ m.reply_excerpt.author }}: {{ m.reply_excerpt.body }}
                                    </div>
                                    <p v-if="m.body" class="whitespace-pre-line text-[12.5px] leading-6">{{ m.body }}</p>
                                    <a
                                        v-if="m.meta?.original_name"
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
                                <span class="ms-2 inline-flex gap-2">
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
                                        <a
                                            v-if="m.meta?.original_name"
                                            :href="route('messages.download', [m.conversation_id, m.id])"
                                            class="mt-1 inline-flex items-center gap-1 text-[11px] font-bold text-[var(--blue-600)] underline"
                                        >
                                            <Paperclip class="h-3 w-3" />
                                            {{ m.meta.original_name }}
                                        </a>
                                        <div class="mt-0.5 text-end text-[9px] text-[var(--slate-400)]">{{ m.time }}</div>
                                    </div>
                                    <span class="inline-flex gap-2">
                                        <button class="mt-0.5 text-[9.5px] font-bold text-[var(--slate-400)] hover:text-[var(--blue-500)]" @click="replyTo = m">
                                            پاسخ
                                        </button>
                                        <button
                                            v-if="active.type === 'project' && !m.task_id && m.body"
                                            class="mt-0.5 text-[9.5px] font-bold text-[var(--blue-500)] hover:text-[var(--blue-700)]"
                                            @click="toTask(m)"
                                        >+ وظیفه</button>
                                        <span v-if="m.task_id" class="mt-0.5 text-[9.5px] font-black text-[var(--success-500)]">✓ وظیفه</span>
                                    </span>
                                </div>
                                <UserAvatar :initials="m.user?.initials" :color="m.user?.avatar_color" :size="24" />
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
                                <UserAvatar :initials="c.initials" :color="c.avatar_color" :size="18" />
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
