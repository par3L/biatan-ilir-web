<?php

declare(strict_types=1);

namespace App\Enums;

use App\Policies\SubmissionPolicy;

/**
 * System roles (SRS §3.1 — RBAC access matrix).
 *
 * Two families of role:
 *
 *   Citizen-side (work in the warga area)
 *     - {@see self::Citizen}  a resident who requests letters and edits their own data
 *     - {@see self::Rt}       a citizen additionally trusted to view their own RT's residents
 *
 *   Staff (work in the service dashboard)
 *     - {@see self::Publikasi}    edits public content: news, products, tourism, and the
 *                                 front-page copy (visi/misi/profil)
 *     - {@see self::Verification} checks citizen submissions and forwards them to the
 *                                 signing official (routed by {@see OfficialPosition})
 *     - {@see self::Official}     signs and issues the letters forwarded to their office;
 *                                 an issued letter returns to the citizen's dashboard
 *     - {@see self::SuperAdmin}   full administrative access: users, content, register, audit
 *
 * Signing is deliberately NOT granted to {@see self::SuperAdmin}. A signature is
 * a legal act tied to a named office-holder, so it stays with {@see self::Official}
 * alone — separation of duties, the same principle behind {@see SubmissionPolicy}
 * having no blanket administrator override.
 */
enum Role: string
{
    case Citizen = 'citizen';
    case Rt = 'rt';
    case Publikasi = 'publikasi';
    case Verification = 'verification';
    case Official = 'official';
    case SuperAdmin = 'super_admin';

    public function label(): string
    {
        return match ($this) {
            self::Citizen => 'Warga',
            self::Rt => 'Ketua RT',
            self::Publikasi => 'Staff Publikasi',
            self::Verification => 'Staff Verifikasi',
            self::Official => 'Staff Pejabat',
            self::SuperAdmin => 'Super Admin',
        };
    }

    /**
     * Roles that work inside the service dashboard rather than the citizen area.
     * A Ketua RT is a citizen with an extra view, so they stay citizen-side.
     */
    public function isStaff(): bool
    {
        return in_array($this, [self::Publikasi, self::Verification, self::Official, self::SuperAdmin], true);
    }

    /**
     * A Ketua RT may see the residents of their own RT (SRS §3.1 — RT scope).
     */
    public function isRtLeader(): bool
    {
        return $this === self::Rt;
    }

    /**
     * Roles that read and maintain the whole population register (SRS §3.1).
     * The RT scope is a narrower, read-only view handled separately.
     */
    public function canManageResidents(): bool
    {
        return in_array($this, [self::Verification, self::Official, self::SuperAdmin], true);
    }

    /**
     * Roles that edit public content and front-page copy (SRS F-01.7).
     */
    public function canManageContent(): bool
    {
        return in_array($this, [self::Publikasi, self::SuperAdmin], true);
    }

    /**
     * Roles that work the verification queue.
     */
    public function canVerify(): bool
    {
        return in_array($this, [self::Verification, self::SuperAdmin], true);
    }

    /**
     * Only an official signs and issues a letter — see the class note on why
     * this excludes the super administrator.
     */
    public function canValidate(): bool
    {
        return $this === self::Official;
    }

    /**
     * Full user and role administration (SRS F-03.6).
     */
    public function canManageUsers(): bool
    {
        return $this === self::SuperAdmin;
    }

    /**
     * Roles that may grant or revoke the Ketua RT role on a citizen account.
     * Broader than {@see self::canManageUsers()} because the office trusts its
     * verification staff and officials to appoint RT leaders.
     */
    public function canAssignRt(): bool
    {
        return in_array($this, [self::SuperAdmin, self::Verification, self::Official], true);
    }

    public function canViewAudit(): bool
    {
        return in_array($this, [self::Official, self::SuperAdmin], true);
    }
}
