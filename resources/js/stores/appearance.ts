import { defineStore } from 'pinia';
import { computed, ref } from 'vue';
import type { Appearance, ResolvedAppearance } from '@/types';

function hasWindow(): boolean {
    return typeof window !== 'undefined';
}

/**
 * force the light theme onto the document root.
 *
 * this interface is light-only. the design system is built on paper, ink and
 * printed letters, and every surface in the app hardcodes a light colour —
 * `bg-white` cards, `bg-surface-50` panels, `text-ink-*` type. what it never
 * had was a matching dark theme; only the starter kit's semantic tokens flipped.
 *
 * that combination was actively harmful rather than merely unfinished. with
 * `.dark` on the root, `--foreground` became near-white while the fields stayed
 * white, so the text a user typed measured 1.15:1 against its own background
 * and `--muted-foreground` fell to 2.17:1 — and it switched itself on for
 * anyone whose operating system was set to dark, which is most phones.
 *
 * so the class is stripped, not toggled. leaving the removal here (rather than
 * only deleting the callers) means any code that still calls this cannot
 * reintroduce an unreadable page.
 */
export function applyTheme(): void {
    if (!hasWindow()) {
        return;
    }

    document.documentElement.classList.remove('dark');
}

/**
 * the viewer's theme preference.
 *
 * retained as a store so the settings plumbing and the `useAppearance()`
 * composable keep working, but it now resolves to light unconditionally. it is
 * kept rather than deleted because a real dark theme is a reasonable thing to
 * add later — at which point this is where it would be switched back on, once
 * every surface has a dark counterpart.
 */
export const useAppearanceStore = defineStore('appearance', () => {
    const appearance = ref<Appearance>('light');

    const resolvedAppearance = computed<ResolvedAppearance>(() => 'light');

    const isDark = computed(() => false);

    function updateAppearance(value: Appearance): void {
        appearance.value = value;
        applyTheme();
    }

    function syncFromStorage(): void {
        applyTheme();
    }

    return {
        appearance,
        resolvedAppearance,
        isDark,
        updateAppearance,
        syncFromStorage,
    };
});
