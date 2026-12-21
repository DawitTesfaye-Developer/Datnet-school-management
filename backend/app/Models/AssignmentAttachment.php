<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class AssignmentAttachment extends Model
{
    use HasUuids;

    protected $fillable = ['assignment_id', 'path', 'original_name', 'mime', 'size_bytes', 'uploaded_by'];

    public function assignment() { return $this->belongsTo(Assignment::class); }
    public function uploader() { return $this->belongsTo(User::class, 'uploaded_by'); }
}
