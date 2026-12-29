# FairConsent Implementation Plan

**Goal:** plugin WordPress per consenso cookie, aggiornabile da GitHub.
**Architecture:** PHP blocca gli elementi noti nel buffer HTML; `guard.js` (inline, primo in `<head>`) blocca quelli creati da script; `banner.js` raccoglie la scelta, la registra e sblocca.
**Spec:** `docs/superpowers/specs/2026-12-29-fairconsent-design.md`

## Review Focus
- Embed creati da JavaScript (Bricks, Elementor): bloccati quanto quelli nell'HTML.
- Pagine in cache con revisione vecchia: una scelta più recente resta valida.
- Consenso revocato: cookie rimossi e pagina ricaricata.
- Dati falsi inviati al registro: rifiutati.
- `update.json` assente o manomesso: nessun aggiornamento proposto.

## Tasks
- [x] 1. `inc/services.php`, `inc/strings.php`: catalogo, categorie, `fairconsent_active_services()`, `fairconsent_sync_revision()`
- [x] 2. `inc/frontend.php`, `assets/guard.js`: `fairconsent_filter_html( string $html ): string`
- [x] 3. `assets/banner.js`: banner, preferenze, segnaposto, sblocco, revoca
- [x] 4. `inc/log.php`: tabella, `fairconsent_validate_choice( array $in )`, invio, pulizia, CSV
- [x] 5. `inc/policy.php`, `inc/admin.php`: shortcode e pannello
- [x] 6. `inc/updater.php`, `tools/release.mjs`: `fairconsent_parse_release( $data )`
- [x] 7. `tests/test.php` in WordPress Playground, poi prova nel browser
- [x] 8. Controllo normativo mensile
