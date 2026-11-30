<?php

namespace App\Services;

use App\Enums\SystemRole;
use App\Models\Role;
use App\Models\School;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

class PermissionCatalog
{
    /**
     * @return array<string, list<array{name: string, label: string}>>
     */
    public static function grouped(): array
    {
        return [
            'admissions' => [
                ['name' => 'admissions.view', 'label' => 'View admissions & enquiries'],
                ['name' => 'admissions.create', 'label' => 'Create applications & enquiries'],
                ['name' => 'admissions.update', 'label' => 'Update admission stage & notes'],
                ['name' => 'admissions.approve', 'label' => 'Approve or reject applications'],
                ['name' => 'admissions.convert', 'label' => 'Convert approved applicant to student'],
            ],
            'students' => [
                ['name' => 'students.view', 'label' => 'View student profiles'],
                ['name' => 'students.manage', 'label' => 'Create, edit & promote students'],
                ['name' => 'students.import', 'label' => 'Bulk import students via Excel'],
                ['name' => 'students.export_dpdp', 'label' => 'DPDP data export & erasure'],
            ],
            'academics' => [
                ['name' => 'academics.view', 'label' => 'View classes, timetable & homework'],
                ['name' => 'academics.manage', 'label' => 'Manage classes, sections, subjects & timetable'],
                ['name' => 'homework.manage', 'label' => 'Post & manage homework assignments'],
            ],
            'attendance' => [
                ['name' => 'attendance.view', 'label' => 'View attendance registers & reports'],
                ['name' => 'attendance.mark', 'label' => 'Mark daily student attendance'],
                ['name' => 'attendance.override_lock', 'label' => 'Edit locked attendance'],
                ['name' => 'attendance.approve_leave', 'label' => 'Approve or reject leave requests'],
                ['name' => 'attendance.staff', 'label' => 'Manage staff attendance'],
            ],
            'fees' => [
                ['name' => 'fees.view', 'label' => 'View fee dues, ledger & receipts'],
                ['name' => 'fees.collect', 'label' => 'Collect fee payments & issue receipts'],
                ['name' => 'fees.refund', 'label' => 'Issue fee refunds'],
                ['name' => 'fees.manage_structure', 'label' => 'Manage fee heads, structures & discounts'],
            ],
            'exams' => [
                ['name' => 'exams.view', 'label' => 'View exams & results'],
                ['name' => 'exams.manage', 'label' => 'Create exams & grading scales'],
                ['name' => 'exams.enter_marks', 'label' => 'Enter student marks & co-scholastic grades'],
                ['name' => 'exams.publish', 'label' => 'Publish or unpublish exam results'],
            ],
            'communication' => [
                ['name' => 'notices.view', 'label' => 'View school notices'],
                ['name' => 'notices.send', 'label' => 'Compose & broadcast notices'],
                ['name' => 'whatsapp.manage', 'label' => 'Manage WhatsApp templates, rules & retries'],
            ],
            'cms' => [
                ['name' => 'cms.manage', 'label' => 'Edit public website pages, banners, gallery & staff'],
            ],
            'reports' => [
                ['name' => 'reports.view', 'label' => 'View & export analytics reports'],
            ],
            'certificates' => [
                ['name' => 'certificates.issue', 'label' => 'Issue Bonafide, TC & QR ID cards'],
            ],
            'extras' => [
                ['name' => 'transport.manage', 'label' => 'Manage transport routes, stops & vehicles'],
                ['name' => 'library.manage', 'label' => 'Manage library books & issues'],
                ['name' => 'inventory.manage', 'label' => 'Manage inventory & stationery'],
                ['name' => 'staff.manage', 'label' => 'Manage staff directory & payroll'],
            ],
            'administration' => [
                ['name' => 'settings.manage', 'label' => 'Manage school profile, branding & gateway keys'],
                ['name' => 'roles.manage', 'label' => 'Create & edit custom school roles'],
                ['name' => 'portal.parent', 'label' => 'Access parent portal features'],
                ['name' => 'portal.student', 'label' => 'Access student portal features'],
            ],
        ];
    }

    /**
     * @return list<string>
     */
    public static function allNames(): array
    {
        $names = [];
        foreach (self::grouped() as $items) {
            foreach ($items as $item) {
                $names[] = $item['name'];
            }
        }

        return $names;
    }

    public static function seedPermissions(): void
    {
        foreach (self::grouped() as $module => $items) {
            foreach ($items as $item) {
                Permission::query()->updateOrCreate(
                    ['name' => $item['name'], 'guard_name' => 'web'],
                    ['module' => $module, 'label' => $item['label']]
                );
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public static function seedSchoolRoles(School $school): void
    {
        self::seedPermissions();

        $registrar = app(PermissionRegistrar::class);
        $previousTeam = $registrar->getPermissionsTeamId();
        $registrar->setPermissionsTeamId($school->id);

        try {
            DB::transaction(function () use ($school): void {
                $all = self::allNames();
                $roleMap = [
                    SystemRole::SchoolAdmin->value => array_values(array_diff($all, ['portal.parent', 'portal.student'])),
                    SystemRole::Accountant->value => [
                        'students.view',
                        'fees.view',
                        'fees.collect',
                        'fees.refund',
                        'fees.manage_structure',
                        'reports.view',
                        'notices.view',
                    ],
                    SystemRole::Teacher->value => [
                        'students.view',
                        'academics.view',
                        'homework.manage',
                        'attendance.view',
                        'attendance.mark',
                        'attendance.approve_leave',
                        'exams.view',
                        'exams.enter_marks',
                        'notices.view',
                        'notices.send',
                    ],
                    SystemRole::Receptionist->value => [
                        'admissions.view',
                        'admissions.create',
                        'admissions.update',
                        'admissions.convert',
                        'students.view',
                        'notices.view',
                        'certificates.issue',
                    ],
                    SystemRole::Parent->value => [
                        'portal.parent',
                        'fees.view',
                        'attendance.view',
                        'exams.view',
                        'notices.view',
                        'academics.view',
                    ],
                    SystemRole::Student->value => [
                        'portal.student',
                        'academics.view',
                        'attendance.view',
                        'exams.view',
                        'notices.view',
                    ],
                ];

                foreach ($roleMap as $roleName => $permissions) {
                    /** @var Role $role */
                    $role = Role::query()->updateOrCreate(
                        [
                            'school_id' => $school->id,
                            'name' => $roleName,
                            'guard_name' => 'web',
                        ],
                        [
                            'label' => $roleName,
                            'is_system' => true,
                        ]
                    );

                    $role->syncPermissions($permissions);
                }
            });
        } finally {
            $registrar->setPermissionsTeamId($previousTeam);
            $registrar->forgetCachedPermissions();
        }
    }
}
