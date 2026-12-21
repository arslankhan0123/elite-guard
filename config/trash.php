<?php

use App\Models\Assessment;
use App\Models\Availability;
use App\Models\City;
use App\Models\Company;
use App\Models\Customer;
use App\Models\DailyVehicleChecklist;
use App\Models\Dispatch;
use App\Models\Employee;
use App\Models\FireWatchReport;
use App\Models\Invoice;
use App\Models\NfcTag;
use App\Models\NoticeBoard;
use App\Models\Number;
use App\Models\OpenShift;
use App\Models\Orientation;
use App\Models\Policy;
use App\Models\RunSheet;
use App\Models\SiteItem;
use App\Models\SiteTourItem;
use App\Models\PostEsc;
use App\Models\Product;
use App\Models\Quotation;
use App\Models\ReportDailyShiftForm;
use App\Models\ReportGeneralForm;
use App\Models\ReportIncidentForm;
use App\Models\ReportSecurityGuardDisciplinaryForm;
use App\Models\Schedule;
use App\Models\RequestForm;
use App\Models\ShiftAdjustmentForm;
use App\Models\ShiftAttendance;
use App\Models\Site;
use App\Models\SiteTour;
use App\Models\Tax;
use App\Models\TaxDocument;
use App\Models\Uniform;
use App\Models\UniformAssignment;
use App\Models\WeeklyRunSheet;

/*
|--------------------------------------------------------------------------
| Trash (soft deleted records)
|--------------------------------------------------------------------------
| Every module listed here is soft deleted (deleted_at) and appears on the Trash
| page, where it can be restored or deleted permanently.
|
|  label            Module name shown on the Trash page
|  model            Eloquent model (must use SoftDeletes)
|  permission       admin_permissions module that controls who can see these rows
|  title            attributes (dot = relation) joined to describe the record
|  files            attributes holding uploaded files, removed on PERMANENT delete
|  children         relations soft deleted together with the record (restored with it)
|  child_relations  hard-deleted child rows (with their files) on PERMANENT delete
|  child_files      file attributes of those child rows
|  hide_with_parent relations; a row whose parent is also in Trash is hidden (it returns with the parent)
|  user_relation    relation to a user that is trashed / restored / purged together
*/

$reportChildFiles = ['image_path', 'observation_image_path', 'cleared_area_image_path', 'path'];
$reportFiles      = ['signature', 'employee_signature', 'supervisor_signature', 'documents'];
$reportChildren   = ['images', 'issueImages', 'patrolLogs', 'patrolEntries'];

return [
    // tables that get a deleted_at column besides the models below
    'extra_tables' => ['users', 'shifts'],

    'modules' => [
        'companies'   => ['label' => 'Company', 'model' => Company::class, 'permission' => 'companies', 'title' => ['name'], 'files' => ['logo']],
        'sites'       => ['label' => 'Site', 'model' => Site::class, 'permission' => 'sites', 'title' => ['name', 'city'], 'child_relations' => ['scans', 'siteItemScans'], 'child_files' => ['image']],
        'site-tours'  => ['label' => 'Site Tour', 'model' => SiteTour::class, 'permission' => 'site-tours', 'title' => ['name', 'site.name'], 'hide_with_parent' => ['shift']],
        'nfc'         => ['label' => 'NFC Tag', 'model' => NfcTag::class, 'permission' => 'nfc', 'title' => ['name', 'uid']],
        'schedules'   => ['label' => 'Schedule', 'model' => Schedule::class, 'permission' => 'schedules', 'title' => ['user.name', 'week_start_date'], 'children' => ['shifts']],
        'open-shifts' => ['label' => 'Open Shift', 'model' => OpenShift::class, 'permission' => 'open-shifts', 'title' => ['shift_name', 'date', 'site.name']],
        'availabilities' => ['label' => 'Availability', 'model' => Availability::class, 'permission' => 'availabilities', 'title' => ['user.name', 'date']],
        'attendance'  => ['label' => 'Attendance', 'model' => ShiftAttendance::class, 'permission' => 'attendance', 'title' => ['user.name', 'clock_in_at'], 'files' => ['clock_in_image', 'clock_out_image'], 'hide_with_parent' => ['shift']],
        'employees'   => ['label' => 'Employee', 'model' => Employee::class, 'permission' => 'employees', 'title' => ['user.name', 'user.email'], 'user_relation' => 'user'],
        'policies'    => ['label' => 'Policy', 'model' => Policy::class, 'permission' => 'policies', 'title' => ['type'], 'files' => ['document']],
        'orientations' => ['label' => 'Orientation', 'model' => Orientation::class, 'permission' => 'orientations', 'title' => ['type'], 'files' => ['document']],
        'tax-docs'    => ['label' => 'Tax Document', 'model' => TaxDocument::class, 'permission' => 'tax-docs', 'title' => ['type'], 'files' => ['file_path']],
        'numbers'     => ['label' => 'Number', 'model' => Number::class, 'permission' => 'numbers', 'title' => ['name', 'number']],
        'notice-board' => ['label' => 'Notice Board', 'model' => NoticeBoard::class, 'permission' => 'notice-board', 'title' => ['subject']],
        'dispatches'  => ['label' => 'Dispatch Task', 'model' => Dispatch::class, 'permission' => 'dispatches', 'title' => ['incident_type', 'incident_location'], 'files' => ['attachment_path']],
        'post-esc'    => ['label' => 'Post & ESC', 'model' => PostEsc::class, 'permission' => 'post-esc', 'title' => ['subject'], 'files' => ['pdf_path']],
        'invoices'    => ['label' => 'Invoice', 'model' => Invoice::class, 'permission' => 'invoices', 'title' => ['invoice_number', 'title']],
        'quotations'  => ['label' => 'Quotation', 'model' => Quotation::class, 'permission' => 'quotations', 'title' => ['quotation_number', 'title']],
        'customers'   => ['label' => 'Customer', 'model' => Customer::class, 'permission' => 'customers', 'title' => ['name', 'email']],
        'taxes'       => ['label' => 'Tax', 'model' => Tax::class, 'permission' => 'taxes', 'title' => ['name', 'rate']],
        'products'    => ['label' => 'Product / Service', 'model' => Product::class, 'permission' => 'products', 'title' => ['name']],
        'cities'      => ['label' => 'Inventory: City', 'model' => City::class, 'permission' => 'cities', 'title' => ['name', 'province']],
        'uniforms'    => ['label' => 'Inventory: Uniform', 'model' => Uniform::class, 'permission' => 'uniforms', 'title' => ['name']],
        'uniform-assignments' => ['label' => 'Inventory: Assignment', 'model' => UniformAssignment::class, 'permission' => 'uniform-assignments', 'title' => ['assign_type', 'user.name', 'site.name', 'assignment_date']],
        'weekly-run-sheets' => ['label' => 'Weekly Run Sheet', 'model' => WeeklyRunSheet::class, 'permission' => 'sites', 'title' => ['name', 'week_start_date'], 'child_relations' => ['scans'], 'child_files' => ['image']],

        // Daily Tours / System Reports scan data
        'tour-site'        => ['label' => 'Daily Tour: Site Tour', 'model' => SiteTourItem::class, 'permission' => 'system-reports', 'title' => ['siteTour.name', 'user.name', 'site.name', 'date'], 'child_relations' => ['scans', 'images'], 'child_files' => ['image', 'image_path'], 'hide_with_parent' => ['siteTour']],
        'tour-runsheet'    => ['label' => 'Daily Tour: Runsheet', 'model' => RunSheet::class, 'permission' => 'system-reports', 'title' => ['run_sheet_name', 'user.name', 'site.name', 'date'], 'child_relations' => ['scans', 'images'], 'child_files' => ['image', 'image_path'], 'hide_with_parent' => ['shift']],
        'tour-checkpoints' => ['label' => 'Daily Tour: Site Checkpoints', 'model' => SiteItem::class, 'permission' => 'system-reports', 'title' => ['site.name', 'user.name', 'date'], 'child_relations' => ['scans'], 'child_files' => ['image']],

        'report-incident'     => ['label' => 'Report: Incident', 'model' => ReportIncidentForm::class, 'permission' => 'reports-forms', 'title' => ['incident_type', 'user.name', 'date_of_incident'], 'files' => $reportFiles, 'child_relations' => $reportChildren, 'child_files' => $reportChildFiles],
        'report-general'      => ['label' => 'Report: General', 'model' => ReportGeneralForm::class, 'permission' => 'reports-forms', 'title' => ['report_type', 'user.name', 'report_date'], 'files' => $reportFiles, 'child_relations' => $reportChildren, 'child_files' => $reportChildFiles],
        'report-disciplinary' => ['label' => 'Report: Disciplinary', 'model' => ReportSecurityGuardDisciplinaryForm::class, 'permission' => 'reports-forms', 'title' => ['employee_name', 'violation_type', 'warning_date'], 'files' => $reportFiles, 'child_relations' => $reportChildren, 'child_files' => $reportChildFiles],
        'report-daily-shift'  => ['label' => 'Report: Daily Shift', 'model' => ReportDailyShiftForm::class, 'permission' => 'reports-forms', 'title' => ['security_guard', 'date', 'location'], 'files' => $reportFiles, 'child_relations' => $reportChildren, 'child_files' => $reportChildFiles],
        'report-assessment'   => ['label' => 'Report: Assessment', 'model' => Assessment::class, 'permission' => 'reports-forms', 'title' => ['first_name', 'last_name', 'shift_date'], 'files' => $reportFiles, 'child_relations' => $reportChildren, 'child_files' => $reportChildFiles],
        'report-vehicle'      => ['label' => 'Report: Vehicle Checklist', 'model' => DailyVehicleChecklist::class, 'permission' => 'reports-forms', 'title' => ['vehicle', 'user.name', 'date'], 'files' => $reportFiles, 'child_relations' => $reportChildren, 'child_files' => $reportChildFiles],
        'report-fire-watch'   => ['label' => 'Report: Fire Watch', 'model' => FireWatchReport::class, 'permission' => 'reports-forms', 'title' => ['client_site_name', 'commenced_date'], 'files' => $reportFiles, 'child_relations' => $reportChildren, 'child_files' => $reportChildFiles],
        'report-shift-adjustment' => ['label' => 'Report: Shift Adjustment', 'model' => ShiftAdjustmentForm::class, 'permission' => 'reports-forms', 'title' => ['employee_name', 'current_date'], 'files' => $reportFiles, 'child_relations' => $reportChildren, 'child_files' => $reportChildFiles],
        'report-request-form' => ['label' => 'Report: Request Form', 'model' => RequestForm::class, 'permission' => 'reports-forms', 'title' => ['subject', 'user.name', 'request_type'], 'child_relations' => ['attachments'], 'child_files' => ['file_path']],
    ],
];
