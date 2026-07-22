<script setup lang="ts">
import UserAvatar from '@/components/taskwork/UserAvatar.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import TaskworkLayout from '@/layouts/TaskworkLayout.vue';
import type { SharedData } from '@/types';
import { Link, useForm, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

const page = usePage<SharedData>();
const user = computed(() => page.props.auth?.user);

const form = useForm({
    name: user.value?.name ?? '',
    email: user.value?.email ?? '',
});

const submit = () => form.patch(route('profile.update'), { preserveScroll: true });
</script>

<template>
    <TaskworkLayout title="پروفایل من">
        <div class="mx-auto max-w-xl">
            <h1 class="mb-4 text-lg font-extrabold text-[var(--text-strong)]">پروفایل من</h1>

            <div class="rounded-2xl border border-[var(--border-subtle)] bg-white p-5 shadow-sm">
                <div class="mb-5 flex items-center gap-3">
                    <UserAvatar v-if="user" :initials="user.initials" :color="user.avatar_color" :size="52" />
                    <div>
                        <div class="text-sm font-extrabold text-[var(--text-strong)]">{{ user?.name }}</div>
                        <div class="text-xs text-[var(--text-muted)]">
                            شماره همراه (نام کاربری): <bdi dir="ltr" class="font-bold">{{ user?.mobile }}</bdi>
                        </div>
                    </div>
                </div>

                <form class="flex flex-col gap-4" @submit.prevent="submit">
                    <div>
                        <label class="mb-1 block text-[11.5px] font-bold text-[var(--text-muted)]">نام و نام خانوادگی</label>
                        <Input v-model="form.name" required />
                        <p v-if="form.errors.name" class="mt-1 text-xs font-bold text-[var(--danger-500)]">{{ form.errors.name }}</p>
                    </div>
                    <div>
                        <label class="mb-1 block text-[11.5px] font-bold text-[var(--text-muted)]">آدرس ایمیل (اختیاری)</label>
                        <Input v-model="form.email" type="email" dir="ltr" />
                        <p v-if="form.errors.email" class="mt-1 text-xs font-bold text-[var(--danger-500)]">{{ form.errors.email }}</p>
                    </div>
                    <div class="flex items-center gap-3">
                        <Button type="submit" :disabled="form.processing">ذخیره تغییرات</Button>
                        <span v-if="form.recentlySuccessful" class="text-xs font-bold text-[var(--success-500)]">ذخیره شد ✓</span>
                        <Link :href="route('password.edit')" class="ms-auto text-xs font-bold text-[var(--text-link)]">تغییر رمز عبور</Link>
                    </div>
                </form>
            </div>
        </div>
    </TaskworkLayout>
</template>
