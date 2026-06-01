<script setup lang="ts">
import { ref } from 'vue';
import { AxiosError } from 'axios';
import { useContacts } from '@/composables/useContacts';
import type { Contact, ContactInput } from '@/types';
import ContactForm from '@/components/ContactForm.vue';
import ContactCard from '@/components/ContactCard.vue';

const { query, create, update, remove, extract } = useContacts();

const editing = ref<Contact | null>(null);
const extractingId = ref<number | null>(null);
const errorMsg = ref<string | null>(null);

async function onSubmit(input: ContactInput) {
    errorMsg.value = null;
    try {
        if (editing.value) {
            await update.mutateAsync({ id: editing.value.id, input });
            editing.value = null;
        } else {
            await create.mutateAsync(input);
        }
    } catch (e) {
        errorMsg.value = (e as AxiosError<{ message?: string }>).response?.data?.message ?? 'Save failed.';
    }
}

async function onExtract(contact: Contact) {
    errorMsg.value = null;
    extractingId.value = contact.id;
    try {
        await extract.mutateAsync(contact.id);
    } catch (e) {
        errorMsg.value =
            (e as AxiosError<{ message?: string }>).response?.data?.message ?? 'Extraction failed.';
    } finally {
        extractingId.value = null;
    }
}

async function onRemove(contact: Contact) {
    if (confirm(`Delete ${contact.name}?`)) {
        await remove.mutateAsync(contact.id);
    }
}
</script>

<template>
    <div class="space-y-6">
        <ContactForm
            :model-value="editing"
            :busy="create.isPending.value || update.isPending.value"
            @submit="onSubmit"
            @cancel="editing = null"
        />

        <p v-if="errorMsg" class="rounded bg-red-50 px-3 py-2 text-sm text-red-700">{{ errorMsg }}</p>

        <div v-if="query.isPending.value" class="text-gray-400">Loading contacts…</div>
        <div v-else-if="query.isError.value" class="text-red-600">Failed to load contacts.</div>
        <div v-else-if="query.data.value?.length" class="space-y-3">
            <ContactCard
                v-for="c in query.data.value"
                :key="c.id"
                :contact="c"
                :extracting="extractingId === c.id"
                @edit="editing = c"
                @remove="onRemove(c)"
                @extract="onExtract(c)"
            />
        </div>
        <p v-else class="text-gray-400">No contacts yet. Add your first one above.</p>
    </div>
</template>
