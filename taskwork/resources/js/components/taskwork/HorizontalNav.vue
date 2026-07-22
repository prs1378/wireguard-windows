<script setup lang="ts">
import { NAV_ITEMS } from '@/components/taskwork/nav';
import { faNum, isCurrentRoute, safeRoute } from '@/lib/fa';
import type { SharedData } from '@/types';
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

const page = usePage<SharedData>();

const taskBadges = computed(
    () => (page.props.taskBadges as { delayed: number; today: number } | undefined) ?? { delayed: 0, today: 0 },
);
const unreadChats = computed(() => Number(page.props.unreadChats ?? 0));

/* «مدیریت میزکار» is owner-only (spec change): hide it from everyone else. */
const items = computed(() => {
    const role = (page.props.currentWorkspace as { role?: string } | null)?.role;

    return NAV_ITEMS.filter((item) => item.routeName !== 'workspace.settings' || role === 'owner');
});

const firstSecondary = computed(() => items.value.find((i) => i.secondary)?.routeName);
</script>

<template>
    <nav
        class="sticky top-[52px] z-[35] hidden flex-none items-center gap-0.5 overflow-x-auto border-b border-[color:var(--border-subtle)] bg-white px-3.5 py-1 [scrollbar-width:none] min-[780px]:flex"
    >
        <template v-for="item in items" :key="item.routeName">
            <span v-if="item.routeName === firstSecondary" class="ms-auto"></span>
            <Link
                :href="safeRoute(item.routeName)"
                class="flex items-center gap-[7px] whitespace-nowrap rounded-[10px] px-3 py-[7px] text-[12.5px] font-semibold hover:bg-[color:var(--blue-50)]"
                :class="
                    isCurrentRoute(item.routeName)
                        ? 'bg-[color:var(--blue-50)] text-[color:var(--blue-600)]'
                        : 'text-[color:var(--text-body)]'
                "
            >
                <component :is="item.icon" class="h-[15px] w-[15px] flex-none" />
                {{ item.title }}
                <template v-if="item.routeName === 'tasks.index'">
                    <span
                        v-if="taskBadges.delayed > 0"
                        class="grid h-[17px] min-w-[17px] place-items-center rounded-full bg-[var(--danger-500)] px-1 text-[9.5px] font-black text-white"
                        title="کارهای دارای تاخیر"
                    >{{ faNum(taskBadges.delayed) }}</span>
                    <span
                        v-if="taskBadges.today > 0"
                        class="grid h-[17px] min-w-[17px] place-items-center rounded-full bg-[var(--success-500)] px-1 text-[9.5px] font-black text-white"
                        title="کارهای امروز"
                    >{{ faNum(taskBadges.today) }}</span>
                </template>
                <span
                    v-else-if="item.routeName === 'chat.index' && unreadChats > 0"
                    class="grid h-[17px] min-w-[17px] place-items-center rounded-full bg-[var(--blue-500)] px-1 text-[9.5px] font-black text-white"
                >{{ faNum(unreadChats) }}</span>
            </Link>
        </template>
    </nav>
</template>
