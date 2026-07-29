# OmniStock Rebrand — Status & Rollout Plan

This document is the honest map of what the "OmniStock Enterprise Final
Release Specification" asked for versus what could realistically be
delivered in this pass. The spec describes a full commercial ERP
(offline mode, multi-warehouse, barcode subsystem, a 7-format
import/export matrix, a document archive center, a full visual
redesign of every screen, etc.) — that is months of work, not something
that can be safely generated in one pass without it being shallow or
broken. What follows is what was actually built, verified for
consistency, and is safe to ship as-is, plus a clear plan for the rest.

## ✅ Done in this pass — Brand Identity & Theming Foundation

- **Centralized branding config**: `app/Config/Branding.php` — single
  source of truth for the app name, logo paths, and the full 14-role
  color palette (primary/secondary/accent/background/surface/border/
  hover/text-primary/text-secondary/success/warning/danger/info),
  extracted programmatically (pixel-sampled, not eyeballed) from the
  uploaded logo: primary `#1D71DB`, secondary `#1C2D43`.
- **Design-system CSS**: `public/resources/omnistock/theme.css` —
  defines the same palette as CSS custom properties and re-points
  Bootstrap 5's own `--bs-*` variables to them, so existing components
  pick up the brand automatically. Adds soft shadows/rounded corners
  and a `[data-bs-theme="dark"]` block (dark mode tokens are defined;
  a UI toggle to switch it isn't wired up yet — see below).
- **Logo & favicon**: the uploaded logo was resized into
  `public/images/logo.png`, `public/images/omnistock/logo-192.png` /
  `logo-256.png`, and a real multi-size `favicon.ico` was generated
  from it (not just renamed). Saved into `branding/omnistock-logo.png`
  alongside the existing style-guide folder.
- **App name replaced everywhere it's driven by language files**: the
  existing codebase already centralizes the brand name behind
  `lang('Common.software_short')` / `software_title` — those two keys
  were updated to `OmniStock` across **all 46 shipped language files**
  (verified programmatically, not by hand), so the login title, page
  titles, and every other place already using those keys updated for
  free, in every language, with zero risk of missing one.
- **Remaining hardcoded strings fixed**: the few places that had
  `"OSPOS"` hardcoded instead of going through the language key
  (`partial/header.php` title/navbar-brand) now use
  `lang('Common.software_short')` too.
- **Logo swapped in the two places it was inlined as SVG**: the login
  page's default logo (when no custom company logo is uploaded) and
  its footer mark now render the real OmniStock logo image instead of
  the old OSPOS circular glyph.
- **New PWA manifest**: `public/manifest.json` didn't exist before —
  added with the OmniStock name/colors/icons and linked from the main
  header.
- **RTL now applied at the `<html dir>` level** on both the main app
  layout (`partial/header.php`) and the login page — previously the
  `<html>` tag never set `dir`, so Arabic pages weren't actually
  right-to-left at the document level even though `ar-EG` existed.
- **A judgment call, flagged rather than hidden**: the footer's
  outward link to `opensourcepos.org` and the GitHub commit-hash link
  were removed (a fake `omnistock.*` URL would just be a dead/
  misleading link since you don't have that domain wired up). The
  in-app "Report an issue" / "Localisation support" links in
  `Config → System Info` and `Config → Locale` still point to the real
  upstream GitHub repo, since that's genuinely where translations and
  the underlying framework get maintained — happy to change these to
  your own support channel once you have one.
- **My own new Licensing/Owner-dashboard/Activation screens** (from
  the previous session) now load `theme.css` and show the real logo
  instead of generic text.

## ⏳ Not done — needs a dedicated follow-up pass each

These are large enough that doing them "quickly" would mean doing them
badly. Recommended order:

1. **Full visual redesign of core screens** (products, sales/POS,
   purchases, customers, reports) to the new card/shadow/rounded
   language shown in your mockups — `theme.css` re-skins *existing*
   components; it does not restructure page layouts.
2. **Offline mode** (local DB/cache, queued sync, offline sales) —
   this is a service-worker + local-storage architecture change, not
   a styling change.
3. **Multi-warehouse module, barcode/QR subsystem improvements** —
   need to check what OSPOS already has here before extending it, so
   nothing gets duplicated.
4. **Import/export matrix** (Excel/JSON/XML/ZIP/SQL) — CSV and PDF
   exist today (from the licensing module); Excel needs
   `phpoffice/phpspreadsheet` added as a dependency.
5. **Document Archive Center, email HTML templates, print layouts,
   dark-mode toggle UI, session monitoring/tamper detection** — each
   is its own small project.

Tell me which of these to tackle next and I'll go deep on that one
rather than spreading thin across all of them at once.
