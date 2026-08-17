<script setup lang="ts">
import BookmarkButton from '@/components/taskwork/BookmarkButton.vue';
import UserAvatar from '@/components/taskwork/UserAvatar.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import TaskworkLayout from '@/layouts/TaskworkLayout.vue';
import { faNum } from '@/lib/fa';
import type { SharedData } from '@/types';
import { useForm, usePage } from '@inertiajs/vue3';
import { Forward, Printer, Reply, Send } from 'lucide-vue-next';
import { computed, onMounted, ref } from 'vue';

interface LetterBrief {
    id: number;
    number: string;
    subject: string;
    party: string | null;
    date: string | null;
    read: boolean;
}

interface LetterDetail {
    id: number;
    number: string;
    subject: string;
    body: string;
    from: string | null;
    to: string[];
    cc: string[];
    date: string | null;
}

const props = defineProps<{ inbox: LetterBrief[]; sent: LetterBrief[] }>();

const page = usePage<SharedData>();
const coworkers = computed(() => page.props.coworkers ?? []);
const me = computed(() => page.props.auth?.user);

const tab = ref<'inbox' | 'sent'>('inbox');
const list = computed(() => (tab.value === 'inbox' ? props.inbox : props.sent));

const detail = ref<LetterDetail | null>(null);
const composing = ref(false);

const openLetter = async (id: number) => {
    composing.value = false;
    const res = await fetch(route('letters.show', id), { headers: { Accept: 'application/json' } });
    if (res.ok) detail.value = await res.json();
};

const form = useForm({
    subject: '',
    body: '',
    to_ids: [] as number[],
    cc_ids: [] as number[],
    reply_to_id: null as number | null,
    forwarded_from_id: null as number | null,
});

const startCompose = (mode: 'new' | 'reply' | 'forward' = 'new') => {
    form.reset();
    if (mode === 'reply' && detail.value) {
        form.subject = 'پاسخ: ' + detail.value.subject;
        form.reply_to_id = detail.value.id;
    }
    if (mode === 'forward' && detail.value) {
        form.subject = 'ارجاع: ' + detail.value.subject;
        form.forwarded_from_id = detail.value.id;
        form.body = '\n\n——— متن نامه ارجاع‌شده ———\n' + detail.value.body;
    }
    composing.value = true;
    detail.value = null;
};

const toggleTo = (id: number) => {
    form.to_ids = form.to_ids.includes(id) ? form.to_ids.filter((x) => x !== id) : [...form.to_ids, id];
};

const submit = () =>
    form.post(route('letters.store'), {
        preserveScroll: true,
        onSuccess: () => {
            composing.value = false;
            form.reset();
        },
    });

const printLetter = () => window.print();

onMounted(() => {
    // Deep link from bookmarks: /letters?l=ID opens that letter.
    const id = Number(new URLSearchParams(window.location.search).get('l'));
    if (id > 0) {
        if (props.sent.some((l) => l.id === id) && !props.inbox.some((l) => l.id === id)) tab.value = 'sent';
        openLetter(id);
    }
});
</script>

<template>
    <TaskworkLayout title="نامه‌ها">
        <div class="mb-4 flex items-center gap-3">
            <h1 class="text-xl font-extrabold text-[var(--text-strong)]">نامه‌ها</h1>
            <Button size="sm" @click="startCompose('new')">نامه جدید</Button>
        </div>

        <div class="flex h-[calc(100vh-200px)] overflow-hidden rounded-2xl border border-[var(--border-subtle)] bg-white">
            <!-- master list -->
            <aside class="flex w-80 flex-none flex-col border-e border-[var(--border-subtle)]">
                <div class="flex border-b border-[var(--border-subtle)]">
                    <button
                        v-for="t in [
                            { key: 'inbox', label: 'دریافتی' },
                            { key: 'sent', label: 'ارسالی' },
                        ]"
                        :key="t.key"
                        class="flex-1 border-b-2 py-2.5 text-[12px] font-extrabold"
                        :class="tab === t.key ? 'border-[var(--blue-500)] text-[var(--blue-600)]' : 'border-transparent text-[var(--text-muted)]'"
                        @click="tab = t.key as typeof tab"
                    >
                        {{ t.label }} ({{ faNum(t.key === 'inbox' ? inbox.length : sent.length) }})
                    </button>
                </div>
                <div class="flex-1 overflow-y-auto">
                    <button
                        v-for="l in list"
                        :key="l.id"
                        class="flex w-full flex-col gap-0.5 border-b border-[var(--border-subtle)] px-3.5 py-2.5 text-start hover:bg-[var(--slate-50)]"
                        :class="{ 'bg-[var(--blue-50)]': detail?.id === l.id, 'font-black': !l.read }"
                        @click="openLetter(l.id)"
                    >
                        <span class="flex items-center justify-between gap-2">
                            <span class="truncate text-[12px] font-extrabold text-[var(--text-strong)]">{{ l.subject }}</span>
                            <span v-if="!l.read" class="h-2 w-2 flex-none rounded-full bg-[var(--blue-500)]"></span>
                        </span>
                        <span class="flex items-center justify-between text-[10px] text-[var(--text-muted)]">
                            <span class="truncate">{{ l.party }}</span>
                            <span dir="ltr">{{ l.number }}</span>
                        </span>
                        <span class="text-[9.5px] text-[var(--slate-400)]">{{ l.date }}</span>
                    </button>
                    <div v-if="list.length === 0" class="py-12 text-center text-xs text-[var(--text-muted)]">نامه‌ای نیست.</div>
                </div>
            </aside>

            <!-- detail / compose -->
            <section class="flex-1 overflow-y-auto p-5">
                <div v-if="!detail && !composing" class="grid h-full place-items-center text-sm text-[var(--text-muted)]">
                    یک نامه را انتخاب کنید یا نامه‌ای بنویسید.
                </div>

                <!-- detail -->
                <div v-else-if="detail" class="print-letter">
                    <div class="mb-4 flex items-start justify-between gap-3 border-b border-[var(--border-subtle)] pb-4">
                        <div>
                            <h2 class="text-base font-extrabold text-[var(--text-strong)]">{{ detail.subject }}</h2>
                            <div class="mt-1 text-[11px] text-[var(--text-muted)]">
                                شماره: <b dir="ltr">{{ detail.number }}</b> · {{ detail.date }}
                            </div>
                            <div class="mt-1 text-[11px] text-[var(--text-muted)]">
                                از: <b>{{ detail.from }}</b> — به: <b>{{ detail.to.join('، ') }}</b>
                                <template v-if="detail.cc.length"> — رونوشت: {{ detail.cc.join('، ') }}</template>
                            </div>
                        </div>
                        <div class="flex items-center gap-1.5 print:hidden">
                            <BookmarkButton kind="letter" :item-id="detail.id" :title="detail.subject" :url="`/letters?l=${detail.id}`" />
                            <Button size="sm" variant="outline" @click="startCompose('reply')"><Reply class="h-3.5 w-3.5" /> پاسخ</Button>
                            <Button size="sm" variant="outline" @click="startCompose('forward')"><Forward class="h-3.5 w-3.5" /> ارجاع</Button>
                            <Button size="sm" variant="outline" @click="printLetter"><Printer class="h-3.5 w-3.5" /> چاپ</Button>
                        </div>
                    </div>
                    <p class="whitespace-pre-line text-[13px] leading-8 text-[var(--text-body)]">{{ detail.body }}</p>
                </div>

                <!-- compose -->
                <form v-else class="flex max-w-xl flex-col gap-3" @submit.prevent="submit">
                    <h2 class="text-sm font-extrabold text-[var(--text-strong)]">نامه جدید</h2>
                    <div>
                        <label class="mb-1 block text-xs font-bold text-[var(--text-muted)]">گیرنده(ها)</label>
                        <div class="flex flex-wrap gap-1.5">
                            <button
                                v-for="c in coworkers.filter((x) => x.id !== me?.id)"
                                :key="c.id"
                                type="button"
                                class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-1 text-[11px] font-bold"
                                :style="{
                                    borderColor: form.to_ids.includes(c.id) ? 'var(--blue-400)' : 'var(--border-default)',
                                    background: form.to_ids.includes(c.id) ? 'var(--blue-50)' : '#fff',
                                }"
                                @click="toggleTo(c.id)"
                            >
                                <UserAvatar :initials="c.initials" :src="c.avatar_url" :color="c.avatar_color" :size="18" />
                                {{ c.name }}
                            </button>
                        </div>
                        <p v-if="form.errors.to_ids" class="mt-1 text-xs font-bold text-[var(--danger-500)]">حداقل یک گیرنده انتخاب کنید.</p>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-bold text-[var(--text-muted)]">موضوع</label>
                        <Input v-model="form.subject" required />
                        <p v-if="form.errors.subject" class="mt-1 text-xs font-bold text-[var(--danger-500)]">{{ form.errors.subject }}</p>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-bold text-[var(--text-muted)]">متن نامه</label>
                        <textarea
                            v-model="form.body"
                            rows="9"
                            required
                            class="w-full rounded-xl border border-[var(--border-default)] p-3 text-[12.5px] leading-7 outline-none focus:border-[var(--border-focus)]"
                        ></textarea>
                    </div>
                    <div class="flex gap-2">
                        <Button type="submit" :disabled="form.processing"><Send class="h-3.5 w-3.5" /> ارسال</Button>
                        <Button type="button" variant="outline" @click="composing = false">انصراف</Button>
                    </div>
                </form>
            </section>
        </div>
    </TaskworkLayout>
</template>

<style>
@media print {
    body * {
        visibility: hidden;
    }
    .print-letter,
    .print-letter * {
        visibility: visible;
    }
    .print-letter {
        position: absolute;
        inset: 0;
        padding: 2cm;
    }
}
</style>
