<script setup>
import { computed } from 'vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';

const props = defineProps({
    stats: {
        type: Object,
        default: () => ({
            published_jobs: 0,
            pending_jobs: 0,
            total_applicants: 0,
            shortlisted_count: 0,
            interview_count: 0,
            hired_count: 0,
        }),
    },
    recentOpportunities: {
        type: Array,
        default: () => [],
    },
});

const funnelTotal = computed(() => {
    const s = props.stats ?? {};
    return (s.shortlisted_count ?? 0) + (s.interview_count ?? 0) + (s.hired_count ?? 0);
});
</script>

<template>
    <Head title="Employer Dashboard" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-xl font-semibold leading-tight text-gray-800">
                        Employer Dashboard
                    </h2>
                    <p class="text-sm text-gray-500">
                        Monitor job listings, applicant volume, and hiring funnel stages.
                    </p>
                </div>

                <Link
                    href="/opportunities/create"
                    class="inline-flex items-center justify-center rounded-md bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-800"
                >
                    Post Opportunity
                </Link>
            </div>
        </template>

        <!-- KPI Cards -->
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div class="rounded-lg bg-white p-5 shadow-sm border border-gray-100">
                <div class="text-xs font-medium uppercase text-gray-500">Published vs Pending Jobs</div>
                <div class="mt-2 text-2xl font-semibold text-gray-900">
                    {{ stats.published_jobs ?? 0 }}
                    <span class="text-sm font-normal text-gray-500">
                        / {{ stats.pending_jobs ?? 0 }} pending
                    </span>
                </div>
                <div class="mt-1 text-xs text-gray-500">Active listings vs awaiting review</div>
            </div>

            <div class="rounded-lg bg-white p-5 shadow-sm border border-gray-100">
                <div class="text-xs font-medium uppercase text-gray-500">Total Applicants</div>
                <div class="mt-2 text-2xl font-semibold text-gray-900">
                    {{ stats.total_applicants ?? 0 }}
                </div>
                <div class="mt-1 text-xs text-gray-500">Across all company opportunities</div>
            </div>

            <div class="rounded-lg bg-white p-5 shadow-sm border border-gray-100">
                <div class="text-xs font-medium uppercase text-gray-500">Shortlisted / Hired Funnel</div>
                <div class="mt-2 text-2xl font-semibold text-gray-900">
                    {{ stats.shortlisted_count ?? 0 }} → {{ stats.hired_count ?? 0 }}
                </div>
                <div class="mt-1 text-xs text-gray-500">
                    {{ stats.interview_count ?? 0 }} in interview · {{ funnelTotal }} advancing
                </div>
            </div>

            <div class="rounded-lg bg-white p-5 shadow-sm border border-gray-100">
                <div class="text-xs font-medium uppercase text-gray-500">Quick Action</div>
                <div class="mt-3">
                    <Link
                        href="/opportunities/create"
                        class="inline-flex w-full items-center justify-center rounded-md border border-slate-300 px-3 py-2 text-sm font-medium text-slate-800 hover:bg-slate-50"
                    >
                        + Post Opportunity
                    </Link>
                </div>
            </div>
        </div>

        <!-- Recent Opportunities Table / Mobile Cards -->
        <section class="rounded-lg bg-white p-5 shadow-sm border border-gray-100">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-base font-semibold text-gray-900">Recent Opportunities</h3>
                <Link href="/opportunities" class="text-sm font-medium text-slate-700 hover:underline">
                    Manage all
                </Link>
            </div>

            <div
                v-if="!recentOpportunities.length"
                class="rounded-md border border-dashed border-gray-200 p-6 text-center"
            >
                <p class="text-sm font-medium text-gray-800">No opportunities posted yet</p>
                <p class="mt-1 text-sm text-gray-500">
                    Publish your first role to start receiving candidate applications.
                </p>
                <Link
                    href="/opportunities/create"
                    class="mt-4 inline-flex items-center rounded-md bg-slate-900 px-3 py-1.5 text-sm font-medium text-white hover:bg-slate-800"
                >
                    Post Opportunity
                </Link>
            </div>

            <div v-else class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead>
                        <tr class="text-left text-xs font-medium uppercase text-gray-500">
                            <th class="py-2 pr-4">Role</th>
                            <th class="py-2 px-4">Status</th>
                            <th class="py-2 px-4">Applicants</th>
                            <th class="py-2 pl-4 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <tr v-for="job in recentOpportunities" :key="job.id">
                            <td class="py-3 pr-4 font-medium text-gray-900">{{ job.title }}</td>
                            <td class="py-3 px-4">
                                <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium capitalize text-slate-700">
                                    {{ job.status }}
                                </span>
                            </td>
                            <td class="py-3 px-4 text-gray-600">{{ job.applications_count ?? 0 }}</td>
                            <td class="py-3 pl-4 text-right">
                                <Link
                                    :href="`/opportunities/${job.id}`"
                                    class="text-sm font-medium text-slate-700 hover:underline"
                                >
                                    View
                                </Link>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>
    </AuthenticatedLayout>
</template>
