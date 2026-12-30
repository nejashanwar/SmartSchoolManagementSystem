<?php

namespace App\Http\Controllers;

use App\Models\HrmEmployee;
use App\Models\HrmEmployeeDocument;
use App\Services\HrmAuditService;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class HrmEmployeeDocumentController extends Controller
{
    public function download(HrmEmployee $employee, HrmEmployeeDocument $document): StreamedResponse
    {
        abort_unless((int) $document->employee_id === (int) $employee->getKey(), 404);
        $this->authorize('download', $document);
        abort_unless(Storage::disk('local')->exists($document->file_path), 404);

        app(HrmAuditService::class)->record('employee_document.downloaded', $document, [], [
            'employee_id' => $employee->getKey(),
            'document_type' => $document->document_type,
            'version_number' => $document->version_number,
        ]);

        return Storage::disk('local')->download(
            $document->file_path,
            str($document->title)->slug()->append('.'.pathinfo($document->file_path, PATHINFO_EXTENSION))->toString(),
        );
    }
}
