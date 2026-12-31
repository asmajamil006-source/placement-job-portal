<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Welcome');
});

Route::get('/dashboard', function (Request $request) {
    $user = $request->user();

    if ($user->role === 'employer') {
        return Inertia::render('Employer/Dashboard', [
            'stats' => [
                'published_jobs' => 0,
                'pending_jobs' => 0,
                'total_applicants' => 0,
                'shortlisted_count' => 0,
                'interview_count' => 0,
                'hired_count' => 0,
            ],
            'recentOpportunities' => [],
        ]);
    }

    return Inertia::render('Candidate/Dashboard', [
        'profile' => [],
        'statusCounts' => [
            'submitted' => 0,
            'shortlisted' => 0,
            'interview' => 0,
            'rejected' => 0,
            'hired' => 0,
        ],
        'recentApplications' => [],
    ]);
})->middleware(['auth', 'verified'])->name('dashboard');

require __DIR__.'/auth.php';
