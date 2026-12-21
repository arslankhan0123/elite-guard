<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RequestFormAttachment extends Model
{
    use HasFactory;

    protected $fillable = [
        'request_form_id',
        'file_path',
        'original_name',
        'mime_type',
        'file_size',
    ];

    public function requestForm()
    {
        return $this->belongsTo(RequestForm::class)->withTrashed();
    }

    public function isImage(): bool
    {
        return str_starts_with((string) $this->mime_type, 'image/')
            || preg_match('/\.(jpe?g|png|webp|gif)$/i', (string) $this->file_path) === 1;
    }
}
