<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissions = [
            // Platform
            'school.view', 'school.create', 'school.update', 'school.delete',
            'user.view', 'user.create', 'user.update', 'user.delete',
            'role.view', 'role.manage', 'audit.view',
            // Academic
            'academic_year.view', 'academic_year.manage',
            'term.view', 'term.manage',
            'grade_level.view', 'grade_level.manage',
            'section.view', 'section.manage',
            'subject.view', 'subject.manage',

            'department.view', 'department.manage',
'classroom.view', 'classroom.manage',
'holiday.view', 'holiday.manage',
'curriculum.view', 'curriculum.manage',
'timetable.view', 'timetable.manage',
'teacher_assignment.view', 'teacher_assignment.manage',
            // Students
            'student.view', 'student.create', 'student.update', 'student.delete',
            'student.enroll', 'student.transfer',
            'guardian.view', 'guardian.manage',

            //school_director

            'department.view', 'classroom.view', 'holiday.view',
            'curriculum.view', 'timetable.view', 'teacher_assignment.view',
            // Teachers
            'teacher.view', 'teacher.manage',
            'timetable.view',

            // Attendance
            'attendance.view', 'attendance.take', 'attendance.correct', 'attendance.approve',
            // Exams
            'exam.view', 'exam.manage', 'grade.enter', 'grade.review',
            'grade.publish', 'grade.correct',
            // Assignments
            'assignment.view', 'assignment.manage', 'submission.grade',
            // Finance
            'fee_structure.manage', 'invoice.view', 'invoice.manage',
            'payment.record', 'payment.verify', 'payment.reverse', 'finance.report',
            // HR
            'employee.view', 'employee.manage',
            'leave.view', 'leave.manage', 'payroll.view', 'payroll.process',
            // Communication
            'announcement.view', 'announcement.manage', 'message.send',
            // Reports
            'report.view', 'report.export',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
        }

        $roles = [
            'super_admin', 'school_director', 'academic_manager', 'department_head',
            'registrar', 'examination_officer', 'finance_manager', 'hr_manager',
            'teacher', 'student', 'parent', 'support',
        ];

        foreach ($roles as $role) {
            Role::firstOrCreate(['name' => $role, 'guard_name' => 'web']);
        }

        // super_admin: everything
        Role::findByName('super_admin')->syncPermissions($permissions);

        $map = [
            'school_director' => [
                'school.view', 'user.view', 'role.view', 'audit.view',
                'academic_year.view', 'term.view', 'grade_level.view', 'section.view', 'subject.view',
                'student.view', 'guardian.view', 'teacher.view',
                'attendance.view', 'attendance.approve',
                'exam.view', 'grade.review', 'grade.publish',
                'assignment.view',
                'invoice.view', 'payment.verify', 'finance.report',
                'employee.view', 'leave.view', 'leave.manage', 'payroll.view',
                'announcement.view', 'announcement.manage',
                'report.view', 'report.export',
            ],
            'academic_manager' => [
                'academic_year.view', 'academic_year.manage',
                'term.view', 'term.manage',
                'grade_level.view', 'grade_level.manage',
                'section.view', 'section.manage',
                'subject.view', 'subject.manage',
                'student.view', 'teacher.view',
                'attendance.view',
                'exam.view', 'exam.manage', 'grade.review', 'grade.publish',
                'assignment.view', 'assignment.manage',
                'announcement.view', 'report.view',
            ],
            'registrar' => [
                'student.view', 'student.create', 'student.update', 'student.enroll', 'student.transfer',
                'guardian.view', 'guardian.manage',
                'grade_level.view', 'section.view',
                'report.view',
            ],
            'examination_officer' => [
                'exam.view', 'exam.manage', 'grade.review', 'grade.publish',
                'grade.correct', 'student.view', 'report.view',
            ],
            'finance_manager' => [
                'fee_structure.manage', 'invoice.view', 'invoice.manage',
                'payment.record', 'payment.verify', 'payment.reverse',
                'finance.report', 'report.view', 'report.export',
            ],
            'hr_manager' => [
                'employee.view', 'employee.manage', 'leave.view', 'leave.manage',
                'payroll.view', 'payroll.process', 'report.view',
            ],
            'teacher' => [
                'student.view', 'attendance.view', 'attendance.take',
                'assignment.view', 'assignment.manage', 'submission.grade',
                'grade.enter', 'exam.view',
            ],
            'student' => ['assignment.view', 'exam.view'],
            'parent' => ['student.view', 'attendance.view', 'invoice.view'],
            'support' => ['student.view', 'announcement.view'],
        ];

        foreach ($map as $roleName => $perms) {
            Role::findByName($roleName)->syncPermissions($perms);
        }

        // Phase 11: operational permissions
        $opPermissions = [
            'library.view', 'library.manage',
            'transport.view', 'transport.manage',
            'inventory.view', 'inventory.manage',
            'discipline.view', 'discipline.manage',
        ];
        foreach ($opPermissions as $perm) {
            Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
        }
        Role::findByName('super_admin')->givePermissionTo($opPermissions);
        Role::findByName('school_director')->givePermissionTo($opPermissions);
        Role::findByName('support')->givePermissionTo($opPermissions);
        Role::findByName('academic_manager')->givePermissionTo(['library.view', 'discipline.view', 'discipline.manage']);
        Role::findByName('teacher')->givePermissionTo(['library.view', 'discipline.view']);
        Role::findByName('registrar')->givePermissionTo(['discipline.view']);
    }
}