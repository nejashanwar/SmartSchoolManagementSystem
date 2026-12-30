<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HrmApplicationDocument extends Model
{
    protected $table = 'hr_application_documents';

    protected $fillable = ['application_id', 'document_type', 'title', 'file_path', 'uploaded_by'];

    public function application(): BelongsTo
    {
        return $this->belongsTo(HrmApplication::class, 'application_id');
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
