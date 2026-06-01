<script setup lang="ts">
import { reactive, watch } from 'vue';
import type { Contact, ContactInput } from '@/types';

const props = defineProps<{
    modelValue?: Contact | null;
    busy?: boolean;
}>();

const emit = defineEmits<{
    submit: [input: ContactInput];
    cancel: [];
}>();

const form = reactive<ContactInput>({
    name: '',
    email: '',
    phone: '',
    description: '',
});

// Hydrate when editing an existing contact.
watch(
    () => props.modelValue,
    (c) => {
        form.name = c?.name ?? '';
        form.email = c?.email ?? '';
        form.phone = c?.phone ?? '';
        form.description = c?.description ?? '';
    },
    { immediate: true }
);

function submit() {
    emit('submit', { ...form });
}
</script>

<template>
    <form class="space-y-3 rounded-lg border border-gray-200 bg-white p-4" @submit.prevent="submit">
        <h2 class="font-medium">{{ modelValue ? 'Edit contact' : 'New contact' }}</h2>
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
            <input v-model="form.name" placeholder="Name *" required
                class="rounded border border-gray-300 px-3 py-2" />
            <input v-model="form.email" type="email" placeholder="Email"
                class="rounded border border-gray-300 px-3 py-2" />
            <input v-model="form.phone" placeholder="Phone"
                class="rounded border border-gray-300 px-3 py-2" />
        </div>
        <textarea v-model="form.description" rows="3"
            placeholder="Free-text description (used for AI profile extraction)"
            class="w-full rounded border border-gray-300 px-3 py-2"></textarea>
        <div class="flex gap-2">
            <button type="submit" :disabled="busy"
                class="rounded bg-gray-900 px-4 py-2 text-sm text-white disabled:opacity-50">
                {{ modelValue ? 'Save' : 'Add contact' }}
            </button>
            <button v-if="modelValue" type="button" class="rounded px-4 py-2 text-sm text-gray-500"
                @click="emit('cancel')">
                Cancel
            </button>
        </div>
    </form>
</template>
