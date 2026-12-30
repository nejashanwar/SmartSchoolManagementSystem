<?php

namespace App\Http\Controllers;

use App\Models\HrmContract;
use App\Services\HrmAuditService;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class HrmContractController extends Controller
{
    public function download(HrmContract $contract): StreamedResponse
    {
        $this->authorize('download', $contract);
        abort_unless(filled($contract->attachment_path) && Storage::disk('local')->exists($contract->attachment_path), 404);
        app(HrmAuditService::class)->record('contract.attachment_downloaded', $contract, [], [
            'employee_id' => $contract->employee_id, 'contract_number' => $contract->contract_number,
        ]);

        return Storage::disk('local')->download(
            $contract->attachment_path,
            $contract->contract_number.'.'.pathinfo($contract->attachment_path, PATHINFO_EXTENSION),
        );
    }
}
