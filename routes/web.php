<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\ForgotPasswordController;
use App\Http\Controllers\Admin\ResetPasswordController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\SettingsController;
use Illuminate\Support\Facades\Auth;
use App\Http\Controllers\Admin\PreferenceController;
use App\Http\Controllers\Admin\IngredientsController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\RecipeController;
use App\Http\Controllers\Admin\PreparationCardController;
use App\Http\Controllers\Admin\CourseController;
use App\Http\Controllers\Admin\ChapterController;
use App\Http\Controllers\Admin\LessonController;
use App\Http\Controllers\Admin\MCQController;
use App\Http\Controllers\Admin\OnboardingMasterController;
use App\Http\Controllers\Admin\PathwayController;
use App\Http\Controllers\Admin\ClientController;
use App\Http\Controllers\Admin\PlanPaymentController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\BroadcastNotificationController;
use App\Http\Controllers\Admin\ChatNotificationController;

/*
|--------------------------------------------------------------------------
| Admin Base Redirect
|--------------------------------------------------------------------------
*/
Route::get('/', function () {
    return Auth::check()
        ? redirect()->route('admin.dashboard')
        : redirect()->route('admin.login');
})->middleware('set.language');
Route::get('/send-test-mail', function () {
    \Illuminate\Support\Facades\Mail::raw('This is a test email from Laravel', function ($message) {
        $message->to('laraveldevsumay@gmail.com')
                ->subject('Test Mail from Spitmaan');
    });

    return 'Test email sent!';
});

//Customer ResetPassword
Route::get('/reset-password/{token}', [ResetPasswordController::class, 'showResetFormForCustomer'])->name('customer.password.reset')->middleware('set.language');
Route::post('/reset-password', [ResetPasswordController::class, 'resetCustomerPassword'])->name('customer.password.update')->middleware('set.language');


/*
|--------------------------------------------------------------------------
| Guest Routes (Admin Login)
|--------------------------------------------------------------------------
*/
Route::prefix('admin')->middleware(['guest', 'set.language'])->group(function () {
    Route::controller(AuthController::class)->group(function () {
        Route::get('/login', 'index')->name('admin.login');
        Route::post('/post-login', 'postLogin')->name('admin.login-post');

        //Forgot Password Routes
        Route::get('/forgot-password', [ForgotPasswordController::class, 'showLinkRequestForm'])->name('admin.password.request');
        Route::post('/forgot-password', [ForgotPasswordController::class, 'sendResetLinkEmail'])->name('admin.password.email');

        //Reset Password Routes
        Route::get('/reset-password/{token}', [ResetPasswordController::class, 'showResetForm'])->name('password.reset');
        Route::post('/reset-password', [ResetPasswordController::class, 'reset'])->name('admin.password.update');
    });
});

/*
|--------------------------------------------------------------------------
| Authenticated Routes (Admin Dashboard & Management)
|--------------------------------------------------------------------------
*/
// Service worker for coach browser push. Public: browsers re-fetch it without a page, and it holds public config only.
Route::get('admin/firebase-messaging-sw.js', [ChatNotificationController::class, 'serviceWorker'])->name('admin.chat.service-worker');

Route::prefix('admin')->name('admin.')->middleware(['admin.auth', 'set.language'])->group(function () {

    // Logout
    Route::get('/logout', [AuthController::class, 'logout'])->name('logout');

    //Change Password
    Route::get('/change-password', [AuthController::class, 'changePassword'])
    ->name('change-password');

    //Update Password
    Route::post('/change-password', [AuthController::class, 'updatePassword'])
        ->name('update-password');

    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    /*
    |--------------------------------------------------------------------------
    | Role Management
    |--------------------------------------------------------------------------
    */
    Route::prefix('roles')->group(function () {
        Route::get('/', [RoleController::class, 'index'])->name('roles');
        Route::get('/data', [RoleController::class, 'getRoles'])->name('roles.data');
        Route::get('/create', [RoleController::class, 'create'])->name('roles.create');
        Route::post('/store', [RoleController::class, 'store'])->name('roles.store');
        Route::get('/edit/{id}', [RoleController::class, 'edit'])->name('roles.edit');
        Route::put('/{id}', [RoleController::class, 'update'])->name('roles.update');
        Route::delete('/delete/{id}', [RoleController::class, 'delete'])->name('roles.delete');
        Route::put('/change-status/{uuid}', [RoleController::class, 'changeStatus'])->name('roles.change-status');

    });

    /*
    |--------------------------------------------------------------------------
    | User Management
    |--------------------------------------------------------------------------
    */
    Route::prefix('user')->group(function () {
        Route::get('/', [UserController::class, 'index'])->name('user');
        Route::get('/create', [UserController::class, 'create'])->name('user.create');
        Route::post('/store', [UserController::class, 'store'])->name('user.store');
        Route::get('/edit/{id}', [UserController::class, 'edit'])->name('user.edit');
        Route::put('/{id}', [UserController::class, 'update'])->name('user.update');
        Route::delete('/delete/{id}', [UserController::class, 'delete'])->name('user.delete');
        Route::put('/change-status/{uuid}', [UserController::class, 'changeStatus'])->name('user.change-status');
        Route::get('/get/{id}', [UserController::class, 'view'])->name('user.view');
        Route::post('/get-states', [UserController::class, 'getStates'])->name('user.get.states');
        Route::post('/get-cities', [UserController::class, 'getCities'])->name('user.get.cities');
        Route::post('/check-name-unique', [UserController::class, 'checkNameUnique'])->name('user.name-unique');
        Route::post('/check-email-unique', [UserController::class, 'checkEmailUnique'])->name('user.email-unique');
        Route::post('/check-mobile-unique', [UserController::class, 'checkMobileUnique'])->name('user.mobile-unique');
        Route::post('/check-user-name-unique', [UserController::class, 'checkUserNameUnique'])->name('user.user-name-unique');

        Route::get('/activity/{uuid}', [UserController::class, 'activity'])->name('user.activity');
        Route::get('/show-activity/{id}/changes',[UserController::class, 'changes'])->name('user.activity.changes');

        //Change Password
        Route::get('/change-password', [UserController::class, 'changePassword'])->name('user.change-password');
        Route::post('/update-password', [UserController::class, 'updatePassword'])->name('user.change-password.post');

        Route::post('/update-language', [UserController::class, 'updateLanguage'])->name('user.update-language');
    });
    /*

    /*
    |--------------------------------------------------------------------------
    | Settings Management
    |--------------------------------------------------------------------------
    */
    Route::prefix('settings')->group(function () {
        Route::get('/', [SettingsController::class, 'index'])->name('settings');
        Route::post('/update', [SettingsController::class, 'update'])->name('settings.update');
    });

    /*
    |--------------------------------------------------------------------------
    | Preference Management
    |--------------------------------------------------------------------------
    */
    Route::resource('preferences', PreferenceController::class);
    Route::put('preferences/change-status/{uuid}',[PreferenceController::class, 'changeStatus'])->name('preferences.change-status');

    /*
    |--------------------------------------------------------------------------
    | Onboarding Master Management
    |--------------------------------------------------------------------------
    */
    Route::resource('onboarding-masters', OnboardingMasterController::class);
    Route::put('onboarding-masters/change-status/{uuid}', [OnboardingMasterController::class, 'changeStatus'])->name('onboarding-masters.change-status');

    /*
    |--------------------------------------------------------------------------
    | Pathway Management
    |--------------------------------------------------------------------------
    */
    Route::resource('pathways', PathwayController::class);
    Route::put('pathways/change-status/{uuid}', [PathwayController::class, 'changeStatus'])->name('pathways.change-status');

    /*
    |--------------------------------------------------------------------------
    | Client Management (onboarding, trackers, plans, coach notes, chat)
    |--------------------------------------------------------------------------
    */
    Route::prefix('clients')->name('clients.')->controller(ClientController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/export', 'export')->name('export');
        Route::get('/{uuid}', 'show')->name('show');
        Route::post('/{uuid}/plans', 'storePlan')->name('plans.store');
        Route::put('/plans/{planUuid}', 'updatePlan')->name('plans.update');
        Route::put('/renewals/{renewalUuid}', 'updateRenewal')->name('renewals.update');
        Route::post('/{uuid}/notes', 'storeNote')->name('notes.store');
        Route::delete('/notes/{noteUuid}', 'destroyNote')->name('notes.destroy');
        Route::get('/{uuid}/chat', 'chatMessages')->name('chat.messages');
        Route::post('/{uuid}/chat', 'sendChat')->name('chat.send');
    });
    Route::post('chat/web-push-token', [ChatNotificationController::class, 'storeToken'])->name('chat.web-push-token');
    Route::prefix('clients')->name('clients.')->controller(PlanPaymentController::class)->group(function () {
        Route::post('/{uuid}/payments', 'store')->name('payments.store');
        Route::put('/payments/{paymentUuid}', 'update')->name('payments.update');
        Route::delete('/payments/{paymentUuid}', 'destroy')->name('payments.destroy');
    });

    /*
    |--------------------------------------------------------------------------
    | Broadcast Notifications (marketing offers / announcements to many clients)
    |--------------------------------------------------------------------------
    */
    Route::prefix('broadcast-notifications')->name('broadcast-notifications.')->controller(BroadcastNotificationController::class)->group(function () {
        Route::post('/recipients-count', 'recipientsCount')->name('recipients-count');
        Route::get('/search-clients', 'searchClients')->name('search-clients');
        Route::post('/{broadcastNotification}/send-now', 'sendNow')->name('send-now');
    });
    Route::resource('broadcast-notifications', BroadcastNotificationController::class);
});

