<script setup lang="ts">
import { MOBILE_NAV_ITEMS, NAV_ITEMS } from '@/components/taskwork/nav';
import { isCurrentRoute, safeRoute } from '@/lib/fa';
import type { SharedData } from '@/types';
import { Link, usePage } from '@inertiajs/vue3';
import { CircleUserRound, Menu, X } from 'lucide-vue-next';
import { computed, ref } from 'vue';

const page = usePage<SharedData>();

const moreOpen = ref(false);

/* items beyond the first four land in the «بیشتر» sheet (owner-only filter applies) */
const moreItems = computed(() => {
    const role = (page.props.currentWorkspace as { role?: string } | null)?.role;

    return NAV_ITEMS.filter(
        (item) =>
            !MOBILE_NAV_ITEMS.some((m) => m.routeName === item.routeName)
            && (item.routeName !== 'workspace.settings' || role === 'owner'),
    );
});
</script>

<template>
    <nav
        class="fixed bottom-0 start-0 end-0 z-40 flex border-t border-[color:var(--border-subtle)] bg-white [box-shadow:var(--shadow-lg)] min-[780px]:hidden"
    >
        <Link
            v-for="item in MOBILE_NAV_ITEMS"
            :key="item.routeName"
            :href="safeRoute(item.routeName)"
            class="flex flex-1 flex-col items-center gap-[3px] pb-2.5 pt-2 text-[10px] font-bold"
            :class="isCurrentRoute(item.routeName) ? 'text-[color:var(--blue-600)]' : 'text-[color:var(--text-muted)]'"
        >
            <component :is="item.icon" class="h-[19px] w-[19px]" />
            {{ item.title }}
        </Link>

        <!-- «بیشتر» opens the rest of the menu -->
        <button
            class="flex flex-1 flex-col items-center gap-[3px] pb-2.5 pt-2 text-[10px] font-bold"
            :class="moreOpen ? 'text-[color:var(--blue-600)]' : 'text-[color:var(--text-muted)]'"
            @click="moreOpen = true"
        >
            <Menu class="h-[19px] w-[19px]" />
            بیشتر
        </button>
    </nav>

    <!-- bottom sheet -->
    <Teleport to="body">
        <div v-if="moreOpen" class="fixed inset-0 z-[80] min-[780px]:hidden" dir="rtl">
            <div class="absolute inset-0 bg-black/40" @click="moreOpen = false"></div>
            <div class="absolute inset-x-0 bottom-0 rounded-t-3xl bg-white p-4 pb-6 shadow-2xl">
                <div class="relative mb-3 flex items-center justify-center">
                    <span class="h-1 w-10 rounded-full bg-[var(--slate-200)]"></span>
                    <button class="absolute end-0 text-[var(--slate-400)]" @click="moreOpen = false">
                        <X class="h-4 w-4" />
                    </button>
                </div>
                <div class="grid grid-cols-3 gap-2">
                    <Link
                        v-for="item in moreItems"
                        :key="item.routeName"
                        :href="safeRoute(item.routeName)"
                        class="flex flex-col items-center gap-1.5 rounded-2xl border border-[var(--border-subtle)] px-2 py-3 text-[10.5px] font-bold"
                        :class="isCurrentRoute(item.routeName) ? 'bg-[var(--blue-50)] text-[var(--blue-600)]' : 'text-[var(--text-body)]'"
                        @click="moreOpen = false"
                    >
                        <component :is="item.icon" class="h-5 w-5" />
                        {{ item.title }}
                    </Link>
                    <Link
                        href="/settings/profile"
                        class="flex flex-col items-center gap-1.5 rounded-2xl border border-[var(--border-subtle)] px-2 py-3 text-[10.5px] font-bold text-[var(--text-body)]"
                        @click="moreOpen = false"
                    >
                        <CircleUserRound class="h-5 w-5" />
                        پروفایل من
                    </Link>
                </div>
            </div>
        </div>
    </Teleport>
</template>
