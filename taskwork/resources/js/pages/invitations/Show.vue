<script setup lang="ts">
import { Button } from '@/components/ui/button';
import type { SharedData } from '@/types';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps<{
    invalid: boolean;
    token?: string;
    workspaceName?: string;
    inviterName?: string | null;
    alreadyMember?: boolean;
}>();

const page = usePage<SharedData>();
const isGuest = computed(() => !page.props.auth?.user);

const accept = () => router.post(route('invitations.accept', props.token));
</script>

<template>
    <Head title="دعوت به میزکار" />

    <div dir="rtl" class="flex min-h-screen items-center justify-center bg-[var(--bg-app)] px-4">
        <div class="w-full max-w-md rounded-2xl border border-[var(--border-subtle)] bg-white p-8 text-center shadow-sm">
            <div class="mb-2 text-lg font-extrabold text-[var(--text-strong)]">تسک‌ورک</div>

            <template v-if="invalid">
                <p class="text-sm font-semibold text-[var(--danger-500)]">
                    این لینک دعوت معتبر نیست یا منقضی شده است.
                </p>
                <Link :href="route('login')" class="mt-6 inline-block text-sm font-bold text-[var(--text-link)]">
                    رفتن به صفحه ورود
                </Link>
            </template>

            <!-- already a member: no join button, just go there -->
            <template v-else-if="alreadyMember">
                <p class="text-sm leading-7 text-[var(--text-body)]">
                    شما از قبل عضو میزکار
                    «<b>{{ workspaceName }}</b>»
                    هستید ✓
                </p>
                <Button as-child class="mt-6 w-full">
                    <Link :href="route('dashboard')">رفتن به میزکار</Link>
                </Button>
            </template>

            <template v-else>
                <p class="text-sm leading-7 text-[var(--text-body)]">
                    <b>{{ inviterName ?? 'یکی از همکاران' }}</b>
                    شما را به میزکار
                    «<b>{{ workspaceName }}</b>»
                    دعوت کرده است.
                </p>

                <Button v-if="!isGuest" class="mt-6 w-full" @click="accept">پیوستن به میزکار</Button>

                <div v-else class="mt-6 flex flex-col gap-2">
                    <Button as-child class="w-full">
                        <Link :href="route('login')">ورود و پیوستن</Link>
                    </Button>
                    <Button as-child variant="outline" class="w-full">
                        <Link :href="route('register')">ثبت‌نام</Link>
                    </Button>
                </div>
            </template>
        </div>
    </div>
</template>
