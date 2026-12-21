<?php

namespace App\Support;

use App\Models\School;

class SchoolContext
{
    private ?School $school = null;

    public function set(?School $school): void { $this->school = $school; }
    public function get(): ?School { return $this->school; }
    public function id(): ?string { return $this->school?->id; }
    public function has(): bool { return $this->school !== null; }
    public function clear(): void { $this->school = null; }
}