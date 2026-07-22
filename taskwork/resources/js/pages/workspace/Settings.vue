<script setup lang="ts">
import UserAvatar from '@/components/taskwork/UserAvatar.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import TaskworkLayout from '@/layouts/TaskworkLayout.vue';
import type { SharedData, WorkspaceRole } from '@/types';
import { router, usePage } from '@inertiajs/vue3';
import { Copy, Link2, Trash2 } from 'lucide-vue-next';
import { computed, reactive, ref } from 'vue';

interface MemberRow {
    id: number;
    user_id: number;
    name: string;
    initials: string;
    avatar_color: string | null;
    job_title: string | null;
    role: WorkspaceRole;
    status_message: string | null;
}

const props = defineProps<{
    canManage: boolean;
    members: MemberRow[];
    activeInvitation: { url: string; expires_at: string } | null;
}>();

const page = usePage<SharedData>();
const workspace = computed(() => page.props.currentWorkspace ?? null);
const myId = computed(() => page.props.auth?.user?.id);

const copied = ref(false);
const copyLink = async () => {
    if (!props.activeInvitation) return;
    await navigator.clipboard.writeText(props.activeInvitation.url);
    copied.value = true;
    setTimeout(() => (copied.value = false), 2000);
};

const regenerate = () => router.post(route('workspace.invitations.store'), {}, { preserveScroll: true });

const jobTitles = reactive<Record<number, string>>({});
const saveJobTitle = (m: MemberRow) => {
    const value = jobTitles[m.id];
    if (value === undefined || value === (m.job_title ?? '')) return;
    router.patch(route('members.update', m.id), { job_title: value }, { preserveScroll: true });
};

const changeRole = (m: MemberRow, event: Event) => {
    const role = (event.target as HTMLSelectElement).value;
    router.patch(route('members.update', m.id), { role }, { preserveScroll: true });
};

const removeMember = (m: MemberRow) => {
    if (confirm(`«${m.name}» از میزکار حذف شود؟`)) {
        router.delete(route('members.destroy', m.id), { preserveScroll: true });
    }
};

const roleLabel: Record<WorkspaceRole, string> = { owner: 'مالک', admin: 'ادمین', member: 'عضو' };
</script>

<template>
    <TaskworkLayout title="مدیریت میزکار">
        <h1 class="mb-6 text-xl font-extrabold text-[var(--text-strong)]">مدیریت میزکار</h1>

        <div class="flex flex-col gap-5">
            <!-- Workspace profile -->
            <section class="rounded-2xl border border-[var(--border-subtle)] bg-white p-5 shadow-sm">
                <div class="flex items-center justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <span
                            class="grid h-12 w-12 place-items-center rounded-xl bg-[var(--blue-500)] text-lg font-extrabold text-white"
                        >
                            {{ (workspace?.name ?? '').slice(0, 2) }}
                        </span>
                        <div>
                            <div class="text-base font-extrabold text-[var(--text-strong)]">{{ workspace?.name }}</div>
                            <div class="text-xs text-[var(--text-muted)]">میزکار «{{ workspace?.name }}»</div>
                        </div>
                    </div>
                    <Button variant="outline" size="sm" disabled title="به‌زودی">ویرایش نام و لوگو</Button>
                </div>
            </section>

            <!-- Invite link -->
            <section v-if="canManage" class="rounded-2xl border border-[var(--border-subtle)] bg-white p-5 shadow-sm">
                <h2 class="mb-1 flex items-center gap-2 text-sm font-extrabold text-[var(--text-strong)]">
                    <Link2 class="h-4 w-4" />
                    دعوت همکاران با لینک
                </h2>
                <p class="mb-4 text-xs leading-6 text-[var(--text-muted)]">
                    این لینک ۷ روز اعتبار دارد؛ هر کس با آن وارد شود به‌عنوان «عضو» به میزکار اضافه می‌شود.
                </p>

                <div class="flex flex-col gap-2 sm:flex-row">
                    <Input :model-value="activeInvitation?.url ?? '— هنوز لینکی ساخته نشده —'" readonly dir="ltr" class="flex-1 text-xs" />
                    <div class="flex gap-2">
                        <Button variant="outline" :disabled="!activeInvitation" @click="copyLink">
                            <Copy class="h-4 w-4" />
                            {{ copied ? 'کپی شد ✓' : 'کپی لینک' }}
                        </Button>
                        <Button @click="regenerate">ساخت لینک جدید</Button>
                    </div>
                </div>
            </section>

            <!-- Members -->
            <section class="rounded-2xl border border-[var(--border-subtle)] bg-white p-5 shadow-sm">
                <h2 class="mb-4 text-sm font-extrabold text-[var(--text-strong)]">
                    اعضای میزکار ({{ members.length.toLocaleString('fa-IR') }} نفر)
                </h2>

                <ul class="divide-y divide-[var(--border-subtle)]">
                    <li v-for="m in members" :key="m.id" class="flex flex-wrap items-center gap-3 py-3">
                        <UserAvatar :initials="m.initials" :src="m.avatar_url" :color="m.avatar_color" :size="36" />

                        <div class="min-w-0 flex-1">
                            <div class="text-sm font-bold text-[var(--text-strong)]">{{ m.name }}</div>
                            <div v-if="m.status_message" class="truncate text-xs text-[var(--text-muted)]">
                                {{ m.status_message }}
                            </div>
                        </div>

                        <Input
                            v-if="canManage || m.user_id === myId"
                            :model-value="jobTitles[m.id] ?? m.job_title ?? ''"
                            placeholder="سمت شغلی"
                            class="w-40 text-xs"
                            @update:model-value="(v: string | number) => (jobTitles[m.id] = String(v))"
                            @blur="saveJobTitle(m)"
                            @keyup.enter="saveJobTitle(m)"
                        />
                        <span v-else class="w-40 text-xs text-[var(--text-muted)]">{{ m.job_title ?? '—' }}</span>

                        <select
                            v-if="canManage && m.role !== 'owner'"
                            :value="m.role"
                            class="h-9 rounded-lg border border-[var(--border-default)] bg-white px-2 text-xs font-semibold"
                            @change="changeRole(m, $event)"
                        >
                            <option value="admin">ادمین</option>
                            <option value="member">عضو</option>
                        </select>
                        <span
                            v-else
                            class="rounded-full bg-[var(--blue-50)] px-3 py-1 text-xs font-bold text-[var(--blue-600)]"
                        >
                            {{ roleLabel[m.role] }}
                        </span>

                        <button
                            v-if="canManage && m.role !== 'owner' && m.user_id !== myId"
                            class="text-[var(--slate-300)] transition-colors hover:text-[var(--danger-500)]"
                            title="حذف عضو"
                            @click="removeMember(m)"
                        >
                            <Trash2 class="h-4 w-4" />
                        </button>
                    </li>
                </ul>
            </section>
        </div>
    </TaskworkLayout>
</template>
