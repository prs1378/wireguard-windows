<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Head, useForm } from '@inertiajs/vue3';
import { LoaderCircle } from 'lucide-vue-next';

const form = useForm({ name: '' });

const submit = () => form.post(route('workspaces.store'));
</script>

<template>
    <Head title="ساخت میزکار" />

    <div dir="rtl" class="flex min-h-screen items-center justify-center bg-[var(--bg-app)] px-4">
        <div class="w-full max-w-md rounded-2xl border border-[var(--border-subtle)] bg-white p-8 shadow-sm">
            <div class="mb-6 text-center">
                <div class="text-lg font-extrabold text-[var(--text-strong)]">ساخت میزکار جدید</div>
                <p class="mt-1 text-sm text-[var(--text-muted)]">
                    میزکار، فضای کاری مشترک تیم شماست؛ بعداً می‌توانید همکارانتان را دعوت کنید.
                </p>
            </div>

            <form class="flex flex-col gap-4" @submit.prevent="submit">
                <div class="grid gap-2">
                    <Label for="name">نام میزکار</Label>
                    <Input id="name" v-model="form.name" required autofocus placeholder="مثلاً: رایان" />
                    <InputError :message="form.errors.name" />
                </div>

                <Button type="submit" class="w-full" :disabled="form.processing">
                    <LoaderCircle v-if="form.processing" class="h-4 w-4 animate-spin" />
                    ساخت میزکار
                </Button>
            </form>
        </div>
    </div>
</template>
