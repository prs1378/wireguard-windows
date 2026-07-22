<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import UserAvatar from '@/components/taskwork/UserAvatar.vue';
import type { SharedData } from '@/types';
import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps<{ open: boolean }>();
const emit = defineEmits<{ (e: 'close'): void }>();

const openDirect = (userId: number) => {
    emit('close');
    router.post(route('chat.direct'), { user_id: userId });
};

const page = usePage<SharedData>();
const coworkers = computed(() => page.props.coworkers ?? []);
</script>

<template>
    <Teleport to="body">
        <template v-if="props.open">
            <div class="fixed inset-0 z-[55] bg-[rgba(27,30,38,0.35)]" @click="emit('close')"></div>
            <aside
                class="tw-fade fixed bottom-0 end-0 top-0 z-[56] flex w-[min(280px,88vw)] flex-col overflow-y-auto border-s border-[color:var(--border-subtle)] bg-white [box-shadow:var(--shadow-lg)]"
            >
                <div class="flex-1 px-3 pb-4 pt-3">
                    <div class="mb-2 flex items-center">
                        <span class="text-[12.5px] font-extrabold text-[color:var(--text-strong)]">همکارانم</span>
                        <button
                            type="button"
                            class="ms-auto px-1.5 py-0.5 text-sm text-[color:var(--slate-400)] hover:text-[color:var(--text-strong)]"
                            @click="emit('close')"
                        >
                            ✕
                        </button>
                    </div>
                    <div class="flex flex-col gap-0.5">
                        <button
                            v-for="coworker in coworkers"
                            :key="coworker.id"
                            type="button"
                            class="flex w-full items-center gap-[9px] rounded-[9px] px-1.5 py-[5px] text-start hover:bg-[color:var(--slate-50)]"
                            @click="openDirect(coworker.id)"
                        >
                            <UserAvatar
                                :initials="coworker.initials" :src="coworker.avatar_url"
                                :color="coworker.avatar_color"
                                :online="coworker.online"
                                :size="28"
                            />
                            <span class="min-w-0">
                                <span class="block truncate text-[12.5px] font-semibold text-[color:var(--text-strong)]">
                                    {{ coworker.name }}
                                </span>
                                <span class="block truncate text-[11px] text-[color:var(--text-muted)]">
                                    {{ coworker.status_message || coworker.job_title || '' }}
                                </span>
                            </span>
                        </button>
                        <div v-if="coworkers.length === 0" class="px-1.5 py-3 text-xs text-[color:var(--text-muted)]">
                            هنوز همکاری در این میزکار نیست
                        </div>
                    </div>
                </div>
            </aside>
        </template>
    </Teleport>
</template>
