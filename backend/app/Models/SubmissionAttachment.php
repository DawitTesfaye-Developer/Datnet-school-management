<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class SubmissionAttachment extends Model
{
    use HasUuids;

    protected $fillable = ['submission_id', 'path', 'original_name', 'mime', 'size_bytes'];

    public function submission() { return $this->belongsTo(Submission::class); }
}
