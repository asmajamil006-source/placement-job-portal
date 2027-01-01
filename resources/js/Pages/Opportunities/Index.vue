<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head } from '@inertiajs/vue3';

defineProps({
    opportunities: {
        type: Array,
        default: () => [],
    },
});
</script>

<template>
    <Head title="Opportunities" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold leading-tight text-gray-800">
                Opportunities
            </h2>
        </template>

        <div class="py-8">
            <div class="mx-auto max-w-5xl sm:px-6 lg:px-8">
                <div class="rounded-lg bg-white p-6 shadow">
                    <p v-if="!opportunities.length" class="text-sm text-gray-600">
                        No opportunities available right now.
                    </p>
                    <ul v-else class="divide-y divide-gray-200">
                        <li v-for="item in opportunities" :key="item.id" class="py-3">
                            {{ item.title ?? item }}
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
