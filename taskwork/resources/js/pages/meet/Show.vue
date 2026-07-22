<script setup lang="ts">
import UserAvatar from '@/components/taskwork/UserAvatar.vue';
import { getEcho } from '@/echo';
import { faNum } from '@/lib/fa';
import type { SharedData } from '@/types';
import { Head, usePage } from '@inertiajs/vue3';
import { Mic, MicOff, PhoneOff, Video, VideoOff } from 'lucide-vue-next';
import Peer, { type MediaConnection } from 'peerjs';
import { computed, onBeforeUnmount, onMounted, reactive, ref } from 'vue';

const props = defineProps<{
    room: { key: string; name: string; color: string; back: string };
}>();

interface MeetConfig {
    peer_host: string | null;
    peer_port: number;
    peer_path: string;
    peer_key: string;
    peer_secure: boolean;
    stun_url: string;
    turn_url: string | null;
    turn_username: string | null;
    turn_credential: string | null;
}

interface RoomMember {
    id: number;
    name: string;
    initials: string;
    avatar_color: string | null;
}

const page = usePage<SharedData>();
const me = computed(() => page.props.auth?.user);
const meet = computed(() => page.props.meet as MeetConfig);

const status = ref<'init' | 'media-denied' | 'no-server' | 'connecting' | 'live' | 'error'>('init');
const errorText = ref('');

const localVideo = ref<HTMLVideoElement | null>(null);
let localStream: MediaStream | null = null;
let peer: Peer | null = null;
const calls = new Map<string, MediaConnection>();

/** peer-id convention shared by all members of the room. */
const peerIdOf = (userId: number) => `tw-${props.room.key}-u${userId}`;

const remotes = reactive<Record<string, { member: RoomMember | null; stream: MediaStream }>>({});
const roster = reactive<Record<number, RoomMember>>({});

const micOn = ref(true);
const camOn = ref(true);

const attachRemote = (peerId: string, stream: MediaStream) => {
    const userId = Number(peerId.split('-u')[1] ?? 0);
    remotes[peerId] = { member: roster[userId] ?? null, stream };
};

const callPeer = (userId: number) => {
    if (!peer || !localStream || userId === me.value?.id) return;
    const target = peerIdOf(userId);
    if (calls.has(target)) return;
    const call = peer.call(target, localStream);
    if (!call) return;
    calls.set(target, call);
    call.on('stream', (s) => attachRemote(target, s));
    call.on('close', () => {
        calls.delete(target);
        delete remotes[target];
    });
};

onMounted(async () => {
    if (!meet.value?.peer_host) {
        status.value = 'no-server';
        return;
    }

    try {
        localStream = await navigator.mediaDevices.getUserMedia({ video: true, audio: true });
    } catch {
        status.value = 'media-denied';
        return;
    }
    if (localVideo.value) {
        localVideo.value.srcObject = localStream;
        localVideo.value.muted = true;
    }

    status.value = 'connecting';

    const iceServers: RTCIceServer[] = [{ urls: meet.value.stun_url }];
    // MEET_TURN_URL may hold several comma-separated URLs (udp + tcp).
    for (const url of (meet.value.turn_url ?? '').split(',').map((u) => u.trim()).filter(Boolean)) {
        iceServers.push({
            urls: url,
            username: meet.value.turn_username ?? undefined,
            credential: meet.value.turn_credential ?? undefined,
        });
    }

    peer = new Peer(peerIdOf(me.value!.id), {
        host: meet.value.peer_host,
        port: meet.value.peer_port,
        path: meet.value.peer_path,
        key: meet.value.peer_key,
        secure: meet.value.peer_secure,
        config: { iceServers },
    });

    peer.on('error', (e) => {
        status.value = 'error';
        errorText.value = String(e?.type ?? e);
    });

    peer.on('call', (call) => {
        if (!localStream) return;
        call.answer(localStream);
        calls.set(call.peer, call);
        call.on('stream', (s) => attachRemote(call.peer, s));
        call.on('close', () => {
            calls.delete(call.peer);
            delete remotes[call.peer];
        });
    });

    peer.on('open', () => {
        status.value = 'live';

        const echo = getEcho();
        if (!echo || !me.value) return;

        echo.join(`meet.${props.room.key}`)
            .here((members: RoomMember[]) => {
                members.forEach((m) => {
                    roster[m.id] = m;
                    callPeer(m.id);
                });
            })
            .joining((m: RoomMember) => {
                roster[m.id] = m;
                // The newcomer calls existing members; nothing to do here.
            })
            .leaving((m: RoomMember) => {
                const pid = peerIdOf(m.id);
                calls.get(pid)?.close();
                calls.delete(pid);
                delete remotes[pid];
                delete roster[m.id];
            });
    });
});

const toggleMic = () => {
    micOn.value = !micOn.value;
    localStream?.getAudioTracks().forEach((t) => (t.enabled = micOn.value));
};
const toggleCam = () => {
    camOn.value = !camOn.value;
    localStream?.getVideoTracks().forEach((t) => (t.enabled = camOn.value));
};

const hangup = () => {
    cleanup();
    window.history.length > 1 ? window.history.back() : (window.location.href = props.room.back);
};

const cleanup = () => {
    calls.forEach((c) => c.close());
    calls.clear();
    peer?.destroy();
    peer = null;
    localStream?.getTracks().forEach((t) => t.stop());
    localStream = null;
    getEcho()?.leave(`meet.${props.room.key}`);
};
onBeforeUnmount(cleanup);

const remoteList = computed(() => Object.entries(remotes));

const setVideoRef = (el: unknown, stream: MediaStream) => {
    const video = el as HTMLVideoElement | null;
    if (video && video.srcObject !== stream) video.srcObject = stream;
};
</script>

<template>
    <Head :title="'جلسه آنلاین — ' + room.name" />

    <div dir="rtl" class="flex min-h-svh flex-col bg-[#14161d] text-white">
        <header class="flex flex-none items-center gap-3 px-5 py-3">
            <span class="grid h-9 w-9 place-items-center rounded-xl text-sm font-extrabold text-white" :style="{ background: room.color }">
                {{ room.name.slice(0, 2) }}
            </span>
            <div>
                <div class="text-sm font-extrabold">جلسه آنلاین «{{ room.name }}»</div>
                <div class="text-[11px] text-white/50">
                    <template v-if="status === 'live'">{{ faNum(remoteList.length + 1) }} نفر در جلسه</template>
                    <template v-else-if="status === 'connecting'">در حال اتصال…</template>
                </div>
            </div>
        </header>

        <!-- states -->
        <div v-if="status === 'no-server'" class="grid flex-1 place-items-center p-6 text-center">
            <div class="max-w-md text-sm leading-8 text-white/80">
                سرور جلسه هنوز تنظیم نشده است.
                <br />
                در فایل <code class="rounded bg-white/10 px-1.5" dir="ltr">.env.docker</code> مقادیر
                <code class="rounded bg-white/10 px-1.5" dir="ltr">MEET_PEER_HOST</code> و
                <code class="rounded bg-white/10 px-1.5" dir="ltr">MEET_TURN_URL</code> را با سرور PeerJS/coturn خودتان پر کنید.
            </div>
        </div>
        <div v-else-if="status === 'media-denied'" class="grid flex-1 place-items-center p-6 text-center text-sm text-white/80">
            دسترسی به دوربین/میکروفن رد شد. از تنظیمات مرورگر اجازه دهید و صفحه را تازه‌سازی کنید.
        </div>
        <div v-else-if="status === 'error'" class="grid flex-1 place-items-center p-6 text-center text-sm text-white/80">
            خطا در اتصال به سرور جلسه ({{ errorText }}). تنظیمات MEET_* و در دسترس بودن سرور را بررسی کنید.
        </div>

        <!-- video grid -->
        <main v-else class="grid flex-1 auto-rows-fr grid-cols-1 gap-3 p-4 sm:grid-cols-2 lg:grid-cols-3">
            <div class="relative overflow-hidden rounded-2xl bg-black/60">
                <video ref="localVideo" autoplay playsinline class="h-full w-full object-cover [transform:scaleX(-1)]" />
                <span class="absolute bottom-2 start-2 rounded-full bg-black/60 px-2.5 py-0.5 text-[11px] font-bold">
                    {{ me?.name }} (شما)
                </span>
            </div>

            <div v-for="[pid, r] in remoteList" :key="pid" class="relative overflow-hidden rounded-2xl bg-black/60">
                <video :ref="(el) => setVideoRef(el, r.stream)" autoplay playsinline class="h-full w-full object-cover" />
                <span class="absolute bottom-2 start-2 flex items-center gap-1.5 rounded-full bg-black/60 px-2.5 py-0.5 text-[11px] font-bold">
                    <UserAvatar :initials="r.member?.initials" :src="r.member?.avatar_url" :color="r.member?.avatar_color" :size="16" />
                    {{ r.member?.name ?? '—' }}
                </span>
            </div>
        </main>

        <!-- controls -->
        <footer v-if="status === 'live' || status === 'connecting'" class="flex flex-none items-center justify-center gap-3 pb-6">
            <button
                class="grid h-12 w-12 place-items-center rounded-full transition-colors"
                :class="micOn ? 'bg-white/15 hover:bg-white/25' : 'bg-[var(--danger-500)]'"
                :title="micOn ? 'قطع میکروفن' : 'وصل میکروفن'"
                @click="toggleMic"
            >
                <Mic v-if="micOn" class="h-5 w-5" />
                <MicOff v-else class="h-5 w-5" />
            </button>
            <button
                class="grid h-12 w-12 place-items-center rounded-full transition-colors"
                :class="camOn ? 'bg-white/15 hover:bg-white/25' : 'bg-[var(--danger-500)]'"
                :title="camOn ? 'قطع دوربین' : 'وصل دوربین'"
                @click="toggleCam"
            >
                <Video v-if="camOn" class="h-5 w-5" />
                <VideoOff v-else class="h-5 w-5" />
            </button>
            <button
                class="grid h-12 w-14 place-items-center rounded-full bg-[var(--danger-500)] hover:opacity-90"
                title="پایان جلسه"
                @click="hangup"
            >
                <PhoneOff class="h-5 w-5" />
            </button>
        </footer>
    </div>
</template>
