<script setup lang="ts">
import UserAvatar from '@/components/taskwork/UserAvatar.vue';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { faNum, safeRoute } from '@/lib/fa';
import type { SharedData } from '@/types';
import { Link, router, usePage } from '@inertiajs/vue3';
import { getEcho } from '@/echo';
import { Bell, Bookmark, HelpCircle, LogOut, MessageCircle, Search, Settings, Users, X } from 'lucide-vue-next';
import { computed, onMounted, ref } from 'vue';

const emit = defineEmits<{ (e: 'open-coworkers'): void }>();

const page = usePage<SharedData>();

const user = computed(() => page.props.auth?.user);
const currentWorkspace = computed(() => page.props.currentWorkspace ?? null);
const workspaces = computed(() => page.props.workspaces ?? []);
const coworkers = computed(() => page.props.coworkers ?? []);

const onlineCount = computed(() => coworkers.value.filter((c) => c.online).length);

const chatBadge = computed(() => Number(page.props.unreadChats ?? 0));

/* global search */
interface SearchResults {
    tasks: { id: number; title: string }[];
    projects: { id: number; name: string; color: string }[];
    messages: { id: number; conversation_id: number; body: string }[];
}
const searchQuery = ref('');
const searchResults = ref<SearchResults | null>(null);
let searchTimer: ReturnType<typeof setTimeout> | null = null;

const onSearch = () => {
    if (searchTimer) clearTimeout(searchTimer);
    const q = searchQuery.value.trim();
    if (q.length < 2) {
        searchResults.value = null;
        return;
    }
    searchTimer = setTimeout(async () => {
        try {
            const res = await fetch(route('search') + '?q=' + encodeURIComponent(q), { headers: { Accept: 'application/json' } });
            if (res.ok) searchResults.value = await res.json();
        } catch {
            /* ignore */
        }
    }, 300);
};

const clearSearch = () => {
    searchQuery.value = '';
    searchResults.value = null;
};

/* mobile full-screen search */
const mobileSearchOpen = ref(false);
const closeMobileSearch = () => {
    mobileSearchOpen.value = false;
    clearSearch();
};

const goProject = (id: number) => {
    closeMobileSearch();
    router.get(route('projects.show', id));
};
const goMessage = (conversationId: number) => {
    closeMobileSearch();
    router.get(route('chat.index'), { c: conversationId });
};
const goTasks = () => {
    closeMobileSearch();
    router.get(route('tasks.index'));
};

/* notifications */
interface NotificationItem {
    id: string;
    kind: string;
    title: string;
    body: string;
    task_id: number | null;
    read: boolean;
    time: string | null;
}
const notifications = ref<NotificationItem[]>([]);
const unreadNotifications = ref(0);

const fetchNotifications = async () => {
    try {
        const res = await fetch(route('notifications.index'), { headers: { Accept: 'application/json' } });
        if (res.ok) {
            const data = await res.json();
            notifications.value = data.items ?? [];
            unreadNotifications.value = data.unread ?? 0;
        }
    } catch {
        /* offline — keep silent */
    }
};

const markAllRead = () => {
    router.post(route('notifications.readAll'), {}, { preserveScroll: true, onSuccess: fetchNotifications });
};

onMounted(() => {
    fetchNotifications();
    const echo = getEcho();
    if (echo && user.value) {
        echo.private(`user.${user.value.id}`).notification(() => fetchNotifications());
    }
});

function switchWorkspace(id: number) {
    if (currentWorkspace.value?.id === id) {
        return;
    }

    router.post(safeRoute('workspaces.switch', id));
}
</script>

<template>
    <header class="sticky top-0 z-40 flex h-[52px] flex-none items-center gap-3.5 bg-[color:var(--slate-900)] px-3.5 text-white">
        <!-- Inline-start: logo + workspace switcher -->
        <div class="flex flex-none items-center gap-2.5">
            <div class="grid h-[30px] w-[30px] place-items-center rounded-lg bg-[color:var(--blue-500)] text-[15px] font-black text-white">ت</div>
            <div class="text-base font-extrabold tracking-tight">تسک‌ورک</div>

            <DropdownMenu>
                <DropdownMenuTrigger
                    class="flex items-center gap-1.5 rounded-full border border-white/15 bg-white/10 px-3 py-1 text-[12.5px] text-[#e9eef3] hover:bg-white/15"
                >
                    {{ currentWorkspace?.name ?? 'میزکار' }}
                    <span class="text-[9px] opacity-70">▾</span>
                </DropdownMenuTrigger>
                <DropdownMenuContent align="start" class="w-52">
                    <DropdownMenuLabel class="text-[11px] font-bold text-[color:var(--text-muted)]">میزکارهای شما</DropdownMenuLabel>
                    <DropdownMenuItem
                        v-for="workspace in workspaces"
                        :key="workspace.id"
                        class="cursor-pointer justify-between text-[12.5px] font-semibold"
                        @click="switchWorkspace(workspace.id)"
                    >
                        {{ workspace.name }}
                        <span
                            v-if="currentWorkspace?.id === workspace.id"
                            class="text-[10px] font-bold text-[color:var(--blue-600)]"
                        >فعال</span>
                    </DropdownMenuItem>
                    <DropdownMenuSeparator />
                    <DropdownMenuItem :as-child="true">
                        <Link :href="safeRoute('workspaces.create')" class="block w-full cursor-pointer text-[12.5px] font-bold text-[color:var(--text-link)]">
                            + ساخت میزکار جدید
                        </Link>
                    </DropdownMenuItem>
                </DropdownMenuContent>
            </DropdownMenu>
        </div>

        <!-- Center: global search (desktop only) — stub -->
        <div class="hidden flex-1 justify-center min-[780px]:flex">
            <div class="relative w-[min(420px,40vw)]">
                <div class="flex items-center gap-2 rounded-full bg-white/10 px-3.5 py-1.5 text-[color:var(--slate-400)]">
                    <Search class="h-[15px] w-[15px] flex-none" />
                    <input
                        v-model="searchQuery"
                        type="text"
                        placeholder="جستجو"
                        class="w-full border-none bg-transparent text-[12.5px] text-white outline-none placeholder:text-[color:var(--slate-400)]"
                        @input="onSearch"
                        @keydown.escape="clearSearch"
                    />
                </div>

                <div
                    v-if="searchResults"
                    class="absolute start-0 top-11 z-40 max-h-80 w-full overflow-y-auto rounded-xl border border-[color:var(--border-subtle)] bg-white p-1.5 shadow-lg"
                    dir="rtl"
                >
                    <template v-if="searchResults.tasks.length">
                        <div class="px-2 py-1 text-[10px] font-extrabold text-[color:var(--text-muted)]">وظایف</div>
                        <button
                            v-for="t in searchResults.tasks"
                            :key="'t' + t.id"
                            class="block w-full truncate rounded-lg px-2 py-1.5 text-start text-[11.5px] font-bold text-[color:var(--text-strong)] hover:bg-[color:var(--blue-50)]"
                            @click="goTasks()"
                        >{{ t.title }}</button>
                    </template>
                    <template v-if="searchResults.projects.length">
                        <div class="px-2 py-1 text-[10px] font-extrabold text-[color:var(--text-muted)]">پروژه‌ها</div>
                        <button
                            v-for="p in searchResults.projects"
                            :key="'p' + p.id"
                            class="flex w-full items-center gap-2 rounded-lg px-2 py-1.5 text-start text-[11.5px] font-bold text-[color:var(--text-strong)] hover:bg-[color:var(--blue-50)]"
                            @click="goProject(p.id)"
                        >
                            <span class="h-2 w-2 rounded-full" :style="{ background: p.color }"></span>
                            {{ p.name }}
                        </button>
                    </template>
                    <template v-if="searchResults.messages.length">
                        <div class="px-2 py-1 text-[10px] font-extrabold text-[color:var(--text-muted)]">پیام‌ها</div>
                        <button
                            v-for="m in searchResults.messages"
                            :key="'m' + m.id"
                            class="block w-full truncate rounded-lg px-2 py-1.5 text-start text-[11px] text-[color:var(--text-body)] hover:bg-[color:var(--blue-50)]"
                            @click="goMessage(m.conversation_id)"
                        >{{ m.body }}</button>
                    </template>
                    <div
                        v-if="!searchResults.tasks.length && !searchResults.projects.length && !searchResults.messages.length"
                        class="px-2 py-3 text-center text-[11px] text-[color:var(--text-muted)]"
                    >نتیجه‌ای یافت نشد.</div>
                </div>
            </div>
        </div>
        <div class="flex-1 min-[780px]:hidden"></div>

        <!-- Inline-end: action icons -->
        <div class="flex flex-none items-center gap-1">
            <button
                type="button"
                title="جستجو"
                class="grid h-[34px] w-[34px] place-items-center rounded-[10px] text-[color:var(--slate-400)] hover:bg-white/10 hover:text-white min-[780px]:hidden"
                @click="mobileSearchOpen = true"
            >
                <Search class="h-[18px] w-[18px]" />
            </button>

            <Link
                :href="safeRoute('chat.index')"
                title="گفتگو"
                class="relative grid h-[34px] w-[34px] place-items-center rounded-[10px] text-[color:var(--slate-400)] hover:bg-white/10 hover:text-white"
            >
                <MessageCircle class="h-[18px] w-[18px]" />
                <span
                    v-if="chatBadge > 0"
                    class="absolute start-0.5 top-0.5 grid h-4 min-w-4 place-items-center rounded-full bg-[color:var(--danger-500)] px-1 text-[10px] font-bold text-white"
                >{{ faNum(chatBadge) }}</span>
            </Link>

            <button
                type="button"
                title="راهنما"
                class="hidden h-[34px] w-[34px] place-items-center rounded-[10px] text-[color:var(--slate-400)] hover:bg-white/10 hover:text-white min-[780px]:grid"
            >
                <HelpCircle class="h-[18px] w-[18px]" />
            </button>
            <Link
                :href="safeRoute('bookmarks.index')"
                title="نشان‌شده‌ها"
                class="grid h-[34px] w-[34px] place-items-center rounded-[10px] text-[color:var(--slate-400)] hover:bg-white/10 hover:text-white"
            >
                <Bookmark class="h-[17px] w-[17px]" />
            </Link>

            <button
                type="button"
                title="همکارانم"
                class="relative grid h-[34px] w-[34px] place-items-center rounded-[10px] text-[color:var(--slate-400)] hover:bg-white/10 hover:text-white"
                @click="emit('open-coworkers')"
            >
                <Users class="h-[18px] w-[18px]" />
                <span
                    class="absolute start-0.5 top-0.5 grid h-4 min-w-4 place-items-center rounded-full bg-[color:var(--success-500)] px-1 text-[10px] font-bold text-white"
                >{{ faNum(onlineCount) }}</span>
            </button>

            <DropdownMenu>
                <DropdownMenuTrigger
                    title="اعلان‌ها"
                    class="relative grid h-[34px] w-[34px] place-items-center rounded-[10px] text-[color:var(--slate-400)] hover:bg-white/10 hover:text-white"
                >
                    <Bell class="h-[18px] w-[18px]" />
                    <span
                        v-if="unreadNotifications > 0"
                        class="absolute start-0.5 top-0.5 grid h-4 min-w-4 place-items-center rounded-full bg-[color:var(--danger-500)] px-1 text-[10px] font-bold text-white"
                    >{{ faNum(unreadNotifications) }}</span>
                </DropdownMenuTrigger>
                <DropdownMenuContent align="end" class="w-[min(330px,88vw)] overflow-hidden p-0">
                    <div class="flex items-center justify-between border-b border-[color:var(--border-subtle)] px-3.5 py-2.5">
                        <b class="text-[12.5px] text-[color:var(--text-strong)]">اعلان‌ها</b>
                        <button type="button" class="text-[11px] font-bold text-[color:var(--text-link)]" @click="markAllRead">خواندن همه</button>
                    </div>
                    <div v-if="notifications.length === 0" class="px-3.5 py-5 text-center text-xs text-[color:var(--text-muted)]">اعلان جدیدی ندارید</div>
                    <div v-else class="max-h-72 overflow-y-auto">
                        <div
                            v-for="n in notifications"
                            :key="n.id"
                            class="flex items-start gap-2 border-b border-[color:var(--border-subtle)] px-3.5 py-2.5"
                            :class="{ 'bg-[color:var(--blue-50)]': !n.read }"
                        >
                            <span
                                class="mt-1.5 h-2 w-2 flex-none rounded-full"
                                :style="{ background: n.read ? 'var(--slate-200)' : 'var(--blue-500)' }"
                            ></span>
                            <span class="min-w-0 flex-1">
                                <span class="block text-[11.5px] font-extrabold text-[color:var(--text-strong)]">{{ n.title }}</span>
                                <span class="block truncate text-[10.5px] text-[color:var(--text-muted)]">{{ n.body }}</span>
                                <span class="block text-[9.5px] text-[color:var(--slate-400)]">{{ n.time }}</span>
                            </span>
                        </div>
                    </div>
                </DropdownMenuContent>
            </DropdownMenu>

            <DropdownMenu>
                <DropdownMenuTrigger class="ms-1 rounded-full border-2 border-white/25">
                    <UserAvatar :initials="user?.initials" :color="user?.avatar_color" :src="(user as any)?.avatar_url" :size="30" />
                </DropdownMenuTrigger>
                <DropdownMenuContent align="end" class="w-56">
                    <DropdownMenuLabel class="flex items-center gap-2">
                        <UserAvatar :initials="user?.initials" :color="user?.avatar_color" :src="(user as any)?.avatar_url" :size="30" />
                        <span class="min-w-0">
                            <span class="block truncate text-[12.5px] font-bold text-[color:var(--text-strong)]">{{ user?.name }}</span>
                            <span v-if="user?.mobile" class="block text-[11px] text-[color:var(--text-muted)]" dir="ltr">{{ user?.mobile }}</span>
                        </span>
                    </DropdownMenuLabel>
                    <DropdownMenuSeparator />
                    <DropdownMenuItem :as-child="true">
                        <Link href="/settings/profile" class="block w-full cursor-pointer text-[12.5px] font-semibold">
                            <Settings class="me-2 inline-block h-4 w-4 align-middle" />
                            تنظیمات حساب
                        </Link>
                    </DropdownMenuItem>
                    <DropdownMenuSeparator />
                    <DropdownMenuItem :as-child="true">
                        <Link :href="safeRoute('logout')" method="post" as="button" class="block w-full cursor-pointer text-start text-[12.5px] font-semibold">
                            <LogOut class="me-2 inline-block h-4 w-4 align-middle" />
                            خروج
                        </Link>
                    </DropdownMenuItem>
                </DropdownMenuContent>
            </DropdownMenu>
        </div>
    </header>

    <!-- Mobile full-screen search overlay -->
    <Teleport to="body">
        <div v-if="mobileSearchOpen" class="fixed inset-0 z-[70] flex flex-col bg-white" dir="rtl">
            <div class="flex h-[52px] flex-none items-center gap-2 border-b border-[color:var(--border-subtle)] px-3">
                <Search class="h-[17px] w-[17px] flex-none text-[color:var(--slate-400)]" />
                <!-- eslint-disable-next-line vuejs-accessibility/no-autofocus -->
                <input
                    v-model="searchQuery"
                    type="text"
                    autofocus
                    placeholder="جستجو در وظایف، پروژه‌ها و پیام‌ها…"
                    class="w-full border-none bg-transparent text-[13px] text-[color:var(--text-strong)] outline-none placeholder:text-[color:var(--slate-400)]"
                    @input="onSearch"
                    @keydown.escape="closeMobileSearch"
                />
                <button type="button" class="flex-none text-[color:var(--slate-400)]" title="بستن" @click="closeMobileSearch">
                    <X class="h-5 w-5" />
                </button>
            </div>
            <div class="flex-1 overflow-y-auto p-2">
                <div v-if="!searchResults" class="py-10 text-center text-[11.5px] text-[color:var(--text-muted)]">
                    حداقل ۲ حرف تایپ کنید…
                </div>
                <template v-else>
                    <template v-if="searchResults.tasks.length">
                        <div class="px-2 py-1 text-[10px] font-extrabold text-[color:var(--text-muted)]">وظایف</div>
                        <button
                            v-for="t in searchResults.tasks"
                            :key="'mt' + t.id"
                            class="block w-full truncate rounded-lg px-2 py-2 text-start text-[12px] font-bold text-[color:var(--text-strong)] hover:bg-[color:var(--blue-50)]"
                            @click="goTasks()"
                        >{{ t.title }}</button>
                    </template>
                    <template v-if="searchResults.projects.length">
                        <div class="px-2 py-1 text-[10px] font-extrabold text-[color:var(--text-muted)]">پروژه‌ها</div>
                        <button
                            v-for="p in searchResults.projects"
                            :key="'mp' + p.id"
                            class="flex w-full items-center gap-2 rounded-lg px-2 py-2 text-start text-[12px] font-bold text-[color:var(--text-strong)] hover:bg-[color:var(--blue-50)]"
                            @click="goProject(p.id)"
                        >
                            <span class="h-2 w-2 rounded-full" :style="{ background: p.color }"></span>
                            {{ p.name }}
                        </button>
                    </template>
                    <template v-if="searchResults.messages.length">
                        <div class="px-2 py-1 text-[10px] font-extrabold text-[color:var(--text-muted)]">پیام‌ها</div>
                        <button
                            v-for="m in searchResults.messages"
                            :key="'mm' + m.id"
                            class="block w-full truncate rounded-lg px-2 py-2 text-start text-[11.5px] text-[color:var(--text-body)] hover:bg-[color:var(--blue-50)]"
                            @click="goMessage(m.conversation_id)"
                        >{{ m.body }}</button>
                    </template>
                    <div
                        v-if="!searchResults.tasks.length && !searchResults.projects.length && !searchResults.messages.length"
                        class="py-10 text-center text-[11.5px] text-[color:var(--text-muted)]"
                    >نتیجه‌ای یافت نشد.</div>
                </template>
            </div>
        </div>
    </Teleport>
</template>
