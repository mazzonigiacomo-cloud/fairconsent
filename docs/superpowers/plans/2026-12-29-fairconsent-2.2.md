# FairConsent 2.2 Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** segnalare e poter bloccare i servizi sconosciuti, tenere aggiornate le cache e non perdere la prova del consenso.

**Architecture:** il filtro HTML e `guard.js` raccolgono i domini esterni non riconosciuti in un'opzione. La scelta fatta nel pannello trasforma il dominio in un servizio normale (`host_…`), quindi blocco, preferenze, policy e revisioni funzionano senza codice dedicato. Svuotamento delle cache a fine richiesta; tentativi del registro nel browser.

**Tech Stack:** PHP, JavaScript senza librerie, WordPress Playground 3.1.73. Solo per i test: `playwright-core` 1.66.1 con il Chrome già installato.

**Spec:** `docs/superpowers/specs/2026-12-29-fairconsent-2.2-design.md`

## Global Constraints
- WordPress 6.2, PHP 7.4, nessuna dipendenza nel plugin.
- HTML uguale per tutti i visitatori.
- Un dominio non ancora valutato si carica. Google Fonts si segnala e non si blocca.
- Le immagini non generano segnalazioni.
- Testi del pannello in italiano, commenti in italiano e solo per il perché.
- Lavoro sul ramo `fairconsent-2.2`. Nessuna pubblicazione senza un sì esplicito.

## Review Focus
- Dominio citato solo nella query di un altro indirizzo (`https://a.it/?u=https://b.it/`): non va né segnalato né bloccato. Task 1.
- Sottodomini del sito e `www`: non sono esterni. Task 1.
- Un vecchio invio al registro si conclude dopo una revoca: vale la revoca. Task 4.
- Foglio di stile bloccato: dopo il consenso torna attivo. Task 2 e 5.
- Impostazioni salvate con la 2.1, senza `hosts`: nessun errore. Task 1.

## Comandi di prova
I due test PHP sono indipendenti e si lanciano insieme:
```bash
T="npx -y @wp-playground/cli@3.1.73 run-blueprint --mount-dir ./fairconsent /wordpress/wp-content/plugins/fairconsent --mount-dir ./tests /tests --blueprint=tests/run.json"
$T & $T --php=7.4 --wp=6.2 & wait; grep -hE "FAIL|falliti|superati" tests/result-8.txt tests/result-7.txt
```
Atteso quando passa: due righe «Tutti i test superati». Prima di lanciarli elimina i due file `result-*.txt`, così un risultato vecchio non inganna.

---

### Task 1: Domini sconosciuti nel server e nuovi servizi

**Files:** Modify `fairconsent/fairconsent.php`, `inc/services.php`, `inc/frontend.php`, `inc/admin.php` (sanitize, reset), `uninstall.php`. Test: `tests/test.php`.

**Interfaces (produces):**
- Impostazione `hosts`: `array( host => 'necessary'|'external'|'statistics'|'marketing' )`, predefinita `array()`.
- Opzione `fairconsent_hosts`: elenco dei domini visti, al massimo 100.
- `fairconsent_external_host( string $url ): string`: host minuscolo di un URL `http(s)://` o `//`, `''` se interno o non valido. È interno l'host della home senza `www.` e ogni suo sottodominio.
- `fairconsent_remember_hosts( array $hosts ): void`: scarta nomi non validi, scrive solo se c'è una novità.
- `fairconsent_pending_hosts(): array`: visti, senza scelta, non coperti da `fairconsent_match_service( "https://$host/", … )`, esclusi `fonts.googleapis.com` e `fonts.gstatic.com`.

- [ ] **Step 1: test**
```php
check( 'host esterno', 'cdn.x.it' === fairconsent_external_host( '//CDN.x.it/a.js' ) && '' === fairconsent_external_host( '/a.js' ) && '' === fairconsent_external_host( home_url( '/a.js' ) ) );
$own = preg_replace( '/^www\./', '', wp_parse_url( home_url(), PHP_URL_HOST ) );
check( 'sottodominio del sito non esterno', '' === fairconsent_external_host( "https://cdn.$own/a.js" ) );
delete_option( 'fairconsent_settings' );
$ext = '<html><head><link rel="stylesheet" href="https://css.y.it/a.css"><link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter"><link rel="canonical" href="https://no.y.it/"></head><body><script src="https://js.y.it/a.js?u=https://q.y.it/"></script><img src="https://img.y.it/a.png"></body></html>';
$out = fairconsent_filter_html( $ext );
check( 'domini da valutare', array() === array_diff( array( 'css.y.it', 'js.y.it' ), fairconsent_pending_hosts() ) && 2 === count( fairconsent_pending_hosts() ) );
check( 'da valutare: si carica', false !== strpos( $out, '<script src="https://js.y.it/' ) );
check( 'Google Fonts visto, non bloccato', in_array( 'fonts.googleapis.com', get_option( 'fairconsent_hosts' ), true ) && false !== strpos( $out, ' href="https://fonts.googleapis.com' ) );
$before = fairconsent_sync_revision();
update_option( 'fairconsent_settings', fairconsent_sanitize( array( 'hosts' => array( 'js.y.it' => 'necessary', 'css.y.it' => 'marketing', 'q.y.it' => 'marketing', 'a"b' => 'marketing', 'z.it' => 'x' ) ) ) );
check( 'scelte ripulite', array( 'js.y.it' => 'necessary', 'css.y.it' => 'marketing', 'q.y.it' => 'marketing' ) === fairconsent_settings()['hosts'] );
$out = fairconsent_filter_html( $ext );
check( 'foglio di stile bloccato', false !== strpos( $out, 'data-fairconsent-src="https://css.y.it/a.css"' ) );
check( 'necessario libero, query ignorata', false !== strpos( $out, '<script src="https://js.y.it/' ) );
check( 'dominio bloccato: nuova revisione', fairconsent_sync_revision() === $before + 1 );
check( 'domini scelti in policy', false !== strpos( fairconsent_policy(), 'css.y.it' ) && false !== strpos( fairconsent_policy(), 'js.y.it' ) );
fairconsent_remember_hosts( array_map( function ( $i ) { return "h$i.it"; }, range( 1, 150 ) ) );
check( 'elenco domini limitato', 100 === count( get_option( 'fairconsent_hosts' ) ) );
foreach ( array( 'https://embed.tawk.to/x' => 'tawk', 'https://code.tidio.co/x.js' => 'tidio', 'https://client.crisp.chat/l.js' => 'crisp', 'https://js-eu1.hs-scripts.com/1.js' => 'hubspot', 'https://cdn.brevo.com/js/sdk-loader.js' => 'brevo', 'https://chimpstatic.com/mcjs-connected/x.js' => 'mailchimp' ) as $url => $key ) {
	check( "catalogo: $key", $key === fairconsent_match_service( $url, fairconsent_services() ) );
}
```
Dopo il blocco ripristina: elimina `fairconsent_settings` e `fairconsent_hosts`, riporta `fairconsent_detected` com'era.
- [ ] **Step 2:** lancia i test. Atteso: errore fatale, `fairconsent_external_host` non definita.
- [ ] **Step 3: catalogo**, formato già in uso:

| Chiave | Nome / fornitore | Categoria | match | detect | cookie |
|---|---|---|---|---|---|
| `tawk` | Tawk.to | external | `embed.tawk.to` | uguale | `twk_*` 180, `TawkConnectionTime` 0 |
| `tidio` | Tidio | external | `code.tidio.co`, `tidiochat.com` | `code.tidio.co` | nessuno |
| `crisp` | Crisp | external | `client.crisp.chat` | uguale | `crisp-client*` 180 |
| `hubspot` | HubSpot | marketing | `hs-scripts.com`, `hs-analytics.net`, `hs-banner.com`, `hsadspixel.net`, `usemessages.com`, `js.hubspot.com` | `hs-scripts.com` | `__hstc` 180, `hubspotutk` 180, `__hssc` 1, `__hssrc` 0 |
| `brevo` | Brevo | marketing | `cdn.brevo.com/js/`, `sibautomation.com`, `conversations-widget.brevo.com` | uguale | `sib_cuid` 180 |
| `mailchimp` | Mailchimp / Intuit Mailchimp | marketing | `chimpstatic.com` | uguale | `_mcid` null |

I moduli (`hsforms.net`, `sibforms.com`, `list-manage.com`) restano fuori di proposito: bloccarli impedirebbe le iscrizioni. Compariranno tra i domini da valutare. Link privacy: pagina ufficiale di ogni fornitore, verificata con una risposta 200.
- [ ] **Step 4:** implementa le funzioni in `services.php`. Ogni scelta diventa un servizio `host_` + primi 8 caratteri di `md5( $host )`, nome e fornitore uguali all'host, `match` = `//$host/`, senza cookie. Ordine: personalizzati, catalogo, host. `fairconsent_active_services()` include il prefisso `host_` come `custom_`.
- [ ] **Step 5:** `fairconsent_filter_html()` tratta anche `LINK` con `rel` che contiene `stylesheet` (attributo `href`, stesso `data-fairconsent-src`) e ricorda gli host non riconosciuti di script, iframe, fogli di stile e dei tre attributi differiti. `fairconsent_receive_seen()` accetta anche `hosts`, separati da virgola, passandoli da `fairconsent_external_host( "https://$host/" )`.
- [ ] **Step 6:** «Azzera servizi rilevati» elimina anche `fairconsent_hosts`; la disinstallazione elimina `hosts`. Le scelte restano nelle impostazioni.
- [ ] **Step 7:** lancia i test, attesi superati su entrambe le versioni. Commit.

### Task 2: Domini sconosciuti nel browser

**Files:** Modify `assets/guard.js`, `assets/banner.js`.

**Interfaces:** consumes l'azione `fairconsent_seen` con `hosts`. Produces `C.others`: elenco di `[elemento o null, url]` creati da script e non riconosciuti, raccolto solo se `C.nonce` esiste.

- [ ] **Step 1:** in `guard.js` intercetta `href` di `HTMLLinkElement` come `src`, sia come proprietà sia con `setAttribute`. Annota in `C.others` gli indirizzi non riconosciuti di script, iframe (anche inseriti come testo HTML) e link, mai le immagini.
- [ ] **Step 2:** in `release()` un `LINK` riprende `href`, non `src`.
- [ ] **Step 3:** la segnalazione dell'amministratore invia anche gli host unici di `C.others`: solo `http:` e `https:`, e per i link solo se `rel` contiene `stylesheet` in quel momento. Parte se c'è almeno un servizio o un host.
- [ ] **Step 4:** la prova è nel Task 5. Qui: `node --check` sui due file. Commit.

### Task 3: Pannello e cache

**Files:** Create `inc/cache.php` (aggiungilo all'elenco in `fairconsent.php`). Modify `inc/admin.php`, `inc/admin-page.php`, `uninstall.php`. Test: `tests/test.php`.

**Interfaces:** consumes `fairconsent_pending_hosts()`. Produces `fairconsent_purge_caches(): void`, `fairconsent_purge_later(): void`.

- [ ] **Step 1: test**
```php
function wp_cache_clear_cache() { $GLOBALS['purged'] = ( $GLOBALS['purged'] ?? 0 ) + 1; }
remove_action( 'shutdown', 'fairconsent_purge_caches', 20 );
update_option( 'fairconsent_settings', fairconsent_sanitize( array( 'owner_name' => 'Cache' ) ) );
check( 'impostazioni salvate: cache da svuotare', 20 === has_action( 'shutdown', 'fairconsent_purge_caches' ) );
remove_action( 'shutdown', 'fairconsent_purge_caches', 20 );
fairconsent_filter_html( '<html><head></head><body></body></html>' );
check( 'pagina normale: cache intatta', false === has_action( 'shutdown', 'fairconsent_purge_caches' ) );
update_option( 'fairconsent_version', '2.1.1' );
fairconsent_setup();
check( 'nuova versione: cache da svuotare', 20 === has_action( 'shutdown', 'fairconsent_purge_caches' ) && FAIRCONSENT_VERSION === get_option( 'fairconsent_version' ) );
fairconsent_purge_caches();
check( 'cache svuotata', 1 === $GLOBALS['purged'] );
update_option( 'fairconsent_hosts', array( 'js.y.it', 'fonts.googleapis.com' ) );
$titles = implode( '|', array_column( fairconsent_warnings(), 1 ) );
check( 'avvisi: dominio e Google Fonts', false !== strpos( $titles, 'Un dominio da valutare' ) && false !== strpos( $titles, 'Google Fonts' ) );
```
Aggiungi anche il controllo per un cambio di `fairconsent_revisions`. Il test esistente «il pannello contiene ogni impostazione» va eseguito con `js.y.it` tra i domini visti.
- [ ] **Step 2:** lancia i test, attesi falliti.
- [ ] **Step 3:** `inc/cache.php`. `fairconsent_purge_later()` aggancia `fairconsent_purge_caches` a `shutdown`, priorità 20: il rilevamento avviene dentro il buffer HTML, dove svuotare una cache non è sicuro. Chiamate, ognuna solo se esiste: `rocket_clean_domain()`, `do_action( 'litespeed_purge_all' )`, `w3tc_flush_all()`, `wp_cache_clear_cache()`, `wpfc_clear_all_cache( true )`. Si attiva su `add_option_` e `update_option_` di `fairconsent_settings` e `fairconsent_revisions`, e in `fairconsent_setup()` se `fairconsent_version` è diversa da `FAIRCONSENT_VERSION`.
- [ ] **Step 4:** avvisi.
  - `todo`, scheda `servizi`: «Un dominio da valutare» o «N domini da valutare». Testo: «Il sito carica contenuti da: a, b. Finché non scegli, partono senza consenso.»
  - `note`: «Google Fonts parte senza consenso». Testo: «Ogni visita comunica l'indirizzo IP a Google. Carica i caratteri dal tuo sito: molti temi e page builder hanno un'opzione apposita.»
  - I servizi `host_` necessari non generano un avviso ciascuno.
- [ ] **Step 5:** scheda Servizi, «Domini esterni»: una riga per ogni dominio visto o già scelto, esclusi quelli coperti dal catalogo e Google Fonts, con `fairconsent_settings[hosts][dominio]`. Opzioni: «Da valutare» (vuota), «È necessario», «Blocca: Contenuti esterni», «Blocca: Statistiche», «Blocca: Marketing». Spiega che necessario significa indispensabile al servizio chiesto dal visitatore, per esempio il pagamento.
- [ ] **Step 6:** nella Panoramica, tra i dati, «Cache»: «Si svuota da sola con WP Rocket, LiteSpeed, W3 Total Cache, WP Super Cache e WP Fastest Cache. Quella di hosting o CDN va svuotata a mano.» La disinstallazione elimina `version`.
- [ ] **Step 7:** lancia i test, attesi superati. Commit.

### Task 4: Registro con nuovi tentativi

**Files:** Modify `assets/banner.js`, `inc/policy.php`.

**Interfaces:** produces la chiave `localStorage` `fairconsent_pending`: il corpo dell'ultimo invio non confermato.

- [ ] **Step 1:** `send( body )` salva il corpo prima dell'invio, restituisce la promessa e la usa anche `save()`. Con risposta riuscita o 400 elimina la chiave solo se contiene ancora quel corpo. Con 429, 5xx o errore di rete la lascia. `localStorage` non disponibile: si invia lo stesso, senza tentativi.
- [ ] **Step 2:** al caricamento, se la chiave esiste e non è un'anteprima, un solo invio.
- [ ] **Step 3:** se al ritorno di una risposta la scelta attuale è diversa da quella inviata, riscrivi il cookie con la scelta attuale: la risposta del server ha appena rimesso quella vecchia.
- [ ] **Step 4:** aggiungi `fairconsent_pending` alla tabella dei cookie tecnici: durata «fino alla registrazione della scelta», finalità «Riprova a registrare la scelta se il primo invio non riesce»; inglese equivalente.
- [ ] **Step 5:** `node --check`. Commit. La prova è nel Task 5.

Limite accettato: se si cambia pagina prima della risposta, la stessa scelta può risultare due volte nel registro, con lo stesso codice.

### Task 5: Test nel browser

**Files:** Create `package.json` (privato, solo `playwright-core` 1.66.1 e lo script `test:browser`), `package-lock.json`, `tests/browser.mjs`. Modify `.gitignore` (`node_modules/`), `tests/demo.php`, `README.md`.

- [ ] **Step 1:** alla demo aggiungi `https://ignoto.example/a.js` creato da script e un foglio di stile `https://stile.example/a.css` nell'HTML, quest'ultimo impostato come Marketing.
- [ ] **Step 2:** `browser.mjs` avvia Playground con `tests/demo.json` sulla porta 9402 senza `--login`, attende che risponda, usa Chrome installato e chiude solo il server che ha avviato, anche in caso di errore. Le richieste esterne si registrano e ricevono una risposta vuota. Ogni scenario ha un contesto nuovo; gli scenari girano in parallelo.

| Scenario | Verifica |
|---|---|
| Prima della scelta | banner visibile; nessuna richiesta a googletagmanager, youtube, vimeo, google maps, hotjar, `stile.example`; richiesta a `ignoto.example` |
| Accetta | tutte le richieste sopra partono; cookie con tre categorie; il foglio di stile ha di nuovo `href` |
| Rifiuta | nessuna richiesta; dopo un ricaricamento il banner non ricompare |
| Contenuto bloccato | «Consenti e mostra» carica YouTube, non Google Analytics |
| Revoca dopo Accetta | `_ga` sparito, `mio` presente, nessuna richiesta dopo il ricaricamento |
| Registro non disponibile (500) | `fairconsent_pending` presente; alla pagina seguente, con server attivo, sparito |
| Scelta non valida (400) | `fairconsent_pending` sparito |
| Invio vecchio lento, poi Rifiuta | il cookie finale è senza categorie |
| Amministratore | `ignoto.example` compare nella scheda Servizi |

- [ ] **Step 3:** dimostra che i test sanno fallire: togli temporaneamente la chiamata `hold` dalla proprietà `src`, atteso fallimento di «Prima della scelta», poi ripristina.
- [ ] **Step 4:** `npm install`, poi `npm run test:browser`, atteso tutto superato. Documenta il comando nel README. Commit.

### Task 6: Versione 2.2.0

**Files:** Modify `fairconsent/fairconsent.php`, `fairconsent/CHANGELOG.md`, `README.md`.

- [ ] **Step 1:** versione 2.2.0 nei due punti. `FAIRCONSENT_LAW_CHECKED` non cambia: le norme non sono state ricontrollate.
- [ ] **Step 2:** changelog, con questa voce tra le prime: «Chat e newsletter di Tawk.to, Tidio, Crisp, HubSpot, Brevo e Mailchimp partono solo con il consenso. Sui siti che le usano il banner ricompare a tutti.»
- [ ] **Step 3:** README: il passo sulla cache riguarda solo hosting e CDN; aggiungi la valutazione dei domini.
- [ ] **Step 4:** test PHP e test nel browser insieme, attesi tutti superati. Controllo visivo di Panoramica e Servizi, computer e telefono. Commit.
- [ ] **Step 5:** consegna `dist/fairconsent.zip` (`node tools/release.mjs`, senza `--publish`) per la prova sul sito reale con Bricks o WooCommerce indicato dal committente. Pubblica solo dopo quella prova e un sì esplicito.
