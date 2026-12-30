<?php

namespace App\Http\Controllers;

use App\Models\HrmEmployeeTraining;
use App\Services\HrmAuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class HrmTrainingCertificateController
{
    public function download(Request $request, HrmEmployeeTraining $training)
    {
        $training->load('employee');
        if ((int) $training->employee?->user_id === (int) $request->user()->getKey()) {
            Gate::authorize('DownloadOwn:HrmTrainingCertificate');
        } else {
            Gate::authorize('Download:HrmEmployeeTrainingCertificate');
        }
        abort_unless($training->certificate_path && Storage::disk('local')->exists($training->certificate_path), 404);
        app(HrmAuditService::class)->record('training_certificate.downloaded', $training, [], ['employee_id' => $training->employee_id, 'program_id' => $training->training_program_id]);

        return Storage::disk('local')->download($training->certificate_path, $training->certificate_name ?: 'training-certificate');
    }
}
