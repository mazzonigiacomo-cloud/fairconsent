# FairConsent

Plugin WordPress per i cookie secondo GDPR e Linee guida del Garante (10 giugno 2021): banner, blocco preventivo, Google Consent Mode v2, registro dei consensi, cookie policy e privacy policy automatiche, in italiano e inglese.

Non garantisce da solo la conformità di un sito e non è un CMP certificato Google/TCF. Sui siti con annunci AdSense va collegato al messaggio di Google, che è certificato: Servizi > «Consenso per gli annunci», con la guida per AdSense.

## Installazione
1. Scarica `fairconsent.zip` dall'ultima release e caricalo in Plugin > Aggiungi.
2. Nel menu FairConsent completa i dati del titolare, crea cookie policy e privacy policy e controlla l'aspetto del banner.
3. Premi «Scansiona il sito» nella Panoramica (o visita da amministratore le pagine principali), così vengono rilevati i servizi, i moduli e i dati che questi chiedono. La cache dei plugin più diffusi si svuota da sola; quella di hosting o CDN va svuotata a mano.
4. Controlla gli avvisi nel pannello, valuta i domini esterni segnalati e togli eventuali altri banner.

Shortcode: `[fairconsent_cookie_policy]`, `[fairconsent_privacy_policy]` e `[fairconsent_preferences]` (link per rivedere le scelte, con testo a scelta: `[fairconsent_preferences text="Preferenze cookie"]`). Nei page builder basta un link normale all'indirizzo `#fairconsent`.

In fondo a ogni pagina il plugin aggiunge una riga con i link a policy e preferenze. Se il footer del sito li ha già, in Documenti > «Riga di link in fondo alla pagina» si può lasciare solo il link alle preferenze o togliere la riga. Dopo la scelta resta comunque, sul bordo dello schermo, il pulsante con il biscotto. In Banner > «Lato» si sceglie sinistra (predefinito) o destra; la distanza dal fondo si cambia nel CSS del sito con `:root { --fairconsent-bottom: 140px; }`.

Se il sito usa solo strumenti necessari il banner resta nascosto: il pannello lo segnala e «Mostra il banner» permette di mostrarlo sempre.

## Nuova versione
1. Aggiorna `Version` e `FAIRCONSENT_VERSION`, `CHANGELOG.md` e, se hai ricontrollato le norme, `FAIRCONSENT_LAW_CHECKED`.
2. Aggiorna la guida del pannello, `guide-it.txt` e `guide-en.txt`. `node tools/guide.mjs` controlla che segua il plugin; lo fa anche la pubblicazione, che si ferma se il pannello è cambiato e la guida no. Se la modifica non la riguarda, aggiungi `--guida-ok`.
3. Esegui i test, fai il commit, poi `node tools/release.mjs --publish`. I siti vedono l'aggiornamento entro circa 12 ore.

## Traduzioni
I testi del pannello sono in inglese nel codice e in italiano in `fairconsent/languages/fairconsent-it_IT.po`. Dopo ogni modifica esegui `node tools/mo.mjs`: compila il file e segnala i testi senza traduzione.

## Versione per WordPress.org
`node tools/lite.mjs` crea in `dist-lite/` lo stesso plugin senza gli aggiornamenti da GitHub e con `readme.txt`. Non pubblica nulla. La versione va aggiornata anche in `tools/lite/readme.txt`.

Prima dell'invio:
1. Prova la Lite come la versione completa: `node tests/browser.mjs dist-lite/fairconsent` e i test PHP montando `./dist-lite/fairconsent`.
2. `node tools/lite/shots.mjs` rifà icona, copertina e schermate in `tools/lite/assets/`. Non vanno nello zip: dopo l'approvazione si caricano nella cartella `assets` dell'archivio SVN.
3. Esegui Plugin Check sullo zip.

L'invio si fa a mano da https://wordpress.org/plugins/developers/add/, con la verifica in due passaggi attiva. In `Contributors` va il nome utente WordPress.org di chi invia.

## Test
Serve Node.js. Il risultato è in `tests/result-8.txt`; aggiungi `--php=7.4 --wp=6.2` per le versioni minime (`result-7.txt`).

```
npx @wp-playground/cli@3.1.73 run-blueprint --mount-dir ./fairconsent /wordpress/wp-content/plugins/fairconsent --mount-dir ./tests /tests --blueprint=tests/run.json
```

Banner e blocco si provano in Chrome, che deve essere installato:

```
npm install
npm run test:browser
npm run test:annunci
```

Licenza GPL-2.0-or-later.
