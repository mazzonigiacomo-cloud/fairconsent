# Storico delle versioni

## 2.13.0 - 2027-01-02
- Su telefono il banner è più basso e «Rifiuta» sta accanto ad «Accetta», con la stessa grandezza. Prima, sugli schermi più piccoli, per vedere «Rifiuta» bisognava scorrere.

## 2.12.1 - 2027-01-01
- Il pannello non dice più che la privacy policy non si aggiorna da sola quando lo shortcode è in una pagina fatta con Bricks, Elementor o un altro page builder.

## 2.12.0 - 2027-01-01
- In Documenti, «Riga di link in fondo alla pagina» ha la scelta «Nel footer del sito»: se il footer ha già i link alle policy, quelli mancanti si aggiungono lì accanto con lo stesso aspetto e la riga sparisce. Se non li ha, la riga resta. È spenta finché non la scegli, e il pannello dice cosa ha trovato.

## 2.11.0 - 2027-01-01
- In Banner, con «Scelti da me», si può cambiare il colore di ogni parte: titolo, link, bordo e linee, testo e bordo dei pulsanti, linguetta, biscotto e caselle, oltre a sfondo, testo e pulsanti. Ogni colore nuovo parte da «Automatico».
- Chi non cambia nulla tiene l'aspetto di prima. Passando a «Scelti da me» si parte dai colori che il banner ha già.
- L'anteprima mostra anche la linguetta con il biscotto e avvisa se un colore si legge male.

## 2.10.0 - 2027-01-01
- FairConsent ha una voce propria nel menu di WordPress, con l'icona del biscotto. Non è più dentro Impostazioni.
- Nuova scheda «Guida»: spiega come usare il plugin, in italiano e in inglese. Descrive sempre la versione installata, con l'elenco aggiornato dei servizi riconosciuti e dei loro cookie.
- Le tabelle di privacy e cookie policy hanno la stessa grandezza del testo, un po' più piccola di quella della pagina, anche se il tema ne impone un'altra alle celle.

## 2.9.0 - 2027-01-01
- La privacy policy raccoglie i trattamenti in una tabella come quella della cookie policy: dati, finalità, base giuridica e conservazione, una riga per trattamento. Compare da sola in tutti i siti.
- Le tabelle delle due policy hanno bordi e angoli come i pulsanti del sito, oppure come scelto in Banner.

## 2.8.0 - 2027-01-01
- In Servizi, «Altri servizi riconosciuti» ha una casella di ricerca: filtra per nome o fornitore mentre scrivi.
- Nella Panoramica, accanto alla versione del plugin, un avviso colorato segnala se ce n'è una più nuova, con il pulsante per aggiornare.
- Durante la scansione il pulsante mostra una rotellina e a che pagina è arrivata.
- Se il sito usa Google Ads, AdSense, Tag Manager o Analytics, la cookie policy spiega che Google può usare l'indirizzo IP per gli annunci e rimanda alla sua pagina sul trattamento dei dati, come chiede Google.
- Nelle preferenze, la descrizione di «Marketing» cita anche l'indirizzo IP. Il banner non ricompare a chi ha già scelto.

## 2.7.0 - 2026-12-31
- Siti con Google AdSense: in Servizi, «Consenso per gli annunci», si può far chiedere il consenso al messaggio di Google, che è certificato TCF. I visitatori vedono un solo avviso e gli annunci partono solo se accettano lì. L'opzione è spenta finché non la scegli.
- Con quell'opzione gli altri servizi restano bloccati finché il visitatore non li attiva dalle preferenze, dove può anche rivedere o revocare la scelta sugli annunci. Se il messaggio non arriva torna il banner di FairConsent e gli annunci restano fermi.
- Il registro indica le scelte fatte nel messaggio di Google e gli scopi accettati. Il pannello guida la configurazione in AdSense e segnala cosa manca.
- fundingchoicesmessages.google.com e adtrafficquality.google fanno parte di AdSense: seguono la sua categoria e non sono più domini da valutare. La cookie policy elenca anche i loro cookie.
- Il banner compare anche se il tema non scrive il tag head. Se non si riesce a inserirlo, il pannello lo segnala.
- La privacy policy riconosce i campi descritti solo da «Inserisci il tuo nome» e simili. Per aggiornarla premi «Scansiona il sito».
- I riquadri creati da Facebook dopo il consenso non risultano più un dominio sconosciuto.
- Il pannello segnala anche i domini a cui il sito chiede dati con JavaScript (fetch e XHR). Se scegli di bloccarli, aspettano il consenso.

## 2.6.0 - 2026-12-31
- Diciassette servizi nuovi nel catalogo: TheFork, Booking.com, GetYourGuide, FareHarbor, Bókun, Trustpilot, Elfsight, SoundCloud, video di TikTok, Smartsupp, LiveChat, Zendesk, Intercom, Klaviyo, ActiveCampaign, Matomo e Plausible.
- Aspettano tutti il consenso: dove sono presenti il banner ricompare una volta. Se un modulo di prenotazione serve anche a chi rifiuta, cambia la sua categoria in Servizi.
- Se avevi già scelto cosa fare di uno di questi domini, la tua scelta resta.

## 2.5.0 - 2026-12-31
- Otto servizi nuovi nel catalogo: Stripe, Klarna, Cloudflare Turnstile, hCaptcha, Microsoft Advertising, OpenStreetMap, Calendly e Tripadvisor.
- Pagamenti e antispam non vengono bloccati. Microsoft Advertising, OpenStreetMap, Calendly e Tripadvisor aspettano il consenso: dove sono presenti il banner ricompare una volta.
- Se avevi già scelto cosa fare di uno di questi domini, la tua scelta resta.

## 2.4.2 - 2026-12-31
- PayPal è riconosciuto e descritto nella cookie policy. Non viene bloccato, così i pagamenti funzionano per tutti; si può bloccare in Servizi. Chi aveva già bloccato il suo dominio lo ritrova bloccato.

## 2.4.1 - 2026-12-31
- Chi rifiuta subito dopo aver accettato non si ritrova più la vecchia scelta, anche se il browser blocca l'archivio dei siti e il server risponde in ritardo.

## 2.4.0 - 2026-12-31
- Il pannello è anche in inglese e si può tradurre in altre lingue. Con WordPress in italiano resta in italiano.
- Quando un visitatore revoca il consenso, spariscono anche i dati che i servizi salvano nel browser fuori dai cookie, come quello di Microsoft Clarity.
- La cookie policy elenca anche questi dati, con la loro durata.
- Il pannello e il registro controllano meglio i dati ricevuti.

## 2.3.4 - 2026-12-30
- «Scansiona il sito», nella Panoramica, apre da solo le pagine e trova servizi, domini esterni e moduli da descrivere nelle policy.
- La privacy policy automatica riconosce i moduli presenti nelle pagine, anche quelli di Bricks o del tema, ed elenca i dati che chiedono davvero. Si leggono solo le etichette dei campi, quando un amministratore visita la pagina.
- Il link alle preferenze non fa più scorrere la pagina in alto nei siti con scorrimento morbido o page builder.

## 2.3.3 - 2026-12-30
- Il pulsante «Cookie» diventa una piccola linguetta con il logo e i colori dei pulsanti del sito. Sta sul bordo sinistro, o destro se lo scegli in Banner > «Lato», a 96 px dal fondo, regolabili con `--fairconsent-bottom`.
- Nuova opzione per la riga di link in fondo alla pagina: tutti i link, solo le preferenze oppure nessuna riga. Se non la tocchi, non cambia nulla.
- Il link alle preferenze si può mettere nel footer del sito con un testo a scelta: `[fairconsent_preferences text="Preferenze cookie"]`, oppure un link normale all'indirizzo `#fairconsent`.

## 2.3.2 - 2026-12-30
- Le tabelle della cookie policy hanno uno stile proprio, uguale con ogni tema. Sul telefono ogni riga diventa una scheda.

## 2.3.1 - 2026-12-30
- Il pulsante «Cookie» si può alzare dal CSS del sito con `--fairconsent-bottom`, per non coprire una barra fissa in basso.

## 2.3.0 - 2026-12-29
- Ai moduli che non hanno una casella sulla privacy viene aggiunta «Ho letto la privacy policy», obbligatoria per inviare. Si può disattivare nella scheda Documenti.
- La Panoramica elenca le pagine con moduli senza casella.

## 2.2.0 - 2026-12-29
- Chat e newsletter di Tawk.to, Tidio, Crisp, HubSpot, Brevo e Mailchimp partono solo con il consenso. Sui siti che le usano il banner ricompare a tutti.
- La Panoramica segnala i domini esterni che il plugin non riconosce. Nella scheda Servizi si sceglie per ciascuno se bloccarlo o se è necessario.
- Avviso quando il sito usa Google Fonts dai server di Google.
- La cache si svuota da sola dopo un cambiamento con WP Rocket, LiteSpeed, W3 Total Cache, WP Super Cache e WP Fastest Cache.
- Se una scelta non arriva al registro dei consensi, viene inviata di nuovo alla pagina successiva. Il registro riporta anche il momento esatto della scelta.
- Una revoca vale sempre, anche se una risposta lenta del server arriva dopo.
- Prima del consenso il browser non si collega più in anticipo ai servizi bloccati.
- Un servizio soltanto citato in un testo non viene più scambiato per un servizio in uso.

## 2.1.1 - 2026-12-29
- Lo storico delle versioni si legge bene anche nella finestra dei dettagli di WordPress.

## 2.1.0 - 2026-12-29
- Pannello riorganizzato in schede: Panoramica, Banner, Servizi, Documenti, Registro consensi, Versioni.
- Panoramica con le cose da completare e lo stato del sito.
- Anteprima del banner per computer e telefono.
- Icona del plugin nella pagina Aggiornamenti e nel pannello.
- I pulsanti del banner prendono gli angoli dei pulsanti del sito. Si possono anche scegliere a mano.

## 2.0.2 - 2026-12-29
- Nuova opzione «Mostra il banner»: solo quando serve un consenso, oppure sempre.
- Il pannello avvisa quando il banner è nascosto e spiega perché.

## 2.0.1 - 2026-12-29
- Aggiunti autore e link al sito dell'autore.

## 2.0.0 - 2026-12-29
- Nuovo nome: FairConsent (prima Consenso Chiaro). Cambiano cartella, shortcode, cookie e registro.
- Nessun passaggio automatico dalle versioni 1.x: esporta il registro dei consensi, poi installa FairConsent al posto del vecchio plugin.

## 1.1.1 - 2026-12-29
- reCAPTCHA non è più bloccato di default, così i moduli funzionano anche per chi rifiuta. Si può bloccare dal pannello.
- I servizi necessari non fanno ricomparire il banner.

## 1.1.0 - 2026-12-29
- Privacy policy automatica in base a plugin attivi e servizi rilevati.
- Aspetto del banner: colori, posizione, angoli e carattere, con anteprima prima di salvare.
- Colori presi in automatico dal sito, con contrasto sempre leggibile.
- Link alla privacy policy in fondo a ogni pagina.

## 1.0.0 - 2026-12-29
- Prima versione: banner, blocco preventivo, Google Consent Mode v2, registro dei consensi, cookie policy, aggiornamenti da GitHub.
- Norme di riferimento: GDPR, art. 122 del Codice privacy, Linee guida del Garante del 10 giugno 2021. Digital Omnibus UE (2025/0360) non ancora in vigore.
