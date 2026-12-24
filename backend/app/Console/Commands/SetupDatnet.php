<?php

namespace App\Console\Commands;

use App\Models\AcademicYear;
use App\Models\School;
use App\Models\Term;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class SetupDatnet extends Command
{
    protected $signature = 'datnet:setup
        {--school-name= : School name}
        {--school-code= : Short code (e.g. ADM, BOL)}
        {--country=ET : ISO 2-letter country code}
        {--currency=ETB : ISO 3-letter currency code}
        {--timezone=Africa/Addis_Ababa : IANA timezone}
        {--admin-email= : First super admin email}
        {--admin-name= : First super admin name}
        {--year-name= : Academic year name (e.g. 2026/2027)}
        {--year-start= : Academic year start date (YYYY-MM-DD)}
        {--year-end= : Academic year end date (YYYY-MM-DD)}
        {--force : Skip confirmation prompts}';

    protected $description = 'Bootstrap DATNET with the first real school, admin, and academic year';

    public function handle(): int
    {
        $schoolName = $this->option('school-name') ?: $this->ask('School name');
        $schoolCode = $this->option('school-code') ?: $this->ask('School code (short, e.g. ADM or BOL)', 'SCHOOL');
        $country    = $this->option('country');
        $currency   = $this->option('currency');
        $timezone   = $this->option('timezone');
        $adminEmail = $this->option('admin-email') ?: $this->ask('Super admin email');
        $adminName  = $this->option('admin-name') ?: $this->ask('Super admin full name', 'Super Administrator');
        $adminPass  = $this->secret('Super admin password (min 12 chars)');

        if (strlen((string) $adminPass) < 12) {
            $this->error('Password must be at least 12 characters.');
            return self::FAILURE;
        }

        $yearName  = $this->option('year-name') ?: $this->ask('Academic year name', now()->year.'/'.(now()->year + 1));
        $yearStart = $this->option('year-start') ?: $this->ask('Academic year start (YYYY-MM-DD)', now()->month >= 9 ? now()->startOfMonth()->toDateString() : now()->month(9)->startOfMonth()->toDateString());
        $yearEnd   = $this->option('year-end') ?: $this->ask('Academic year end (YYYY-MM-DD)', now()->addYear()->month(6)->endOfMonth()->toDateString());

        // Confirm
        if (!$this->option('force')) {
            $this->table(['Field', 'Value'], [
                ['School name', $schoolName],
                ['School code', $schoolCode],
                ['Country / currency / timezone', "$country / $currency / $timezone"],
                ['Super admin email', $adminEmail],
                ['Super admin name', $adminName],
                ['Academic year', "$yearName ($yearStart → $yearEnd)"],
            ]);
            if (!$this->confirm('Proceed?', true)) {
                $this->warn('Aborted.');
                return self::SUCCESS;
            }
        }

        $school = null;
        $admin = null;

        DB::transaction(function () use (
            $schoolName, $schoolCode, $country, $currency, $timezone,
            $adminEmail, $adminName, $adminPass, $yearName, $yearStart, $yearEnd,
            &$school, &$admin
        ) {
            $school = School::create([
                'name' => $schoolName,
                'slug' => Str::slug($schoolName).'-'.Str::lower($schoolCode),
                'code' => strtoupper($schoolCode),
                'country' => $country,
                'currency' => strtoupper($currency),
                'timezone' => $timezone,
                'is_active' => true,
            ]);

            $admin = User::create([
                'school_id' => $school->id,
                'name' => $adminName,
                'email' => strtolower($adminEmail),
                'password' => Hash::make($adminPass),
                'is_active' => true,
            ]);
            $admin->assignRole('super_admin');

            $year = AcademicYear::create([
                'school_id' => $school->id,
                'name' => $yearName,
                'start_date' => $yearStart,
                'end_date' => $yearEnd,
                'is_current' => true,
            ]);

            Term::create([
                'school_id' => $school->id,
                'academic_year_id' => $year->id,
                'name' => 'Term 1',
                'order' => 1,
                'start_date' => $yearStart,
                'end_date' => now()->parse($yearStart)->addMonths(4)->toDateString(),
            ]);
        });

        $this->newLine();
        $this->info('✅ DATNET is ready.');
        $this->table(['', ''], [
            ['School', $school->name.' ('.$school->code.')'],
            ['Admin email', $admin->email],
            ['Admin role', 'super_admin'],
            ['API base URL', rtrim(config('app.url'), '/').'/api/v1'],
        ]);

        $this->newLine();
        $this->comment('Next: log in at '.(rtrim(env('FRONTEND_URL', 'http://localhost:3000'), '/')).'/login');
        $this->comment('Then create the first Academic Manager and Director accounts from the Users page.');

        return self::SUCCESS;
    }
}
