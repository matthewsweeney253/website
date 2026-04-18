# Cyre Partners — Divi rebuild

Clean rebuild of [cyrepartners.com.au](https://cyrepartners.com.au). Keeps the
Divi theme and the original copy, structure, and images — but replaces the
tangle of ad-hoc custom CSS that was fighting Divi's cascade.

## What's here

```
cyre-divi-child/         Divi child theme — the thing you install in WordPress
  style.css              Child theme header (WordPress requires this)
  functions.php          Enqueues + filters (strips legacy inline styles, adds body classes)
  assets/css/
    variables.css        Design tokens (colours, type, spacing, radii)
    typography.css       Headings, body copy, links
    layout.css           Container, section, grid helpers
    components.css       Buttons, cards, forms, hero, FAQ, testimonial
    logo.css             Animated SVG logo + tagline animation + hero backdrop
    industry.css         Shared structure for the seven industry pages

content/                 Page copy as clean HTML — paste into Divi Code modules
  home.html              Homepage (animated logo, road/cityscape hero, Comply · Grow · Legacy)
  about.html
  matthew-sweeney.html
  services.html
  contact.html
  faq.html
  industries/            One file per industry page
    agriculture.html
    building-construction.html
    manufacturing.html
    professional-services.html
    real-estate-property.html
    retail-hospitality.html
    transport-logistics.html
    _template.html       Copy this for any new industry page
```

## Why a child theme (not a plugin, not custom CSS in the Divi options panel)

Three reasons the previous build had CSS conflicts:

1. **Rule order.** Custom CSS in Divi's theme options is injected *early*,
   so Divi's own per-module styles overrode it. The old build compensated with
   `!important` everywhere, which made future edits a guessing game.
2. **Inline styles in post content.** The old pages had `style="color: #1A3C6E"`
   etc. baked into `post_content`. Those inline styles trumped everything,
   including module-level colour choices made in the builder.
3. **No shared tokens.** Every hex code was hand-typed in multiple places.
   One colour change meant touching dozens of modules.

This child theme fixes all three:

- `functions.php` enqueues stylesheets **after** `divi-style`, so ours land
  last without `!important`.
- A filter on `the_content` strips the legacy inline `style="color:…"` /
  `style="font-style:…"` attributes so the child CSS controls presentation.
- `variables.css` holds every brand colour, font, spacing unit and radius.
  Everything else consumes those tokens.

## Install

1. **Upload the child theme.** Zip the `cyre-divi-child/` folder and install it
   under *Appearance → Themes → Add New → Upload*. Activate it.
   Divi stays as the parent theme — the child inherits everything, then layers
   the clean CSS on top.

2. **(Optional) Add a `screenshot.png`** to `cyre-divi-child/` — 1200×900 —
   so the theme card looks right in *Appearance → Themes*.

3. **Clear the cache.** If you're running WP Rocket / SG Optimiser / any
   other caching, purge after activating.

## Editing pages

For each page in `content/`:

1. Open the page in Divi Builder.
2. Delete the existing content.
3. Add a **Code module** and paste the matching `content/<page>.html`.
4. Save.

That's the fastest path. If you want the copy broken into Divi modules
(Text + Blurb + Button rather than one Code module), the HTML is section-by-
section for easy translation.

### Homepage specifics

- **Animated logo** — inline SVG in `content/home.html` with the class
  `cyre-logo-anim`. CSS in `assets/css/logo.css` draws the stroke in, then
  fills. Respects `prefers-reduced-motion`.
  Swap the placeholder paths for the final Cyre mark — keep the classes
  `cyre-logo`, `cyre-logo__mark`, `cyre-logo__word` and the animation
  will apply automatically.
- **Road / cityscape hero image** — referenced at
  `/wp-content/uploads/2026/04/cyre-hero-road-cityscape.jpg` with a
  WebP source. Upload your chosen image under that filename (or change
  the `<picture>` element) and the readable gradient tint is already wired.
- **Comply · Grow · Legacy tagline** — under the logo, above the H1. Gold
  dot separators and a staggered fade-in handled in `logo.css`.

## Editing the brand

Almost everything is a token. Change a colour or a typeface in
`assets/css/variables.css` and the whole site follows. Examples:

```css
--cyre-navy: #1A3C6E;         /* primary */
--cyre-burgundy: #A6310B;     /* CTA / accent */
--cyre-font-heading: 'Playfair Display', Georgia, serif;
```

Industry page accent colours live in `assets/css/industry.css` under the
`body.cyre-industry--<slug>` selectors.

## Deployment checklist

- [ ] Upload the zipped child theme; activate it.
- [ ] Confirm Divi parent theme version is current (child `Template: Divi`).
- [ ] Upload the homepage hero image at the filename referenced in
      `content/home.html`.
- [ ] Replace the placeholder SVG logo with final artwork (keep classes).
- [ ] Rebuild each page in Divi using the matching file in `content/`.
- [ ] Clear the page cache / regenerate Divi's static CSS
      (*Divi → Theme Options → Builder → Advanced → Regenerate Static CSS*).
- [ ] Spot-check on mobile (320px, 375px, 768px) and desktop (1280px, 1440px).

## Notes on what changed vs. the old site

- No inline `style="color: …"` attributes. Colour comes from stylesheets
  that own the cascade.
- No `!important` wars. One set of tokens, one place to change them.
- One font-sizing scale (modular, clamp-based) instead of five hand-picked pixel
  values per page.
- All industry pages share one layout + one stylesheet, with a single
  accent-colour token per industry.
- Respects `prefers-reduced-motion` — the animated logo and tagline stop
  animating for users who've asked for calmer interfaces.
