<?php

namespace App\Enums;

/**
 * Values allowed in USER_ACCOUNT.role (matches the CK_USER_ACCOUNT_role check).
 */
enum UserRole: string
{
    case Student = 'student';
    case FacultySupervisor = 'faculty_supervisor';
    case Company = 'company';
    case CompanySupervisor = 'company_supervisor';
    case Admin = 'admin';

    /**
     * Role caption shown under the user's name in the portal top bar.
     */
    public function label(): string
    {
        return match ($this) {
            self::Student => 'Student',
            self::FacultySupervisor => 'Faculty Supervisor',
            self::Company => 'Company HR Admin',
            self::CompanySupervisor => 'Company Supervisor',
            self::Admin => 'LI Administrator',
        };
    }

    /**
     * The portal (route name prefix / config/portals.php key) for this role.
     */
    public function portal(): string
    {
        return match ($this) {
            self::Student => 'student',
            self::FacultySupervisor => 'lecturer',
            self::Company => 'company',
            self::CompanySupervisor => 'supervisor',
            self::Admin => 'admin',
        };
    }
}
