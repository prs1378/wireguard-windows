<script setup lang="ts">
// Thin wrapper around vue3-persian-datetime-picker: the model value stays
// Gregorian (what the API stores) while the popup displays Jalali.
import DatePicker from 'vue3-persian-datetime-picker';

const props = withDefaults(
    defineProps<{
        modelValue: string | null;
        type?: 'date' | 'datetime';
        placeholder?: string;
    }>(),
    { type: 'date', placeholder: 'انتخاب تاریخ' },
);

const emit = defineEmits<{ (e: 'update:modelValue', value: string | null): void }>();

const format = props.type === 'datetime' ? 'YYYY-MM-DD HH:mm' : 'YYYY-MM-DD';
const displayFormat = props.type === 'datetime' ? 'jYYYY/jMM/jDD - HH:mm' : 'jYYYY/jMM/jDD';
</script>

<template>
    <DatePicker
        :model-value="modelValue ?? ''"
        :type="type"
        :format="format"
        :display-format="displayFormat"
        :placeholder="placeholder"
        color="var(--blue-500)"
        clearable
        auto-submit
        :editable="false"
        input-class="h-9 w-full rounded-lg border border-[var(--border-default)] bg-white px-3 text-xs font-semibold text-[var(--text-body)] outline-none focus:border-[var(--border-focus)]"
        @update:model-value="(v: string) => emit('update:modelValue', v || null)"
    />
</template>
