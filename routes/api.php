<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CompanyApiController;
use App\Http\Controllers\Api\CityApiController;
use App\Http\Controllers\Api\DocumentsApiController;
use App\Http\Controllers\Api\ForgotPasswordApiController;
use App\Http\Controllers\Api\FormsApiController;
use App\Http\Controllers\Api\NoticeBoardApiController;
use App\Http\Controllers\Api\PostEscApiController;
use App\Http\Controllers\Api\ReportsApiController;
use App\Http\Controllers\Api\NumberApiController;
use App\Http\Controllers\Api\OfferLetterApiController;
use App\Http\Controllers\Api\PanicApiController;
use App\Http\Controllers\Api\OpenShiftApiController;
use App\Http\Controllers\Api\CheckPointsApiController;
use App\Http\Controllers\Api\AvailabilityApiController;
use App\Http\Controllers\Api\AttendanceApiController;
use App\Http\Controllers\Api\OrientationApiController;
use App\Http\Controllers\Api\PaySlipApiController;
use App\Http\Controllers\Api\PolicyApiController;
use App\Http\Controllers\Api\RunSheetApiController;
use App\Http\Controllers\Api\ScheduleApiController;
use App\Http\Controllers\Api\SettingsApiController;
use App\Http\Controllers\Api\ShiftApiController;
use App\Http\Controllers\Api\SiteApiController;
use App\Http\Controllers\Api\SiteTourItemApiController;
use App\Http\Controllers\Api\TagsApiController;
use App\Http\Controllers\Api\TaxDocsApiController;
use App\Http\Controllers\Api\TimeClockApiController;
use App\Http\Controllers\Api\TimeClockController;
use App\Http\Controllers\Api\UserApiController;
use App\Http\Controllers\Api\WeeklyRunSheetApiController;
use App\Http\Controllers\Api\DispatchApiController;
use App\Http\Controllers\CompanyController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::post('register', [AuthController::class, 'register']);
Route::post('login', [AuthController::class, 'login']);

// Forgot Password Flow
Route::post('forgot-password', [ForgotPasswordApiController::class, 'forgotPassword']);
Route::post('verify-otp', [ForgotPasswordApiController::class, 'verifyOtp']);
Route::post('reset-password', [ForgotPasswordApiController::class, 'resetPassword']);

Route::middleware('auth:api')->group(function () {

    Route::group(['prefix' => '/user'], function () {
        Route::get('/', [UserApiController::class, 'user']);
        Route::get('/profile', [UserApiController::class, 'profile']);
        Route::post('/update', [UserApiController::class, 'userUpdate']);
        Route::post('/profile-picture', [UserApiController::class, 'uploadProfilePicture']);
    });

    Route::group(['prefix' => '/company'], function () {
        Route::get('/', [CompanyApiController::class, 'index']);
    });

    Route::group(['prefix' => '/cities'], function () {
        Route::get('/', [CityApiController::class, 'index']);
    });

    Route::group(['prefix' => '/sites'], function () {
        Route::get('/', [SiteApiController::class, 'index']);
        Route::get('/user', [SiteApiController::class, 'userSites']);
        Route::post('/scan', [SiteApiController::class, 'storeScan']);
    });

    Route::group(['prefix' => '/site-tour-items'], function () {
        Route::get('/user', [SiteTourItemApiController::class, 'userSiteTourItems']);
        Route::post('/scan', [SiteTourItemApiController::class, 'storeScan']);
    });

    Route::group(['prefix' => '/run-sheets'], function () {
        Route::get('/', [RunSheetApiController::class, 'index']);
        Route::post('/scan', [RunSheetApiController::class, 'storeScan']);
        Route::post('/finish', [RunSheetApiController::class, 'finishRunSheets']);
        Route::get('/weekly', [WeeklyRunSheetApiController::class, 'index']);
        Route::get('/user', [WeeklyRunSheetApiController::class, 'userRunSheets']);
        Route::post('/weekly/scan', [WeeklyRunSheetApiController::class, 'storeScan']);
    });

    Route::group(['prefix' => '/check-points'], function () {
        Route::get('/', [CheckPointsApiController::class, 'index']);
    });

    Route::group(['prefix' => '/numbers'], function () {
        Route::get('/', [NumberApiController::class, 'index']);
    });

    Route::group(['prefix' => '/schedules'], function () {
        Route::get('/', [ScheduleApiController::class, 'index']);
    });

    Route::group(['prefix' => '/shifts'], function () {
        Route::get('/', [ShiftApiController::class, 'userShifts']);
        Route::get('/active', [ShiftApiController::class, 'activeShift']);
        Route::get('/{id}', [ShiftApiController::class, 'index']);
        Route::get('/{id}/reject', [ShiftApiController::class, 'rejectShift']);
    });

    Route::group(['prefix' => '/panic'], function () {
        Route::get('/', [PanicApiController::class, 'panicNotifications']);
    });

    Route::group(['prefix' => '/notice-board'], function () {
        Route::get('/', [NoticeBoardApiController::class, 'index']);
    });

    Route::group(['prefix' => '/dispatches'], function () {
        Route::get('/getUserDispatches', [DispatchApiController::class, 'index']);
        Route::post('/{id}/submit', [DispatchApiController::class, 'submit']);
    });

    Route::group(['prefix' => '/post-esc'], function () {
        Route::get('/', [PostEscApiController::class, 'index']);
    });

    Route::group(['prefix' => '/forms'], function () {
        Route::group(['prefix' => '/assessments'], function () {
            Route::post('/store', [FormsApiController::class, 'storeUserAssessments']);
        });
        Route::group(['prefix' => '/daily-vehicle-checklist'], function () {
            Route::post('/store', [FormsApiController::class, 'storeDailyVehicleChecklist']);
        });
        Route::group(['prefix' => '/shift-adjustment'], function () {
            Route::post('/store', [FormsApiController::class, 'storeShiftAdjustmentForm']);
        });
        Route::group(['prefix' => '/request-form'], function () {
            Route::post('/store', [FormsApiController::class, 'storeRequestForm']);
        });
    });

    Route::group(['prefix' => '/reports'], function () {
        Route::group(['prefix' => '/security-guard-disciplinary-form'], function () {
            Route::post('/store', [ReportsApiController::class, 'storeSecurityGuardDisciplinaryForm']);
        });

        Route::group(['prefix' => '/incident-report-form'], function () {
            Route::post('/store', [ReportsApiController::class, 'storeIncidentReportForm']);
        });

        Route::group(['prefix' => '/general-report-form'], function () {
            Route::post('/store', [ReportsApiController::class, 'storeGeneralReportForm']);
        });

        Route::group(['prefix' => '/daily-shift-report-form'], function () {
            Route::post('/store', [ReportsApiController::class, 'storeDailyShiftReportForm']);
        });

        Route::group(['prefix' => '/fire-watch'], function () {
            Route::post('/store', [ReportsApiController::class, 'storeFireWatchReport']);
        });
    });

    Route::group(['prefix' => '/settings'], function () {
        Route::post('/password-update', [SettingsApiController::class, 'passwordUpdate']);
    });

    Route::group(['prefix' => '/documents'], function () {
        Route::post('/upload', [DocumentsApiController::class, 'documentsUpload']);
    });

    Route::group(['prefix' => '/offer-letter'], function () {
        Route::group(['prefix' => '/user'], function () {
            Route::get('/', [OfferLetterApiController::class, 'getUserOfferLetter']);
            Route::post('/accepted', [OfferLetterApiController::class, 'acceptedOfferLetter']);
        });
    });

    Route::group(['prefix' => '/pay-slips'], function () {
        Route::get('/user', [PaySlipApiController::class, 'getUserPaySlips']);
    });

    Route::group(['prefix' => '/tax-docs'], function () {
        Route::get('/', [TaxDocsApiController::class, 'getUserTaxDocs']);
        Route::post('/submit', [TaxDocsApiController::class, 'submitUserTaxDocs']);
    });

    Route::group(['prefix' => '/nfc-tags'], function () {
        Route::get('/', [TagsApiController::class, 'index']);
        Route::get('/{site_id}', [TagsApiController::class, 'siteTags']);
        Route::get('/checkSiteTags/{site_id}', [TagsApiController::class, 'checkSiteTags']);
        Route::get('/check/points', [TagsApiController::class, 'checkPoints']);
    });

    Route::group(['prefix' => '/time-clock'], function () {
        Route::get('/', [TimeClockApiController::class, 'index']);
        Route::post('/store', [TimeClockApiController::class, 'store']);
    });

    Route::group(['prefix' => '/policies'], function () {
        Route::get('/', [PolicyApiController::class, 'index']);
        Route::post('/signedPolicy', [PolicyApiController::class, 'signedPolicy']);
    });

    Route::group(['prefix' => '/orientations'], function () {
        Route::get('/', [OrientationApiController::class, 'index']);
        Route::post('/submit-quiz', [OrientationApiController::class, 'submitQuiz']);
        Route::post('/signedOrientation', [OrientationApiController::class, 'signedOrientation']);
    });

    Route::group(['prefix' => '/open-shifts'], function () {
        Route::get('/', [OpenShiftApiController::class, 'index']);
        Route::post('/{id}/claim', [OpenShiftApiController::class, 'claim']);
        Route::get('/my-claims', [OpenShiftApiController::class, 'myClaims']);
    });

    Route::group(['prefix' => '/availabilities'], function () {
        Route::get('/', [AvailabilityApiController::class, 'index']);
        Route::get('/week', [AvailabilityApiController::class, 'week']);
        Route::post('/week/store', [AvailabilityApiController::class, 'storeWeek']);
        Route::post('/week/update', [AvailabilityApiController::class, 'updateWeek']);
        Route::post('/week/delete', [AvailabilityApiController::class, 'destroyWeek']);
        Route::post('/store', [AvailabilityApiController::class, 'store']);
        Route::post('/update/{id}', [AvailabilityApiController::class, 'update']);
        Route::get('/delete/{id}', [AvailabilityApiController::class, 'destroy']);
    });

    Route::group(['prefix' => '/attendance'], function () {
        Route::post('/clock-in', [AttendanceApiController::class, 'clockIn']);
        Route::post('/clock-out', [AttendanceApiController::class, 'clockOut']);
    });
});

// Route::get('/user', function (Request $request) {
//     return $request->user();
// })->middleware('auth:sanctum');
