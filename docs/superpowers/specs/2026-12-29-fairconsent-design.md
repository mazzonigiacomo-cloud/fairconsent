# FairConsent: progetto

## Scopo
Un solo plugin WordPress per i siti dei clienti: banner cookie, blocco preventivo, prova del consenso, cookie policy, versione visibile, aggiornamenti dal pannello e controllo mensile delle norme.

**Non è:** una garanzia di conformità del sito (contano anche informative, contratti e moduli), un CMP certificato Google/TCF (serve ai siti che ospitano annunci AdSense), un gestore di richieste degli interessati (c'è già in WordPress).

## Riferimenti (verificati il 2026-12-29)
- Linee guida del Garante, 10 giugno 2021, doc. web 9677876, e FAQ cookie. Nessuna linea guida successiva trovata.
- Digital Omnibus, 2025/0360(COD): in corso. Il Consiglio ha la sua posizione dal 21 ottobre 2026 e mantiene i cookie nella direttiva ePrivacy; il Parlamento non ha ancora adottato la propria. Nulla è in vigore.

## Requisiti e risposta del plugin
| Requisito del Garante | Comportamento |
|---|---|
| Solo cookie tecnici prima della scelta | Gli elementi dei servizi noti sono bloccati nell'HTML e quando li crea JavaScript |
| X in alto a destra, visibile come gli altri comandi, con spiegazione | X equivale a "Rifiuta"; il testo del banner lo dice |
| Comandi con pari evidenza | Accetta, Rifiuta e Personalizza hanno lo stesso stile, non modificabile singolarmente |
| Scelte granulari, disattivate in partenza | Contenuti esterni, Statistiche, Marketing, con elenco dei fornitori |
| Scorrimento e cookie wall non ammessi | Nessuno dei due è presente |
| Banner non riproposto per 6 mesi, salvo cambi rilevanti | Cookie di 184 giorni; nuovo consenso quando compare un nuovo servizio |
| Link nel footer per policy e revisione | Link automatici in ogni pagina, più pulsante fisso |
| Scelte documentabili | Registro con ID casuale, data UTC, azione, categorie, revisione, lingua, versione. Mai l'IP |
| Informativa con destinatari, tempi, diritti e criteri di codifica | Shortcode della cookie policy |
| Google: link alla sua pagina sui dati e uso degli IP per gli annunci (dalla 2.8.0) | Nella cookie policy se c'è Ads, AdSense, Tag Manager o Analytics; IP citato anche in «Marketing» |
| Accessibilità | Tastiera, etichette, `<dialog>` nativo, contrasto calcolato |

## Approcci
1. **Aggiornamenti da release GitHub pubbliche** (scelto): si aggiorna dal pannello di ogni sito. Il codice è pubblico.
2. Zip a mano: meno codice, ma un sito alla volta.

## Decisioni di costruzione
- L'HTML è uguale per tutti e sempre bloccato: lo sblocco avviene nel browser, quindi funziona con le cache di pagina.
- Il cookie di scelta è impostato anche dal server: Safari limita a 7 giorni quelli scritti da JavaScript.
- Google Tag Manager richiede Statistiche **e** Marketing, perché può contenere qualsiasi tag. La categoria si può cambiare.
- reCAPTCHA parte senza consenso di default, per scelta del committente: i moduli devono funzionare per tutti. Il pannello segnala il rischio e permette di bloccarlo.
- I testi del banner (italiano e inglese) non sono modificabili: la versione del plugin identifica il testo mostrato. Si scelgono colori, posizione, angoli e carattere.
- La disinstallazione conserva il registro, che è una prova, salvo scelta esplicita.
- Versione 1.1.0, privacy policy: attività di trattamento ricavate dai plugin attivi (elenco noto) e dai servizi rilevati, correggibili nel pannello; i plugin non riconosciuti vengono elencati.
- Versione 1.1.0, colori automatici: letti dalla home nel browser di un amministratore, perché così funzionano con ogni tema e page builder. Lo script impone un contrasto leggibile.
- Versione 2.3.0, casella privacy nei moduli: aggiunta nel browser, così vale per ogni plugin di moduli e con le cache. È una presa visione, non un consenso, e non arriva nei messaggi ricevuti. Esclusi commenti, accesso e acquisto.
- Requisiti: WordPress 6.2, PHP 7.4. Nessuna dipendenza.
