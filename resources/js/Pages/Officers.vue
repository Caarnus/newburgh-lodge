<script setup>
import { computed, reactive } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';

defineProps({
    officers: { type: Array, default: () => [] },
});

const page = usePage();
const failedPhotos = reactive(new Set());

const canViewProfileLinks = computed(() => Boolean(
    page.props?.auth?.user
    && page.props?.can?.manage?.people?.details
));

const canManageAssignments = computed(() => Boolean(page.props?.can?.manage?.people?.updateRecords));
</script>

<template>
    <AppLayout title="Officers">
        <template #header>
            <h2 class="font-semibold text-xl leading-tight">
                Lodge Officers
            </h2>
        </template>
        <div class="py-12">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
                <div class="bg-surface-0 overflow-hidden shadow-xl sm:rounded-lg">
                    <div class="dark:bg-surface-900 dark:text-surface-200 font-sans">
                        <div class="max-w-3xl mx-auto space-y-4 p-6">
                            <div v-if="canManageAssignments" class="flex justify-end">
                                <Link
                                    :href="route('manage.member-directory.officers.edit')"
                                    class="inline-flex items-center rounded-lg border border-surface-300 px-3 py-2 text-sm font-medium text-surface-700 transition hover:bg-surface-50 dark:border-surface-700 dark:text-surface-100 dark:hover:bg-surface-800"
                                >
                                    Manage Assignments
                                </Link>
                            </div>
                            <ul class="mx-auto max-w-lg divide-y divide-surface-200 dark:divide-surface-700">
                                <li
                                    v-for="(officer, index) in officers"
                                    :key="officer.id"
                                    class="flex items-center gap-4 py-5 sm:gap-6"
                                    :class="{ 'flex-row-reverse text-right': index % 2 === 1 }"
                                >
                                    <div class="flex size-24 shrink-0 items-center justify-center overflow-hidden rounded-full bg-primary-50 text-primary-700 ring-1 ring-inset ring-black/10 sm:size-32 dark:bg-surface-800 dark:text-primary-300">
                                        <img
                                            v-if="officer.person && officer.photo_url && !failedPhotos.has(officer.photo_url)"
                                            :key="officer.photo_url"
                                            :src="officer.photo_url"
                                            alt=""
                                            class="size-full object-cover"
                                            @error="failedPhotos.add(officer.photo_url)"
                                        >
                                        <svg v-else aria-hidden="true" viewBox="0 0 100 100" class="size-3/4" fill="currentColor">
                                            <path d="M10 45 50 85 90 45" fill="none" stroke="currentColor" stroke-width="8" />
                                            <path d="M45 16 13 78 24 69 50 26 76 69 87 78 55 16Z" />
                                            <circle cx="50" cy="15" r="8" fill="none" stroke="currentColor" stroke-width="5" />
                                            <text x="50" y="63" text-anchor="middle" font-family="serif" font-weight="bold" font-size="26">G</text>
                                        </svg>
                                    </div>
                                    <div class="min-w-0 break-words">
                                        <h3 class="mb-1 text-sm font-medium text-surface-600 dark:text-surface-300">
                                            {{ officer.title }}
                                        </h3>
                                        <Link
                                            v-if="canViewProfileLinks && officer.person?.id"
                                            :href="route('manage.member-directory.people.show', { person: officer.person.id, from: 'all' })"
                                            class="text-lg font-semibold text-primary-700 hover:underline sm:text-xl dark:text-primary-300"
                                        >
                                            {{ officer.person.display_name }}
                                        </Link>
                                        <span v-else class="text-lg font-semibold sm:text-xl">{{ officer.person?.display_name || 'Open' }}</span>
                                    </div>
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
