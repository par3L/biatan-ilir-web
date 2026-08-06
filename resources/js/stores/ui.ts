import { defineStore } from 'pinia';
import { ref } from 'vue';

/**
 * transient interface state that belongs to the client alone: which navigation
 * panels are open.
 *
 * this is genuine client state — the server has no opinion on whether a mobile
 * drawer is open — which is exactly what pinia is for. keeping it in one store
 * rather than in each layout means any component can close the drawers (for
 * example after a navigation) without prop-drilling or emitting events.
 */
export const useUiStore = defineStore('ui', () => {
    /** mobile sidebar drawer in the service dashboard. */
    const sidebarOpen = ref(false);

    /** account dropdown in the dashboard top bar. */
    const accountMenuOpen = ref(false);

    /** mobile navigation drawer on the public portal. */
    const portalMenuOpen = ref(false);

    /**
     * key (the nav item's href) of the open portal navigation dropdown, or null
     * when none is open. only one may be open at a time, which is why this is a
     * single value rather than a flag per menu.
     */
    const portalDropdown = ref<string | null>(null);

    function toggleSidebar(): void {
        sidebarOpen.value = !sidebarOpen.value;
    }

    function toggleAccountMenu(): void {
        accountMenuOpen.value = !accountMenuOpen.value;
    }

    function togglePortalMenu(): void {
        portalMenuOpen.value = !portalMenuOpen.value;
    }

    /** open the given dropdown, close it when it is already open. */
    function togglePortalDropdown(key: string): void {
        portalDropdown.value = portalDropdown.value === key ? null : key;
    }

    /** open the given dropdown (used by hover/focus intent). */
    function openPortalDropdown(key: string): void {
        portalDropdown.value = key;
    }

    function closePortalDropdown(): void {
        portalDropdown.value = null;
    }

    /**
     * close every panel. called on navigation so a drawer never stays open over
     * the page the user just moved to.
     */
    function closeAll(): void {
        sidebarOpen.value = false;
        accountMenuOpen.value = false;
        portalMenuOpen.value = false;
        portalDropdown.value = null;
    }

    return {
        sidebarOpen,
        accountMenuOpen,
        portalMenuOpen,
        portalDropdown,
        toggleSidebar,
        toggleAccountMenu,
        togglePortalMenu,
        togglePortalDropdown,
        openPortalDropdown,
        closePortalDropdown,
        closeAll,
    };
});
