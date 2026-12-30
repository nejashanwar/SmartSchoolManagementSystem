<?php

namespace App\Http\Controllers;

use App\Models\HrmLeaveRequest;
use App\Services\HrmAuditService;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class HrmLeaveDocumentController extends Controller
{
    public function download(HrmLeaveRequest $request): StreamedResponse
    {
        $this->authorize('downloadDocument', $request);
        abort_unless(filled($request->supporting_document_path) && Storage::disk('local')->exists($request->supporting_document_path), 404);
        app(HrmAuditService::class)->record('leave_request.document_downloaded', $request, [], [
            'employee_id' => $request->employee_id, 'request_number' => $request->request_number,
        ]);

        return Storage::disk('local')->download(
            $request->supporting_document_path,
            $request->request_number.'.'.pathinfo($request->supporting_document_path, PATHINFO_EXTENSION),
        );
    }
}
