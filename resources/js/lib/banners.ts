/**
 * backdrop photographs for the public page banners.
 *
 * every public page opens with a banner, and a banner over a photograph of the
 * place says more about Biatan Ilir in a second than the heading text does in a
 * paragraph. the photographs live in `public/images/static/backgrounds/` and are
 * served from this origin — the content-security-policy allows `img-src 'self'`
 * only, so a hotlinked stock photo would simply be blocked by the browser.
 *
 * ## adding more photographs
 *
 * only `pemapak-bg.webp` (Pantai Pemapak, pesisir Biatan) ships with the
 * repository today, so every section currently points at it. to give a section
 * its own backdrop:
 *
 * 1. save a **.webp** around 1600×900, ideally under 400 KB, into
 *    `public/images/static/backgrounds/`
 * 2. change that section's line below
 *
 * nothing else needs to change: `PageHeading` lays a brand-coloured scrim over
 * whatever it is given, so the heading stays legible on a bright beach shot and
 * on a dark forest one alike.
 *
 * subjects worth photographing for the remaining sections: madu kelulut Biatan
 * Ilir, kebun kelapa sawit dan karet warga, pesisir dan pulau di Berau, kantor
 * kampung, serta kegiatan gotong royong.
 */

/** Pantai Pemapak — the one photograph currently in the repository. */
const PEMAPAK = '/images/static/backgrounds/pemapak-bg.webp';

export const banner = {
    /** used whenever a page does not name its own backdrop. */
    default: PEMAPAK,
    profile: PEMAPAK,
    location: PEMAPAK,
    structure: PEMAPAK,
    /** replace with a photo of madu kelulut or another produk unggulan. */
    products: PEMAPAK,
    tourism: PEMAPAK,
    news: PEMAPAK,
    services: PEMAPAK,
    verify: PEMAPAK,
} as const;

export type BannerKey = keyof typeof banner;
