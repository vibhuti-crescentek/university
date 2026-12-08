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
4. The compiled admin assets are committed in `build/`, so no build is needed to use the theme. To change them, install Node.js 20+ and run:

   ```
   npm install
   npm run build      # production build into build/
   npm run start      # rebuild on change while developing
   npm run lint:js
   npm run lint:css
   ```
5. Create the sample content (10 programs, 5 per type, with featured images, meta and content sections):

   ```
   wp university seed-programs
   ```

   The command is safe to run again: existing programs are skipped. `--force` overwrites them with the sample data, and `--reset` deletes them. The images come from the theme's `assets/images/` and are imported into the Media Library once.
6. Optional: set the logo, contact details and social links under Appearance → Customize → Site details, and assign menus to the Primary, Footer quick links and Footer legal links locations. Until menus are assigned, the links from the design are shown.

## Folder structure

```
university/
├── style.css                 # Theme header only
├── screenshot.png            # 1200×900 preview shown in Appearance → Themes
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
│   ├── cpt-program.php       # program CPT, program-type taxonomy, default terms, rewrite flush
│   ├── rewrites.php          # Shared /programmes/{slug}/ routing, term links, slug-conflict guards
│   ├── programmes.php        # Listing queries, program card helper, titles, REST listing endpoint
│   ├── meta-program.php      # register_post_meta() fields and their sanitizers
│   ├── admin-program-meta.php# "Program details" meta box: mount point, assets, secure save
│   └── cli-seeder.php        # wp university seed-programs
├── src/admin/                # React meta box (source)
│   ├── index.js              # Mounts the app
│   ├── state.js              # State shape, save format, validation
│   ├── use-save-guard.js     # Blocks saving while there are errors
│   ├── admin.scss            # Custom styles, scoped to .upm
│   └── components/           # ProgramMetaApp, SectionCard, TextField, ImagePicker
├── src/interactivity/        # Programme filter store (Interactivity API script module)
├── build/                    # Compiled by @wordpress/scripts (committed)
├── package.json
├── template-parts/
│   ├── front-page/           # Home sections (split and cta are reused with args)
│   ├── lead-popup.php        # "Register your interest" popup and thank-you screen
│   ├── programmes-listing.php# Listing page: hero, breadcrumbs, filter, results, states
│   ├── program-card.php      # Reusable program card
│   └── breadcrumbs.php       # Breadcrumb trail
└── assets/
    ├── css/main.css
    ├── js/main.js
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

Rewrite rules are flushed once whenever `UNIVERSITY_REWRITE_VERSION` changes and after the theme is activated (`after_switch_theme`), because themes have no activation hook.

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
- **No page reload.** A click updates the heading, breadcrumb, active filter and document title at once. It then loads the cards from **`GET /wp-json/programs/v1/listing?type=`** (bonus). The endpoint renders the same card template, so the markup is identical. Responses are cached per filter, so each filter is fetched at most once.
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

## Git workflow

`main → uat → dev → feature/*`. Each feature branch is created from `dev` and merged through a pull request.

| Branch | Content |
|--------|---------|
| `feature/task-understanding` | `TASK-UNDERSTANDING.md` |
| `feature/theme-setup` | Classic theme, home page, lead-form popup and thank-you screen |
| `feature/cpt-setup` | Program CPT, taxonomy and terms, meta registration, WP-CLI seeder |
| `feature/admin-ui` | React "Program details" meta box with repeater, media picker and secure save |
| `feature/frontend` | `/programmes` routes, program card, listing and single templates, Interactivity API filter with REST endpoint |
