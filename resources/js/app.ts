import { createInertiaApp } from '@inertiajs/vue3';
import { createPinia } from 'pinia';
import { initializeTheme } from '@/composables/useAppearance';
import { reveal } from '@/directives/reveal';
import AuthLayout from '@/layouts/AuthLayout.vue';
import DashboardLayout from '@/layouts/DashboardLayout.vue';
import PortalLayout from '@/layouts/PortalLayout.vue';
import SettingsLayout from '@/layouts/settings/Layout.vue';
import { initializeFlashToast } from '@/lib/flashToast';

const appName =
    import.meta.env.VITE_APP_NAME || 'Website Resmi Kampung Biatan Ilir';

/** public pages that render inside the portal shell. */
const PORTAL_PREFIXES = ['portal/', 'services/', 'verify/'];

/** signed-in pages that render inside the dashboard shell. */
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
            // the printable letter is a document, not a page in a shell.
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
            // every page component in this app matches one of the branches
            // above; this exists so a newly added page renders inside *a*
            // shell rather than bare while its prefix is being registered.
            // the public shell is the safe default: it assumes nothing about
            // who is signed in.
            default:
                return PortalLayout;
        }
    },
    /*
     * register pinia on the vue app.
     *
     * `withApp` is used rather than a custom `setup` so inertia keeps owning how
     * the app is created and mounted — including its csr/ssr branching and the
     * automatic page resolution provided by `@inertiajs/vite`. overriding
     * `setup` would mean re-implementing all of that by hand.
     *
     * the pinia instance is created per app rather than as a module singleton,
     * so a server-rendered request can never leak state into another request.
     */
    withApp: (app) => {
        app.use(createPinia());
        app.directive('reveal', reveal);
    },
    progress: {
        color: '#10AAC9',
    },
});

// this will set light / dark mode on page load...
initializeTheme();

// this will listen for flash toast data from the server...
initializeFlashToast();
