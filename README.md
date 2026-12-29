# Consenso Chiaro

Plugin WordPress per i cookie secondo GDPR e Linee guida del Garante (10 giugno 2021): banner, blocco preventivo, Google Consent Mode v2, registro dei consensi, cookie policy e privacy policy automatiche, in italiano e inglese.

Non garantisce da solo la conformità di un sito e non è un CMP certificato Google/TCF: non usarlo su siti che ospitano annunci AdSense.

## Installazione
1. Scarica `consenso-chiaro.zip` dall'ultima release e caricalo in Plugin > Aggiungi.
2. In Impostazioni > Consenso Chiaro completa i dati del titolare, crea cookie policy e privacy policy e controlla l'aspetto del banner.
3. Visita da amministratore le pagine principali, così i servizi vengono rilevati, poi svuota la cache.
4. Controlla gli avvisi nel pannello e togli eventuali altri banner.

Shortcode: `[cchiaro_cookie_policy]`, `[cchiaro_privacy_policy]` e `[cchiaro_preferenze]` (link per rivedere le scelte).

## Nuova versione
1. Aggiorna `Version` e `CCHIARO_VERSION`, `CHANGELOG.md` e, se hai ricontrollato le norme, `CCHIARO_LAW_CHECKED`.
2. Esegui i test, fai il commit, poi `node tools/release.mjs --publish`. I siti vedono l'aggiornamento entro circa 12 ore.

## Test
Serve Node.js. Il risultato è in `tests/result-8.txt`; aggiungi `--php=7.4 --wp=6.2` per le versioni minime (`result-7.txt`).

```
npx @wp-playground/cli@3.1.73 run-blueprint --mount-dir ./consenso-chiaro /wordpress/wp-content/plugins/consenso-chiaro --mount-dir ./tests /tests --blueprint=tests/run.json
```

Licenza GPL-2.0-or-later.
