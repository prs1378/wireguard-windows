<script setup lang="ts">
import CoworkersDrawer from '@/components/taskwork/CoworkersDrawer.vue';
import HorizontalNav from '@/components/taskwork/HorizontalNav.vue';
import MobileBottomNav from '@/components/taskwork/MobileBottomNav.vue';
import TopBar from '@/components/taskwork/TopBar.vue';
import { Head } from '@inertiajs/vue3';
import { ref } from 'vue';

defineProps<{
    /** Browser tab title (Persian). */
    title?: string;
}>();

const coworkersOpen = ref(false);
</script>

<template>
    <Head :title="title" />

    <div class="flex min-h-screen flex-col bg-[var(--bg-app)] text-[var(--text-body)]">
        <TopBar @open-coworkers="coworkersOpen = true" />
        <HorizontalNav class="hidden md:flex" />

        <main class="mx-auto w-full max-w-7xl flex-1 px-4 pb-20 pt-4 md:pb-6">
            <slot />
        </main>

        <CoworkersDrawer :open="coworkersOpen" @close="coworkersOpen = false" />
        <MobileBottomNav class="md:hidden" />
    </div>
</template>
