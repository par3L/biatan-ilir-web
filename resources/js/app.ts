import { createInertiaApp } from '@inertiajs/vue3';
import { createPinia } from 'pinia';
import { initializeTheme } from '@/composables/useAppearance';
import AppLayout from '@/layouts/AppLayout.vue';
import AuthLayout from '@/layouts/AuthLayout.vue';
import DashboardLayout from '@/layouts/DashboardLayout.vue';
import PortalLayout from '@/layouts/PortalLayout.vue';
import SettingsLayout from '@/layouts/settings/Layout.vue';
import { initializeFlashToast } from '@/lib/flashToast';

const appName = import.meta.env.VITE_APP_NAME || 'SID Biatan Ilir';

/** Public pages that render inside the portal shell. */
const PORTAL_PREFIXES = ['portal/', 'services/', 'verify/'];

/** Signed-in pages that render inside the dashboard shell. */
const DASHBOARD_PREFIXES = [
    'dashboard/',
    'submissions/',
    'staff/',
    'validation/',
    'admin/',
    'publikasi/',
    'rt/',
];

createInertiaApp({
    title: (title) => (title ? `${title} - ${appName}` : appName),
    layout: (name) => {
        switch (true) {
            // The printable letter is a document, not a page in a shell.
            case name === 'letter/Print':
                return null;
            case PORTAL_PREFIXES.some((prefix) => name.startsWith(prefix)):
                return PortalLayout;
            case DASHBOARD_PREFIXES.some((prefix) => name.startsWith(prefix)):
                return DashboardLayout;
            case name.startsWith('auth/'):
                return AuthLayout;
            case name.startsWith('settings/'):
                return [DashboardLayout, SettingsLayout];
            default:
                return AppLayout;
        }
    },
    /*
     * Register Pinia on the Vue app.
     *
     * `withApp` is used rather than a custom `setup` so Inertia keeps owning how
     * the app is created and mounted — including its CSR/SSR branching and the
     * automatic page resolution provided by `@inertiajs/vite`. Overriding
     * `setup` would mean re-implementing all of that by hand.
     *
     * The Pinia instance is created per app rather than as a module singleton,
     * so a server-rendered request can never leak state into another request.
     */
    withApp: (app) => {
        app.use(createPinia());
    },
    progress: {
        color: '#10AAC9',
    },
});

// This will set light / dark mode on page load...
initializeTheme();

// This will listen for flash toast data from the server...
initializeFlashToast();
