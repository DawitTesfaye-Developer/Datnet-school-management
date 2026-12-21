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
        $this->call(RolePermissionSeeder::class);
        $this->call(DemoAcademicSeeder::class);
        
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

        $superAdmin = User::firstOrCreate(
            ['email' => 'super@datnet.local'],
            [
                'name' => 'Super Administrator',
                'password' => Hash::make('password'),
                'is_active' => true,
            ]
        );
        $superAdmin->assignRole('super_admin');

        $director = User::firstOrCreate(
            ['email' => 'director@demo.school'],
            [
                'school_id' => $school->id,
                'name' => 'School Director',
                'password' => Hash::make('password'),
                'is_active' => true,
            ]
        );
        $director->assignRole('school_director');

        $teacher = User::firstOrCreate(
            ['email' => 'teacher@demo.school'],
            [
                'school_id' => $school->id,
                'name' => 'Demo Teacher',
                'password' => Hash::make('password'),
                'is_active' => true,
            ]
        );
        $teacher->assignRole('teacher');

        $this->command?->info('Demo users:');
        $this->command?->info('  super@datnet.local / password');
        $this->command?->info('  director@demo.school / password');
        $this->command?->info('  teacher@demo.school / password');
    }
}