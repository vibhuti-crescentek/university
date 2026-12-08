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
4. Optional: set the logo, contact details and social links under Appearance → Customize → Site details, and assign menus to the Primary, Footer quick links and Footer legal links locations. Until menus are assigned, the links from the design are shown.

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
├── inc/
│   ├── setup.php             # Theme supports, menus, <head> meta
│   ├── enqueue.php           # Styles and scripts
│   ├── customizer.php        # Contact details and external links
│   └── template-functions.php# Asset/image/logo helpers, menu helpers
├── template-parts/
│   ├── front-page/           # Home sections (split and cta are reused with args)
│   └── lead-popup.php        # "Register your interest" popup and thank-you screen
└── assets/
    ├── css/main.css
    ├── js/main.js
    └── images/
```

## Decisions

- **No hardcoded URLs.** Theme files are loaded with `get_theme_file_uri()` through `university_asset_uri()`, site links use `home_url()`, and contact details and external links are Customizer options. The only fixed external URL is Google Fonts.
- **Lead form.** The brief asks for the popup and the thank-you screen only, so submissions are validated in the browser and then show the thank-you screen; they are not stored or emailed. Any element with `data-open-lead-form`, or a menu link to `#register-interest`, opens the popup.
- **Accessibility additions** beyond the static build: skip link, visible focus rings, focus trap and focus return in the popup, inline error messages linked with `aria-describedby`, closed mobile menu removed from the tab order, slider pauses on focus and respects reduced motion.

## Git workflow

`main → uat → dev → feature/*`. Each feature branch is created from `dev` and merged through a pull request.

| Branch | Content |
|--------|---------|
| `feature/task-understanding` | `TASK-UNDERSTANDING.md` |
| `feature/theme-setup` | Classic theme, home page, lead-form popup and thank-you screen |
