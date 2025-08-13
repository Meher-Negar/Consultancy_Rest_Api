<?php

use App\Http\Controllers\API\EmailController;
use App\Http\Controllers\API\AdminDashboardController;
use App\Http\Controllers\API\CounsellorDashboardController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\API\UserAuthController;

use App\Http\Controllers\API\CountryController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\API\UserController;
use App\Http\Controllers\API\SettingController;
use App\Http\Controllers\FollowUpController;
use App\Models\FollowUp;
use Spatie\GoogleCalendar\Event;
use App\Http\Controllers\NotificationsController;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Log;
/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

Route::get('/', function () {
    return response()->json(['message' => 'Hello World', 'data' => null]);
});

// Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
//     return $request->user();
// });

Route::post('/register', [UserAuthController::class, 'register']);
Route::post('/login', [UserAuthController::class, 'login']);

// User profile and logout
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [UserAuthController::class, 'logout']);

    Route::post('/change-password', [UserAuthController::class, 'changePassword']);
    Route::get('/me', [UserAuthController::class, 'myProfile']);
    Route::put('/me', [UserController::class, 'editMyProfile']);
    Route::post('/create-user', [UserController::class, 'createUserByAdmin']);
    Route::put('/users/{id}', [UserController::class, 'editProfile']);
    Route::get('/users', [UserController::class, 'listUsers']);
    Route::get('/users/{id}', [UserController::class, 'showUser']);
    Route::delete('/users/{id}', [UserController::class, 'deleteUser']);
    Route::get('/filter-users', [UserController::class, 'filterUsers']);
    Route::get('/counsellors', [UserController::class, 'counsellorList']);
    // Counsellor dashboard cards
    Route::get('/counsellor/dashboard-cards', [CounsellorDashboardController::class, 'cards']);
    // Counsellor today's follow-ups
    Route::get('/counsellor/todays-follow-ups', [CounsellorDashboardController::class, 'todaysFollowUps']);
});

// Students
Route::middleware('auth:sanctum')->group(function () {
    Route::apiResource('students', StudentController::class);
    Route::apiResource('countries', CountryController::class);
    // ** Assign counsellor to a student **
    Route::post('/assign-counsellor/{student_id}', [StudentController::class, 'assign_counsellor']);
    // Admin dashboard cards
    Route::get('/admin/dashboard-cards', [AdminDashboardController::class, 'cards']);
    // Admin priority pie chart
    Route::get('/admin/priority-pie-chart', [AdminDashboardController::class, 'priorityPieChart']);
    // Admin counsellor performance table
    Route::get('/admin/counsellor-performance-table', [AdminDashboardController::class, 'counsellorPerformanceTable']);

    Route::get('/admin/country-wise-students', [AdminDashboardController::class, 'countryWiseStudents']);
});


// Send mail
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/email/send', [EmailController::class, 'sendEmail']);
});

// Settings Routes
Route::get('/settings', [SettingController::class, 'index']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/settings', [SettingController::class, 'upsert']);
    Route::delete('/settings/logo', [SettingController::class, 'deleteLogo']);
    // ** Google Calendar Credentials Settings **
    Route::get('/get-all-google-calendar-credentials', [SettingController::class, 'get_all_google_calendar_credentials']);
    Route::post('/create-google-calendar-credential', [SettingController::class, 'create_google_calendar_credential']);
    Route::post('/active-google-calendar-credential/{id}', [SettingController::class, 'set_active_google_calendar_credential']);
    // ** Email Credentials Settings **
    Route::get('/get-all-email-credentials', [SettingController::class, 'get_all_email_credentials']);
    Route::post('/create-email-credential', [SettingController::class, 'create_email_credential']);
    Route::post('/active-email-credential/{id}', [SettingController::class, 'set_active_email_credential']);
});

// ** Follow Up Routes **
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/create-follow-up', [FollowUpController::class, 'create_follow_up']);
    Route::get('/follow-ups', [FollowUpController::class, 'list']);
    Route::put('/follow-ups/{id}', [FollowUpController::class, 'edit']);
    Route::delete('/follow-ups/{id}', [FollowUpController::class, 'delete']);
    Route::get('/student-follow-up-history/{student_id}', [FollowUpController::class, 'get_student_follow_up_history']);
});

// ** Notification Routes **
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/get-user-notifications', [NotificationsController::class, 'get_user_notifications']);
    Route::post('/mark-notification-as-read/{notification_id}', [NotificationsController::class, 'mark_as_read']);
    Route::get('/get-unread-count', [NotificationsController::class, 'get_unread_count']);
    Route::post('/mark-all-notifications-as-read', [NotificationsController::class, 'mark_all_as_read']);
    Route::post('/create-test-notification', [NotificationsController::class, 'create_test_notification']);
});

Route::post('/broadcasting/auth', function (Request $request) {
    // Log::info('Broadcasting auth requested', [
    //     'user' => $request->user(),
    //     'headers' => $request->headers->all(),
    // ]);

    try {
        $result = Broadcast::auth($request);
        // Log::info('Broadcast auth success', ['result' => $result]);
        return $result;
    } catch (\Throwable $e) {
        // Log::error('Broadcast auth failed', [
        //     'message' => $e->getMessage(),
        //     'trace' => $e->getTraceAsString(),
        // ]);
        return response()->json(['error' => 'Broadcast Auth failed'], 500);
    }
})->middleware('auth:sanctum');
