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
 * paint the stored theme on first load and follow later os theme changes.
 *
 * runs before the vue app exists (see `app.ts`), so it deliberately touches the
 * document directly instead of the pinia store — the store reads the same
 * `localStorage` key when it is first used, so the two agree.
 */
export function initializeTheme(): void {
    if (typeof window === 'undefined') {
        return;
    }

    const stored = localStorage.getItem('appearance') as Appearance | null;

    applyTheme(stored ?? 'system');

    window
        .matchMedia('(prefers-color-scheme: dark)')
        .addEventListener('change', () => {
            applyTheme(
                (localStorage.getItem('appearance') as Appearance | null) ??
                    'system',
            );
        });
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
