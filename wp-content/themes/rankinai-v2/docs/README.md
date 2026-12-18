# RankinAI v2 theme (dev build)

Clean-slate theme for the Phase 1 site. Built for **dev.rankinai.com only**
from `rankinai-v2-dev-build-brief-2026-12-17.md`. Nothing here is live.

## What renders a page

`page.php` / `front-page.php` → `template-parts/sections.php` → one file per
ACF Flexible Content layout in `template-parts/blocks/`:

`hero` · `problem_router` · `services_grid` · `deliverables` (with `inline_cta`)
· `process_timeline` · `options_comparison` · `trust_path` · `faq`
(`faq_schema`, `cta_every_n`, per-item `skip_in_schema`) · `booking_block` ·
`audit_form` · `rich_text` (`toc`) · `contact_details` · `founder` (About
founder + facts card). Every layout has an optional `anchor_id`.

Content comes from ACF Pro when it is active and the page has been filled.
Otherwise the page renders the bundled copy in `content/pages.json`, so the
theme never breaks without ACF (an admin notice says so).

`content/pages.json` and `content/options.json` are generated word for word
from the bundle's `copy/step3/*.md` by `tools/build-content.py`. Re-run it if
the copy files change:

    python3 -I tools/build-content.py /path/to/dev-build-bundle-2026-12-17

## Setting up dev (developer steps)

1. **Deploy target.** `.github/workflows/deploy.yml` deploys pushes to
   `main` to the dev site. Add the repository secret **`DEV_DEPLOY_PATH`**:
   the dev site folder, relative to the cPanel home. dev.rankinai.com is its
   own cPanel account (`devrankinai`), so this is `public_html`. On the
   server the job asks cPanel which folder serves dev.rankinai.com and stops
   unless the target is that folder; the SSH account does not own
   rankinai.com, so it cannot reach the live site.
2. **Plugins on dev (not in Git):** ACF Pro must be active. Contact Form 7 is
   optional (see Forms).
3. Activate **RankinAI v2**, then run **Appearance › RankinAI Setup** (or
   `wp rankinai setup`). It creates the 11 pages (`visibility-audit` › `booked`),
   sets the front page and "Post name" permalinks, and fills empty ACF fields
   from the bundled copy. It never overwrites edited content and never writes
   `.htaccess`. If the server's `.htaccess` has no WordPress rewrite rules it
   falls back to `/index.php/%postname%/` and says so.
4. **RankinAI Settings** (ACF options page): set the **Dev form test inbox**
   (never sales or hello@; the theme refuses those on dev), and a **dev-only
   GA4 stream** ID before switching **Tracking on**.
5. Keep **Settings › Reading › Discourage search engines** on (a notice warns
   if it is off on dev). Basic auth on dev is a server setting, not theme.

## Dev protection (host = dev.rankinai.com only)

- `X-Robots-Tag: noindex, nofollow` on every WordPress response (pages,
  robots.txt, llms.txt, sitemaps, wp-login).
- `robots.txt`: `User-agent: *` + `Disallow: /`, plus each AI crawler by name.
- Meta robots `noindex, nofollow` on every page.
- Static files served directly by the web server (theme CSS/JS/fonts/images)
  do not pass through WordPress; cover them with basic auth or a server rule.

## Forms

The theme renders and handles both forms itself (no plugin needed):
URL fields `type="text" inputmode="url"` normalised to `https://`; inline
errors under the field in #9E2A2B; hidden `utm_*`, `gclid`, `landing_page`
filled from a first-visit cookie; CSS-hidden honeypot `company_site` plus a
2-second time trap; Clarity masking (`data-clarity-mask`). The audit form
redirects to `/visibility-audit/booked/`. On dev, mail goes only to the dev
test inbox and no copy is sent to the submitter, so the booked page shows only
the first receipt sentence (per the copy note).

To use **Contact Form 7** instead, create the two CF7 forms with the same
field names (`website_url`, `email`, `name`, `question` / `name`, `email`,
`website_url`, `message`, and hidden `utm_source`, `utm_medium`,
`utm_campaign`, `utm_term`, `utm_content`, `gclid`, `landing_page`) and enter
their IDs in RankinAI Settings › Forms. CF7 scripts and styles load only on
`/visibility-audit/` and `/contact/`. A CF7 audit send redirects to the booked
page; a CF7 contact send fires `contact_form_submit`.

Two error strings are not in the step 3 copy and are flagged for Content & PR:
contact "name missing" and "message missing" (editable in Settings).

## Tracking (GA4 + Clarity, loaded after first interaction)

`cta_click` (`location` = header, hero, inline, pre-footer, faq; plus
`cta_type`, `cta_label`, `page_path`) · `audit_request_submit` (booked page,
once, after a valid send) · `contact_form_submit` (after a valid send) ·
`booking_complete` (`calendly.event_scheduled`). Nothing fires on a validation
error. On dev, GA4 is configured with `debug_mode` and `traffic_type: internal`.

Calendly loads on click only, as an inline widget in a panel inserted into the
page (not a popup). "Book a call" is a normal link without JS.

## SEO files

- Titles, descriptions, canonicals, `og:url`, schema URLs, sitemap, llms.txt
  and internal links all come from the WordPress site URL (no hardcoded
  domain). Schema drafts in `content/schema/` are output as-is with
  `https://rankinai.com` replaced by the site URL.
- Sitemap (`/wp-sitemap.xml`): the 10 indexable Phase 1 pages only; `lastmod`
  from the "Last updated" field when set. Users and taxonomy sitemaps off.
- Author, date, tag, category, attachment and feed URLs return 404.
- `/llms.txt` serves `content/llms.txt` with links on the site URL.

## 301 map (OFF)

`inc/redirects.php` holds the locked single-hop map (master template §4.2;
`/pricing/` and `/new-v1/pricing/` → `/how-we-work/#scoped`; `/blog/` and
`/new-v1/blog/` are temporary 302s). Switch it on only at launch, with
Kulwant's yes: RankinAI Settings › Redirects › "301 map enabled".

## Checks

    python3 -I tools/self-check.py https://dev.rankinai.com /path/to/bundle
    BASIC_AUTH=user:pass python3 -I tools/self-check.py ...

Runs the brief's §9.7 checks on the raw HTML (copy word for word, one H1,
titles, canonicals, noindex, hidden fields, JSON-LD vs drafts, banned
strings, sitemap, robots.txt, llms.txt, 404).
