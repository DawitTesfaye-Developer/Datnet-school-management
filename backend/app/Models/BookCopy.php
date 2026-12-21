<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BookCopy extends Model
{
    use BelongsToSchool, HasUuids, HasFactory;

    protected $fillable = ['school_id', 'book_id', 'copy_code', 'status', 'notes'];

    protected $attributes = [
        'status' => 'available',
    ];

    public function book() { return $this->belongsTo(Book::class); }
    public function loans() { return $this->hasMany(LibraryLoan::class); }
}
