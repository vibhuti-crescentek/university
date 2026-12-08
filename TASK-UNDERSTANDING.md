# Task Understanding – University Theme (Programs Module)

**Author:** Vibhuti Patel

---

## 1. Summary

I will convert the provided Figma design into a fully responsive custom WordPress theme for a university website. The theme covers the Home page, the Related Programs page, the Lead Form popup and the Thank You screen.

Inside the same theme I will build a **Programs module**:
- a `program` custom post type with a hierarchical `program-type` taxonomy (Undergraduate / Postgraduate)
- custom fields managed through a React-based admin panel with a repeater
- custom URLs under `/programmes`
- a reusable program card and a program detail page
- a filter bar built with the WordPress Interactivity API
- click tracking that sends events to a REST endpoint and writes them to a log file

No third-party or custom plugins will be used. All code lives in the theme, and the work follows the required Git workflow (main → uat → dev → feature/*).

---

## 2. Task Breakdown (in order)

| # | Work | Branch | Estimate |
|---|------|--------|----------|
| 0 | Local setup (LocalWP, Node.js, Git), repo and branches, `.gitignore` | – | 30 min |
| 1 | Task Understanding document and video | `feature/task-understanding` | 1 h |
| 2 | Convert HTML to theme files, responsive layout, lead popup, thank-you screen | `feature/theme-setup` | 2.5 h |
| 3 | CPT, taxonomy, terms, meta registration, WP-CLI seeder for 10 programs | `feature/cpt-setup` | 1.5 h |
| 4 | React meta box with repeater, media picker, secure save | `feature/admin-ui` | 2 h |
| 5 | Rewrite rules, breadcrumbs, program card, detail page, Interactivity API filter | `feature/frontend` | 3 h |
| 6 | Tracking helper, click listener, REST route, log writer | `feature/tracking` | 1.5 h |
| 7 | Testing, final PRs, WXR export, README, log sample | – | 1 h |
| 8 | Bonus work (optional) | `feature/bonus` | 1–2 h |

Each feature branch is merged into `dev` through a PR as soon as it is finished. The next feature branch is created from the updated `dev`. At the end, `dev → uat` and `uat → main` PRs are opened.

---

## 3. Architecture

**Theme type:** Classic theme. The design is already available as static HTML, so a classic theme converts it most directly. A classic theme also gives full control over the template hierarchy, custom rewrite rules and PHP-rendered markup for the tracking attributes.

**Planned folder structure:**

```
university-theme/
├── style.css                     # Theme header
├── functions.php                 # Loads files from inc/
├── header.php
├── footer.php
├── front-page.php                # Home page
├── archive-program.php           # /programmes and /programmes/{type}
├── single-program.php            # /programmes/{program-slug}
├── template-parts/
│   ├── program-card.php          # Reusable card (get_template_part with args)
│   ├── breadcrumbs.php
│   ├── filter-bar.php
│   └── lead-popup.php
├── inc/
│   ├── setup.php                 # Theme supports, menus, image sizes
│   ├── enqueue.php               # Scripts and styles
│   ├── cpt-program.php           # CPT + taxonomy + terms
│   ├── meta-program.php          # register_post_meta + meta box save
│   ├── rewrites.php              # Rewrite rules, flush on after_switch_theme
│   ├── helpers.php               # program_card(), program_track_attr()
│   ├── rest-tracking.php         # POST /programs/v1/track
│   ├── logger.php                # JSON Lines log writer
│   └── cli-seeder.php            # WP-CLI command for sample programs
├── src/
│   ├── admin/                    # React meta box (index.js, components, styles)
│   ├── interactivity/            # Interactivity API store for the filter
│   └── tracking/                 # Delegated click tracking module
├── build/                        # Compiled output from @wordpress/scripts
├── assets/
│   ├── css/
│   ├── js/
│   └── images/
├── package.json
├── .gitignore
├── README.md
└── TASK-UNDERSTANDING.md
```

---

## 4. Technical Approach

### a) How I will build it
- Split `index.html` into `header.php`, `footer.php` and `front-page.php`. Enqueue all assets with `wp_enqueue_style` / `wp_enqueue_script` and use `get_theme_file_uri()`, with no hardcoded URLs.
- Register the `program` CPT (rewrite slug `programmes`) and the hierarchical `program-type` taxonomy. Register the meta fields (`academic_year`, `duration`, `content_sections`) with `register_post_meta()` and `show_in_rest => true`.
- Build the meta box with `@wordpress/element`, compiled with `@wordpress/scripts`. It uses custom-styled cards and a repeater with add, remove, reorder (up/down) and collapse/expand. Images come from the media library (`wp.media`).
- Protect the save with a nonce and `current_user_can( 'edit_post', $post_id )`, and validate and sanitize every field.
- Add custom rewrite rules so `/programmes`, `/programmes/undergraduate`, `/programmes/postgraduate` and `/programmes/{program-slug}` resolve without 404s or slug conflicts. Term slugs are matched before single program slugs.
- Build the card as one template part, called through a helper function that accepts a `post_id`. It shows the image, title, academic year and duration in a responsive 3 / 2 / 1 column grid, with alt text, semantic HTML and visible focus states.
- Page titles and breadcrumbs change based on the current context.

### b) Data tracking
- One PHP helper `program_track_attr( $event, $label, $section, $component )` builds the payload array and returns `esc_attr( wp_json_encode( $data ) )`. All templates use this helper.
- Tracked elements: program card link, filter bar items, breadcrumb links, program type link, "Back to programmes", "Apply now" and "Enquire now".
- A small vanilla JS module adds one delegated click listener on `document`. It finds the closest `[data-track]`, parses the value inside `try/catch`, and sends it with `navigator.sendBeacon()` (fallback: `fetch` with `keepalive: true`). It never blocks navigation and works for cards rendered by the filter.
- REST route `POST /wp-json/programs/v1/track`:
  - an explicit `permission_callback`, with a REST nonce check
  - strict validation: `type` must be `click`, `event` must be `link` or `button`, the label is a sanitized slug, and `content_data` values are sanitized strings
  - unknown keys are dropped, and oversized or malformed bodies are rejected with a 400 / 413 status
- The server adds `timestamp` and `page_url` and writes one JSON line per event:
  - files go in `wp-content/uploads/logs/`, which is created automatically with a deny rule and an `index.php`
  - writes use `LOCK_EX`, the path is filterable with `apply_filters`, and write failures are handled gracefully
  - no IP addresses, emails or cookies are logged

### c) Interactivity API usage
- The filter bar on `/programmes` (All / Undergraduate / Postgraduate) uses `data-wp-interactive`, `data-wp-on--click`, `data-wp-bind` and a `store()`.
- Clicking a filter updates the visible cards without a page reload and updates the URL with `history.pushState`.
- Each filter item is a real link to `/programmes/{type}`, so the page still works without JavaScript.
- The store manages a loading state and shows an empty state when no programs match.
- Bonus: fetch the programs through the REST API instead of pre-rendering all cards.

---

## 5. Assumptions

- **"No custom plugins"** means the CPT, meta, REST route and tracking all live in the theme, organised in separate files under `inc/`.
- **Log file name:** the brief asks for daily files (`tracking-YYYY-MM-DD.log`) and also for `uploads/logs/data-track.log`. I will use `uploads/logs/data-track-YYYY-MM-DD.log`, which meets both.
- **Flush rewrites on activation:** themes have no activation hook, so rewrite rules are flushed on `after_switch_theme`.
- **"Apply now" link:** it will point to a configurable URL (for example the lead form), because no target is given.
- **"Enquire now" button:** it will open the existing lead form popup from the Figma design.
- **Lead form:** it will show the Thank You screen on submit. Storing or emailing the lead data is not part of the brief.
- **Sample content:** programs will reuse the provided design images as featured images.

---

## 6. Questions

1. Is the combined log name `data-track-YYYY-MM-DD.log` acceptable, or should it be a single `data-track.log` file?
2. Where should the "Apply now" link point?
3. Should the lead form submission be saved anywhere, or is the Thank You screen enough?
4. Is a classic theme acceptable, or is a block theme preferred?

If there is no reply by the time an answer is needed, I will go ahead with the assumptions above.

---

## 7. Risks

- **React repeater** (reorder, collapse, media picker) may take longer than planned.
- **Rewrite rules** for the term archives and single programs under the same `/programmes` base need careful ordering to avoid conflicts.
- **Matching the Figma design** pixel-perfectly on every screen size can take extra time.
- **If time runs short**, I will drop the bonus items first, then the REST-fetch version of the filter (the pre-rendered filter still meets the brief).

---

## 8. AI Tools Used

- **ChatGPT:** documentation support
- **Claude:** planning and development support

The prompts used are listed in a separate AI-prompts document.
