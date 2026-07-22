<script setup lang="ts">
import UserAvatar from '@/components/taskwork/UserAvatar.vue';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import TaskworkLayout from '@/layouts/TaskworkLayout.vue';
import type { SharedData } from '@/types';
import { Link, router, useForm, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { CircleStencil, Cropper } from 'vue-advanced-cropper';
import 'vue-advanced-cropper/dist/style.css';

const page = usePage<SharedData>();
const user = computed(() => page.props.auth?.user);

const form = useForm({
    name: user.value?.name ?? '',
    email: user.value?.email ?? '',
});

const submit = () => form.patch(route('profile.update'), { preserveScroll: true });

/* «تنظیمات اعلان» — per-user sounds/toasts */
const prefs = (user.value as unknown as { prefs?: Record<string, boolean> })?.prefs ?? {};
const prefsForm = useForm({
    sound_messages: prefs.sound_messages !== false,
    sound_notifications: prefs.sound_notifications !== false,
    toast_messages: prefs.toast_messages !== false,
});
/* آواتار: انتخاب عکس → کراپ دایره‌ای با زوم → آپلود */
const cropperOpen = ref(false);
const cropSource = ref<string | null>(null);
const cropperRef = ref<InstanceType<typeof Cropper> | null>(null);
const avatarInput = ref<HTMLInputElement | null>(null);
const uploading = ref(false);

const pickAvatar = (event: Event) => {
    const file = (event.target as HTMLInputElement).files?.[0];
    if (!file) return;
    cropSource.value = URL.createObjectURL(file);
    cropperOpen.value = true;
    (event.target as HTMLInputElement).value = '';
};

const uploadCropped = () => {
    const result = cropperRef.value?.getResult();
    const canvas = result?.canvas;
    if (!canvas) return;

    // Downscale to a 320px square before upload.
    const out = document.createElement('canvas');
    out.width = out.height = 320;
    out.getContext('2d')?.drawImage(canvas, 0, 0, 320, 320);

    uploading.value = true;
    out.toBlob(
        (blob) => {
            if (!blob) {
                uploading.value = false;
                return;
            }
            router.post(
                route('settings.avatar'),
                { avatar: new File([blob], 'avatar.jpg', { type: 'image/jpeg' }) },
                {
                    forceFormData: true,
                    preserveScroll: true,
                    onSuccess: () => (cropperOpen.value = false),
                    onFinish: () => (uploading.value = false),
                },
            );
        },
        'image/jpeg',
        0.9,
    );
};

const removeAvatar = () => router.delete(route('settings.avatar.destroy'), { preserveScroll: true });

const PREF_ITEMS = [
    { key: 'sound_messages', label: 'پخش صدا برای پیام‌های گفتگو' },
    { key: 'sound_notifications', label: 'پخش صدا برای اعلان‌ها (واگذاری کار، منشن، نامه و…)' },
    { key: 'toast_messages', label: 'نمایش پیام‌های چت به‌صورت اعلان گوشه صفحه' },
] as const;
const savePrefs = () => prefsForm.patch(route('settings.notifications'), { preserveScroll: true });
</script>

<template>
    <TaskworkLayout title="پروفایل من">
        <div class="mx-auto max-w-xl">
            <h1 class="mb-4 text-lg font-extrabold text-[var(--text-strong)]">پروفایل من</h1>

            <div class="rounded-2xl border border-[var(--border-subtle)] bg-white p-5 shadow-sm">
                <div class="mb-5 flex items-center gap-3">
                    <UserAvatar
                        v-if="user"
                        :initials="user.initials"
                        :color="user.avatar_color"
                        :src="(user as { avatar_url?: string | null }).avatar_url"
                        :size="64"
                    />
                    <div class="flex-1">
                        <div class="text-sm font-extrabold text-[var(--text-strong)]">{{ user?.name }}</div>
                        <div class="text-xs text-[var(--text-muted)]">
                            شماره همراه (نام کاربری): <bdi dir="ltr" class="font-bold">{{ user?.mobile }}</bdi>
                        </div>
                        <div class="mt-1.5 flex gap-3">
                            <button class="text-[11px] font-bold text-[var(--text-link)]" @click="avatarInput?.click()">
                                آپلود تصویر پروفایل
                            </button>
                            <button
                                v-if="(user as { avatar_url?: string | null })?.avatar_url"
                                class="text-[11px] font-bold text-[var(--danger-500)]"
                                @click="removeAvatar"
                            >
                                حذف تصویر
                            </button>
                        </div>
                        <input ref="avatarInput" type="file" accept="image/*" class="hidden" @change="pickAvatar" />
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

            <!-- notification prefs -->
            <div class="mt-4 rounded-2xl border border-[var(--border-subtle)] bg-white p-5 shadow-sm">
                <h2 class="mb-3 text-sm font-extrabold text-[var(--text-strong)]">تنظیمات اعلان</h2>
                <div class="flex flex-col gap-3">
                    <label v-for="item in PREF_ITEMS" :key="item.key" class="flex cursor-pointer items-center gap-3">
                        <button
                            type="button"
                            class="relative h-5 w-10 flex-none rounded-full transition-colors"
                            :style="{ background: prefsForm[item.key] ? 'var(--success-500)' : 'var(--slate-200)' }"
                            @click="prefsForm[item.key] = !prefsForm[item.key]"
                        >
                            <span
                                class="absolute top-[3px] h-3.5 w-3.5 rounded-full bg-white shadow transition-all"
                                :style="{ insetInlineStart: prefsForm[item.key] ? '22px' : '3px' }"
                            />
                        </button>
                        <span class="text-xs font-bold text-[var(--text-body)]">{{ item.label }}</span>
                    </label>
                </div>
                <div class="mt-4 flex items-center gap-3">
                    <Button size="sm" :disabled="prefsForm.processing" @click="savePrefs">ذخیره تنظیمات اعلان</Button>
                    <span v-if="prefsForm.recentlySuccessful" class="text-xs font-bold text-[var(--success-500)]">ذخیره شد ✓</span>
                </div>
            </div>
        </div>

        <!-- avatar cropper -->
        <Dialog :open="cropperOpen" @update:open="(v: boolean) => (cropperOpen = v)">
            <DialogContent class="max-w-md" dir="rtl">
                <DialogTitle class="text-base font-extrabold text-[var(--text-strong)]">برش تصویر پروفایل</DialogTitle>
                <p class="mt-1 text-[11px] text-[var(--text-muted)]">با اسکرول/دو انگشت زوم کنید و کادر دایره‌ای را جابه‌جا کنید.</p>
                <div class="mt-3 h-72 overflow-hidden rounded-xl bg-[var(--slate-900)]">
                    <Cropper
                        v-if="cropSource"
                        ref="cropperRef"
                        class="h-full"
                        :src="cropSource"
                        :stencil-component="CircleStencil"
                        :stencil-props="{ aspectRatio: 1 }"
                    />
                </div>
                <div class="mt-4 flex gap-2">
                    <Button :disabled="uploading" @click="uploadCropped">
                        {{ uploading ? 'در حال آپلود…' : 'ذخیره تصویر' }}
                    </Button>
                    <Button variant="outline" @click="cropperOpen = false">انصراف</Button>
                </div>
            </DialogContent>
        </Dialog>
    </TaskworkLayout>
</template>
