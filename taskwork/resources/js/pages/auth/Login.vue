<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AuthBase from '@/layouts/AuthLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';
import { LoaderCircle } from 'lucide-vue-next';

defineProps<{
    status?: string;
    canResetPassword: boolean;
}>();

const form = useForm({
    mobile: '',
    password: '',
    remember: false,
});

const submit = () => {
    form.post(route('login'), {
        onFinish: () => form.reset('password'),
    });
};
</script>

<template>
    <AuthBase title="ورود به تسک‌ورک" description="با شماره همراه و رمز عبور وارد میزکار خود شوید">
        <Head title="ورود" />

        <div v-if="status" class="mb-4 text-center text-sm font-medium text-green-600">
            {{ status }}
        </div>

        <form @submit.prevent="submit" class="flex flex-col gap-6">
            <div class="grid gap-6">
                <div class="grid gap-2">
                    <Label for="mobile">شماره همراه</Label>
                    <Input
                        id="mobile"
                        type="tel"
                        inputmode="tel"
                        dir="ltr"
                        required
                        autofocus
                        tabindex="1"
                        autocomplete="tel"
                        v-model="form.mobile"
                        placeholder="0912xxxxxxx"
                    />
                    <InputError :message="form.errors.mobile" />
                </div>

                <div class="grid gap-2">
                    <div class="flex items-center justify-between">
                        <Label for="password">رمز عبور</Label>
                        <TextLink v-if="canResetPassword" :href="route('password.request')" class="text-sm" tabindex="5">فراموشی رمز؟</TextLink>
                    </div>
                    <Input
                        id="password"
                        type="password"
                        required
                        tabindex="2"
                        autocomplete="current-password"
                        v-model="form.password"
                        placeholder="رمز عبور"
                    />
                    <InputError :message="form.errors.password" />
                </div>

                <div class="flex items-center justify-between" tabindex="3">
                    <Label for="remember" class="flex items-center gap-3">
                        <Checkbox id="remember" v-model:checked="form.remember" tabindex="4" />
                        <span>مرا به خاطر بسپار</span>
                    </Label>
                </div>

                <Button type="submit" class="mt-4 w-full" tabindex="4" :disabled="form.processing">
                    <LoaderCircle v-if="form.processing" class="h-4 w-4 animate-spin" />
                    ورود
                </Button>

                <Button type="button" variant="outline" class="w-full" disabled title="به‌زودی">
                    ورود با کد یک‌بار مصرف
                </Button>
            </div>

            <div class="text-center text-sm text-muted-foreground">
                حساب کاربری ندارید؟
                <TextLink :href="route('register')" :tabindex="5">ثبت‌نام</TextLink>
            </div>
        </form>
    </AuthBase>
</template>
