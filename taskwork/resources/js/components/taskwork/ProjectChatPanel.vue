<script setup lang="ts">
import UserAvatar from '@/components/taskwork/UserAvatar.vue';
import { Input } from '@/components/ui/input';
import { getEcho } from '@/echo';
import type { SharedData } from '@/types';
import { Link, router, usePage } from '@inertiajs/vue3';
import { LoaderCircle, Pin, Send } from 'lucide-vue-next';
import { computed, nextTick, onBeforeUnmount, onMounted, ref } from 'vue';

const props = defineProps<{ projectId: number }>();

interface PanelMessage {
    id: number;
    type: string;
    body: string | null;
    meta: { original_name?: string } | null;
    time: string | null;
    day_label: string | null;
    date_key: string;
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

/* composer */
const draft = ref('');
const sending = ref(false);
const send = () => {
    const body = draft.value.trim();
    if (!body || !conversationId.value || sending.value) return;
    sending.value = true;
    router.post(
        route('messages.store', conversationId.value),
        { body },
        {
            preserveScroll: true,
            preserveState: true,
            only: [],
            onSuccess: () => {
                draft.value = '';
                load();
            },
            onFinish: () => (sending.value = false),
        },
    );
};

/* date separators */
const withSeparators = computed(() => {
    const out: (PanelMessage & { separator?: string })[] = [];
    let lastDate = '';
    for (const m of messages.value) {
        if (m.date_key !== lastDate) {
            lastDate = m.date_key;
            out.push({ ...m, separator: m.day_label ?? m.date_key });
        } else {
            out.push({ ...m });
        }
    }
    return out;
});
</script>

<template>
    <div class="flex h-[560px] flex-col rounded-2xl border border-[var(--border-subtle)] bg-white shadow-sm">
        <div class="flex flex-none items-center gap-2 border-b border-[var(--border-subtle)] px-4 py-2.5">
            <b class="text-[12.5px] text-[var(--text-strong)]">گروه پروژه</b>
            <Link
                v-if="conversationId"
                :href="route('chat.index', { c: conversationId })"
                class="ms-auto text-[10.5px] font-bold text-[var(--text-link)]"
            >
                باز کردن در بخش گفتگو (نظرسنجی، صورتجلسه، فایل)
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
            <div v-else-if="messages.length === 0" class="grid flex-1 place-items-center text-xs text-[var(--text-muted)]">
                اولین پیام گروه پروژه را بنویسید 👋
            </div>

            <template v-for="m in withSeparators" :key="m.id">
                <div
                    v-if="m.separator"
                    class="self-center rounded-full border border-[var(--border-subtle)] bg-white px-3 py-0.5 text-[10px] font-bold text-[var(--text-muted)]"
                >
                    {{ m.separator }}
                </div>

                <div
                    v-if="m.type === 'system'"
                    class="max-w-[85%] self-center rounded-xl border border-[var(--blue-200)] bg-[var(--blue-50)] px-3 py-1.5 text-center text-[11px] font-bold leading-6 text-[var(--blue-700)]"
                >
                    {{ m.body }}
                </div>

                <div v-else-if="m.user?.id === me?.id" class="max-w-[80%] self-start">
                    <div class="rounded-2xl rounded-es-md bg-[var(--blue-500)] px-3 py-2 text-white shadow-sm">
                        <p v-if="m.body" class="whitespace-pre-line text-[12px] leading-6">{{ m.body }}</p>
                        <span v-else class="text-[11px]">📎 {{ m.meta?.original_name ?? 'پیوست' }}</span>
                        <div class="mt-0.5 text-end text-[9px] text-white/75">{{ m.time }}</div>
                    </div>
                </div>

                <div v-else class="flex max-w-[80%] items-end gap-1.5 self-end">
                    <div class="min-w-0 rounded-2xl rounded-ee-md border border-[var(--border-subtle)] bg-white px-3 py-2 shadow-sm">
                        <div v-if="m.user" class="mb-0.5 text-[10px] font-extrabold text-[var(--blue-600)]">{{ m.user.name }}</div>
                        <p v-if="m.body" class="whitespace-pre-line text-[12px] leading-6 text-[var(--text-body)]">{{ m.body }}</p>
                        <span v-else class="text-[11px] text-[var(--text-body)]">📎 {{ m.meta?.original_name ?? 'پیوست' }}</span>
                        <div class="mt-0.5 text-end text-[9px] text-[var(--slate-400)]">{{ m.time }}</div>
                    </div>
                    <UserAvatar :initials="m.user?.initials" :color="m.user?.avatar_color" :size="22" />
                </div>
            </template>
        </div>

        <div class="flex flex-none items-center gap-2 border-t border-[var(--border-subtle)] p-2.5">
            <Input
                v-model="draft"
                placeholder="پیام به گروه پروژه..."
                class="h-9 flex-1 rounded-full text-[12px]"
                @keydown.enter.exact.prevent="send"
            />
            <button
                class="grid h-9 w-9 flex-none place-items-center rounded-full bg-[var(--blue-500)] text-white shadow-sm hover:bg-[var(--blue-600)] disabled:opacity-50"
                :disabled="sending"
                title="ارسال"
                @click="send"
            >
                <LoaderCircle v-if="sending" class="h-4 w-4 animate-spin" />
                <Send v-else class="h-4 w-4 -scale-x-100" />
            </button>
        </div>
    </div>
</template>
