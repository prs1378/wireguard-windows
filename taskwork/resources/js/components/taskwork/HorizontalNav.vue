<script setup lang="ts">
import { NAV_ITEMS } from '@/components/taskwork/nav';
import { isCurrentRoute, safeRoute } from '@/lib/fa';
import { Link } from '@inertiajs/vue3';
</script>

<template>
    <nav
        class="sticky top-[52px] z-[35] hidden flex-none items-center gap-0.5 overflow-x-auto border-b border-[color:var(--border-subtle)] bg-white px-3.5 py-1 [scrollbar-width:none] min-[780px]:flex"
    >
        <template v-for="item in NAV_ITEMS" :key="item.routeName">
            <span v-if="item.secondary && item.routeName === 'workspace.settings'" class="ms-auto"></span>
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
            </Link>
        </template>
    </nav>
</template>
