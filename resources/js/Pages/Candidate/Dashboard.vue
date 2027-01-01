<script setup>
import { computed } from 'vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';

const props = defineProps({
    profile: {
        type: Object,
        default: () => ({}),
    },
    statusCounts: {
        type: Object,
        default: () => ({
            submitted: 0,
            shortlisted: 0,
            interview: 0,
            rejected: 0,
            hired: 0,
        }),
    },
    recentApplications: {
        type: Array,
        default: () => [],
    },
});

const completenessPercent = computed(() => {
    const fields = ['headline', 'bio', 'location', 'resume_url'];
    const filled = fields.filter((key) => Boolean(props.profile?.[key])).length;
    const hasYears =
        props.profile?.experience_years !== null &&
        props.profile?.experience_years !== undefined;
    const total = fields.length + 1;
    const score = filled + (hasYears ? 1 : 0);

    return Math.round((score / total) * 100);
});

const activeCount = computed(() => {
    const c = props.statusCounts ?? {};
    return (c.submitted ?? 0) + (c.shortlisted ?? 0) + (c.interview ?? 0);
});
</script>

<template>
    <Head title="Candidate Dashboard" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-xl font-semibold leading-tight text-gray-800">
                        Candidate Dashboard
                    </h2>
                    <p class="text-sm text-gray-500">
                        Track your profile readiness and application progress.
                    </p>
                </div>

                <Link
                    href="/opportunities"
                    class="inline-flex items-center justify-center rounded-md bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-800"
                >
                    Browse Active Opportunities
                </Link>
            </div>
        </template>

        <!-- Summary Cards -->
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div class="rounded-lg bg-white p-5 shadow-sm border border-gray-100">
                <div class="text-xs font-medium uppercase text-gray-500">Profile Completeness</div>
                <div class="mt-2 text-2xl font-semibold text-gray-900">{{ completenessPercent }}%</div>
                <div class="mt-3 h-2 w-full overflow-hidden rounded-full bg-gray-100">
                    <div
                        class="h-full bg-slate-900 transition-all"
                        :style="{ width: `${completenessPercent}%` }"
                    />
                </div>
            </div>

            <div class="rounded-lg bg-white p-5 shadow-sm border border-gray-100">
                <div class="text-xs font-medium uppercase text-gray-500">Active Applications</div>
                <div class="mt-2 text-2xl font-semibold text-gray-900">{{ activeCount }}</div>
                <div class="mt-1 text-xs text-gray-500">Submitted, shortlisted, or in interview</div>
            </div>

            <div class="rounded-lg bg-white p-5 shadow-sm border border-gray-100">
                <div class="text-xs font-medium uppercase text-gray-500">Shortlisted / Interview</div>
                <div class="mt-2 text-2xl font-semibold text-gray-900">
                    {{ (statusCounts.shortlisted ?? 0) + (statusCounts.interview ?? 0) }}
                </div>
                <div class="mt-1 text-xs text-gray-500">
                    {{ statusCounts.shortlisted ?? 0 }} shortlisted · {{ statusCounts.interview ?? 0 }} interview
                </div>
            </div>

            <div class="rounded-lg bg-white p-5 shadow-sm border border-gray-100">
                <div class="text-xs font-medium uppercase text-gray-500">Hired</div>
                <div class="mt-2 text-2xl font-semibold text-gray-900">{{ statusCounts.hired ?? 0 }}</div>
                <div class="mt-1 text-xs text-gray-500">
                    {{ statusCounts.rejected ?? 0 }} closed / not selected
                </div>
            </div>
        </div>

        <!-- Recent Application Status Timeline -->
        <section class="rounded-lg bg-white p-5 shadow-sm border border-gray-100">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-base font-semibold text-gray-900">Recent Application Timeline</h3>
                <Link :href="route('profile.edit')" class="text-sm font-medium text-slate-700 hover:underline">
                    Update profile
                </Link>
            </div>

            <div
                v-if="!recentApplications.length"
                class="rounded-md border border-dashed border-gray-200 p-6 text-center"
            >
                <p class="text-sm font-medium text-gray-800">No applications yet</p>
                <p class="mt-1 text-sm text-gray-500">
                    Start applying to open roles to see status updates here.
                </p>
                <Link
                    href="/opportunities"
                    class="mt-4 inline-flex items-center rounded-md border border-gray-300 px-3 py-1.5 text-sm font-medium text-gray-700 hover:bg-gray-50"
                >
                    View opportunities
                </Link>
            </div>

            <ol v-else class="relative border-l border-gray-200 ml-3 space-y-5">
                <li v-for="app in recentApplications" :key="app.id" class="ml-6">
                    <span
                        class="absolute -left-1.5 mt-1.5 h-3 w-3 rounded-full bg-slate-900 ring-4 ring-white"
                    />
                    <div class="flex flex-col gap-1 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <p class="text-sm font-semibold text-gray-900">{{ app.opportunity_title }}</p>
                            <p class="text-xs text-gray-500">{{ app?.company_name ?? 'Company' }}</p>
                        </div>
                        <span class="w-fit rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium capitalize text-slate-700">
                            {{ app.status }}
                        </span>
                    </div>
                    <p v-if="app.updated_at" class="mt-1 text-xs text-gray-400">
                        Updated {{ app.updated_at }}
                    </p>
                </li>
            </ol>
        </section>
    </AuthenticatedLayout>
</template>
