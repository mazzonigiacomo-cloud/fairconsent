// Prova banner e blocco in Chrome, su un WordPress temporaneo con i servizi finti di demo.php.
// Uso: npm install, poi npm run test:browser. Con "annunci" come secondo argomento prova solo il messaggio di Google, su un altro WordPress.
import { execFileSync, spawn } from 'node:child_process';
import { readFileSync } from 'node:fs';
import { createServer } from 'node:http';
import { chromium } from 'playwright-core';

// Cartella del plugin da provare: per la Lite, dist-lite/fairconsent.
const PLUGIN = process.argv[2] || 'fairconsent';
const ADS = process.argv[3] === 'annunci';
const PORT = (PLUGIN === 'fairconsent' ? 9402 : 9406) + (ADS ? 1 : 0);
const GOOGLE = readFileSync('tests/google.js', 'utf8');
const URL_HOME = `http://127.0.0.1:${PORT}/?p=1`;
const SERVICES = ['googletagmanager.com', 'youtube.com', 'player.vimeo.com', 'google.com/maps', 'static.hotjar.com', 'stile.example/a.css', 'stile.example:8443', 'stile.example/testo.css'];
let fails = 0;
const check = (name, ok, detail = '') => {
	if (!ok) fails++;
	console.log(`${ok ? 'ok   ' : 'FAIL '}${name}${ok ? '' : ' ' + JSON.stringify(detail)}`);
};

const args = ['-y', '@wp-playground/cli@3.1.73', 'server', `--port=${PORT}`, '--mount-dir', `./${PLUGIN}`, '/wordpress/wp-content/plugins/fairconsent', '--mount-dir', './tests', '/tests', '--blueprint=tests/demo.json'];
const win = process.platform === 'win32';
const server = spawn(`npx ${args.join(' ')}`, { shell: true, stdio: 'ignore', detached: !win });
const stop = () => {
	try {
		if (win) execFileSync('taskkill', ['/PID', String(server.pid), '/T', '/F'], { stdio: 'ignore' });
		else process.kill(-server.pid);
	} catch { /* già chiuso */ }
};

async function ready() {
	for (let i = 0; i < 120; i++) {
		const html = await fetch(URL_HOME).then((r) => r.text()).catch(() => '');
		if (html.includes('window.fairconsent=') && html.includes('stile.example')) return;
		await new Promise((r) => setTimeout(r, 1000));
	}
	throw new Error('Il WordPress di prova non è partito.');
}

/** Un visitatore nuovo. ajax( route, corpo ) può sostituire la risposta agli invii del consenso. */
async function visitor(browser, google = 'ok', options = {}) {
	const context = await browser.newContext(options);
	const v = { requests: [], ajax: null, google };
	await context.route((url) => url.hostname !== '127.0.0.1', (route) => {
		v.requests.push(route.request().url());
		const url = route.request().url();
		let body = '';
		if (url.includes('fundingchoicesmessages')) {
			if (v.google === 'blocked') return route.abort();
			body = GOOGLE.replace('@@', v.google);
		}
		// AdSense scrive il suo cookie e chiede l'annuncio in un riquadro.
		if (url.includes('adsbygoogle.js')) body = "document.cookie = '__gads=1;path=/'; var f = document.createElement('iframe'); f.src = 'https://googleads.g.doubleclick.net/pagead/ads?x=1'; document.body.append(f);";
		// Come il vero Clarity: riusa la chiave se c'è già.
		if (url.includes('clarity.ms/tag')) body = "try { sessionStorage.setItem('_cltk', sessionStorage.getItem('_cltk') || Math.random().toString(36)); } catch (e) {}";
		// Il tag Google annota i segnali di consenso che trova quando parte.
		if (url.includes('gtag/js')) body = "window.alTag = Array.from(window.dataLayer || [], function (a) { return a[0] + ' ' + a[1]; }).join();";
		return route.fulfill({ status: 200, headers: { 'access-control-allow-origin': '*' }, contentType: route.request().resourceType() === 'document' ? 'text/html' : 'text/javascript', body });
	});
	await context.route('**/admin-ajax.php', (route) => {
		const body = new URLSearchParams(route.request().postData() || '');
		return v.ajax && body.get('action') === 'fairconsent_consent' ? v.ajax(route, body) : route.continue();
	});
	const page = v.page = await context.newPage();
	v.asked = (part) => v.requests.some((u) => u.includes(part));
	v.open = async () => { v.requests.length = 0; await page.goto(URL_HOME); await page.waitForTimeout(500); };
	v.click = (name) => page.getByRole('button', { name, exact: true }).first().click();
	v.banner = () => page.locator('#fairconsent .banner').count();
	v.dialog = () => page.locator('#fairconsent dialog[open]').count();
	v.footer = () => page.locator('.fairconsent-footer a').allInnerTexts();
	v.fab = () => page.locator('#fairconsent .fab').count();
	v.pending = () => page.evaluate(() => localStorage.getItem('fairconsent_pending'));
	v.choice = async () => {
		const c = (await context.cookies()).find((x) => x.name === 'fairconsent_consent');
		return c ? JSON.parse(decodeURIComponent(c.value)).c : null;
	};
	await v.open();
	return v;
}
/** Attende una condizione al massimo 10 secondi. */
async function until(test) {
	for (let i = 0; i < 100; i++) {
		if (await Promise.resolve().then(test).catch(() => false)) return true;
		await new Promise((r) => setTimeout(r, 100));
	}
	return false;
}

const scenarios = {
	async prima(b) {
		const v = await visitor(b);
		check('prima: banner visibile', await v.banner() === 1);
		check('prima: riga con i link in fondo', (await v.footer()).join('|') === 'Privacy policy|Rivedi le tue scelte sui cookie', await v.footer());
		check('prima: servizi fermi', !SERVICES.some(v.asked), v.requests);
		check('prima: dominio da valutare caricato', v.asked('ignoto.example/a.js'), v.requests);
		check('prima: richieste di dati verso domini da valutare partite', v.asked('cambio.example') && v.asked('posizione.example') && await until(async () => await v.page.evaluate(() => esiti.slice().sort().join()) === 'fetch ok,xhr ok'), v.requests);
		check('prima: dominio bloccato citato nella query', v.asked('ignoto.example/b.js'), v.requests);
	},
	async accetta(b) {
		const v = await visitor(b);
		await v.click('Accetta');
		check('accetta: servizi caricati', await until(() => SERVICES.every(v.asked)), v.requests);
		check('accetta: cookie con tre categorie', (await v.choice())?.length === 3);
		check('accetta: foglio di stile ripristinato', await v.page.locator('#stile').getAttribute('href') === 'https://stile.example/a.css');
		check('accetta: registrato', await until(async () => await v.pending() === null));
	},
	async rifiuta(b) {
		const v = await visitor(b);
		await v.click('Rifiuta');
		await v.open();
		check('rifiuta: servizi fermi', !SERVICES.some(v.asked), v.requests);
		check('rifiuta: banner non riproposto', await v.banner() === 0);
	},
	async contenuto(b) {
		const v = await visitor(b);
		await v.click('Consenti e mostra');
		check('contenuto: YouTube caricato', await until(() => v.asked('youtube.com')), v.requests);
		check('contenuto: Analytics fermo', !v.asked('googletagmanager.com') && !v.asked('stile.example/a.css'), v.requests);
	},
	async revoca(b) {
		const v = await visitor(b);
		await v.click('Accetta');
		await until(() => SERVICES.every(v.asked));
		await v.page.getByRole('button', { name: 'Rivedi le tue scelte sui cookie' }).click();
		v.requests.length = 0;
		await Promise.all([v.page.waitForEvent('load'), v.click('Rifiuta tutto')]);
		await v.page.waitForTimeout(500);
		const names = await v.page.evaluate(() => document.cookie);
		check('revoca: cookie del servizio eliminato', !names.includes('_ga=') && names.includes('mio='), names);
		check('revoca: servizi fermi', !SERVICES.some(v.asked), v.requests);
	},
	async revocaArchivi(b) {
		const v = await visitor(b);
		const p = v.page;
		const data = () => p.evaluate(() => ({ ...localStorage, ...sessionStorage }));
		await v.click('Accetta');
		check('archivi: Clarity ha scritto la sua chiave', await until(async () => !!(await data())._cltk));
		await p.evaluate(() => { localStorage._hjUserAttributes = localStorage._gcl_ls = localStorage.mio = sessionStorage.mia = '1'; });
		const before = (await data())._cltk;

		await p.getByRole('button', { name: 'Rivedi le tue scelte sui cookie' }).click();
		await p.getByRole('checkbox', { name: 'Marketing' }).uncheck();
		await Promise.all([p.waitForEvent('load'), v.click('Salva le scelte')]);
		let now = await data();
		check('archivi: senza marketing Clarity e Hotjar restano', now._cltk === before && now._hjUserAttributes === '1', now);
		check('archivi: senza marketing Google Ads sparisce', !('_gcl_ls' in now), now);

		await p.getByRole('button', { name: 'Rivedi le tue scelte sui cookie' }).click();
		await Promise.all([p.waitForEvent('load'), v.click('Rifiuta tutto')]);
		await p.waitForTimeout(500);
		now = await data();
		check('archivi: dati dei servizi rifiutati eliminati', !('_cltk' in now) && !('_hjUserAttributes' in now), now);
		check('archivi: dati sconosciuti intatti', now.mio === '1' && now.mia === '1', now);
		check('archivi: scelta di FairConsent rimasta', JSON.parse(now.fairconsent_choice || 'null')?.c.length === 0 && (await v.choice())?.length === 0, now);
	},
	async consentMode(b) {
		const v = await visitor(b);
		const p = v.page;
		// gtag legge solo oggetti arguments: un array normale verrebbe ignorato.
		const signals = () => p.evaluate(() => Array.from(window.dataLayer).filter((a) => a[0] === 'consent').map((a) => [Object.prototype.toString.call(a), a[1], a[2]]));
		const signal = (command, ads, stat, ext) => {
			const [a, s, e] = [ads, stat, ext].map((x) => (x ? 'granted' : 'denied'));
			return ['[object Arguments]', command, { ad_storage: a, ad_user_data: a, ad_personalization: a, analytics_storage: s, functionality_storage: e, personalization_storage: e, security_storage: 'granted' }];
		};
		const same = (name, got, want) => check(`consent mode: ${name}`, JSON.stringify(got) === JSON.stringify(want), got);
		const atTag = () => p.evaluate(() => window.alTag);
		// L'invio lento rimanda la ricarica: si legge il segnale partito dalla pagina in cui si revoca.
		v.ajax = async (route) => { await new Promise((r) => setTimeout(r, 1000)); await route.continue().catch(() => {}); };
		const change = async (boxes, button) => {
			await p.getByRole('button', { name: 'Rivedi le tue scelte sui cookie' }).click();
			for (const [name, on] of Object.entries(boxes)) await p.getByRole('checkbox', { name }).setChecked(on);
			v.requests.length = 0;
			const load = p.waitForEvent('load');
			await v.click(button);
			const last = (await signals()).pop();
			await load;
			await p.waitForTimeout(500);
			return last;
		};

		same('prima della scelta tutto negato', await signals(), [signal('default', 0, 0, 0)]);
		check('consent mode: prima della scelta tag fermo', !v.asked('googletagmanager.com'), v.requests);
		await v.click('Accetta');
		same('accetta concede tutto', await signals(), [signal('default', 0, 0, 0), signal('update', 1, 1, 1)]);
		check('consent mode: segnali prima del tag', await until(async () => await atTag() === 'consent default,consent update'), await atTag());
		await v.open();
		same('alla visita dopo vale la scelta', await signals(), [signal('default', 1, 1, 1)]);
		check('consent mode: alla visita dopo segnale prima del tag', await until(async () => await atTag() === 'consent default'), await atTag());

		same('solo statistiche, aggiornamento', await change({ 'Contenuti esterni': false, Marketing: false }, 'Salva le scelte'), signal('update', 0, 1, 0));
		same('solo statistiche, dopo la ricarica', await signals(), [signal('default', 0, 1, 0)]);
		check('consent mode: solo statistiche, tag attivo', await until(() => v.asked('googletagmanager.com')), v.requests);
		same('solo marketing, aggiornamento', await change({ Statistiche: false, Marketing: true }, 'Salva le scelte'), signal('update', 1, 0, 0));
		same('solo marketing, dopo la ricarica', await signals(), [signal('default', 1, 0, 0)]);
		same('rifiuta tutto, aggiornamento', await change({}, 'Rifiuta tutto'), signal('update', 0, 0, 0));
		same('rifiuta tutto, dopo la ricarica', await signals(), [signal('default', 0, 0, 0)]);
		check('consent mode: rifiuta tutto, tag fermo', !v.asked('googletagmanager.com'), v.requests);
	},
	async revocaRegolaLarga(b) {
		const v = await visitor(b);
		await v.click('Accetta');
		await v.page.evaluate(() => { window.fairconsent.svc.push({ k: 'x', n: 'X', c: 'marketing', m: [], ck: ['*'], p: '', on: true }); });
		await v.page.getByRole('button', { name: 'Rivedi le tue scelte sui cookie' }).click();
		v.ajax = (route) => route.fulfill({ status: 500, body: '' });
		await Promise.all([v.page.waitForEvent('load'), v.click('Rifiuta tutto')]);
		check('regola larga: scelta e invio in attesa rimasti', (await v.choice())?.length === 0 && (await v.pending())?.includes('reject_all'), [await v.choice(), await v.pending()]);
	},
	async archiviBloccati(b) {
		const v = await visitor(b);
		await v.page.addInitScript(() => {
			for (const name of ['localStorage', 'sessionStorage']) Object.defineProperty(window, name, { get() { throw new DOMException('bloccato', 'SecurityError'); } });
		});
		await v.open();
		check('archivi bloccati: accesso negato', await v.page.evaluate(() => { try { return !window.sessionStorage; } catch (e) { return true; } }));
		// Qui si prova solo la pulizia; la risposta in ritardo è in archiviBloccatiRitardo.
		await Promise.all([v.page.waitForResponse('**/admin-ajax.php'), v.click('Accetta')]);
		await until(() => SERVICES.every(v.asked));
		await v.page.getByRole('button', { name: 'Rivedi le tue scelte sui cookie' }).click();
		await Promise.all([v.page.waitForEvent('load'), v.click('Rifiuta tutto')]);
		await v.page.waitForTimeout(500);
		const names = await v.page.evaluate(() => document.cookie);
		check('archivi bloccati: revoca conclusa', (await v.choice())?.length === 0 && !names.includes('_ga='), names);
	},
	async archiviBloccatiRitardo(b) {
		const v = await visitor(b);
		await v.page.addInitScript(() => {
			for (const name of ['localStorage', 'sessionStorage']) Object.defineProperty(window, name, { get() { throw new DOMException('bloccato', 'SecurityError'); } });
		});
		await v.open();
		// Un server intermedio trattiene la risposta: una risposta simulata da Playwright scriverebbe il cookie anche se annullata.
		let release, done, proof = false;
		const revoked = new Promise((r) => { release = r; });
		const answered = new Promise((r) => { done = r; });
		const proxy = createServer(async (req, res) => {
			let data = '';
			for await (const part of req) data += part;
			const body = new URLSearchParams(data);
			const r = await fetch(`http://127.0.0.1:${PORT}/wp-admin/admin-ajax.php`, { method: 'POST', body });
			const cookies = r.headers.getSetCookie();
			if (body.get('choice') === 'accept_all') {
				proof = r.ok;
				await revoked;
				res.on('close', done);
			} else {
				release();
				await answered;
				await new Promise((ok) => setTimeout(ok, 300));
				cookies.length = 0; // Conta solo il cookie scritto dal browser.
			}
			res.writeHead(r.status, { 'set-cookie': cookies }).end(await r.text());
		});
		await new Promise((r) => proxy.listen(0, '127.0.0.1', r));
		v.ajax = (route) => route.continue({ url: `http://127.0.0.1:${proxy.address().port}/` });
		await v.click('Accetta');
		await until(() => SERVICES.every(v.asked));
		await v.page.getByRole('button', { name: 'Rivedi le tue scelte sui cookie' }).click();
		await Promise.all([v.page.waitForEvent('load'), v.click('Rifiuta tutto')]);
		await v.page.waitForTimeout(500);
		check('archivi bloccati, risposta in ritardo: vale la revoca', (await v.choice())?.length === 0, await v.choice());
		check('archivi bloccati, risposta in ritardo: accettazione comunque registrata', proof);
		await v.open();
		check('archivi bloccati, risposta in ritardo: servizi fermi', !SERVICES.some(v.asked), v.requests);
		proxy.close();
	},
	async registro(b) {
		const v = await visitor(b);
		v.ajax = (route) => route.fulfill({ status: 500, body: '' });
		await v.click('Accetta');
		await v.page.waitForTimeout(500);
		check('registro: scelta da ritentare', (await v.pending())?.includes('accept_all'));
		v.ajax = null;
		await v.open();
		check('registro: ritentata con successo', await until(async () => await v.pending() === null));
		check('registro: consenso conservato', (await v.choice())?.length === 3);
	},
	async nonValida(b) {
		const v = await visitor(b);
		v.ajax = (route) => route.fulfill({ status: 400, body: '' });
		await v.click('Accetta');
		check('non valida: non si ritenta', await until(async () => await v.pending() === null));
	},
	async invioVecchio(b) {
		const v = await visitor(b);
		v.ajax = (route) => route.fulfill({ status: 500, body: '' });
		await v.click('Accetta');
		await v.page.waitForTimeout(500);
		// Il nuovo tentativo arriva al server solo dopo la revoca.
		let late, sent = false;
		v.ajax = async (route, body) => {
			if (!body.has('retry') || late) return route.continue();
			late = new Promise((r) => setTimeout(r, 4000)).then(async () => {
				const r = await v.page.context().request.post(route.request().url(), { form: Object.fromEntries(body) });
				sent = r.ok();
				await route.abort().catch(() => {});
			});
			return late;
		};
		await v.open();
		await v.page.getByRole('button', { name: 'Rivedi le tue scelte sui cookie' }).click();
		await Promise.all([v.page.waitForEvent('load'), v.click('Rifiuta tutto')]);
		await until(() => sent);
		check('invio vecchio: arrivato dopo la revoca', sent);
		check('invio vecchio: vale la revoca', (await v.choice())?.length === 0, await v.choice());
	},
	async moduli(b) {
		const v = await visitor(b);
		const p = v.page;
		const count = (id) => p.locator(`#${id} .fairconsent-privacy input[type=checkbox]`).count();
		const sent = () => p.evaluate(() => window.inviati.join());
		await v.click('Rifiuta');
		check('moduli: casella aggiunta dove manca', (await Promise.all(['f-contatti', 'f-novalidate', 'f-newsletter', 'f-altro'].map(count))).join() === '1,1,1,1');
		check('moduli: non aggiunta altrove', (await Promise.all(['f-pronto', 'f-cerca', 'f-accesso', 'commentform'].map(count))).join() === '0,0,0,0');
		check('moduli: link alla privacy policy in una nuova scheda', await p.locator('#f-contatti .fairconsent-privacy a[target=_blank]').getAttribute('href') === await p.evaluate(() => window.fairconsent.privacy));
		check('moduli: prima del pulsante', await p.evaluate(() => !!(document.querySelector('#f-contatti .fairconsent-privacy').compareDocumentPosition(document.querySelector('#f-contatti button')) & 4)));
		await p.fill('#f-contatti input[type=email]', 'test@example.com');
		await p.click('#f-contatti button');
		await p.click('#f-novalidate button');
		check('moduli: senza spunta non si invia', await sent() === '', await sent());
		await p.check('#f-contatti .fairconsent-privacy input');
		await p.click('#f-contatti button');
		await p.check('#f-novalidate .fairconsent-privacy input');
		await p.click('#f-novalidate button');
		await p.click('#f-pronto button');
		check('moduli: con la spunta si invia', await sent() === 'f-contatti,f-novalidate,f-pronto', await sent());
		await p.evaluate(() => document.body.insertAdjacentHTML('beforeend', '<div><form id="f-tardi"><textarea></textarea><button>Invia</button></form></div>'));
		check('moduli: casella anche nei moduli aggiunti dopo', await until(async () => await count('f-tardi') === 1));
		await p.waitForTimeout(400);
		check('moduli: una sola casella', await count('f-tardi') === 1 && await count('f-contatti') === 1);
	},
	async telefono(b) {
		const v = await visitor(b, 'ok', { viewport: { width: 320, height: 568 }, isMobile: true, hasTouch: true });
		for (const [width, height] of [[320, 568], [375, 667], [480, 800]]) {
			await v.page.setViewportSize({ width, height });
			const m = await v.page.locator('#fairconsent .banner').evaluate((n) => {
				const [yes, no] = n.querySelectorAll('.row button'), a = yes.getBoundingClientRect(), r = no.getBoundingClientRect();
				const style = (e) => ['backgroundColor', 'color', 'borderColor', 'fontSize', 'fontWeight'].map((k) => getComputedStyle(e)[k]).join();
				const x = n.querySelector('.x').getBoundingClientRect(), range = document.createRange();
				range.selectNodeContents(n.querySelector('#x'));
				return {
					fits: n.scrollHeight <= n.clientHeight && n.scrollWidth <= n.clientWidth,
					equal: a.top === r.top && a.height === r.height && a.height >= 44 && Math.abs(a.width - r.width) < 1 && style(yes) === style(no),
					covered: [...range.getClientRects()].some((t) => t.right > x.left && t.top < x.bottom),
				};
			});
			check(`telefono ${width}: banner intero senza scorrere`, m.fits, m);
			check(`telefono ${width}: Rifiuta accanto ad Accetta, uguale`, m.equal, m);
			check(`telefono ${width}: la X non copre il testo`, !m.covered, m);
		}
	},
	async pulsante(b) {
		const v = await visitor(b);
		await v.page.setViewportSize({ width: 375, height: 750 });
		await v.click('Rifiuta');
		const fab = v.page.locator('#fairconsent .fab');
		const look = () => fab.evaluate((e) => {
			const r = e.getBoundingClientRect(), i = e.querySelector('svg').getBoundingClientRect();
			const probe = document.createElement('i'); probe.style.color = window.fairconsent.style.accent; document.body.append(probe);
			const accent = getComputedStyle(probe).color; probe.remove();
			return { width: r.width, height: r.height, left: r.left, right: innerWidth - r.right, bottom: innerHeight - r.bottom, icon: i.left >= r.left && i.right <= r.right, color: getComputedStyle(e).backgroundColor === accent, over: document.documentElement.scrollWidth - innerWidth };
		});
		const a = await look();
		check('pulsante: piccolo, a sinistra di default', a.width === 30 && a.height === 44 && a.left === 0 && a.bottom === 96 && a.icon, a);
		check('pulsante: colori del sito, nessuno sbordo', a.color && a.over <= 0, a);
		check('pulsante: nome per i lettori di schermo', await fab.getAttribute('aria-label') === 'Rivedi le tue scelte sui cookie');
		await v.page.addStyleTag({ content: ':root{--fairconsent-bottom:140px}' });
		await fab.hover();
		check('pulsante: esce al passaggio del mouse', await until(async () => (await look()).width === 42));
		check('pulsante: altezza regolabile', (await look()).bottom === 140);
		await fab.click();
		check('pulsante: apre le preferenze', await v.dialog() === 1);
		await v.page.route(URL_HOME, async (route) => {
			const r = await route.fetch();
			return route.fulfill({ response: r, body: (await r.text()).replace('"side":"left"', '"side":"right"') });
		});
		await v.open();
		const r = await look();
		check('pulsante: a destra se scelto', r.width === 30 && r.right === 0 && r.icon && r.over <= 0, r);
	},
	async linkPreferenze(b) {
		const v = await visitor(b);
		await v.click('Rifiuta');
		/* Come Lenis e i page builder: ogni link con # fa scorrere la pagina, anche se il clic è annullato. */
		await v.page.evaluate(() => {
			document.body.style.minHeight = '5000px';
			for (const t of [window, document]) t.addEventListener('click', (e) => { if (e.target.closest?.('a[href*="#"]')) scrollTo(0, 0); });
			const a = document.createElement('a'); a.id = 'basso'; a.href = '#fairconsent'; a.textContent = 'Preferenze'; a.style.cssText = 'position:absolute;top:4500px';
			a.addEventListener('click', () => scrollTo(0, 0));
			document.body.append(a);
			a.scrollIntoView();
		});
		const from = await v.page.evaluate(() => scrollY);
		await v.page.click('#basso');
		check('link in fondo: apre le preferenze', await v.dialog() === 1);
		check('link in fondo: la pagina non scorre', from > 1000 && await v.page.evaluate(() => scrollY) === from, from);
		await v.page.keyboard.press('Escape');
		await until(async () => await v.fab() === 1);
		await v.page.evaluate(() => document.getElementById('basso').remove());
		for (const href of ['#fairconsent', `${URL_HOME}#fairconsent`]) {
			await v.page.evaluate((h) => { const a = document.createElement('a'); a.id = 'mio'; a.href = h; a.innerHTML = '<span>Preferenze</span>'; document.body.prepend(a); }, href);
			await v.page.click('#mio span');
			check(`link ${href.slice(0, 5)}: apre le preferenze`, await v.dialog() === 1);
			await v.page.keyboard.press('Escape');
			check(`link ${href.slice(0, 5)}: poi torna il pulsante`, await until(async () => await v.fab() === 1));
			await v.page.evaluate(() => document.getElementById('mio').remove());
		}
		await v.page.evaluate(() => { const a = document.createElement('a'); a.id = 'altro'; a.href = 'https://altro.example/#fairconsent'; a.textContent = 'Altro sito'; a.addEventListener('click', (e) => e.preventDefault()); document.body.prepend(a); });
		await v.page.click('#altro');
		check('link a un altro sito: non apre le preferenze', await v.dialog() === 0);
	},
	async primoInvioLento(b) {
		const v = await visitor(b);
		let sent = false;
		v.ajax = async (route, body) => {
			if (body.get('choice') !== 'accept_all') return route.continue();
			await new Promise((r) => setTimeout(r, 5000));
			sent = (await v.page.context().request.post(route.request().url(), { form: Object.fromEntries(body) })).ok();
			await route.abort().catch(() => {});
		};
		await v.click('Accetta');
		await v.page.getByRole('button', { name: 'Rivedi le tue scelte sui cookie' }).click();
		await Promise.all([v.page.waitForEvent('load'), v.click('Rifiuta tutto')]);
		await until(() => sent);
		check('primo invio lento: arrivato dopo la revoca', sent);
		await v.open();
		check('primo invio lento: servizi fermi', !SERVICES.some(v.asked), v.requests);
		check('primo invio lento: vale la revoca', (await v.choice())?.length === 0, await v.choice());
	},
	async amministratore(b) {
		const v = await visitor(b);
		const base = `http://127.0.0.1:${PORT}/`;
		// Direttamente alle impostazioni: la bacheca interroga wordpress.org ed è lenta.
		await v.page.goto(base + 'wp-login.php?redirect_to=' + encodeURIComponent(base + 'wp-admin/admin.php?page=fairconsent'));
		await v.page.fill('#user_login', 'admin');
		await v.page.fill('#user_pass', 'password');
		await v.page.click('#wp-submit');
		await v.page.waitForURL('**/wp-admin/**', { waitUntil: 'commit' });
		const seen = v.page.waitForResponse((r) => r.url().includes('admin-ajax') && (r.request().postData() || '').includes('fairconsent_seen'));
		await v.page.goto(URL_HOME);
		const fields = JSON.parse(new URLSearchParams((await seen).request().postData()).get('fields') || '[]');
		check('amministratore: campi dei moduli', [...fields].sort().join('|') === '@email|@message|@name|@newsletter|@other|@phone|@surname|@url|Budget indicativo|Città|Servizi richiesti', fields);
		await v.page.goto(base + 'wp-admin/admin.php?page=fairconsent#fc-servizi');
		const select = v.page.locator('select[name="fairconsent_settings[hosts][ignoto.example]"]');
		check('amministratore: dominio nel pannello', await select.isVisible());
		check('amministratore: foglio di stile da testo HTML nel pannello', await v.page.locator('select[name="fairconsent_settings[hosts][testo.example]"]').isVisible());
		await v.page.locator('summary', { hasText: 'Altri servizi riconosciuti' }).click();
		const search = v.page.getByLabel('Cerca un servizio');
		const rows = v.page.locator('details:has(#fc-search) tbody tr:visible');
		const all = await rows.count();
		await search.fill('BOKUN');
		check('ricerca servizi: senza maiuscole e accenti', await rows.count() === 1 && (await rows.innerText()).includes('Bókun'));
		await search.fill('intuit');
		check('ricerca servizi: per fornitore', (await rows.allInnerTexts()).join().includes('Mailchimp'));
		await search.fill('zzz');
		await search.press('Enter');
		check('ricerca servizi: nessun risultato, niente salvataggio', await rows.count() === 0 && await v.page.getByText('Nessun servizio trovato qui').isVisible() && await v.page.locator('.fc-save [role=status]').innerText() === '');
		await search.fill('');
		check('ricerca servizi: vuota, elenco intero', all > 10 && await rows.count() === all);
		for (const host of ['cambio.example', 'posizione.example']) {
			const data = v.page.locator(`select[name="fairconsent_settings[hosts][${host}]"]`);
			check(`amministratore: ${host} chiamato da JavaScript nel pannello`, await data.count() === 1);
			await data.selectOption('external');
		}
		await select.selectOption('marketing');
		await v.click('Salva modifiche');
		await v.page.waitForLoadState();
		const w = await visitor(b);
		check('amministratore: richieste di dati bloccate, il sito riceve un errore', !w.asked('cambio.example') && !w.asked('posizione.example') && await until(async () => await w.page.evaluate(() => esiti.slice().sort().join()) === 'fetch errore,xhr errore'), w.requests);
		check('amministratore: dominio bloccato ai visitatori', !w.asked('ignoto.example'), w.requests);
		await w.click('Accetta');
		await w.open();
		check('amministratore: richieste di dati libere dopo il consenso', await until(() => w.asked('cambio.example') && w.asked('posizione.example')), w.requests);
		await v.page.goto(base + 'wp-admin/admin.php?page=fairconsent#fc-panoramica');
		check('amministratore: moduli segnalati', (await v.page.locator('.fc-list').innerText()).includes('Casella privacy aggiunta ai moduli'));
		await v.page.goto(base + 'wp-admin/admin.php?page=fairconsent#fc-documenti');
		const found = await v.page.locator('.fc-row:has(#cc-act-forms) .fc-status').innerText();
		check('amministratore: dati dei moduli nel pannello', found.includes('Budget indicativo') && found.includes('Inclusa'), found);
		await v.page.selectOption('[name="fairconsent_settings[privacy_box]"]', 'off');
		await v.click('Salva modifiche');
		await v.page.waitForURL('**settings-updated=true**');
		check('amministratore: salvataggio confermato una volta', await v.page.locator('.notice-success, .updated').count() === 1);
		check('amministratore: voce propria nel menu, con icona', await v.page.locator('#adminmenu > li.current#toplevel_page_fairconsent .wp-menu-image.svg').count() === 1 && await v.page.locator('#menu-settings a[href*="page=fairconsent"]').count() === 0);
		// Colori delle singole parti, nell'anteprima e poi per i visitatori.
		await v.page.goto('about:blank');
		await v.page.goto(base + 'wp-admin/admin.php?page=fairconsent#fc-banner');
		const shown = () => v.page.frameLocator('.fc-stage iframe').locator('#fairconsent .banner');
		const css = (l, name) => l.evaluate((e, n) => getComputedStyle(e)[n], name);
		const color = (name) => v.page.locator(`input[name="fairconsent_settings[${name}]"]`);
		await shown().waitFor();
		const before = await css(shown().locator('button').first(), 'backgroundColor');
		await v.page.selectOption('[name="fairconsent_settings[colors]"]', 'manual');
		const rgb = (hex) => `rgb(${[1, 3, 5].map((i) => parseInt(hex.slice(i, i + 2), 16)).join(', ')})`;
		check('colori: si parte da quelli del banner', rgb(await color('accent').inputValue()) === before && await color('c_ink').isDisabled(), [await color('accent').inputValue(), before]);
		const inside = () => v.page.frames().find((f) => f.url().includes('fairconsent_preview'));
		check('colori: anteprima ricaricata', await until(async () => inside().url().includes('manual') && await inside().evaluate(() => !!window.fairconsent.look)));
		check('colori: passando a mano il banner non cambia', await css(shown().locator('button').first(), 'backgroundColor') === before);
		for (const [name, value] of [['c_title', '#aa0000'], ['c_ink', '#333399'], ['c_tab', '#000080']]) {
			await v.page.locator(`[data-auto=${name}]`).uncheck();
			await color(name).fill(value);
		}
		check('colori: anteprima aggiornata, con la linguetta', await until(async () => await css(shown().locator('h2'), 'color') === 'rgb(170, 0, 0)') && await css(v.page.frameLocator('.fc-stage iframe').locator('#fairconsent .fab'), 'backgroundColor') === 'rgb(0, 0, 128)');
		await color('c_title').fill('#fff8ec');
		check('colori: invisibile segnalato e sostituito', await until(async () => (await v.page.locator('.fc-colors').innerText()).includes('automatico: Titolo')) && await css(shown().locator('h2'), 'color') !== 'rgb(255, 248, 236)');
		await color('c_title').fill('#aa0000');
		await v.click('Salva modifiche');
		await v.page.waitForURL('**settings-updated=true**');
		const c = await visitor(b);
		const buttons = await c.page.locator('#fairconsent .banner button').evaluateAll((l) => [...new Set(l.map((e) => { const s = getComputedStyle(e); return s.color + s.backgroundColor + s.borderColor; }))]);
		check('colori: visti dai visitatori, uguali per tutti i pulsanti', buttons.length === 1 && buttons[0].startsWith('rgb(51, 51, 153)') && await css(c.page.locator('#fairconsent h2').first(), 'color') === 'rgb(170, 0, 0)', buttons);
		check('colori: ciò che resta automatico non si salva', await c.page.evaluate(() => !('c_link' in window.fairconsent.style)));
		await v.page.goto(base + 'wp-admin/admin.php?page=fairconsent#fc-guida');
		await v.page.locator('[data-tab=guida] summary', { hasText: 'Primi passi' }).click();
		check('amministratore: la guida si apre, senza Salva', await v.page.locator('[data-tab=guida] details[open] ol').first().isVisible() && !await v.page.locator('.fc-save').isVisible());
		await v.page.goto(base + 'wp-admin/options-general.php?page=fairconsent');
		check('amministratore: il vecchio indirizzo funziona', await v.page.locator('#fairconsent-form').count() === 1 && await v.page.locator('.fc-shell').evaluate((e) => getComputedStyle(e).display) === 'grid', v.page.url());
		const n = await visitor(b);
		for (const [value, links] of [['review', 'Rivedi le tue scelte sui cookie'], ['off', '']]) {
			await v.page.goto(base + 'wp-admin/admin.php?page=fairconsent#fc-documenti');
			await v.page.selectOption('[name="fairconsent_settings[footer_links]"]', value);
			await v.click('Salva modifiche');
			await v.page.waitForLoadState();
			const f = await visitor(b);
			check(`footer ${value}: link giusti`, (await f.footer()).join('|') === links, await f.footer());
			check(`footer ${value}: banner presente`, await f.banner() === 1);
			await f.click('Rifiuta');
			check(`footer ${value}: pulsante dopo la scelta`, await f.fab() === 1);
			await f.open();
			check(`footer ${value}: pulsante alla visita dopo`, await f.fab() === 1);
			await f.page.locator('#fairconsent .fab').click();
			await f.click('Accetta tutto');
			check(`footer ${value}: scelta modificabile`, (await f.choice())?.length === 3 && await f.fab() === 1);
		}
		// Link nel footer del sito: footer finti di tipo diverso messi prima della riga del plugin.
		await v.page.goto(base + 'wp-admin/admin.php?page=fairconsent#fc-documenti');
		await v.page.selectOption('[name="fairconsent_settings[footer_links]"]', 'site');
		await v.click('Salva modifiche');
		await v.page.waitForURL('**settings-updated=true**');
		const withFooter = async (html, options) => {
			const f = await visitor(b, 'ok', options);
			const privacy = await f.page.evaluate(() => window.fairconsent.privacy);
			await f.page.route(URL_HOME, async (r) => { const x = await r.fetch(); await r.fulfill({ response: x, body: (await x.text()).replace('<div class="fairconsent-footer"', html.replaceAll('@@', privacy) + '$&') }); });
			await f.open();
			f.text = () => f.page.locator('#prova').evaluate((e) => e.innerText.replace(/\s+/g, ' ').trim());
			return f;
		};
		const list = await withFooter('<footer id="prova"><style>#prova li{display:inline-block}#uno{color:rgb(1,2,3);font-size:13px}</style><ul><li class="current-menu-item"><a id="uno" href="@@" target="_blank" aria-current="page"><i>★</i></a></li></ul></footer>'.replace('<i>★</i>', '<svg width="9" height="9"></svg><span>Privacy</span>'));
		check('footer site: voce aggiunta all\'elenco, riga tolta', await list.text() === 'Privacy Preferenze sui cookie' && await list.page.locator('#prova li').count() === 2 && (await list.footer()).length === 0, await list.text());
		const added = list.page.locator('#prova li:last-child a');
		check('footer site: stesso aspetto, senza copiare id e stato', await added.evaluate((e) => { const s = getComputedStyle(e); return s.color + s.fontSize + !!e.querySelector('svg') + e.id + e.target + e.parentNode.className + e.hasAttribute('aria-current'); }) === 'rgb(1, 2, 3)13pxtruefalse');
		await list.click('Rifiuta');
		await added.click();
		check('footer site: il link apre le preferenze', await list.dialog() === 1);
		const inline = await withFooter('<div class="site-footer" id="prova"><p>© Prova | <a href="/note/">Note</a> | <a href="@@">Privacy</a></p></div>');
		check('footer site: separatore ripetuto', await inline.text() === '© Prova | Note | Privacy | Preferenze sui cookie', await inline.text());
		const alone = await withFooter('<footer id="prova"><div class="c">© Prova</div><div class="c"><a href="@@">Privacy</a></div></footer>');
		check('footer site: link da solo nel blocco, non si ripete il blocco', await alone.page.locator('#prova .c').count() === 2 && await alone.text() === '© Prova Privacy · Preferenze sui cookie', await alone.text());
		const blocks = await withFooter('<footer id="prova"><div class="c"><a href="/note/">Note</a></div><div class="c"><a href="@@">Privacy</a></div></footer>');
		check('footer site: blocchi uguali, se ne aggiunge uno', await blocks.page.locator('#prova .c').count() === 3, await blocks.text());
		const ready = await withFooter('<footer id="prova"><a href="@@">Privacy</a> <a href="#fairconsent">Cookie</a></footer>');
		check('footer site: link già presenti, nessun doppione', await ready.text() === 'Privacy Cookie' && (await ready.footer()).length === 0, await ready.text());
		for (const [name, html] of [['senza link', '<footer id="prova"><a href="/note/">Note</a></footer>'], ['link nascosto', '<footer id="prova">x<a style="display:none" href="@@">Privacy</a></footer>'], ['link solo nel testo', '<main><footer id="prova"><a href="@@">Privacy</a></footer></main>']]) {
			const f = await withFooter(html);
			check(`footer site: ${name}, la riga resta`, (await f.footer()).length === 2, await f.footer());
		}
		const saw = v.page.waitForResponse((r) => (r.request().postData() || '').includes('action=fairconsent_footer'));
		await v.page.goto(base);
		await saw;
		await v.page.goto(base + 'wp-admin/admin.php?page=fairconsent#fc-documenti');
		check('footer site: il pannello dice cosa ha trovato', (await v.page.locator('[data-when="footer_links=site"]').innerText()).includes('quindi la riga resta'));
		check('amministratore: casella disattivabile', await n.page.locator('.fairconsent-privacy').count() === 0);
		// Azzera tutto, poi la scansione deve ritrovarlo da sola. Una pagina non risponde.
		await v.page.goto(base + 'wp-admin/admin.php?page=fairconsent#fc-servizi');
		await v.page.locator('button[form=fairconsent_reset_detected]').click();
		await v.page.waitForURL((u) => !u.href.includes('admin-post'));
		await v.page.goto(base + 'wp-admin/admin.php?page=fairconsent#fc-panoramica');
		await v.page.reload();
		const facts = () => v.page.locator('.fc-facts').innerText();
		check('scansione: prima, nessun modulo', (await facts()).includes('Nessuno trovato'), await facts());
		await v.page.route('**/sample-page/', (r) => r.fulfill({ contentType: 'text/html', body: 'vuota' }));
		let sentForms = 0;
		v.page.on('request', (r) => { if (r.isNavigationRequest() && r.method() === 'POST') sentForms++; });
		await v.click('Scansiona il sito');
		const busy = v.page.locator('.fc-scan button.fc-busy');
		check('scansione: pulsante con rotellina e pagine', /^Scansione in corso: \d di 4$/.test(await busy.innerText()) && await busy.isDisabled());
		await v.page.locator('.fc-scan [role=status]', { hasText: 'Scansione completata' }).waitFor({ timeout: 60000 });
		const result = await v.page.locator('.fc-scan [role=status]').innerText();
		check('scansione: alla fine il pulsante torna normale', await v.page.getByRole('button', { name: 'Scansiona il sito' }).isEnabled() && await busy.count() === 0);
		check('scansione: esito con la pagina non letta', /non lett/.test(result) && result.includes('/sample-page/') && /3 pagine lette su 4/.test(result), result);
		check('scansione: servizi e moduli trovati', /Google Analytics/.test(await facts()) && /YouTube/.test(await facts()) && !(await facts()).includes('Nessuno trovato'), await facts());
		check('scansione: nessun modulo inviato', sentForms === 0, sentForms);
		await v.page.goto(base + 'wp-admin/admin.php?page=fairconsent#fc-documenti');
		check('scansione: dati per la privacy policy', (await v.page.locator('.fc-row:has(#cc-act-forms) .fc-status').innerText()).includes('Budget indicativo'));
		await v.page.goto(base + 'wp-admin/admin.php?page=fairconsent#fc-servizi');
		check('scansione: domini trovati', await v.page.locator('select[name="fairconsent_settings[hosts][testo.example]"]').count() === 1);
	},
};

/** Accesso alle impostazioni del plugin. */
async function login(v) {
	await v.page.goto(`http://127.0.0.1:${PORT}/wp-login.php?redirect_to=` + encodeURIComponent(SETTINGS));
	await v.page.fill('#user_login', 'admin');
	await v.page.fill('#user_pass', 'password');
	await v.page.click('#wp-submit');
	await v.page.waitForURL('**/wp-admin/**', { waitUntil: 'commit' });
}
const SETTINGS = `http://127.0.0.1:${PORT}/wp-admin/admin.php?page=fairconsent`;

/** Prima l'amministratore collega il messaggio dal pannello, poi arrivano i visitatori. */
async function setup(b) {
	const v = await visitor(b);
	const notices = async () => {
		await v.page.goto(SETTINGS + '#fc-panoramica');
		await v.page.reload();
		return v.page.locator('.fc-list').innerText();
	};
	const visit = async (google) => {
		v.google = google;
		const sent = v.page.waitForResponse((r) => (r.request().postData() || '').includes('action=fairconsent_ads'), { timeout: 15000 });
		await v.open();
		await sent;
		return notices();
	};
	const save = async (fill) => {
		await v.page.goto(SETTINGS + '#fc-servizi');
		await v.page.reload();
		await fill();
		await v.click('Salva modifiche');
		await v.page.waitForLoadState();
	};
	await login(v);
	await v.page.goto(SETTINGS + '#fc-servizi');
	check('annunci: senza AdSense il pannello non cambia', await v.page.locator('[name="fairconsent_settings[ads_consent]"]').count() === 0);
	await v.page.goto(URL_HOME + '&annunci=1');
	await v.open();
	let list = await notices();
	check('annunci: AdSense trovato, il messaggio si propone', list.includes('AdSense richiede un altro banner') && list.includes('Consenso per gli annunci'), list);
	check('annunci: mai attivo da solo', !v.asked('fundingchoicesmessages') && await v.page.evaluate(() => !window.googlefc));
	await save(async () => {
		check('annunci: guida nascosta finché non serve', !await v.page.locator('[name="fairconsent_settings[ads_reject]"]').isVisible());
		await v.page.selectOption('[name="fairconsent_settings[ads_consent]"]', 'google');
		check('annunci: guida e codice editore', await v.page.getByText('Tra le scelte dell’utente attiva «Non acconsento»').isVisible() && await v.page.getByText('pub-1234567890123456').isVisible());
	});
	list = await notices();
	check('annunci: avviso finché non è verificato', list.includes('Non ancora verificato') && list.includes('serve un pulsante per rifiutare'), list);
	list = await visit('unpublished');
	check('annunci: messaggio non pubblicato segnalato', list.includes('non è arrivato'), list);
	list = await visit('conflict');
	check('annunci: doppio Consent Mode segnalato', list.includes('modalità di consenso'), list);
	list = await visit('ok');
	check('annunci: resta solo la conferma del rifiuto', !list.includes('non risulta funzionante') && list.includes('serve un pulsante per rifiutare'), list);
	await save(() => v.page.check('[name="fairconsent_settings[ads_reject]"]'));
	list = await notices();
	check('annunci: avviso sparito quando funziona', !list.includes('AdSense') && !list.includes('Google serve'), list);
	check('annunci: Google Fonts del messaggio non attribuito al sito', !list.includes('Google Fonts'), list);
}

const OTHERS = ['googletagmanager.com', 'clarity.ms', 'youtube.com', 'static.hotjar.com'];
const ads = {
	async uno(b) {
		const v = await visitor(b), p = v.page;
		const names = () => p.evaluate(() => document.cookie);
		const signal = () => p.evaluate(() => { const s = Array.from(window.dataLayer).filter((a) => a[0] === 'consent').pop(); return [s[1], s[2].ad_storage, s[2].ad_user_data, s[2].ad_personalization, s[2].analytics_storage].join(); });
		const message = () => p.locator('#messaggio-google').count();
		check('google prima: un solo avviso, quello di Google', await until(async () => await message() === 1) && await v.banner() === 0);
		check('google prima: niente annunci né cookie pubblicitari', !v.asked('adsbygoogle') && !v.asked('doubleclick') && !(await names()).includes('__gads'), v.requests);
		check('google prima: segnali negati', await signal() === 'default,denied,denied,denied,denied', await signal());
		const sent = p.waitForRequest((r) => (r.postData() || '').includes('google_accept'));
		await v.click('Acconsento');
		const body = new URLSearchParams((await sent).postData());
		check('google accetta: annunci partiti', await until(() => v.asked('adsbygoogle') && v.asked('doubleclick')), v.requests);
		check('google accetta: gli altri servizi restano fermi', !OTHERS.some(v.asked), v.requests);
		check('google accetta: niente secondo avviso, resta la linguetta', await v.banner() === 0 && await message() === 0 && await v.fab() === 1);
		check('google accetta: segnali solo pubblicitari', await signal() === 'update,granted,granted,granted,denied', await signal());
		check('google accetta: registro con scopi e senza stringa TCF', body.get('tcf') === '1,2,3,4,5,6,7,8,9,10,11,v755' && body.get('categories') === '' && !body.has('tcString'), body.toString());
		check('google accetta: registrato', await until(async () => await v.pending() === null));
		await v.open();
		check('google accetta, ricarica: annunci senza nuovi avvisi', await until(() => v.asked('doubleclick')) && await message() === 0 && await v.banner() === 0 && await v.fab() === 1);
		check('google accetta, ricarica: altri servizi fermi', !OTHERS.some(v.asked), v.requests);

		await p.locator('#fairconsent .fab').click();
		const text = await p.locator('#fairconsent dialog').innerText();
		check('google preferenze: sezione annunci', text.includes('Annunci di Google') && text.includes('Ora sono consentiti'), text);
		await p.getByRole('checkbox', { name: 'Statistiche' }).check();
		await v.click('Salva le scelte');
		check('google preferenze: statistiche attive, annunci invariati', await until(() => v.asked('googletagmanager.com')) && await signal() === 'update,granted,granted,granted,granted', await signal());

		await p.locator('#fairconsent .fab').click();
		await v.click('Rivedi la scelta sugli annunci');
		check('google revoca dal messaggio: si riapre', await until(async () => await message() === 1) && await v.dialog() === 0 && await v.fab() === 0);
		v.requests.length = 0;
		await Promise.all([p.waitForEvent('load'), v.click('Non acconsento')]);
		await p.waitForTimeout(1200);
		check('google revoca dal messaggio: annunci fermi e cookie via', !v.asked('adsbygoogle') && !v.asked('doubleclick') && !(await names()).includes('__gads'), [v.requests, await names()]);
		check('google revoca dal messaggio: statistiche ancora attive', v.asked('googletagmanager.com') && (await v.choice()).join() === 'statistics', await v.choice());
		check('google revoca dal messaggio: nessuna nuova domanda', await message() === 0 && await v.banner() === 0 && await v.fab() === 1);
	},
	async rifiuta(b) {
		const v = await visitor(b), p = v.page;
		await v.click('Non acconsento');
		check('google rifiuta: registrato', await until(async () => await v.pending() === null) && (await v.choice())?.length === 0);
		await v.open();
		await p.waitForTimeout(4500);
		check('google rifiuta, ricarica: niente annunci, avvisi o richieste a Google', !v.asked('adsbygoogle') && !v.asked('doubleclick') && !v.asked('fundingchoices') && await v.banner() === 0 && await p.locator('#messaggio-google').count() === 0, v.requests);
		await p.locator('#fairconsent .fab').click();
		await Promise.all([p.waitForEvent('load'), v.click('Rivedi la scelta sugli annunci')]);
		check('google rifiuta: può ripensarci', await until(async () => await p.locator('#messaggio-google').count() === 1));
		await v.click('Acconsento');
		check('google rifiuta: poi accetta e gli annunci partono', await until(() => v.asked('doubleclick')), v.requests);
	},
	async parziali(b) {
		for (const [name, runs, want] of [['Solo scopo 1 e 7', true, 'update,granted,granted,denied'], ['Senza scopo 1', false, 'update,denied,denied,denied'], ['Senza Google', false, 'update,denied,denied,denied']]) {
			const v = await visitor(b);
			await v.click(name);
			await v.page.waitForTimeout(500);
			const got = await v.page.evaluate(() => { const s = Array.from(window.dataLayer).pop(); return [s[1], s[2].ad_storage, s[2].ad_user_data, s[2].ad_personalization].join(); });
			check(`google "${name}": annunci ${runs ? 'partiti' : 'fermi'}`, v.asked('adsbygoogle') === runs, v.requests);
			check(`google "${name}": segnali`, got === want, got);
			await v.open();
			await v.page.waitForTimeout(700);
			check(`google "${name}", ricarica`, v.asked('adsbygoogle') === runs && await v.banner() === 0 && await v.page.locator('#messaggio-google').count() === 0, v.requests);
		}
	},
	async rifiutaTutto(b) {
		const v = await visitor(b), p = v.page;
		await v.click('Acconsento');
		await until(() => v.asked('doubleclick'));
		await p.locator('#fairconsent .fab').click();
		v.requests.length = 0;
		await Promise.all([p.waitForEvent('load'), v.click('Rifiuta tutto')]);
		await p.waitForTimeout(1500);
		const names = await p.evaluate(() => document.cookie);
		check('google rifiuta tutto: annunci fermi, via anche la scelta di Google', !v.asked('adsbygoogle') && !names.includes('__gads') && !names.includes('FCCDCF'), [v.requests, names]);
		check('google rifiuta tutto: nessuna nuova domanda', await p.locator('#messaggio-google').count() === 0 && await v.banner() === 0);
	},
	async assente(b) {
		for (const mode of ['blocked', 'unpublished']) {
			const v = await visitor(b, mode), p = v.page;
			check(`google ${mode}: torna il banner di FairConsent`, await until(async () => await v.banner() === 1));
			await v.click('Accetta');
			check(`google ${mode}: servizi attivi, annunci fermi`, await until(() => OTHERS.every(v.asked)) && !v.asked('adsbygoogle'), v.requests);
			await p.locator('#fairconsent .fab').click();
			check(`google ${mode}: le preferenze lo spiegano`, (await p.locator('#fairconsent dialog').innerText()).includes('non è disponibile'));
			const r = await visitor(b, mode);
			await until(async () => await r.banner() === 1);
			await r.click('Rifiuta');
			r.google = 'ok';
			await r.open();
			await r.page.waitForTimeout(1000);
			check(`google ${mode}: chi rifiuta non viene richiesto quando il messaggio torna`, await r.page.locator('#messaggio-google').count() === 0 && !r.asked('adsbygoogle') && await r.banner() === 0, r.requests);
		}
	},
	async lento(b) {
		const v = await visitor(b, 'slow');
		let two = false;
		for (let i = 0; i < 60; i++) {
			const [m, n] = [await v.page.locator('#messaggio-google').count(), await v.banner()];
			two = two || (m > 0 && n > 0);
			await v.page.waitForTimeout(100);
		}
		check('google lento: mai due avvisi insieme', !two && await v.page.locator('#messaggio-google').count() + await v.banner() === 1);
	},
	async fuori(b) {
		const v = await visitor(b, 'outside');
		check('google fuori area: banner di FairConsent, annunci fermi', await until(async () => await v.banner() === 1) && !v.asked('adsbygoogle'), v.requests);
		await v.click('Accetta');
		check('google fuori area: con il consenso marketing gli annunci partono', await until(() => v.asked('doubleclick')), v.requests);
		await v.page.locator('#fairconsent .fab').click();
		v.requests.length = 0;
		await Promise.all([v.page.waitForEvent('load'), v.click('Rifiuta tutto')]);
		await v.page.waitForTimeout(1000);
		check('google fuori area: revoca', !v.asked('adsbygoogle') && !(await v.page.evaluate(() => document.cookie)).includes('__gads'), v.requests);
	},
	async daPrima(b) {
		// Chi aveva rifiutato con la 2.6.0, ma con un vecchio sì ancora conservato da Google.
		const v = await visitor(b, 'blocked');
		await v.page.evaluate(() => {
			const c = window.fairconsent;
			c.write({ id: 'a'.repeat(32), rev: c.rev, t: String(Date.now()), c: [] });
			document.cookie = 'FCCDCF=1.2.3.4.7.v;path=/';
		});
		v.google = 'ok';
		await v.open();
		await v.page.waitForTimeout(1000);
		check('google, rifiuto dato con la 2.6.0: vale ancora', !v.asked('adsbygoogle') && await v.page.locator('#messaggio-google').count() === 0, v.requests);
	},
	async cacheTelefonoTastiera(b) {
		const html = async () => (await (await fetch(URL_HOME)).text()).replace(/nonce[^,]*/g, '');
		check('google cache: HTML uguale per tutti e senza dati personali', await html() === await html() && !(await html()).includes('"nonce"'));
		const v = await visitor(b, 'ok', { viewport: { width: 375, height: 750 }, isMobile: true, hasTouch: true }), p = v.page;
		await v.click('Acconsento');
		await until(async () => await v.fab() === 1);
		for (let i = 0; i < 60 && !await p.evaluate(() => document.activeElement?.id === 'fairconsent'); i++) await p.keyboard.press('Tab');
		await p.keyboard.press('Enter');
		check('google tastiera: la linguetta apre le preferenze', await v.dialog() === 1);
		const size = await p.locator('#fairconsent dialog').evaluate((d) => [d.scrollWidth <= d.clientWidth, d.getBoundingClientRect().width <= innerWidth]);
		check('google telefono: preferenze dentro lo schermo', size.join() === 'true,true', size);
		const button = p.getByRole('button', { name: 'Rivedi la scelta sugli annunci' });
		for (let i = 0; i < 30 && !await button.evaluate((n) => n.getRootNode().activeElement === n); i++) await p.keyboard.press('Tab');
		await p.keyboard.press('Enter');
		check('google tastiera: si riapre il messaggio', await until(async () => await p.locator('#messaggio-google').count() === 1));
	},
};

let browser;
try {
	[browser] = await Promise.all([chromium.launch({ channel: 'chrome' }), ready()]);
	// L'amministratore cambia le impostazioni: per ultimo, da solo.
	const { amministratore, ...rest } = scenarios;
	const run = ([name, fn]) => fn(browser).catch((e) => check(name, false, e.message));
	if (ADS) {
		await run(['annunci', setup]);
		await Promise.all(Object.entries(ads).map(run));
	} else {
		await Promise.all(Object.entries(rest).map(run));
		await run(['amministratore', amministratore]);
	}
} catch (e) {
	check('avvio', false, e.message);
} finally {
	await browser?.close();
	stop();
}
console.log(fails ? `\n${fails} test falliti` : '\nTutti i test nel browser superati');
process.exit(fails ? 1 : 0);
