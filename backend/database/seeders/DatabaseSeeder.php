<?php

namespace Database\Seeders;

use App\Models\School;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Roles and permissions are always needed — the system can't work without them.
        $this->call(RolePermissionSeeder::class);

        // Demo data ONLY in local or testing environments.
        if (app()->environment('local', 'testing')) {
            $this->call(DemoAcademicSeeder::class);
            $this->seedDemoUsers();
        }
    }

    private function seedDemoUsers(): void
    {
        $school = School::firstOrCreate(
            ['slug' => 'demo-school'],
            [
                'name' => 'Demo School',
                'code' => 'DEMO01',
                'email' => 'info@demo.school',
                'country' => 'ET',
                'currency' => 'ETB',
                'timezone' => 'Africa/Addis_Ababa',
            ]
        );

        $accounts = [
            ['super@datnet.local', 'Super Administrator', 'super_admin', null],
            ['director@demo.school', 'School Director', 'school_director', $school->id],
            ['teacher@demo.school', 'Demo Teacher', 'teacher', $school->id],
        ];

        foreach ($accounts as [$email, $name, $role, $schoolId]) {
            $u = User::firstOrCreate(
                ['email' => $email],
                [
                    'school_id' => $schoolId,
                    'name' => $name,
                    'password' => Hash::make('password'),
                    'is_active' => true,
                ],
            );
            $u->assignRole($role);
        }

        $this->command?->info('Demo users: super@datnet.local / director@demo.school / teacher@demo.school (password: "password")');
    }
}
