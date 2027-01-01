<?php

namespace App\Http\Controllers;

use App\Models\HrmApplicationDocument;
use App\Services\HrmAuditService;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class HrmApplicationDocumentController extends Controller
{
    public function download(HrmApplicationDocument $document): StreamedResponse
    {
        Gate::authorize('download', $document);
        abort_unless(Storage::disk('local')->exists($document->file_path), 404);
        app(HrmAuditService::class)->record('application_document.downloaded', $document, [], [
            'application_id' => $document->application_id, 'document_type' => $document->document_type,
        ]);

        return Storage::disk('local')->download(
            $document->file_path,
            str($document->title)->slug()->append('.'.pathinfo($document->file_path, PATHINFO_EXTENSION))->toString(),
        );
    }
}
