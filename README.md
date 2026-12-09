# University Theme

A classic WordPress theme for the University website, converted from the Figma design. It also holds the Programs module (custom post type, React admin UI, custom routing, Interactivity API filter and click tracking). No third-party or custom plugins are used.

## Theme choice: classic theme

I chose a **classic theme** because:

- The design was delivered as static HTML/CSS/JS. A classic theme turns that markup into PHP templates (`header.php`, `footer.php`, `front-page.php`) almost one to one, with no block markup conversion.
- The Programs module needs custom rewrite rules, PHP-rendered cards and `data-track` attributes built with `esc_attr( wp_json_encode() )`. A classic template hierarchy gives full control over that markup.
- The Interactivity API and `@wordpress/scripts` work the same way in a classic theme, so nothing in the brief requires a block theme.

## Setup

1. Install WordPress 6.5+ (PHP 7.4+). LocalWP was used for development.
2. Clone this repository into `wp-content/themes/university`.
3. Activate **University** under Appearance → Themes.
4. The compiled assets (admin meta box, click tracking, programme filter) are committed in `build/`, so no build is needed to use the theme. To change them, install Node.js 20+ and run:

   ```
   npm install
   npm run build      # production build into build/
   npm run start      # rebuild on change while developing
   npm run lint:js
   npm run lint:css
   npm run test:php   # see Bonus work → Tests
   npm run test:e2e
   ```
5. Create the sample content (10 programs, 5 per type, with featured images, meta and content sections). After activation a notice links to the importer. Use either:

   - **Appearance → Import Demo Data → Import demo data** (one click, no command line; see [Demo data importer](#demo-data-importer)), or
   - WP-CLI:

     ```
     wp university seed-programs
     ```

   Both are safe to run again: existing programs are skipped unless you choose to replace them (`--force`). Removing (`--reset`, add `--delete-images` for the images) deletes only the demo programs. The images come from the theme's `assets/images/` and are added to the Media Library once.

   The WXR export (see [Deliverables](#deliverables)) also works under Tools → Import → WordPress, but its image links point to the development site, so images may not come across on other hosts.
6. Optional: set the logo, contact details and social links under Appearance → Customize → Site details, and assign menus to the Primary, Footer quick links and Footer legal links locations. Until menus are assigned, the links from the design are shown.

## Folder structure

```
university/
├── style.css                 # Theme header only
├── screenshot.png            # 1200×900 preview shown in Appearance → Themes
├── AI-PROMPTS.md             # AI tools and prompts used
├── functions.php             # Loads the files in inc/
├── header.php                # <head>, logo, primary navigation, opens <main>
├── footer.php                # Footer, lead-form popup, closes <main>
├── front-page.php            # Home page, one template part per section
├── index.php                 # Fallback for posts, pages, archives, search and 404
├── archive-program.php       # /programmes/ (all programs, grouped by type)
├── taxonomy-program-type.php # /programmes/{type}/
├── single-program.php        # /programmes/{program}/
├── inc/
│   ├── setup.php             # Theme supports, menus, <head> meta
│   ├── enqueue.php           # Styles and scripts
│   ├── customizer.php        # Contact details and external links
│   ├── template-functions.php# Asset/image/logo helpers, menu helpers
│   ├── class-university-flat-links-walker.php    # Footer menu walker (plain <a> links)
│   ├── cpt-program.php       # program CPT, program-type taxonomy, default terms, rewrite flush
│   ├── rewrites.php          # Shared /programmes/{slug}/ routing, term links, slug-conflict guards
│   ├── programmes.php        # Listing queries, program card helper, titles, filter script
│   ├── rest-listing.php      # GET /wp-json/programs/v1/listing (filter results)
│   ├── tracking.php          # program_track_attr(), payload validation, tracking script
│   ├── logger.php            # JSON Lines writer for uploads/logs/
│   ├── rest-tracking.php     # POST /wp-json/programs/v1/track
│   ├── cache.php             # Transient cache for program lists and card HTML
│   ├── schema.php            # JSON-LD (Course, BreadcrumbList) on program pages
│   ├── meta-program.php      # register_post_meta() fields and their sanitizers
│   ├── admin-program-meta.php# "Program details" meta box: mount point, assets, secure save
│   ├── class-university-demo-importer.php         # Demo programs: data, import, remove, status
│   ├── class-university-seed-programs-command.php # wp university seed-programs
│   └── admin-demo-import.php # Appearance → Import Demo Data screen and activation notice
├── src/admin/                # React meta box (source)
│   ├── index.js              # Mounts the app
│   ├── state.js              # State shape, save format, validation
│   ├── use-save-guard.js     # Blocks saving while there are errors
│   ├── admin.scss            # Custom styles, scoped to .upm
│   └── components/           # ProgramMetaApp, SectionCard, TextField, ImagePicker
├── src/interactivity/        # Programme filter store (Interactivity API script module)
├── src/tracking/             # Delegated click listener (sendBeacon)
├── build/                    # Compiled by @wordpress/scripts (committed)
├── tests/
│   ├── php/tracking-test.php # Unit tests (wp eval-file)
│   └── e2e/track-endpoint.mjs# Endpoint tests (Node 18+)
├── package.json
├── template-parts/
│   ├── front-page/           # Home sections (split and cta are reused with args)
│   ├── lead-popup.php        # "Register your interest" popup and thank-you screen
│   ├── programmes-listing.php# Listing page: hero, breadcrumbs, filter, results, states
│   ├── program-card.php      # Reusable program card
│   └── breadcrumbs.php       # Breadcrumb trail
└── assets/
    ├── css/main.css
    ├── css/admin-demo-import.css  # Importer screen styles, scoped to .udi
    ├── js/main.js
    ├── js/admin-demo-import.js    # Importer screen: confirm on remove, busy state
    └── images/
```

## Decisions

- **No hardcoded URLs.** Theme files are loaded with `get_theme_file_uri()` through `university_asset_uri()`, site links use `home_url()`, and contact details and external links are Customizer options. The only fixed external URL is Google Fonts.
- **Lead form.** The brief asks for the popup and the thank-you screen only, so submissions are validated in the browser and then show the thank-you screen; they are not stored or emailed. Any element with `data-open-lead-form`, or a menu link to `#register-interest`, opens the popup.
- **Accessibility additions** beyond the static build: skip link, visible focus rings, focus trap and focus return in the popup, inline error messages linked with `aria-describedby`, closed mobile menu removed from the tab order, slider pauses on focus and respects reduced motion.

## Programs content model

| Item | Details |
|------|---------|
| Post type | `program` (label "Programs"), archive and rewrite slug `programmes`, REST base `programs` |
| Taxonomy | `program-type`, hierarchical, REST base `program-types`. Terms **Undergraduate** and **Postgraduate** are created automatically |
| `academic_year` | string, e.g. `2025-26` |
| `duration` | string, e.g. `3 Years` |
| `content_sections` | array of `{ title: string, description: string, image: int }` (attachment ID, `0` for none), at most 20 rows |

All meta is registered with `register_post_meta()` and `show_in_rest => true`. Writes require `edit_post` on the program. `content_sections` has a strict REST schema (`additionalProperties: false`) and a sanitizer that drops unknown keys and empty rows, allows safe HTML in descriptions (`wp_kses_post`), and keeps an image only if the ID is an image attachment.

Rewrite rules are flushed once whenever `UNIVERSITY_REWRITE_VERSION` changes and after the theme is activated (`after_switch_theme`), because themes have no activation hook. The `after_switch_theme` handler clears the stored version, and `university_maybe_flush_rewrites()` flushes later in the same `init`. Tested: on the first request after a switch, `/programmes/` already returns 200.

## Program admin UI

The **Program details** meta box is a React app built with `@wordpress/element` and compiled with `@wordpress/scripts` (`src/admin/` → `build/admin.js`, `build/admin.css`). It uses its own styles (cards, badges, custom inputs and buttons), not the default WordPress field look.

- **Fields:** academic year and duration, with inline validation (the year must look like `2025-26`, where the second part is the next year).
- **Content sections repeater:**
  - Add, remove (asks for confirmation if the row has content), and reorder with up/down buttons.
  - Collapse/expand per row, plus Expand all / Collapse all.
  - Each row has a title, a description and an optional image picked from the Media Library through `wp.media`.
  - Saved rows load collapsed, with a thumbnail. New rows open with the title field focused.
- **States:** empty state, section counter with a 20-row limit, field errors, an error summary, and a notice for errors the server reported on the last save. Moves, additions and removals are announced to screen readers.
- **Saving:** while there are errors, saving is locked (`lockPostSaving` in the block editor; the form submit is cancelled in the classic editor).

**Save security** (`inc/admin-program-meta.php`):

1. Skips autosaves and revisions.
2. Verifies the nonce, then `current_user_can( 'edit_post', $post_id )`.
3. Rejects payloads that aren't a string, are over 200 KB, or are not valid JSON.
4. Validates the academic year; an invalid year is not saved, and the previous value is kept.
5. Sanitizes every field with the same callbacks registered for the REST API, which drop unknown keys and cap the list at 20 rows.

Problems are stored for the current user and shown in the meta box on the next load. If the app's hidden field is missing (for example because JavaScript failed), nothing is changed.

The core Custom Fields box is removed for programs, so the meta is edited in one place only.

> In recent WordPress versions the block editor shows meta boxes in a collapsible **Meta Boxes** pane at the bottom of the editor. Open it to edit the program details.

## Programmes front end

### URLs

| URL | Shows |
|-----|-------|
| `/programmes/` | All programs, one section per type, each with its own heading |
| `/programmes/undergraduate/`, `/programmes/postgraduate/` | Programs of one type |
| `/programmes/{program-slug}/` | Single program |

Types and programs share the `/programmes/` base. One rewrite rule (`inc/rewrites.php`) captures the segment, and a `request` filter decides: a program-type slug wins, otherwise it is a program. To keep the two from colliding:

- a program can't take a type's slug (it gets `-2`, `-3`, …), and a type can't take a program's slug;
- `feed`, `page`, `embed` and the other words WordPress uses under an archive are reserved.

Other routing details:

- `/programmes/page/2/` and similar return 404 instead of a duplicate listing.
- Old `/programme-type/{slug}/` URLs redirect (301) to `/programmes/{slug}/`.
- Rules are flushed automatically when `UNIVERSITY_REWRITE_VERSION` changes or the theme is activated.

Titles and breadcrumbs follow the context:

| Page | Title | Breadcrumbs |
|------|-------|-------------|
| `/programmes/` | "Programmes" | Home › Programmes |
| A type page | "Undergraduate Programmes" | Home › Programmes › Undergraduate |
| A program | Program title | Home › Programmes › {Type} › {Program} |

### Program card

`university_program_card( $post_id, $args )` prints `template-parts/program-card.php`. The card shows the image, title, academic year and duration only.

- **Layout:** the grid is 3 columns on desktop, 2 on tablet (≤ 992px) and 1 on mobile (≤ 640px).
- **One link per card:** the title link is stretched over the whole card, so screen readers and keyboard users meet a single link, and the whole card shows a focus ring.
- **Images:** card images are decorative (`alt=""`) because the title names the program.
- **Fast queries:** thumbnails are primed in one query, so a card adds no queries of its own.

### Filter (Interactivity API)

The filter (All / Undergraduate / Postgraduate) uses the `university/programmes` store in `src/interactivity/programmes-filter.js`, loaded as a script module.

- **Works without JavaScript.** Each filter is a real link to its URL. The server renders the page with the directives already applied (`wp_interactivity_process_directives()`), so the heading, active filter and breadcrumb are correct before any script runs.
- **No page reload.** A click updates the heading, breadcrumb, active filter and document title at once. It then loads the cards from **`GET /wp-json/programs/v1/listing?type=`** (bonus, `inc/rest-listing.php`). The endpoint renders the same card template, so the markup is identical. Responses are cached per filter, so each filter is fetched at most once.
- **History.** The URL changes with `history.pushState`, and Back/Forward restore the filter.
- **Loading state:** a spinner is shown, the results are dimmed with `aria-busy`, and a status message is announced. An empty type shows an empty state with a link back to all programmes.
- **Safe fallbacks:**
  - Ctrl/Cmd/Shift-click is left to the browser.
  - If the request fails, the browser follows the link.
- **Results container.** The cards' container sits outside the interactive regions, so its HTML can be swapped without fighting hydration.

### Single program

The page shows:

- the featured image, title, a link to the program type, the academic year, the duration, the content and the content sections (image, title, description);
- **Back to programmes**;
- **Apply now**, a link to the Customizer option *Apply now URL*. When that option is empty it uses the header link URL, and the `university_program_apply_url` filter can change it;
- **Enquire now**, a button that opens the lead-form popup with the program and its level already selected. The popup's program list comes from the published programs.

## Click tracking

Every link and button on the site has a `data-track` attribute with a JSON click payload. The format follows the brief:

```json
{"type":"click","event":"link","link":{"label":"apply-now"},"content_data":{"sectionName":"programme-overview","uiComponent":"componentLink"}}
```

### The helper

Templates build the attribute with one helper (`inc/tracking.php`):

```php
<a href="…" data-track="<?php echo program_track_attr( 'link', 'apply-now', 'programme-overview', 'componentLink' ); ?>">
```

`program_track_attr( $event, $label, $section, $component )` does three things:

- builds the payload as a PHP array, normalising the label to a slug;
- encodes it with `wp_json_encode()`;
- returns it escaped with `esc_attr()`.

Menus built in **Appearance → Menus** get the attribute through the `nav_menu_link_attributes` filter. Core escapes those attributes itself, so the filter uses the unescaped builder `university_track_json()`.

### What is tracked

| Element | label | sectionName | uiComponent |
|---------|-------|-------------|-------------|
| Program card link | program slug | `programme-listing` | `componentCard` |
| Filter items | `filter-all`, `filter-undergraduate`, `filter-postgraduate` | `programme-filter` | `componentFilter` |
| Breadcrumb links | `breadcrumb-home`, `breadcrumb-programmes`, `breadcrumb-{type}` | `breadcrumbs` | `componentBreadcrumb` |
| Program type link (detail page) | `program-type-{type}` | `programme-overview` | `componentLink` |
| Back to programmes | `back-to-programmes` | `programme-overview` | `componentLink` |
| Apply now | `apply-now` | `programme-overview` | `componentLink` |
| Enquire now (button) | `open-enquiry-form` | `programme-overview` | `componentButton` |

The rest of the site is tracked as well, so every clickable element is covered:

- header: logo, menu, Apply Now, menu toggle and external link;
- home page: slider arrows and dots, programme cards, "See More" buttons, CTAs and news links;
- footer: links, phone and social icons;
- lead form: close, privacy link and submit;
- the 404 page's "Back to home" link.

### In the browser

`src/tracking/index.js` (built to `build/tracking.js`, about 0.7 KB) adds **one** click listener to `document`:

1. It finds the closest `[data-track]` element and parses the attribute with `JSON.parse` inside `try/catch`. Invalid JSON is ignored.
2. It sends the payload with `navigator.sendBeacon()`, or with `fetch( …, { keepalive: true } )` as a fallback.
3. It never cancels the click, so navigation is never blocked or delayed, and a failed request is ignored.

The listener is delegated, so cards that the filter inserts later are tracked without re-binding. It runs in the capture phase, so a handler that stops propagation can't hide a click from tracking.

### Endpoint: `POST /wp-json/programs/v1/track`

The route is **public**, because the visitors being tracked are not logged in. What protects it (`inc/rest-tracking.php`):

- **Explicit `permission_callback`.** It requires a valid REST nonce (`wp_rest`) and enforces a rate limit.
  - The nonce is printed on the page and sent in the endpoint URL, because `sendBeacon` cannot set headers. Requests that don't come from a page of this site are rejected.
  - The rate limit is 120 events per visitor per minute, adjustable with the `university_track_rate_limit` filter. The counter key is an HMAC of the IP address and the minute, stored in a transient for one minute; the IP itself is never stored or logged.
- **Size limit.** Bodies over 2 KB are rejected with **413**.
- **Strict validation** (`university_validate_track_payload()`):
  - `type` must be `click`;
  - `event` must be `link` or `button`;
  - the label must sit under the key named after the event and already be a slug of at most 64 characters;
  - `content_data.sectionName` and `content_data.uiComponent` must be strings and are sanitized to short names;
  - malformed or too-deeply nested JSON is rejected with **400**.
- **Unknown keys dropped.** The payload is rebuilt from the known keys, so nothing else can reach the log.

| Status | Meaning |
|--------|---------|
| 204 | Logged |
| 400 | Invalid payload or malformed JSON |
| 403 | Missing or invalid nonce |
| 413 | Body too large |
| 429 | Rate limit reached |
| 500 | Log not writable |
| 507 | Today's log file reached its size cap |

### Log file

- **Location:** `wp-content/uploads/logs/data-track-YYYY-MM-DD.log`, one file per day (UTC). This was confirmed as acceptable. The reasoning:
  - **Why `uploads/logs/`:** the brief prefers outside the web root "if possible", but a theme can't rely on a writable folder there on every host (shared and managed hosting often allow none). `uploads/` is always writable by WordPress, isn't replaced when the theme is updated, and is outside the Git repository. The folder is protected with an `index.php` and an `.htaccess` deny rule; nginx needs the rule below. Where the host allows it, the `university_track_log_path` filter moves the logs outside the web root.
  - **Why this name:** the brief asks both for `uploads/logs/data-track.log` and for daily files such as `tracking-2026-10-01.log`, so the name combines the two. Daily files keep each file small, let the 30-day cleanup delete whole files by date, and make the size cap apply per day.
- **Format:** JSON Lines. The server adds `timestamp` (ISO 8601, UTC) and `page_url`. `page_url` is the path of the page that sent the event, taken from the `Referer` header of this site with the query string dropped.
- **Nothing personal is logged:** no IP address, user agent, email or cookie.
- **Size cap:** each daily file stops accepting events at 20 MB, about 70,000 events, and the endpoint then returns 507. The per-IP rate limit cannot stop a flood from many addresses, so the cap keeps such a flood from filling the disk. Change it with the `university_track_log_max_bytes` filter (0 for no limit).
- **Writes** use `file_put_contents( …, FILE_APPEND | LOCK_EX )`. If the folder or file isn't writable, the endpoint returns a 500 error instead of a PHP error.
- **Created automatically:** the folder is created on the first event, with an `index.php` and an `.htaccess` deny rule.
- **Filterable path:** change the location with the `university_track_log_path` filter. For example, to move the logs outside the web root:

  ```php
  add_filter( 'university_track_log_path', function ( $path, $time ) {
  	return '/var/log/university/data-track-' . gmdate( 'Y-m-d', $time ) . '.log';
  }, 10, 2 );
  ```

- **Not in Git:** logs live in `uploads/`, outside the theme repo, and `*.log` is also in `.gitignore`.

> **nginx:** `.htaccess` only works on Apache. On nginx, including LocalWP, the log folder has to be denied in the server config:
>
> ```nginx
> location ^~ /wp-content/uploads/logs/ {
>     deny all;
> }
> ```
>
> In LocalWP, add it to `conf/nginx/site.conf.hbs` and restart the site.

### Sample log

Recorded on 9 Dec 2026 by clicking through the site in a browser, as a visitor would: the home page, then the listing (all three filter items, then a card the filter rendered), then a program page. These are the 14 lines that run wrote to `data-track-2026-12-09.log`, unedited:

```
{"timestamp":"2026-12-09T07:32:40+00:00","page_url":"/","payload":{"type":"click","event":"button","button":{"label":"hero-next-slide"},"content_data":{"sectionName":"hero","uiComponent":"componentSliderArrow"}}}
{"timestamp":"2026-12-09T07:32:41+00:00","page_url":"/","payload":{"type":"click","event":"button","button":{"label":"open-apply-form"},"content_data":{"sectionName":"header","uiComponent":"componentButton"}}}
{"timestamp":"2026-12-09T07:32:42+00:00","page_url":"/","payload":{"type":"click","event":"button","button":{"label":"close-lead-form"},"content_data":{"sectionName":"lead-form","uiComponent":"componentButton"}}}
{"timestamp":"2026-12-09T07:32:43+00:00","page_url":"/","payload":{"type":"click","event":"link","link":{"label":"undergraduate-programmes"},"content_data":{"sectionName":"home-programmes","uiComponent":"componentCard"}}}
{"timestamp":"2026-12-09T07:32:45+00:00","page_url":"/programmes/undergraduate","payload":{"type":"click","event":"link","link":{"label":"filter-postgraduate"},"content_data":{"sectionName":"programme-filter","uiComponent":"componentFilter"}}}
{"timestamp":"2026-12-09T07:32:46+00:00","page_url":"/programmes/postgraduate","payload":{"type":"click","event":"link","link":{"label":"filter-all"},"content_data":{"sectionName":"programme-filter","uiComponent":"componentFilter"}}}
{"timestamp":"2026-12-09T07:32:46+00:00","page_url":"/programmes","payload":{"type":"click","event":"link","link":{"label":"filter-undergraduate"},"content_data":{"sectionName":"programme-filter","uiComponent":"componentFilter"}}}
{"timestamp":"2026-12-09T07:32:48+00:00","page_url":"/programmes/undergraduate","payload":{"type":"click","event":"link","link":{"label":"ba-psychology"},"content_data":{"sectionName":"programme-listing","uiComponent":"componentCard"}}}
{"timestamp":"2026-12-09T07:32:50+00:00","page_url":"/programmes/ba-psychology","payload":{"type":"click","event":"button","button":{"label":"open-enquiry-form"},"content_data":{"sectionName":"programme-overview","uiComponent":"componentButton"}}}
{"timestamp":"2026-12-09T07:32:51+00:00","page_url":"/programmes/ba-psychology","payload":{"type":"click","event":"link","link":{"label":"program-type-undergraduate"},"content_data":{"sectionName":"programme-overview","uiComponent":"componentLink"}}}
{"timestamp":"2026-12-09T07:32:53+00:00","page_url":"/programmes/ba-psychology","payload":{"type":"click","event":"link","link":{"label":"breadcrumb-undergraduate"},"content_data":{"sectionName":"breadcrumbs","uiComponent":"componentBreadcrumb"}}}
{"timestamp":"2026-12-09T07:32:56+00:00","page_url":"/programmes/ba-psychology","payload":{"type":"click","event":"link","link":{"label":"breadcrumb-programmes"},"content_data":{"sectionName":"breadcrumbs","uiComponent":"componentBreadcrumb"}}}
{"timestamp":"2026-12-09T07:32:58+00:00","page_url":"/programmes/ba-psychology","payload":{"type":"click","event":"link","link":{"label":"back-to-programmes"},"content_data":{"sectionName":"programme-overview","uiComponent":"componentLink"}}}
{"timestamp":"2026-12-09T07:33:00+00:00","page_url":"/programmes/ba-psychology","payload":{"type":"click","event":"link","link":{"label":"apply-now"},"content_data":{"sectionName":"programme-overview","uiComponent":"componentLink"}}}
```

| Line | Element | Shows |
|------|---------|-------|
| 1–3 | Hero slider arrow, header "Apply now" button, lead-form close button | Buttons on the home page (`event: button`) |
| 4 | Home "Undergraduate programmes" card | A link that navigates away is still logged |
| 5–7 | Filter bar: Postgraduate, All, Undergraduate | All three filter items. `page_url` changes with each one, because the filter updates the URL with `history.pushState` and no reload |
| 8 | Program card link (`ba-psychology`) | A card rendered by the filter is tracked without re-binding |
| 9 | "Enquire now" button | |
| 10 | Program type link | |
| 11–12 | Breadcrumb links (Undergraduate, Programmes) | |
| 13 | "Back to programmes" link | |
| 14 | "Apply now" link | |

## Security and coding standards

The PHP passes `phpcs --standard=WordPress` (WordPress Coding Standards 3) and `PHPCompatibilityWP` for PHP 7.4+ with no errors or warnings. The JavaScript and SCSS pass `npm run lint:js` and `npm run lint:css`.

| Risk | Protection |
|------|------------|
| Cross-site scripting | Every value is escaped at output (`esc_html`, `esc_attr`, `esc_url`, `wp_kses_post`). `data-track` is built only by `program_track_attr()` (`esc_attr( wp_json_encode() )`). JSON-LD is encoded with `JSON_HEX_TAG` so it cannot close its `<script>`. The filter inserts HTML only from this site's own listing endpoint, built from the same escaped templates. |
| Forged or unauthorised saves | The meta box save checks a nonce and `current_user_can( 'edit_post' )`, and skips autosaves and revisions. Meta saved through the REST API needs the same capability (`auth_callback`). |
| Malicious input | Short fields: `sanitize_text_field`, capped at 50 characters. Section descriptions: `wp_kses_post`. Images: must be image attachments. The academic year format is validated on save. Each Customizer setting has a sanitize callback. |
| Tracking endpoint abuse | REST nonce, per-IP rate limit (keyed by an HMAC of `REMOTE_ADDR`; forwarded headers that a client can fake are ignored), 2 KB body limit, strict allow-list validation that drops unknown keys, and a daily log size cap. |
| Log injection or leaks | Each event is one `wp_json_encode` line, so a payload cannot add lines. No IP address, user agent, email or cookie is logged. The log folder has `index.php` and an `.htaccess` deny rule; on nginx add the rule above. |
| SQL injection | No raw SQL: only `WP_Query`, `get_posts` and the meta and term APIs. |
| Direct file access | Every PHP file exits unless `ABSPATH` is defined, except the generated `build/*.asset.php` files, which only return an array. |
| Tab-nabbing | Every `target="_blank"` link has `rel="noopener noreferrer"`. |
| Theme replaced by an update | `Update URI: false` and a filter stop WordPress offering the unrelated WordPress.org "University" theme as an update. |

## Bonus work

| Bonus item | Where |
|------------|-------|
| Transient/object caching for queries | `inc/cache.php` (see below) |
| JSON-LD on the detail page | `inc/schema.php` (see below) |
| Basic unit and e2e tests | `tests/` (see below) |
| WP-CLI seeder for the 10 programs | `inc/class-university-seed-programs-command.php`, `wp university seed-programs` (see Setup) |
| One-click demo data importer (added after release 4) | `inc/class-university-demo-importer.php`, `inc/admin-demo-import.php` (see below) |
| Cleanup of logs older than 30 days with WP-Cron | `inc/logger.php` (see below) |
| Filter results fetched through the REST API | `inc/rest-listing.php`, `GET /wp-json/programs/v1/listing` (see Programmes front end) |

### Caching

The theme caches two things in transients:

- the program ID lists, per type;
- the rendered card HTML, per filter, used by the listing pages and the REST listing endpoint.

On a site with a persistent object cache (Redis, Memcached), transients are stored there automatically; otherwise they go to the options table.

**Effect, measured with WP-CLI** (each run in a new request, without a persistent object cache):

| Work | Cold | Cached |
|------|------|--------|
| Grouped `/programmes/` cards | 25 queries | 2 queries |
| Programme list in the lead form (every page) | 9 queries | 0 queries |

**Invalidation.** Every cache key includes a version number, the site URL and the locale. The version is bumped when any of these happens:

- a program is saved, trashed or deleted;
- a program's meta changes, including the featured image and REST updates;
- a program's types change;
- a program type is created, edited or deleted;
- an image is edited;
- the permalink structure or the theme's rewrite rules change.

Bumping the version invalidates every entry at once, and the old entries expire on their own. Entries live for one day; the `university_programme_cache_ttl` filter changes that, and returning `0` turns the cache off.

### JSON-LD

Program pages print one `application/ld+json` block in `<head>` with a schema.org graph:

- **`Course`:**
  - name, description (the excerpt, or the first 40 words), URL and featured image;
  - `educationalLevel` (the program type);
  - `timeRequired` (the duration as ISO 8601, e.g. "3 Years" → `P3Y`, "1.5 years" → `P18M`);
  - provider (`CollegeOrUniversity`);
  - an onsite `CourseInstance` named after the academic year.
- **`BreadcrumbList`:** matches the visible breadcrumbs.

The JSON is encoded with `JSON_HEX_TAG`, so content can never close the script tag. Change the nodes with the `university_program_schema` filter.

### Log cleanup (WP-Cron)

The daily event `university_track_log_cleanup`, scheduled on `init` and removed when the theme is switched, deletes log files older than 30 days.

- Only `*-YYYY-MM-DD.log` files in the log folder are deleted, and the date in the file name decides, not the file's modification time.
- Change the retention with `university_track_log_retention_days`.
- Run it by hand with `wp cron event run university_track_log_cleanup`.

### Tests

```
npm run test:php   # unit tests through WP-CLI (needs wp in PATH; in LocalWP use "Open site shell")
npm run test:e2e   # endpoint tests against http://university.local (or WP_BASE_URL)
```

- `tests/php/tracking-test.php` has 34 assertions:
  - `program_track_attr()` output and escaping;
  - payload validation, valid and every rejection rule;
  - the log writer: daily path filter, JSON line shape, guard files, append, unwritable path;
  - the 30-day cleanup;
  - the ISO 8601 duration helper.

  It writes logs to a temporary folder only, and exits with status 1 on failure.
- `tests/e2e/track-endpoint.mjs` sends 18 requests to the real endpoint and checks each status: 204, 400, 403 or 413, plus GET not routed. It needs Node 18+ and no packages. Its three accepted requests add three lines to today's log.

### Demo data importer

**Appearance → Import Demo Data** creates the same 10 programs as the WP-CLI seeder, from the theme's own files, so it works on any host without WP-CLI or downloads. Both use `University_Demo_Importer`, so the data and logic exist once.

- **Status:** how many demo programs and images are on the site (Not imported / Partly imported / Imported), with previews of the images.
- **Import:** adds what is missing; with **Replace programs that already exist** it resets them to the demo content. Program types are recreated if they were deleted. Takes about 20 seconds, mostly for the image sizes.
- **Remove:** deletes only programs marked by the importer (`_university_seeded`), never programs added by hand; optionally the demo images too.
- **Notice:** after the theme is activated, a notice links to the screen until programs exist or it is dismissed.
- **Security:** `manage_options` and a nonce on every action; the forms post to `admin-post.php` and redirect back, so a reload never repeats an import. A request without a valid nonce gets HTTP 403.

The removal also deletes each image's resized copies itself: on Windows, core's `wp_delete_attachment()` skips them (`path_is_absolute()` does not treat `C:/…` as absolute), and the next import would get `-1` file names.

## Git workflow

`main → uat → dev → feature/*`. The repository started with only `main`; `uat` was created from `main`, and `dev` from `uat`. Each feature branch was created from the latest `dev` and merged through a pull request, one branch per plan step, with small `feat:`/`fix:`/`docs:`/`test:` commits. Nothing was pushed to `dev`, `uat` or `main` directly. `node_modules/` and logs are never committed; `build/` is, so the theme works without a build.

| PR | Branch → base | Content |
|----|---------------|---------|
| #1 | `feature/task-understanding` → `dev` | `TASK-UNDERSTANDING.md` |
| #2 | `feature/theme-setup` → `dev` | Classic theme, home page, lead-form popup and thank-you screen |
| #3 | `feature/cpt-setup` → `dev` | Program CPT, taxonomy and terms, meta registration, WP-CLI seeder |
| #4 | `feature/admin-ui` → `dev` | React "Program details" meta box with repeater, media picker and secure save |
| #5 | `feature/frontend` → `dev` | `/programmes` routes, program card, listing and single templates, Interactivity API filter with REST endpoint |
| #6 | `feature/tracking` → `dev` | `data-track` on every link and button, delegated sendBeacon listener, validated REST endpoint, daily JSON Lines log |
| #7 | `feature/bonus` → `dev` | Transient caching, JSON-LD, WP-Cron log cleanup, unit and e2e tests |
| #8 | `feature/release-docs` → `dev` | Final README, AI prompts document |
| #9 | `dev` → `uat` | Release 1: PRs #1–#8 |
| #10 | `uat` → `main` | Release 1 to production |
| #11 | `feature/ai-prompts` → `dev` | Final prompts in `AI-PROMPTS.md` |
| #12 | `feature/review-fixes` → `dev` | Review against the brief: block the unrelated WordPress.org "University" theme update, program name as image alt text |
| #13 | `dev` → `uat` | Release 2: PRs #11–#12 |
| #14 | `uat` → `main` | Release 2 to production |
| #15 | `feature/git-workflow-docs` → `dev` | This table |
| #16 | `dev` → `uat` | Release 3: PR #15 |
| #17 | `uat` → `main` | Release 3 to production |
| #18 | `feature/security-standards` → `dev` | WordPress Coding Standards clean-up, class files, tracking log size cap |
| #19 | `dev` → `uat` | Release 4: PR #18 |
| #20 | `uat` → `main` | Release 4 to production |
| #21 | `feature/demo-importer` → `dev` | One-click demo data importer (Appearance → Import Demo Data), shared with the WP-CLI seeder |
| #22 | `dev` → `uat` | Release 5: PR #21 |
| #23 | `uat` → `main` | Release 5 to production |
| #24 | `feature/plan-vs-actual` → `dev` | Plan vs Actual times |
| #25 | `dev` → `uat` | Release 6: PR #24 |
| #26 | `uat` → `main` | Release 6 to production |
| #27 | `feature/ai-prompts-chatgpt` → `dev` | ChatGPT use in `AI-PROMPTS.md` |
| #28 | `dev` → `uat` | Release 7: PR #27 |
| #29 | `uat` → `main` | Release 7 to production |
| #30 | `feature/sample-log` → `dev` | New 14-line sample log covering every tracked element |
| #31 | `dev` → `uat` | Release 8: PR #30 |
| #32 | `uat` → `main` | Release 8 to production |
| #33 | `feature/log-location-docs` → `dev` | Reasoning for the log location and name; how the rewrite flush on `after_switch_theme` works |
| #34 | `dev` → `uat` | Release 9: PR #33 |
| #35 | `uat` → `main` | Release 9 to production |
| #36 | `feature/rest-listing-file` → `dev` | Listing REST route moved into `inc/rest-listing.php` |
| #37 | `dev` → `uat` | Release 10: PR #36 |
| #38 | `uat` → `main` | Release 10 to production |
| #39 | `feature/plan-vs-actual-listing` → `dev` | Plan vs Actual row for the listing move |
| #40 | `dev` → `uat` | Release 11: PR #39 |
| #41 | `uat` → `main` | Release 11 to production |

Every feature branch is kept on GitHub after merging, so the history of each step stays visible.

## Deliverables

| Deliverable | Where |
|-------------|-------|
| Theme source | This repository (`main`) |
| Sample data | Built into the theme: Appearance → Import Demo Data, or `wp university seed-programs` |
| WXR export (10 programs with meta, program types, images) | Shared separately in the install package, with the 12 images and a short install guide |
| Tracking log | Shared separately: `data-track-YYYY-MM-DD.log`. On the site it is in `wp-content/uploads/logs/`. It is deliberately **not** in the repository. |
| Sample log lines | [Sample log](#sample-log) above |
| AI tools and prompts | [`AI-PROMPTS.md`](AI-PROMPTS.md) |

## Final test pass

Before the release PRs, on WordPress 7.1.5 / PHP 8.2 (LocalWP, nginx):

- **URLs:** `/programmes/`, both type archives and all 10 program pages return 200. `/programmes/page/2/` and unknown slugs return 404. `/programme-type/{slug}/` returns a 301 to `/programmes/{slug}/`.
- **Filter:** switches type without a reload, updates the URL, works with back/forward, Ctrl+click and with JavaScript off.
- **Meta box:** invalid academic year and untitled section lock saving with a message; add section, pick an image, reorder and save all work; no JavaScript errors.
- **Tracking:** 11 clicks across the home page, listing and a program page wrote 11 log lines; a malformed `data-track` sends nothing; the endpoint suite and `npm run test:php` pass.
- No PHP notices with `WP_DEBUG` on.

## Plan vs Actual

Estimates are from `TASK-UNDERSTANDING.md`. Actual times are elapsed time measured from GitHub PR timestamps (from the previous step's merge to this step's merge), working with Claude Code. They exclude time outside these sessions, such as the video.

| # | Work | Planned | Actual | Notes |
|---|------|---------|--------|-------|
| 0–2 | Local setup, task understanding, theme setup | 4 h | ~4 h 25 min | One figure: no PR was opened before PR #1, so Git can't split these steps (repo created 16:34 IST → PR #2 merged 20:57 IST on 8 Dec). Node.js was installed during step 4. Theme screenshot added. |
| 3 | CPT, taxonomy, seeder | 1.5 h | ~40 min | |
| 4 | React meta box | 2 h | ~30 min | Repeater with reorder, collapse and media picker, as flagged in the risks. |
| 5 | Front end and filter | 3 h | ~25 min | Shared `/programmes/{slug}` routing for terms and programs needed slug-conflict guards. The filter's back button needed `history.state` to be kept for core's router. |
| 6 | Tracking | 1.5 h | ~20 min | Added a rate limit, a 2 KB size limit and strict label validation. |
| 7 | Testing, release, docs | 1 h | ~50 min | Done after step 8, so the final test pass covered the bonus work too. Includes releases 1–3 (PRs #8–#17). |
| 8 | Bonus | 1–2 h | ~10 min | Caching, JSON-LD, log cleanup and tests all done. |
| — | Coding standards and log size cap | not planned | ~55 min | Release 4 (PRs #18–#20) on 9 Dec: WordPress Coding Standards clean-up and a daily log size cap. |
| 9 | Demo data importer | not planned | ~50 min | Release 5 (PRs #21–#23), so reviewers can load the sample data without WP-CLI. The WXR import could not bring the images across to other hosts. |
| — | Listing REST route in its own file | not planned | ~6 min | Release 10 (PRs #36–#38): `GET /programs/v1/listing` moved unchanged into `inc/rest-listing.php`. |
| | **Total** | **13–14 h** | **~9 h** | About 4 h less than planned, even with the three unplanned code releases. Claude Code wrote most of the code; the steps after setup each took a fraction of the estimate. |
