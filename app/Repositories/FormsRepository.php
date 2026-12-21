<?php

namespace App\Repositories;

use App\Models\Assessment;
use App\Models\DailyVehicleChecklist;
use App\Models\DailyVehicleChecklistImage;
use App\Models\RequestForm;
use App\Models\RequestFormAttachment;
use App\Models\ShiftAdjustmentForm;
use App\Models\FireWatchReport;
use App\Models\FireWatchPatrolLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;

class FormsRepository
{
    public function storeUserAssessments(Request $request)
    {
        $user = Auth::user();
        $signatureFile = $request->file('signature');
        $signatureDirectory = 'documents/Assessments/signatures';
        $directory = storage_path('app/public/' . $signatureDirectory);
        File::ensureDirectoryExists($directory);

        $extension = $signatureFile->extension();
        $extension = $extension === 'jpeg' ? 'jpg' : $extension;
        $signatureFileName = ($user->id ?? 'guest') . '_signature_' . time() . '_' . Str::random(10) . '.' . $extension;
        $signatureFile->move($directory, $signatureFileName);
        $signature = url('storage/' . $signatureDirectory . '/' . $signatureFileName);

        $assessment = Assessment::create([
            'user_id' => $user->id,
            'supervisor_id' => $request->supervisor_id,
            'first_name' => $request->first_name,
            'last_name' => $request->last_name,
            'worker_email' => $request->worker_email,
            'shift_date' => $request->shift_date,
            'location' => $request->location,
            'start_time' => $request->start_time,
            'end_time' => $request->end_time,
            'client' => $request->client,
            'supervisor_first_name' => $request->supervisor_first_name,
            'supervisor_last_name' => $request->supervisor_last_name,
            'position_today' => $request->position_today,
            'compliance_fit_for_duty' => $request->compliance_fit_for_duty,
            'any_injuries' => $request->any_injuries,
            'physically_prepared' => $request->physically_prepared,
            'any_symptoms' => $request->any_symptoms,
            'understand_unethical_work_sick' => $request->understand_unethical_work_sick,
            'up_to_date_orders' => $request->up_to_date_orders,
            'believe_fit_for_duty' => $request->believe_fit_for_duty,
            'safety_concerns' => $request->safety_concerns,
            'hazards_identified' => $request->hazards_identified,
            'right_to_refuse' => $request->right_to_refuse,
            'right_to_participate' => $request->right_to_participate,
            'signature' => $signature,
        ]);

        return [
            'status' => true,
            'message' => 'Assessment stored successfully.',
            'assessment' => $assessment->load('supervisor'),
        ];
    }

    private function storeBase64Image(
        ?string $imageData,
        string $relativeDirectory,
        int|string $userId,
        string $name
    ): ?string {
        if (!$imageData || !preg_match('/^data:image\/(png|jpeg|jpg|webp);base64,(.+)$/s', $imageData, $matches)) {
            return $imageData;
        }

        $image = base64_decode(preg_replace('/\s+/', '', $matches[2]), true);

        if ($image === false) {
            return $imageData;
        }

        $extension = $matches[1] === 'jpeg' ? 'jpg' : $matches[1];
        $directory = storage_path('app/public/' . $relativeDirectory);
        File::ensureDirectoryExists($directory);

        $fileName = $userId . '_' . $name . '_' . time() . '_' . Str::random(10) . '.' . $extension;
        File::put($directory . DIRECTORY_SEPARATOR . $fileName, $image);

        return url('storage/' . $relativeDirectory . '/' . $fileName);
    }

    public function storeDailyVehicleChecklist(Request $request)
    {
        $user = Auth::user();
        $signature = null;

        if ($request->hasFile('signature')) {
            $signatureFile = $request->file('signature');
            $signatureDirectory = 'documents/DailyVehicleChecklist/signatures';
            $directory = storage_path('app/public/' . $signatureDirectory);
            File::ensureDirectoryExists($directory);

            $extension = $signatureFile->extension();
            $extension = $extension === 'jpeg' ? 'jpg' : $extension;
            $signatureFileName = ($user->id ?? 'guest') . '_signature_' . time() . '_' . Str::random(10) . '.' . $extension;
            $signatureFile->move($directory, $signatureFileName);
            $signature = url('storage/' . $signatureDirectory . '/' . $signatureFileName);
        }

        $documentPath = $request->input('documents');
        if ($request->hasFile('documents')) {
            $file = $request->file('documents');
            $fileName = $user->id . '_' . time() . '_' . Str::random(32) . '.' . $file->getClientOriginalExtension();
            $directory = storage_path('app/public/documents/DailyVehicleChecklist');
            File::ensureDirectoryExists($directory);
            $file->move($directory, $fileName);
            $documentPath = url('storage/documents/DailyVehicleChecklist/' . $fileName);
        }

        $checklist = DailyVehicleChecklist::create([
            'user_id' => $user->id,
            'site_id' => $request->site_id,
            'date' => $request->date,
            'time' => $request->time,
            'vehicle' => $request->vehicle,
            'odometer_reading' => $request->odometer_reading,
            'fuel' => $request->fuel,
            'assigned_site' => $request->assigned_site,
            'driver' => $request->driver,
            'signature' => $signature,
            'cosmetic_issues' => $request->cosmetic_issues,
            'tires' => $request->tires,
            'windows' => $request->windows,
            'staff_care' => $request->staff_care,
            'dash_lights_gauges' => $request->dash_lights_gauges,
            'documents' => $documentPath,
            'engine' => $request->engine,
            'oil_life_percentage' => $request->oil_life_percentage,
            'equipment' => $request->equipment,
            'bwc_used_for_inspection' => $request->bwc_used_for_inspection,
            'issues_found' => $request->issues_found,
        ]);

        $issueImages = $request->file('issue_images', []);

        if ($issueImages) {
            File::ensureDirectoryExists(storage_path('app/public/documents/DailyVehicleChecklist/issues'));
        }

        foreach ($issueImages as $image) {
            $fileName = $user->id . '_issue_' . time() . '_' . Str::random(20) . '.' . $image->getClientOriginalExtension();
            $image->move(storage_path('app/public/documents/DailyVehicleChecklist/issues'), $fileName);

            DailyVehicleChecklistImage::create([
                'daily_vehicle_checklist_id' => $checklist->id,
                'image_path' => url('storage/documents/DailyVehicleChecklist/issues/' . $fileName),
            ]);
        }

        return [
            'status' => true,
            'message' => 'Daily Vehicle Checklist stored successfully.',
            'checklist' => $checklist->load(['issueImages', 'site']),
        ];
    }

    public function storeShiftAdjustmentForm(Request $request)
    {
        $user = Auth::user();
        $employeeSignature = $this->storeUploadedImage(
            $request->file('employee_signature'),
            'documents/ShiftAdjustment/signatures',
            $user->id ?? 'guest',
            'employee_signature'
        );
        $supervisorSignature = $this->storeUploadedImage(
            $request->file('supervisor_signature'),
            'documents/ShiftAdjustment/signatures',
            $user->id ?? 'guest',
            'supervisor_signature'
        );

        $form = ShiftAdjustmentForm::create([
            'user_id'              => $user->id,
            'site_id'              => $request->site_id,
            'current_supervisor_id' => $request->current_supervisor_id,
            'supervisor_id'        => $request->supervisor_id,
            'approving_supervisor_id' => $request->approving_supervisor_id,

            // Employee Information
            'employee_name'        => $request->employee_name,
            'employee_id'          => $request->employee_id,
            'position_site'        => $request->position_site,
            'department'           => $request->department,

            // Current Shift
            'current_date'         => $request->current_date,
            'current_start_time'   => $request->current_start_time,
            'current_end_time'     => $request->current_end_time,
            'current_supervisor'   => $request->current_supervisor,
            'current_shift_type'   => $request->current_shift_type,

            // Requested Adjustment - Checkboxes
            'shift_swap'           => $request->shift_swap ?? false,
            'late_start'           => $request->late_start ?? false,
            'coverage_request'     => $request->coverage_request ?? false,
            'early_release'        => $request->early_release ?? false,
            'time_off_request'     => $request->time_off_request ?? false,
            'overtime_approval'    => $request->overtime_approval ?? false,

            // Requested Adjustment - Details
            'requested_date'       => $request->requested_date,
            'requested_start_time' => $request->requested_start_time,
            'requested_end_time'   => $request->requested_end_time,
            'replacement_employee' => $request->replacement_employee,
            'adjustment_reason'    => $request->adjustment_reason,
            'additional_details'   => $request->additional_details,

            // Approval Section
            'supervisor_name'      => $request->supervisor_name,
            'approval_date'        => $request->approval_date,
            'decision'             => $request->decision,
            'approved_hours'       => $request->approved_hours,
            'supervisor_notes'     => $request->supervisor_notes,

            // Signatures
            'employee_signature'   => $employeeSignature,
            'supervisor_signature' => $supervisorSignature,
        ]);

        return [
            'status'  => true,
            'message' => 'Shift Adjustment Form stored successfully.',
            'form'    => $form->load([
                'site',
                'currentSupervisor',
                'supervisor',
                'approvingSupervisor',
            ]),
        ];
    }

    public function storeRequestForm(Request $request)
    {
        $user = Auth::user();

        $requestForm = DB::transaction(function () use ($request, $user) {
            $requestForm = RequestForm::create([
                'user_id'               => $user->id,
                'employee_id'           => $request->employee_id,
                'city_id'               => $request->city_id,
                'request_type'          => $request->request_type,
                'priority'              => $request->priority ?: 'Normal',
                'required_date'         => $request->required_date ?: null,
                'subject'               => $request->subject,
                'description'           => $request->description,
                'declaration_confirmed' => $request->boolean('declaration_confirmed'),
                'status'                => 'Pending',
            ]);

            return $requestForm;
        });

        $relativeDirectory = 'documents/RequestForms/attachments';
        $directory = storage_path('app/public/' . $relativeDirectory);

        foreach ((array) $request->file('attachments', []) as $file) {
            if (! $file) {
                continue;
            }

            File::ensureDirectoryExists($directory);

            $originalName = $file->getClientOriginalName();
            $mimeType     = $file->getClientMimeType();
            $fileSize     = $file->getSize();
            $extension    = strtolower($file->getClientOriginalExtension() ?: $file->extension());
            $extension    = $extension === 'jpeg' ? 'jpg' : $extension;
            $fileName     = $user->id . '_request_' . time() . '_' . Str::random(16) . '.' . $extension;

            $file->move($directory, $fileName);

            RequestFormAttachment::create([
                'request_form_id' => $requestForm->id,
                'file_path'       => url('storage/' . $relativeDirectory . '/' . $fileName),
                'original_name'   => $originalName,
                'mime_type'       => $mimeType,
                'file_size'       => $fileSize,
            ]);
        }

        return [
            'status'  => true,
            'message' => 'Request submitted successfully.',
            'request' => $requestForm->fresh(['attachments', 'city', 'user:id,name,email']),
        ];
    }

    private function storeUploadedImage($image, string $relativeDirectory, int|string $userId, string $name): ?string
    {
        if (!$image) {
            return null;
        }

        $directory = storage_path('app/public/' . $relativeDirectory);
        File::ensureDirectoryExists($directory);

        $extension = $image->extension();
        $extension = $extension === 'jpeg' ? 'jpg' : $extension;
        $fileName = $userId . '_' . $name . '_' . time() . '_' . Str::random(10) . '.' . $extension;
        $image->move($directory, $fileName);

        return url('storage/' . $relativeDirectory . '/' . $fileName);
    }
}
