<script setup lang="ts">
import CoworkersDrawer from '@/components/taskwork/CoworkersDrawer.vue';
import HorizontalNav from '@/components/taskwork/HorizontalNav.vue';
import MobileBottomNav from '@/components/taskwork/MobileBottomNav.vue';
import ToastHost from '@/components/taskwork/ToastHost.vue';
import TopBar from '@/components/taskwork/TopBar.vue';
import { getEcho } from '@/echo';
import { registerWebPush } from '@/lib/push';
import { browserNotify, playChime, requestNotificationPermission, toast } from '@/lib/toast';
import type { SharedData } from '@/types';
import { Head, router, usePage } from '@inertiajs/vue3';
import { computed, onMounted, ref, watch } from 'vue';

defineProps<{
    /** Browser tab title (Persian). */
    title?: string;
}>();

const coworkersOpen = ref(false);

const page = usePage<SharedData>();
const me = computed(() => page.props.auth?.user);

/* ---- toasts: flash + validation errors ---- */
watch(
    () => page.props.flash as { success?: string; error?: string; info?: string } | undefined,
    (flash) => {
        if (flash?.success) toast(flash.success, 'success');
        if (flash?.error) toast(flash.error, 'error');
        if (flash?.info) toast(flash.info, 'info');
    },
    { deep: true },
);

watch(
    () => page.props.errors as Record<string, string> | undefined,
    (errors, old) => {
        const first = errors && Object.values(errors)[0];
        if (first && JSON.stringify(errors) !== JSON.stringify(old)) toast(first, 'error');
    },
    { deep: true },
);

/* ---- realtime: private user channel (notifications + chat pings) ----
 * The channel is shared with TopBar and lives for the whole session, so we
 * intentionally never leave() it; Echo reuses the same subscription. A module
 * flag stops duplicate listeners across Inertia navigations. */
onMounted(() => {
    requestNotificationPermission();

    // OS/phone push: register once permission is granted (now or after the
    // user accepts the prompt a moment later).
    registerWebPush(page.props.vapidPublicKey as string | null);
    setTimeout(() => registerWebPush(page.props.vapidPublicKey as string | null), 8000);

    const echo = getEcho();
    if (!echo || !me.value) return;

    const w = window as unknown as { __twRealtimeBound?: boolean };
    if (w.__twRealtimeBound) return;
    w.__twRealtimeBound = true;

    // Per-user notification preferences (settings/profile) gate sounds/toasts.
    const prefs = () =>
        ((usePage<SharedData>().props.auth?.user as { prefs?: Record<string, boolean> } | undefined)?.prefs ?? {}) as Record<string, boolean>;

    echo.private(`user.${me.value.id}`)
        .notification((n: { title?: string; body?: string }) => {
            toast(n.body ? `${n.title} — ${n.body}` : (n.title ?? 'اعلان جدید'), 'info', 6000);
            if (prefs().sound_notifications !== false) playChime('notification');
            browserNotify(n.title ?? 'تسک‌ورک', n.body);
            window.dispatchEvent(new CustomEvent('tw:notification'));
        })
        .listen('MessageSent', (m: { body?: string | null; user?: { name?: string } | null }) => {
            router.reload({ only: ['unreadChats'] });
            window.dispatchEvent(new CustomEvent('tw:chat-ping', { detail: m }));
            if (prefs().sound_messages !== false) playChime('message');
            if (!window.location.pathname.startsWith('/chat') && prefs().toast_messages !== false) {
                toast(`پیام جدید از ${m.user?.name ?? '—'}`, 'info');
                browserNotify(`پیام جدید از ${m.user?.name ?? 'تسک‌ورک'}`, m.body ?? 'پیوست');
            }
        });
});
</script>

<template>
    <Head :title="title" />

    <div class="flex min-h-screen flex-col bg-[var(--bg-app)] text-[var(--text-body)]">
        <TopBar @open-coworkers="coworkersOpen = true" />
        <HorizontalNav class="hidden md:flex" />

        <main class="w-full flex-1 px-4 pb-20 pt-4 md:px-6 md:pb-6">
            <slot />
        </main>

        <CoworkersDrawer :open="coworkersOpen" @close="coworkersOpen = false" />
        <MobileBottomNav class="md:hidden" />
        <ToastHost />
    </div>
</template>
