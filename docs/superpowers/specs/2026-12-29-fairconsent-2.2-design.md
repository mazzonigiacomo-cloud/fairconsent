# FairConsent 2.2: affidabilità

Approvato dal committente il 2026-12-29. Integra il [progetto generale](2026-12-29-fairconsent-design.md).

## Scopo
Rendere il plugin affidabile su siti che non si conoscono in anticipo. Oggi serve ai siti dei clienti; in futuro il committente vuole probabilmente venderlo con funzioni premium, e questa è la base comune.

**Obiettivi:** nessun servizio esterno caricato all'insaputa di chi gestisce il sito; banner aggiornato anche con le cache; prova del consenso che non si perde al primo errore; banner e blocco provati nel browser.

**Non obiettivi:** licenze, pagamenti, importazione delle impostazioni, altre lingue, WP Consent API, Tag Manager diviso per categoria, test A/B, geolocalizzazione, TCF.

**Da evitare:** rompere moduli, pagamenti o grafica dei siti già attivi.

## Approcci per i servizi sconosciuti
- **A. Segnalarli e far decidere** (scelto dal committente): non rompe i siti; finché non si decide, il servizio si carica.
- B. Bloccare tutto ciò che è sconosciuto: più prudente, ma può rompere moduli, pagamenti e grafica.
- C. Solo allungare il catalogo: poco lavoro, ma il prossimo servizio nuovo sfugge di nuovo.

Con A si aggiungono anche i servizi più comuni di C.

## Comportamento
1. **Domini da valutare.** La Panoramica elenca i domini esterni non riconosciuti da cui arrivano script, iframe e fogli di stile. Per ciascuno: «Blocca», con la categoria, oppure «È necessario». Le immagini sono escluse: troppi falsi allarmi. La scelta si può cambiare.
2. **Catalogo.** Si aggiungono Tawk.to, Tidio, Crisp, HubSpot, Brevo e Mailchimp.
3. **Google Fonts.** Segnalato, non bloccato. L'avviso consiglia di caricare i caratteri dal proprio sito.
4. **Cache.** Si svuota quando si salvano le impostazioni, compare un servizio nuovo o cambia la versione del plugin. WP Rocket, LiteSpeed Cache, W3 Total Cache, WP Super Cache, WP Fastest Cache. Cache di hosting e CDN restano manuali, e il pannello lo dice.
5. **Registro.** Se il salvataggio di una scelta fallisce, si riprova alla pagina successiva. La data resta quella di ricezione del server. Una scelta rifiutata perché non valida non si ritenta.
6. **Test nel browser.** Prima della scelta, accetta, rifiuta, revoca, contenuti bloccati.

## Effetto sui siti attivi
Dove c'è una delle chat o newsletter aggiunte, dopo l'aggiornamento il servizio parte solo con il consenso e il banner ricompare a tutti. Lo storico delle versioni deve dirlo.

## Limiti dichiarati
Restano fuori `fetch`, `document.write` e i cookie creati da script interni al sito.

## Vincoli
WordPress 6.2, PHP 7.4, nessuna dipendenza nel plugin. HTML uguale per tutti i visitatori. La pubblicazione richiede un sì esplicito, dopo una prova su un sito reale con Bricks o WooCommerce indicato dal committente.

## Lasciato a chi costruisce
Forma dei dati salvati, aspetto dell'elenco nella Panoramica, strumento per i test nel browser.
