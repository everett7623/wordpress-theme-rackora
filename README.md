<div align="center">

<img src="assets/images/rackora-mark.svg" alt="Rackora" width="96" height="96" />

# Rackora for WordPress

A minimal, content-first WordPress block theme for independent publishing, knowledge bases, and technical writing.

**English** · [简体中文](README.zh-CN.md) · [Live Demo (WordPress Playground)](https://playground.wordpress.net/?blueprint-url=https://raw.githubusercontent.com/everett7623/wordpress-theme-rackora/main/docs/blueprint.json)

</div>

Rackora brings the quiet, low-image editorial layout of [Rackora for Halo](https://github.com/everett7623/halo-theme-rackora) to native WordPress Full Site Editing (FSE). Built on `theme.json` v3 tokens, curated style variations, translatable PHP block patterns, core blocks first, and 21 lightweight server-rendered blocks — with zero build step required at runtime.

- Current version: `v0.8.4`
- Requirements: WordPress `>= 7.0` (tested up to `7.1`), PHP `>= 7.4`
- Live demo: [Try in WordPress Playground](https://playground.wordpress.net/?blueprint-url=https://raw.githubusercontent.com/everett7623/wordpress-theme-rackora/main/docs/blueprint.json) (runs entirely in your browser)
- Changelog: [CHANGELOG.md](CHANGELOG.md)
- License: [GPL-3.0-or-later](LICENSE)
- Issues & feedback: [GitHub Issues](https://github.com/everett7623/wordpress-theme-rackora/issues)

![Rackora theme cover](docs/marketplace-cover.png)

## Screenshots

|                         Home (Light)                          |                          Home (Dark)                          |
| :-----------------------------------------------------------: | :-----------------------------------------------------------: |
| <img src="docs/screenshots/home-light.png" alt="Home light mode" width="600" /> | <img src="docs/screenshots/home-dark.png" alt="Home dark mode" width="600" /> |
|                          **Single Post**                           |                           **Mobile**                           |
| <img src="docs/screenshots/post.png" alt="Single post" width="600" /> | <img src="docs/screenshots/home-mobile.png" alt="Mobile home" width="240" /> |
|                          **Archives Timeline**                           |                                                                |
| <img src="docs/screenshots/archives.png" alt="Archives timeline" width="600" /> |                                                                |

## Highlights

- **Editorial front page**: Profile card (logo, tagline, social links, site stats), category list with counts, tag cloud, and pinned post badges.
- **Technical reading experience**: Breadcrumbs, excerpt deck, author & dates, content verification date, reading time & view count, commercial relationship disclosure, server-rendered table of contents with one-click `#` anchor link copy, reading progress bar, syntax highlighting (20 languages via bundled Highlight.js, line counts, auto-collapsing blocks over 24 lines, copy button), responsive data & comparison tables, image lightbox (with original link and small-icon filtering), share bar, post series, related posts, copyright notice, adjacent posts, and threaded comments.
- **Documentation template**: Dedicated `Documentation` (`single-docs`) post template with a persistent sidebar TOC and highlighted same-category navigation.
- **Complete index templates**: Chronological Archives timeline, All Categories, All Tags, Links directory, About page, and Date archives.
- **Color schemes & Style Variations**: Light, Dark, and Follow-system modes with zero-flash persistence, optional **dark-mode alternate logo**, and 3 bundled editorial style variations (`Warm Paper`, `Slate Technical`, `High Contrast`) in Site Editor → Styles — plus clean print styles and `prefers-reduced-motion` support.
- **Built-in page-level SEO**: `<meta name="description">`, self-referencing paginated canonicals, `rel="prev/next"`, Open Graph (with `article:section`, `article:tag`, and image dimensions), Twitter Cards, RFC 9309 `robots.txt` search exclusions, per-post/term indexing controls, and JSON-LD (`WebSite` + `SearchAction`, `Organization`, `BlogPosting` / `TechArticle`, `BreadcrumbList`, `CollectionPage`, `ProfilePage`, `WebPage` / `AboutPage`). Automatically yields when Yoast SEO, Rank Math, All in One SEO, SEOPress, The SEO Framework, Slim SEO, or Squirrly SEO is active.
- **Editorial workflow tools**: Per-post verification & next-review-due dates with sortable admin columns, review-status filters, and a Dashboard review widget; cache-friendly session-deduped view counting with bounded server-side rate limiting.
- **Privacy-first by default**: Zero external fonts, scripts, or trackers loaded out of the box. Optional GA4, Microsoft Clarity, and Baidu Analytics are off by default.
- **Bilingual ready**: Full English source strings and bundled Simplified Chinese (`zh_CN`) translations.

## Installation

1. Download `rackora-X.Y.Z.zip` from [GitHub Releases](https://github.com/everett7623/wordpress-theme-rackora/releases).
2. In WordPress Admin, go to **Appearance → Themes → Add New → Upload Theme**, upload the ZIP, and activate **Rackora**.

No build step is needed at runtime; you can also clone this repository directly into `wp-content/themes/rackora`.

## Quick Start

1. **Site identity & logos**: Set your site title and tagline under **Settings → General**. Configure the primary logo in the Site Editor **Site Logo** block (falls back to the built-in Rackora mark). If you need an alternate logo for dark mode, upload it under **Appearance → Rackora → Dark mode logo**.
2. **Index pages**: Create pages with the following slugs (templates apply automatically or can be selected manually in the Page sidebar):

   | Page       | Slug         | Template       |
   | ---------- | ------------ | -------------- |
   | Archives   | `archives`   | Archives       |
   | Categories | `categories` | All categories |
   | Tags       | `tags`       | All tags       |
   | Links      | `links`      | Links          |
   | About      | `about`      | About          |

   A page's manual excerpt is shown as the intro deck beneath its title. Header/sidebar/footer links automatically point to these pages once published.

3. **Navigation**: Manage menus in **Appearance → Editor → Navigation** and assign them to the Header and Footer navigation blocks.
4. **Styles & Style Variations**: Open **Appearance → Editor → Styles** to switch between **Default**, **Warm Paper**, **Slate Technical**, and **High Contrast**, or customize accent colors, fonts, and widths. Dark mode automatically derives a balanced accent shade from your chosen accent color.
5. **Theme settings**: **Appearance → Rackora** holds only site-level options without a native WordPress location: default color scheme, dark-mode logo, launch date, filing info, default license & share targets, sponsor disclosure, SEO (including Organization `sameAs` presets), view counting scope, analytics, and one-click cache refresh.
6. **Documentation layout**: Choose the **Documentation** template in the post editor sidebar for structured guides.

## Custom Blocks

All 21 Rackora blocks are server-rendered and grouped under the **Rackora** category in the inserter:

| Block                  | Purpose                                            | Block                  | Purpose                                  |
| ---------------------- | -------------------------------------------------- | ---------------------- | ---------------------------------------- |
| Home heading           | Eyebrow, site H1, tagline, post count              | Site stats             | Visits, posts, comments, categories, days |
| Post card              | Query Loop item card with pinned/category/meta     | Pagination             | Previous / current page / next           |
| Archive heading        | Archive, search, and index page H1 + description   | Archives timeline      | Posts grouped by year and month          |
| Post meta              | Excerpt deck, author, dates, reading time, views   | Post disclosure        | Affiliate / sponsored / self-purchased   |
| Table of contents      | Server-rendered H2/H3 outline + mobile drawer      | Recent post comments   | Sidebar comment summary for current post |
| Share bar              | 8 platforms + copy link with live feedback         | Post series            | Ordered list of posts in the same series |
| Related posts          | Primary category first, tag fallback               | Author & license       | Canonical link, author, date, license    |
| Featured entry         | Category-pinned featured post callout              | Term index             | Full categories or tags grid             |
| Friend links           | WordPress Link Manager grid with group filters     | Color scheme toggle    | Header light/dark switch                 |
| Ad slot & Ad card      | Disclosed sponsor cards with `rel="sponsored"`     | Filing                 | ICP / public security filing links       |

## SEO & Privacy

- **Automatic SEO plugin detection**: Detects Yoast SEO, Rank Math, All in One SEO, SEOPress, The SEO Framework, Slim SEO, and Squirrly SEO and yields canonical, Open Graph, JSON-LD, and robots output automatically. Can also be toggled in **Appearance → Rackora** or filtered via `rackora_seo_active`.
- **Zero external requests by default**: IBM Plex Sans, Source Serif 4, Lucide icons, and Highlight.js are bundled locally. External analytics (`googletagmanager.com`, `clarity.ms`, `hm.baidu.com`) load only when explicitly enabled with valid IDs, and exclude logged-in users by default.
- **View counting**: Stored locally in post meta, deduplicated per browser session and rate-limited server-side (skipping editors and common bots). Toggle in settings or customize via `rackora_should_count_view`.

## Development

```bash
pnpm install
pnpm check
pnpm test
```

- `pnpm check`: Validates versions, JSON schemas (`theme.json`, `styles/*.json`, `block.json`), block/pattern references, translation consistency (`.po` / `.mo` / `.l10n.php`), JS file length limits, and PHP syntax.
- `pnpm test`: Runs zero-dependency PHP unit tests (`tests/unit.php`).
- `pnpm vendor`: Re-bundles `assets/vendor/highlight.min.js` after upgrading `highlight.js` or editing languages.
- `pnpm zip`: Builds a reproducible `dist/rackora-X.Y.Z.zip` via `git archive`.

Updating translations with [WP-CLI](https://wp-cli.org/):

```bash
wp i18n make-pot . languages/rackora.pot --exclude=node_modules,scripts,assets/vendor
wp i18n update-po languages/rackora.pot languages/zh_CN.po
wp i18n make-mo languages
wp i18n make-php languages
```

Project layout:

```text
theme.json        Design tokens, custom templates, and template parts
styles/           Editorial style variations (Warm Paper, Slate Technical, High Contrast)
templates/        Block templates delegating to translatable patterns
parts/            Header and footer template parts
patterns/         Template layouts and insertable PHP block patterns
blocks/           21 server-rendered custom blocks (block.json + render.php + style.css)
inc/              Settings, SEO, analytics, meta, views, assets, and block registration
assets/css/       Global tokens/layout CSS and on-demand core block styles
assets/js/        Front-end Script Modules and block editor scripts
languages/        POT template and Simplified Chinese translations
docs/             Design guidelines, screenshots, and WordPress Playground blueprint
```

## License

Rackora is licensed under [GPL-3.0-or-later](LICENSE). Third-party notices for IBM Plex Sans, Source Serif 4 (OFL-1.1), Highlight.js (BSD-3-Clause), and Lucide icons (ISC) are included in [THIRD_PARTY_LICENSES.txt](THIRD_PARTY_LICENSES.txt).
