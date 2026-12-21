<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\V1\StoreHolidayRequest;
use App\Http\Requests\V1\UpdateHolidayRequest;
use App\Http\Resources\V1\HolidayResource;
use App\Models\Holiday;

class HolidayController extends BaseCrudController
{
    protected function modelClass(): string { return Holiday::class; }
    protected function resourceClass(): string { return HolidayResource::class; }
    protected function storeRequestClass(): string { return StoreHolidayRequest::class; }
    protected function updateRequestClass(): string { return UpdateHolidayRequest::class; }
}
