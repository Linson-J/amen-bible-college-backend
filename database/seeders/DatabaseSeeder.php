<?php

namespace Database\Seeders;

use App\Enums\CourseStatus;
use App\Enums\DurationUnit;
use App\Enums\Role;
use App\Enums\UserStatus;
use App\Models\Course;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role as RoleModel;
use Spatie\Permission\PermissionRegistrar;

class DatabaseSeeder extends Seeder
{
    public const PERMISSIONS = [
        'students.view', 'students.create', 'students.update', 'students.deactivate',
        'courses.manage', 'enrollments.manage', 'payments.view', 'payments.change_status',
        'payments.mark_received_by_pastor', 'announcements.manage',
        'settings.manage', 'admins.manage',
    ];

    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (self::PERMISSIONS as $name) {
            Permission::findOrCreate($name, 'web');
        }

        $super = RoleModel::findOrCreate(Role::SuperAdmin->value, 'web');
        $super->syncPermissions(self::PERMISSIONS);

        $admin = RoleModel::findOrCreate(Role::Admin->value, 'web');
        $admin->syncPermissions(array_diff(self::PERMISSIONS, ['settings.manage', 'admins.manage']));

        RoleModel::findOrCreate(Role::Student->value, 'web');

        $email = env('SUPER_ADMIN_EMAIL', 'admin@example.org');
        $password = env('SUPER_ADMIN_PASSWORD', 'Admin@123');
        if ($password && ! User::where('email', $email)->exists()) {
            $user = User::create([
                'name' => 'Super Admin',
                'email' => $email,
                'password' => $password,
                'status' => UserStatus::Active,
                'must_change_password' => false, // the admin chooses when to change it (Admin → password page)
            ]);
            $user->assignRole(Role::SuperAdmin->value);
        }

        $courses = [
            ['Bachelor of Theology', 3, DurationUnit::Years],
            ['Diploma in Theology', 18, DurationUnit::Months],
            ['Certificate in Ministry', 6, DurationUnit::Months],
            ['Certificate in Lay Leadership', 12, DurationUnit::Weeks],
            ['Certificate in Youth Ministry', 6, DurationUnit::Weeks],
        ];
        foreach ($courses as $i => [$title, $value, $unit]) {
            Course::firstOrCreate(['title' => $title], [
                'short_description' => $title,
                'description' => '',
                'duration_value' => $value,
                'duration_unit' => $unit,
                'fee_amount' => null,
                'fee_currency' => 'CHF',
                'status' => CourseStatus::Draft,
                'sort_order' => $i,
            ]);
        }

        foreach ([
            'college_name' => 'Amen Bible College',
            'contact_email' => '',
            'contact_whatsapp' => '',
            'contact_whatsapp_message' => 'Hello, I would like to enrol in a course at Amen Bible College.',
            'office_hours' => '',
        ] as $key => $value) {
            if (Setting::where('key', $key)->doesntExist()) {
                Setting::put($key, $value);
            }
        }
    }
}
