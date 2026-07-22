<script setup lang="ts">
interface Props {
    initials?: string | null;
    color?: string | null;
    online?: boolean;
    /** Avatar diameter in pixels. */
    size?: number;
    /** Uploaded avatar image URL — wins over the initials circle. */
    src?: string | null;
}

const props = withDefaults(defineProps<Props>(), {
    initials: '',
    color: '',
    online: undefined,
    size: 28,
    src: null,
});
</script>

<template>
    <span class="relative flex-none">
        <img
            v-if="props.src"
            :src="props.src"
            class="rounded-full object-cover"
            :style="{ width: `${props.size}px`, height: `${props.size}px` }"
            alt=""
        />
        <span
            v-else
            class="grid place-items-center rounded-full font-bold text-white"
            :style="{
                width: `${props.size}px`,
                height: `${props.size}px`,
                fontSize: `${Math.round(props.size * 0.39)}px`,
                background: props.color || 'var(--blue-500)',
            }"
        >
            {{ props.initials ?? '' }}
        </span>
        <span
            v-if="props.online"
            class="absolute bottom-0 end-0 h-2 w-2 rounded-full border-[1.5px] border-white bg-[color:var(--success-500)]"
        ></span>
    </span>
</template>
