import type { Directive } from 'vue';

/**
 * element → observer, so a page change can disconnect what it created.
 *
 * a WeakMap rather than a Map: if a node is dropped without `unmounted` firing
 * for any reason, nothing here holds a reference that would keep it in memory.
 */
const observers = new WeakMap<HTMLElement, IntersectionObserver>();

/**
 * `v-reveal` — fade a below-the-fold element up as it scrolls into view.
 *
 * three rules keep this from becoming the kind of motion that hurts a page
 * rather than helping it:
 *
 * 1. **nothing above the fold.** published measurements on hero animation put
 *    an LCP regression from under 2s to 5.3s down to animating the headline in.
 *    this directive is for content below the fold only; the hero paints at its
 *    final opacity and never moves.
 *
 * 2. **the hidden state is applied here, not in the markup.** if the stylesheet
 *    hid these elements on its own, a visitor whose javascript failed would get
 *    a blank page and a crawler would index nothing. no script, no attribute,
 *    no hiding.
 *
 * 3. **it declines to run under `prefers-reduced-motion`.** somebody who asked
 *    their system for less movement gets the page immediately and completely,
 *    not a faster version of the animation.
 *
 * the observer disconnects after the first reveal: this is an entrance, not a
 * scroll-linked effect, and an element that re-hid itself on the way back up
 * would be a distraction on a long page.
 */
export const reveal: Directive<HTMLElement> = {
    mounted(el, binding) {
        // ssr, or a browser too old for the observer: leave the element alone
        // and visible.
        if (
            typeof window === 'undefined' ||
            !('IntersectionObserver' in window)
        ) {
            return;
        }

        if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            return;
        }

        el.dataset.reveal = '';

        // `v-reveal.stagger` cascades the children instead of moving the block
        // as one piece — see the rules in app.css.
        if (binding.modifiers.stagger) {
            el.dataset.revealStagger = '';
        }

        // already scrolled past at mount — a restored scroll position, a deep
        // anchor, or a back-navigation. the observer would report "not
        // intersecting" and then stay quiet, leaving this block invisible until
        // the visitor happened to scroll back up to it. show it at once; there
        // is no entrance to play for something behind the viewport.
        if (el.getBoundingClientRect().bottom <= 0) {
            el.dataset.reveal = 'in';

            return;
        }

        const observer = new IntersectionObserver(
            (entries) => {
                for (const entry of entries) {
                    if (!entry.isIntersecting) {
                        continue;
                    }

                    el.dataset.reveal = 'in';
                    observer.disconnect();
                }
            },
            {
                // a tenth of the viewport of lead-in, so the movement finishes
                // about when the element reaches comfortable reading height
                // rather than starting the moment its top edge appears.
                rootMargin: '0px 0px -10% 0px',
                threshold: 0.05,
            },
        );

        observer.observe(el);

        // keep a handle so `unmounted` can release it: inertia swaps pages
        // without a full reload, and an observer left watching a detached node
        // keeps that node alive.
        observers.set(el, observer);
    },

    unmounted(el) {
        observers.get(el)?.disconnect();
        observers.delete(el);
    },
};
