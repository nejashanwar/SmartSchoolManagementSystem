<?php

namespace App\Services;

use App\Models\AuditEvent;
use Illuminate\Database\Eloquent\Model;

class HrmAuditService
{
    public function record(
        string $action,
        ?Model $subject = null,
        array $previous = [],
        array $current = [],
        array $context = [],
        string $status = 'success',
    ): AuditEvent {
        return AuditEvent::record(
            'hrm.'.$action,
            $subject,
            array_filter([
                'previous' => $previous,
                'current' => $current,
                'context' => $context,
            ], static fn (array $value): bool => $value !== []),
            $status,
        );
    }
}
