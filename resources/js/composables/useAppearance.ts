import { storeToRefs } from 'pinia';
import type { ComputedRef, Ref } from 'vue';
import { applyTheme, useAppearanceStore } from '@/stores/appearance';
import type { Appearance, ResolvedAppearance } from '@/types';

export type { Appearance, ResolvedAppearance };

export type UseAppearanceReturn = {
    appearance: Ref<Appearance>;
    resolvedAppearance: ComputedRef<ResolvedAppearance>;
    updateAppearance: (value: Appearance) => void;
};

/** re-exported so callers that only need to paint the theme need not know the store. */
export { applyTheme as updateTheme };

/**
 * paint the theme on first load.
 *
 * runs before the vue app exists (see `app.ts`), so it touches the document
 * directly rather than the pinia store. the os theme is deliberately not
 * followed any more: the interface is light-only, and tracking
 * `prefers-color-scheme` is exactly what used to switch a broken dark palette on
 * for anyone whose phone was set to dark. see {@see applyTheme}.
 */
export function initializeTheme(): void {
    applyTheme();
}

/**
 * thin wrapper over {@see useAppearanceStore}, kept so existing components keep
 * their current api while the preference itself lives in pinia.
 */
export function useAppearance(): UseAppearanceReturn {
    const store = useAppearanceStore();

    // `storeToRefs` is required: reading `store.appearance` through the store
    // proxy unwraps the ref and would hand back a plain, non-reactive string.
    const { appearance, resolvedAppearance } = storeToRefs(store);

    return {
        appearance: appearance as Ref<Appearance>,
        resolvedAppearance:
            resolvedAppearance as ComputedRef<ResolvedAppearance>,
        updateAppearance: store.updateAppearance,
    };
}
