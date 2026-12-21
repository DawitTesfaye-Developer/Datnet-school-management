<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\V1\StoreBookRequest;
use App\Http\Resources\V1\BookResource;
use App\Models\Book;

class BookController extends BaseCrudController
{
    protected function modelClass(): string { return Book::class; }
    protected function resourceClass(): string { return BookResource::class; }
    protected function storeRequestClass(): string { return StoreBookRequest::class; }
    protected function updateRequestClass(): string { return StoreBookRequest::class; }

    protected function filterable(): array { return ['publication_year', 'title', 'category', 'isbn', 'author']; }
}
