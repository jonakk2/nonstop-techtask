<script setup lang="ts">
import type { Contact } from '@/types';

defineProps<{
    contact: Contact;
    extracting: boolean;
}>();

const emit = defineEmits<{
    edit: [];
    remove: [];
    extract: [];
}>();
</script>

<template>
    <div class="rounded-lg border border-gray-200 bg-white p-4">
        <div class="flex items-start justify-between">
            <div>
                <p class="font-medium">{{ contact.name }}</p>
                <p class="text-sm text-gray-500">
                    <span v-if="contact.email">{{ contact.email }}</span>
                    <span v-if="contact.phone"> · {{ contact.phone }}</span>
                </p>
            </div>
            <div class="flex gap-2 text-sm">
                <button class="text-gray-500 hover:underline" @click="emit('edit')">Edit</button>
                <button class="text-red-600 hover:underline" @click="emit('remove')">Delete</button>
            </div>
        </div>

        <p v-if="contact.description" class="mt-2 text-sm text-gray-700">{{ contact.description }}</p>

        <div class="mt-3 flex items-center gap-3">
            <button
                class="rounded bg-indigo-600 px-3 py-1.5 text-sm text-white disabled:opacity-50"
                :disabled="extracting || !contact.description"
                @click="emit('extract')"
            >
                {{ extracting ? 'Extracting…' : 'Extract profil' }}
            </button>
            <span v-if="!contact.description" class="text-xs text-gray-400">
                Add a description to enable extraction
            </span>
        </div>

        <!-- Extracted AI profile -->
        <dl v-if="contact.profile" class="mt-3 rounded bg-gray-50 p-3 text-sm">
            <div class="flex gap-2 py-0.5">
                <dt class="w-40 shrink-0 text-gray-500">Tech skills</dt>
                <dd>
                    <span v-if="contact.profile.techSkills.length" class="flex flex-wrap gap-1">
                        <span v-for="s in contact.profile.techSkills" :key="s"
                            class="rounded bg-indigo-100 px-2 py-0.5 text-xs text-indigo-800">{{ s }}</span>
                    </span>
                    <span v-else class="text-gray-400">—</span>
                </dd>
            </div>
            <div class="flex gap-2 py-0.5">
                <dt class="w-40 shrink-0 text-gray-500">Years of experience</dt>
                <dd>{{ contact.profile.yearsOfExperience ?? '—' }}</dd>
            </div>
            <div class="flex gap-2 py-0.5">
                <dt class="w-40 shrink-0 text-gray-500">Seniority</dt>
                <dd>{{ contact.profile.seniority ?? '—' }}</dd>
            </div>
            <div class="flex gap-2 py-0.5">
                <dt class="w-40 shrink-0 text-gray-500">Location preference</dt>
                <dd>{{ contact.profile.locationPreference ?? '—' }}</dd>
            </div>
        </dl>
    </div>
</template>
