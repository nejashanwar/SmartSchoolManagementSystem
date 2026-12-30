<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HrmEmployeeDocument extends Model
{
    protected $table = 'hr_employee_documents';

    protected $fillable = [
        'employee_id',
        'document_group_id',
        'document_type',
        'title',
        'file_path',
        'issue_date',
        'expiry_date',
        'uploaded_by',
        'verification_status',
        'verified_by',
        'verified_at',
        'notes',
        'version_number',
        'previous_document_id',
    ];

    protected function casts(): array
    {
        return [
            'issue_date' => 'date',
            'expiry_date' => 'date',
            'verified_at' => 'datetime',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(HrmEmployee::class, 'employee_id');
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function previousVersion(): BelongsTo
    {
        return $this->belongsTo(self::class, 'previous_document_id');
    }

    public function newerVersions(): HasMany
    {
        return $this->hasMany(self::class, 'previous_document_id');
    }
}
