import { usePage } from '@inertiajs/vue3';
import { defineStore } from 'pinia';
import { computed } from 'vue';
import type { Permissions, Role, VillageIdentity } from '@/types/sid';

/**
 * the signed-in session: who is using the app, what they may do, and how much
 * work is waiting for them.
 *
 * important — this store *derives* from inertia's shared page props; it never
 * keeps its own copy of them. the server is the single source of truth for
 * identity and authorisation (see `HandleInertiaRequests::share()`), so every
 * value here is a `computed` that re-reads the current page. copying auth data
 * into local state would let it drift out of date after a navigation, and a
 * stale permission flag on a government system is a security problem, not just
 * a ui glitch.
 *
 * the role flags are conveniences for hiding controls the server would refuse
 * anyway. they are never the authorisation itself — policies and middleware on
 * the server remain the actual gate.
 */
export const useSessionStore = defineStore('session', () => {
    const page = usePage();

    /** the authenticated user, or null when browsing the public portal. */
    const user = computed(() => page.props.auth?.user ?? null);

    const isAuthenticated = computed(() => user.value !== null);

    /** permission summary shared by the server for the current user. */
    const permissions = computed<Permissions | null>(
        () => (page.props.auth?.permissions ?? null) as Permissions | null,
    );

    const role = computed<Role | null>(() => permissions.value?.role ?? null);
    const roleLabel = computed(() => permissions.value?.roleLabel ?? '');

    /** office identity used by headers, footers and letterheads. */
    const village = computed(
        () => page.props.village as VillageIdentity | undefined,
    );

    /** outstanding work counts for the sidebar badges. */
    const queue = computed(
        () => (page.props.queue ?? {}) as Record<string, number>,
    );

    // capability flags (mirror App\Enums\Role)

    const isStaff = computed(() => permissions.value?.staff === true);
    const isRtLeader = computed(() => permissions.value?.rtLeader === true);
    const accountActive = computed(
        () => permissions.value?.accountActive === true,
    );
    const canManageResidents = computed(
        () => permissions.value?.manageResidents === true,
    );
    const canManageContent = computed(
        () => permissions.value?.manageContent === true,
    );
    const canManageUsers = computed(
        () => permissions.value?.manageUsers === true,
    );
    const canAssignRt = computed(() => permissions.value?.assignRt === true);
    const canVerify = computed(() => permissions.value?.verify === true);
    const canValidate = computed(() => permissions.value?.validate === true);
    const canViewAudit = computed(() => permissions.value?.viewAudit === true);

    /** true when the signed-in user holds any of the given roles. */
    function hasRole(...roles: Role[]): boolean {
        return role.value !== null && roles.includes(role.value);
    }

    return {
        user,
        isAuthenticated,
        permissions,
        role,
        roleLabel,
        village,
        queue,
        isStaff,
        isRtLeader,
        accountActive,
        canManageResidents,
        canManageContent,
        canManageUsers,
        canAssignRt,
        canVerify,
        canValidate,
        canViewAudit,
        hasRole,
    };
});
