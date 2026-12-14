<?php

use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BillingController;
use App\Http\Controllers\ContactInquiryController;
use App\Http\Controllers\ContainerController;
use App\Http\Controllers\ContainerDepositController;
use App\Http\Controllers\CustomsEntryController;
use App\Http\Controllers\CustomsEntryRequirementController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\EmployeeDeductionController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\FaceEnrollmentController;
use App\Http\Controllers\HrEmployeeController;
use App\Http\Controllers\ImportController;
use App\Http\Controllers\KioskAttendanceController;
use App\Http\Controllers\LiquidationController;
use App\Http\Controllers\MasterDataController;
use App\Http\Controllers\PayrollController;
use App\Http\Controllers\PublicSiteController;
use App\Http\Controllers\RateController;
use App\Http\Controllers\ReleasingBatchController;
use App\Http\Controllers\ReleasingBudgetController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ShipmentController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PublicSiteController::class, 'home'])->name('site.home');
Route::get('/about', [PublicSiteController::class, 'about'])->name('site.about');
Route::get('/services', [PublicSiteController::class, 'services'])->name('site.services');
Route::get('/contact', [PublicSiteController::class, 'contact'])->name('site.contact');
Route::post('/contact', [PublicSiteController::class, 'sendContact'])->middleware('throttle:5,1')->name('site.contact.send');
Route::get('/attendance-kiosk', [KioskAttendanceController::class, 'show'])->name('attendance-kiosk.show');
Route::post('/attendance-kiosk/verify', [KioskAttendanceController::class, 'verify'])->middleware('throttle:10,1')->name('attendance-kiosk.verify');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1')->name('login.attempt');
});
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->middleware('permission:dashboard.view')->name('dashboard');

    Route::get('shipments', [ShipmentController::class, 'index'])->middleware('permission:shipments.view')->name('shipments.index');
    Route::get('shipments/create', [ShipmentController::class, 'create'])->middleware('permission:shipments.*')->name('shipments.create');
    Route::post('shipments', [ShipmentController::class, 'store'])->middleware('permission:shipments.*')->name('shipments.store');
    Route::get('shipments/{shipment}', [ShipmentController::class, 'show'])->middleware('permission:shipments.view')->name('shipments.show');
    Route::get('shipments/{shipment}/edit', [ShipmentController::class, 'edit'])->middleware('permission:shipments.*')->name('shipments.edit');
    Route::put('shipments/{shipment}', [ShipmentController::class, 'update'])->middleware('permission:shipments.*')->name('shipments.update');
    Route::delete('shipments/{shipment}', [ShipmentController::class, 'destroy'])->middleware('permission:shipments.*')->name('shipments.destroy');

    Route::get('customs-entries', [CustomsEntryController::class, 'index'])->middleware('permission:customs.view')->name('customs-entries.index');
    Route::get('customs-entries/create', [CustomsEntryController::class, 'create'])->middleware('permission:customs.*')->name('customs-entries.create');
    Route::post('customs-entries', [CustomsEntryController::class, 'store'])->middleware('permission:customs.*')->name('customs-entries.store');
    Route::get('customs-entries/{customs_entry}', [CustomsEntryController::class, 'show'])->middleware('permission:customs.view')->name('customs-entries.show');
    Route::get('customs-entries/{customs_entry}/edit', [CustomsEntryController::class, 'edit'])->middleware('permission:customs.*')->name('customs-entries.edit');
    Route::put('customs-entries/{customs_entry}', [CustomsEntryController::class, 'update'])->middleware('permission:customs.*')->name('customs-entries.update');
    Route::delete('customs-entries/{customs_entry}', [CustomsEntryController::class, 'destroy'])->middleware('permission:customs.*')->name('customs-entries.destroy');
    Route::post('customs-entries/{customs_entry}/stage', [CustomsEntryController::class, 'advanceStage'])->middleware('permission:customs.*')->name('customs-entries.stage');
    Route::post('customs-entries/{customs_entry}/requirements', [CustomsEntryRequirementController::class, 'store'])->middleware('permission:customs.*')->name('customs-entries.requirements.store');
    Route::patch('customs-entries/{customs_entry}/requirements/{requirement}', [CustomsEntryRequirementController::class, 'update'])->middleware('permission:customs.*')->name('customs-entries.requirements.update');

    Route::get('containers', [ContainerController::class, 'index'])->middleware('permission:containers.view')->name('containers.index');
    Route::get('containers/create', [ContainerController::class, 'create'])->middleware('permission:containers.*')->name('containers.create');
    Route::post('containers', [ContainerController::class, 'store'])->middleware('permission:containers.*')->name('containers.store');
    Route::get('containers/{container}/edit', [ContainerController::class, 'edit'])->middleware('permission:containers.*')->name('containers.edit');
    Route::put('containers/{container}', [ContainerController::class, 'update'])->middleware('permission:containers.*')->name('containers.update');
    Route::delete('containers/{container}', [ContainerController::class, 'destroy'])->middleware('permission:containers.*')->name('containers.destroy');

    Route::get('budgets', [ReleasingBudgetController::class, 'index'])->middleware('permission:budgets.view')->name('budgets.index');
    Route::get('budgets/create', [ReleasingBudgetController::class, 'create'])->middleware('permission:budgets.create')->name('budgets.create');
    Route::post('budgets', [ReleasingBudgetController::class, 'store'])->middleware('permission:budgets.create')->name('budgets.store');
    Route::get('budgets/{budget}', [ReleasingBudgetController::class, 'show'])->middleware('permission:budgets.view')->name('budgets.show');
    Route::post('budgets/{budget}/lines', [ReleasingBudgetController::class, 'addLine'])->middleware('permission:budgets.edit')->name('budgets.lines.store');
    Route::delete('budgets/{budget}/lines/{line}', [ReleasingBudgetController::class, 'deleteLine'])->middleware('permission:budgets.edit')->name('budgets.lines.destroy');
    Route::post('budgets/{budget}/submit', [ReleasingBudgetController::class, 'submit'])->middleware('permission:budgets.edit')->name('budgets.submit');
    Route::post('budgets/{budget}/approve', [ReleasingBudgetController::class, 'approve'])->middleware('permission:budgets.approve')->name('budgets.approve');
    Route::post('budgets/{budget}/return-for-correction', [ReleasingBudgetController::class, 'returnForCorrection'])->middleware('permission:budgets.approve')->name('budgets.return-for-correction');
    Route::post('budgets/{budget}/reject', [ReleasingBudgetController::class, 'reject'])->middleware('permission:budgets.approve')->name('budgets.reject');
    Route::post('budgets/{budget}/disbursements', [ReleasingBudgetController::class, 'disburse'])->middleware('permission:budgets.disburse')->name('budgets.disburse');

    Route::get('rates', [RateController::class, 'index'])->middleware('permission:rates.view')->name('rates.index');
    Route::get('rates/create', [RateController::class, 'create'])->middleware('permission:rates.*')->name('rates.create');
    Route::post('rates', [RateController::class, 'store'])->middleware('permission:rates.*')->name('rates.store');
    Route::get('rates/{rate}/edit', [RateController::class, 'edit'])->middleware('permission:rates.*')->name('rates.edit');
    Route::put('rates/{rate}', [RateController::class, 'update'])->middleware('permission:rates.*')->name('rates.update');
    Route::delete('rates/{rate}', [RateController::class, 'destroy'])->middleware('permission:rates.*')->name('rates.destroy');

    Route::get('releasing-batches', [ReleasingBatchController::class, 'index'])->middleware('permission:batches.view')->name('releasing-batches.index');
    Route::get('releasing-batches/create', [ReleasingBatchController::class, 'create'])->middleware('permission:batches.*')->name('releasing-batches.create');
    Route::post('releasing-batches', [ReleasingBatchController::class, 'store'])->middleware('permission:batches.*')->name('releasing-batches.store');
    Route::get('releasing-batches/{batch}', [ReleasingBatchController::class, 'show'])->middleware('permission:batches.view')->name('releasing-batches.show');
    Route::get('releasing-batches/{batch}/edit', [ReleasingBatchController::class, 'edit'])->middleware('permission:batches.*')->name('releasing-batches.edit');
    Route::put('releasing-batches/{batch}', [ReleasingBatchController::class, 'update'])->middleware('permission:batches.*')->name('releasing-batches.update');
    Route::delete('releasing-batches/{batch}', [ReleasingBatchController::class, 'destroy'])->middleware('permission:batches.*')->name('releasing-batches.destroy');
    Route::post('releasing-batches/{batch}/entries', [ReleasingBatchController::class, 'syncEntries'])->middleware('permission:batches.*')->name('releasing-batches.entries');

    Route::get('expenses', [ExpenseController::class, 'index'])->middleware('permission:expenses.view')->name('expenses.index');
    Route::get('expenses/create', [ExpenseController::class, 'create'])->middleware('permission:expenses.*')->name('expenses.create');
    Route::post('expenses', [ExpenseController::class, 'store'])->middleware('permission:expenses.*')->name('expenses.store');
    Route::get('expenses/{expense}/edit', [ExpenseController::class, 'edit'])->middleware('permission:expenses.*')->name('expenses.edit');
    Route::put('expenses/{expense}', [ExpenseController::class, 'update'])->middleware('permission:expenses.*')->name('expenses.update');
    Route::delete('expenses/{expense}', [ExpenseController::class, 'destroy'])->middleware('permission:expenses.*')->name('expenses.destroy');

    Route::get('liquidations', [LiquidationController::class, 'index'])->middleware('permission:liquidations.view')->name('liquidations.index');
    Route::get('liquidations/{budget}', [LiquidationController::class, 'show'])->middleware('permission:liquidations.view')->name('liquidations.show');
    Route::post('liquidations/{budget}', [LiquidationController::class, 'update'])->middleware('permission:liquidations.*')->name('liquidations.update');
    Route::post('liquidations/{budget}/settlements/{type}', [LiquidationController::class, 'settle'])->whereIn('type', ['reimbursement', 'cash-return'])->middleware('permission:liquidations.*')->name('liquidations.settle');

    Route::get('container-deposits', [ContainerDepositController::class, 'index'])->middleware('permission:deposits.view')->name('container-deposits.index');
    Route::get('container-deposits/create', [ContainerDepositController::class, 'create'])->middleware('permission:deposits.*')->name('container-deposits.create');
    Route::post('container-deposits', [ContainerDepositController::class, 'store'])->middleware('permission:deposits.*')->name('container-deposits.store');
    Route::get('container-deposits/{deposit}/edit', [ContainerDepositController::class, 'edit'])->middleware('permission:deposits.*')->name('container-deposits.edit');
    Route::put('container-deposits/{deposit}', [ContainerDepositController::class, 'update'])->middleware('permission:deposits.*')->name('container-deposits.update');
    Route::delete('container-deposits/{deposit}', [ContainerDepositController::class, 'destroy'])->middleware('permission:deposits.*')->name('container-deposits.destroy');
    Route::post('container-deposits/{deposit}/status', [ContainerDepositController::class, 'status'])->middleware('permission:deposits.*')->name('container-deposits.status');

    Route::get('billings', [BillingController::class, 'index'])->middleware('permission:billings.view')->name('billings.index');
    Route::get('billings/create', [BillingController::class, 'create'])->middleware('permission:billings.*')->name('billings.create');
    Route::post('billings', [BillingController::class, 'store'])->middleware('permission:billings.*')->name('billings.store');
    Route::get('billings/{billing}/edit', [BillingController::class, 'edit'])->middleware('permission:billings.*')->name('billings.edit');
    Route::put('billings/{billing}', [BillingController::class, 'update'])->middleware('permission:billings.*')->name('billings.update');
    Route::get('billings/{billing}', [BillingController::class, 'show'])->middleware('permission:billings.view')->name('billings.show');
    Route::delete('billings/{billing}', [BillingController::class, 'destroy'])->middleware('permission:billings.*')->name('billings.destroy');
    Route::post('billings/{billing}/payments', [BillingController::class, 'payment'])->middleware('permission:billings.*')->name('billings.payment');

    Route::get('documents', [DocumentController::class, 'index'])->middleware('permission:documents.view')->name('documents.index');
    Route::post('documents', [DocumentController::class, 'store'])->middleware('permission:documents.*')->name('documents.store');
    Route::get('documents/{document}/download', [DocumentController::class, 'download'])->middleware('permission:documents.view')->name('documents.download');
    Route::delete('documents/{document}', [DocumentController::class, 'destroy'])->middleware('permission:documents.*')->name('documents.destroy');

    Route::get('imports', [ImportController::class, 'index'])->middleware('permission:imports.*')->name('imports.index');
    Route::post('imports/analyze', [ImportController::class, 'analyze'])->middleware('permission:imports.*')->name('imports.analyze');
    Route::get('imports/{import}', [ImportController::class, 'show'])->middleware('permission:imports.*')->name('imports.show');
    Route::post('imports/{import}/commit', [ImportController::class, 'commit'])->middleware('permission:imports.*')->name('imports.commit');

    Route::get('reports', [ReportController::class, 'index'])->middleware('permission:reports.view')->name('reports.index');
    Route::get('reports/export/{format}', [ReportController::class, 'export'])->whereIn('format', ['csv', 'xlsx'])->middleware('permission:reports.*')->name('reports.export');

    Route::prefix('hr')->name('hr.')->group(function () {
        Route::get('employees', [HrEmployeeController::class, 'index'])->middleware('permission:hr.view')->name('employees.index');
        Route::get('employees/create', [HrEmployeeController::class, 'create'])->middleware('permission:hr.*')->name('employees.create');
        Route::post('employees', [HrEmployeeController::class, 'store'])->middleware('permission:hr.*')->name('employees.store');
        Route::get('employees/{employee}', [HrEmployeeController::class, 'show'])->middleware('permission:hr.view')->name('employees.show');
        Route::get('employees/{employee}/edit', [HrEmployeeController::class, 'edit'])->middleware('permission:hr.*')->name('employees.edit');
        Route::put('employees/{employee}', [HrEmployeeController::class, 'update'])->middleware('permission:hr.*')->name('employees.update');
        Route::delete('employees/{employee}', [HrEmployeeController::class, 'destroy'])->middleware('permission:hr.*')->name('employees.destroy');
        Route::get('employees/{employee}/face-enrollment', [FaceEnrollmentController::class, 'show'])->middleware('permission:hr.*')->name('employees.face.show');
        Route::post('employees/{employee}/face-enrollment', [FaceEnrollmentController::class, 'store'])->middleware('permission:hr.*')->name('employees.face.store');
        Route::delete('employees/{employee}/face-enrollment', [FaceEnrollmentController::class, 'destroy'])->middleware('permission:hr.*')->name('employees.face.destroy');

        Route::get('attendance', [AttendanceController::class, 'index'])->middleware('permission:hr.view')->name('attendance.index');
        Route::get('attendance/create', [AttendanceController::class, 'create'])->middleware('permission:hr.*')->name('attendance.create');
        Route::post('attendance', [AttendanceController::class, 'store'])->middleware('permission:hr.*')->name('attendance.store');
        Route::get('attendance/{attendance}/edit', [AttendanceController::class, 'edit'])->middleware('permission:hr.*')->name('attendance.edit');
        Route::put('attendance/{attendance}', [AttendanceController::class, 'update'])->middleware('permission:hr.*')->name('attendance.update');

        Route::get('deductions', [EmployeeDeductionController::class, 'index'])->middleware('permission:hr.view')->name('deductions.index');
        Route::get('deductions/create', [EmployeeDeductionController::class, 'create'])->middleware('permission:hr.*')->name('deductions.create');
        Route::post('deductions', [EmployeeDeductionController::class, 'store'])->middleware('permission:hr.*')->name('deductions.store');
        Route::get('deductions/{deduction}/edit', [EmployeeDeductionController::class, 'edit'])->middleware('permission:hr.*')->name('deductions.edit');
        Route::put('deductions/{deduction}', [EmployeeDeductionController::class, 'update'])->middleware('permission:hr.*')->name('deductions.update');
        Route::delete('deductions/{deduction}', [EmployeeDeductionController::class, 'destroy'])->middleware('permission:hr.*')->name('deductions.destroy');

        Route::get('payroll', [PayrollController::class, 'index'])->middleware('permission:hr.view')->name('payroll.index');
        Route::get('payroll/create', [PayrollController::class, 'create'])->middleware('permission:hr.*')->name('payroll.create');
        Route::post('payroll', [PayrollController::class, 'store'])->middleware('permission:hr.*')->name('payroll.store');
        Route::get('payroll/{payroll}', [PayrollController::class, 'show'])->middleware('permission:hr.view')->name('payroll.show');
        Route::patch('payroll/{payroll}/items/{item}', [PayrollController::class, 'updateItem'])->middleware('permission:hr.*')->name('payroll.items.update');
        Route::post('payroll/{payroll}/status', [PayrollController::class, 'advance'])->middleware('permission:hr.*')->name('payroll.status');
        Route::get('payroll/{payroll}/items/{item}/payslip', [PayrollController::class, 'payslip'])->middleware('permission:hr.view')->name('payroll.payslip');
    });

    Route::get('master-data', [MasterDataController::class, 'home'])->middleware('permission:master.*')->name('master.home');
    Route::get('master-data/{type}', [MasterDataController::class, 'index'])->middleware('permission:master.*')->name('master.index');
    Route::get('master-data/{type}/create', [MasterDataController::class, 'create'])->middleware('permission:master.*')->name('master.create');
    Route::post('master-data/{type}', [MasterDataController::class, 'store'])->middleware('permission:master.*')->name('master.store');
    Route::get('master-data/{type}/{id}/edit', [MasterDataController::class, 'edit'])->middleware('permission:master.*')->name('master.edit');
    Route::put('master-data/{type}/{id}', [MasterDataController::class, 'update'])->middleware('permission:master.*')->name('master.update');
    Route::delete('master-data/{type}/{id}', [MasterDataController::class, 'destroy'])->middleware('permission:master.*')->name('master.destroy');

    Route::resource('users', UserController::class)->except(['show'])->middleware('permission:users.*');
    Route::get('contact-inquiries', [ContactInquiryController::class, 'index'])->middleware('permission:inquiries.*')->name('inquiries.index');
    Route::patch('contact-inquiries/{inquiry}', [ContactInquiryController::class, 'update'])->middleware('permission:inquiries.*')->name('inquiries.update');
    Route::get('audit-log', [AuditLogController::class, 'index'])->middleware('permission:audit.*')->name('audit.index');
});
