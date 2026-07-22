<script setup lang="ts">
import { dismissToast, toastState } from '@/lib/toast';
import { AlertCircle, CheckCircle2, Info, X } from 'lucide-vue-next';

const STYLE = {
    success: { border: 'var(--success-500)', icon: CheckCircle2, color: 'var(--success-500)' },
    error: { border: 'var(--danger-500)', icon: AlertCircle, color: 'var(--danger-500)' },
    info: { border: 'var(--blue-500)', icon: Info, color: 'var(--blue-500)' },
} as const;
</script>

<template>
    <Teleport to="body">
        <div class="pointer-events-none fixed bottom-4 start-4 z-[100] flex w-80 max-w-[calc(100vw-2rem)] flex-col gap-2" dir="rtl">
            <TransitionGroup
                enter-active-class="transition duration-200"
                enter-from-class="translate-y-3 opacity-0"
                leave-active-class="transition duration-150"
                leave-to-class="opacity-0"
            >
                <div
                    v-for="t in toastState.items"
                    :key="t.id"
                    class="pointer-events-auto flex items-start gap-2.5 rounded-xl border-s-4 bg-white px-3.5 py-2.5 shadow-lg"
                    :style="{ borderInlineStartColor: STYLE[t.type].border }"
                >
                    <component :is="STYLE[t.type].icon" class="mt-0.5 h-4 w-4 flex-none" :style="{ color: STYLE[t.type].color }" />
                    <p class="min-w-0 flex-1 text-[12px] font-bold leading-6 text-[var(--text-body)]">{{ t.message }}</p>
                    <button class="flex-none text-[var(--slate-300)] hover:text-[var(--text-strong)]" @click="dismissToast(t.id)">
                        <X class="h-3.5 w-3.5" />
                    </button>
                </div>
            </TransitionGroup>
        </div>
    </Teleport>
</template>
