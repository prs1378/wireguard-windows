<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import TaskworkLayout from '@/layouts/TaskworkLayout.vue';
import { Link, useForm } from '@inertiajs/vue3';

const form = useForm({
    current_password: '',
    password: '',
    password_confirmation: '',
});

const submit = () =>
    form.put(route('password.update'), {
        preserveScroll: true,
        onSuccess: () => form.reset(),
        onError: () => form.reset('password', 'password_confirmation'),
    });
</script>

<template>
    <TaskworkLayout title="تغییر رمز عبور">
        <div class="mx-auto max-w-xl">
            <h1 class="mb-4 text-lg font-extrabold text-[var(--text-strong)]">تغییر رمز عبور</h1>

            <div class="rounded-2xl border border-[var(--border-subtle)] bg-white p-5 shadow-sm">
                <form class="flex flex-col gap-4" @submit.prevent="submit">
                    <div>
                        <label class="mb-1 block text-[11.5px] font-bold text-[var(--text-muted)]">رمز عبور فعلی</label>
                        <Input v-model="form.current_password" type="password" required dir="ltr" autocomplete="current-password" />
                        <p v-if="form.errors.current_password" class="mt-1 text-xs font-bold text-[var(--danger-500)]">{{ form.errors.current_password }}</p>
                    </div>
                    <div>
                        <label class="mb-1 block text-[11.5px] font-bold text-[var(--text-muted)]">رمز عبور جدید</label>
                        <Input v-model="form.password" type="password" required dir="ltr" autocomplete="new-password" />
                        <p v-if="form.errors.password" class="mt-1 text-xs font-bold text-[var(--danger-500)]">{{ form.errors.password }}</p>
                    </div>
                    <div>
                        <label class="mb-1 block text-[11.5px] font-bold text-[var(--text-muted)]">تکرار رمز عبور جدید</label>
                        <Input v-model="form.password_confirmation" type="password" required dir="ltr" autocomplete="new-password" />
                    </div>
                    <div class="flex items-center gap-3">
                        <Button type="submit" :disabled="form.processing">تغییر رمز</Button>
                        <span v-if="form.recentlySuccessful" class="text-xs font-bold text-[var(--success-500)]">رمز تغییر کرد ✓</span>
                        <Link :href="route('profile.edit')" class="ms-auto text-xs font-bold text-[var(--text-link)]">بازگشت به پروفایل</Link>
                    </div>
                </form>
            </div>
        </div>
    </TaskworkLayout>
</template>
