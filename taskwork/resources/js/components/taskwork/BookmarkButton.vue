<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { Star } from 'lucide-vue-next';

const props = defineProps<{
    kind: string;
    itemId: number;
    title: string;
    url: string;
    size?: number;
}>();

const toggle = () =>
    router.post(
        route('bookmarks.toggle'),
        { kind: props.kind, item_id: props.itemId, title: props.title.slice(0, 190), url: props.url },
        { preserveScroll: true, preserveState: true },
    );
</script>

<template>
    <button
        class="grid flex-none place-items-center rounded-full text-[var(--slate-300)] transition-colors hover:bg-[var(--warning-50)] hover:text-[var(--warning-500)]"
        :style="{ width: (size ?? 28) + 'px', height: (size ?? 28) + 'px' }"
        title="نشان‌گذاری"
        @click.prevent.stop="toggle"
    >
        <Star :style="{ width: (size ?? 28) * 0.55 + 'px', height: (size ?? 28) * 0.55 + 'px' }" />
    </button>
</template>
