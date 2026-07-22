<script setup lang="ts">
import { MOBILE_NAV_ITEMS } from '@/components/taskwork/nav';
import { isCurrentRoute, safeRoute } from '@/lib/fa';
import { Link } from '@inertiajs/vue3';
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
    </nav>
</template>
