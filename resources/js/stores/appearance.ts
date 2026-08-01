import { defineStore } from 'pinia';
import { computed, ref } from 'vue';
import type { Appearance, ResolvedAppearance } from '@/types';

const STORAGE_KEY = 'appearance';

function hasWindow(): boolean {
    return typeof window !== 'undefined';
}

function storedAppearance(): Appearance | null {
    if (!hasWindow()) {
        return null;
    }

    return localStorage.getItem(STORAGE_KEY) as Appearance | null;
}

function prefersDark(): boolean {
    return (
        hasWindow() && window.matchMedia('(prefers-color-scheme: dark)').matches
    );
}

/** Apply the resolved theme to the document root. */
export function applyTheme(value: Appearance): void {
    if (!hasWindow()) {
        return;
    }

    const isDark = value === 'system' ? prefersDark() : value === 'dark';

    document.documentElement.classList.toggle('dark', isDark);
}

function persist(value: Appearance): void {
    if (!hasWindow()) {
        return;
    }

    // localStorage for the client, cookie so a server render can match it.
    localStorage.setItem(STORAGE_KEY, value);
    document.cookie = `${STORAGE_KEY}=${value};path=/;max-age=${365 * 24 * 60 * 60};SameSite=Lax`;
}

/**
 * The viewer's light/dark preference.
 *
 * A user preference that outlives any single page is exactly the kind of state
 * Pinia should own, so this store is the source of truth. The `useAppearance()`
 * composable delegates here, which keeps the existing components working while
 * there is only one place the preference actually lives.
 */
export const useAppearanceStore = defineStore('appearance', () => {
    const appearance = ref<Appearance>(storedAppearance() ?? 'system');

    /** The concrete theme in effect once `system` is resolved. */
    const resolvedAppearance = computed<ResolvedAppearance>(() =>
        appearance.value === 'system'
            ? prefersDark()
                ? 'dark'
                : 'light'
            : appearance.value,
    );

    const isDark = computed(() => resolvedAppearance.value === 'dark');

    function updateAppearance(value: Appearance): void {
        appearance.value = value;
        persist(value);
        applyTheme(value);
    }

    /**
     * Re-read the stored preference and reapply it. Used when the OS theme
     * changes while the app is open.
     */
    function syncFromStorage(): void {
        appearance.value = storedAppearance() ?? 'system';
        applyTheme(appearance.value);
    }

    return {
        appearance,
        resolvedAppearance,
        isDark,
        updateAppearance,
        syncFromStorage,
    };
});
