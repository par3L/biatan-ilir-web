<?php

declare(strict_types=1);

namespace App\Enums;

use App\Policies\SubmissionPolicy;

/**
 * system roles (srs §3.1 — rbac access matrix).
 *
 * two families of role:
 *
 *   citizen-side (work in the warga area)
 *     - {@see self::Citizen}  a resident who requests letters and edits their own data
 *     - {@see self::Rt}       a citizen additionally trusted to view their own rt's residents
 *
 *   staff (work in the service dashboard)
 *     - {@see self::Publikasi}    edits public content: news, products, tourism, and the
 *                                 front-page copy (visi/misi/profil)
 *     - {@see self::Verification} checks citizen submissions and forwards them to the
 *                                 signing official (routed by {@see OfficialPosition})
 *     - {@see self::Official}     signs and issues the letters forwarded to their office;
 *                                 an issued letter returns to the citizen's dashboard
 *     - {@see self::SuperAdmin}   full administrative access: users, content, register, audit
 *
 * signing is deliberately not granted to {@see self::SuperAdmin}. a signature is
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
     * roles that work inside the service dashboard rather than the citizen area.
     * a ketua rt is a citizen with an extra view, so they stay citizen-side.
     */
    public function isStaff(): bool
    {
        return in_array($this, [self::Publikasi, self::Verification, self::Official, self::SuperAdmin], true);
    }

    /**
     * a ketua rt may see the residents of their own rt (srs §3.1 — rt scope).
     */
    public function isRtLeader(): bool
    {
        return $this === self::Rt;
    }

    /**
     * roles that read and maintain the whole population register (srs §3.1).
     * the rt scope is a narrower, read-only view handled separately.
     */
    public function canManageResidents(): bool
    {
        return in_array($this, [self::Verification, self::Official, self::SuperAdmin], true);
    }

    /**
     * roles that edit public content and front-page copy (srs f-01.7).
     */
    public function canManageContent(): bool
    {
        return in_array($this, [self::Publikasi, self::SuperAdmin], true);
    }

    /**
     * roles that work the verification queue.
     */
    public function canVerify(): bool
    {
        return in_array($this, [self::Verification, self::SuperAdmin], true);
    }

    /**
     * only an official signs and issues a letter — see the class note on why
     * this excludes the super administrator.
     */
    public function canValidate(): bool
    {
        return $this === self::Official;
    }

    /**
     * full user and role administration (srs f-03.6).
     */
    public function canManageUsers(): bool
    {
        return $this === self::SuperAdmin;
    }

    /**
     * roles that may grant or revoke the ketua rt role on a citizen account.
     * broader than {@see self::canManageUsers()} because the office trusts its
     * verification staff and officials to appoint rt leaders.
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
