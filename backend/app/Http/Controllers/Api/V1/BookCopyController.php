<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\V1\StoreBookCopyRequest;
use App\Http\Resources\V1\BookCopyResource;
use App\Models\BookCopy;

class BookCopyController extends BaseCrudController
{
    protected function modelClass(): string { return BookCopy::class; }
    protected function resourceClass(): string { return BookCopyResource::class; }
    protected function storeRequestClass(): string { return StoreBookCopyRequest::class; }
    protected function updateRequestClass(): string { return StoreBookCopyRequest::class; }
    protected function with(): array { return ['book']; }
    protected function filterable(): array { return ['book_id', 'status']; }
}
