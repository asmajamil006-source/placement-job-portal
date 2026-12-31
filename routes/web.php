cd C:\Users\CZ\placement-job-portal
(
  echo ^<?php
  echo.
  echo use Illuminate\Http\Request;
  echo use Illuminate\Support\Facades\Route;
  echo use Inertia\Inertia;
  echo.
  echo Route::get('/', function ^(^) {
  echo     return Inertia::render('Welcome'^);
  echo }^);
  echo.
  echo Route::get('/dashboard', function ^(Request $request^) {
  echo     $user = $request-^>user(^);
  echo     if ^($user-^>role === 'employer'^) {
  echo         return Inertia::render('Employer/Dashboard', [
  echo             'stats' =^> ['published_jobs' =^> 0, 'pending_jobs' =^> 0, 'total_applicants' =^> 0, 'shortlisted_count' =^> 0, 'interview_count' =^> 0, 'hired_count' =^> 0],
  echo             'recentOpportunities' =^> [],
  echo         ]^);
  echo     }
  echo     return Inertia::render('Candidate/Dashboard', [
  echo         'profile' =^> [],
  echo         'statusCounts' =^> ['submitted' =^> 0, 'shortlisted' =^> 0, 'interview' =^> 0, 'rejected' =^> 0, 'hired' =^> 0],
  echo         'recentApplications' =^> [],
  echo     ]^);
  echo }^)-^>middleware^(['auth', 'verified']^)-^>name^('dashboard'^);
  echo.
  echo require __DIR__.'/auth.php';
) > routes\web.php
