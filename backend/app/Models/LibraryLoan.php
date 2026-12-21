<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LibraryLoan extends Model
{
    use BelongsToSchool, HasUuids, HasFactory;

    protected $fillable = ['school_id', 'book_copy_id', 'student_id', 'borrowed_at', 'due_at', 'returned_at', 'status', 'fine_amount', 'notes', 'issued_by', 'received_by'];

    protected $attributes = [
        'status' => 'active',
    ];

    protected function casts(): array
    {
        return [
            'borrowed_at' => 'datetime',
            'due_at' => 'datetime',
            'returned_at' => 'datetime',
            'fine_amount' => 'decimal:2',
        ];
    }

    public function bookCopy() { return $this->belongsTo(BookCopy::class); }
    public function student() { return $this->belongsTo(Student::class); }
}
