<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Book extends Model
{
    use BelongsToSchool, HasUuids, HasFactory;

    protected $fillable = ['school_id', 'title', 'author', 'isbn', 'category', 'publisher', 'publication_year', 'description'];

    protected function casts(): array
    {
        return [
            'publication_year' => 'integer',
        ];
    }

    public function copies() { return $this->hasMany(BookCopy::class); }
    public function loans() { return $this->hasManyThrough(LibraryLoan::class, BookCopy::class); }
}
