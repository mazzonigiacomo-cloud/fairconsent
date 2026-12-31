/* Primo script della pagina: blocca ciò che JavaScript prova a caricare senza consenso. */
(function (w, d) {
	var C = w.fairconsent;
	var ATTR = 'data-fairconsent-src';
	C.held = [];
	/* Indirizzi non riconosciuti, raccolti solo per l'amministratore. */
	C.others = [];

	C.write = function (o) {
		d.cookie = C.cookie + '=' + encodeURIComponent(JSON.stringify(o)) + ';path=/;max-age=' + C.days * 86400 + ';SameSite=Lax' + (location.protocol === 'https:' ? ';Secure' : '');
		try { localStorage.setItem('fairconsent_choice', JSON.stringify(o)); } catch (e) { C.unstored = true; }
	};
	/* Una risposta lenta del server può rimettere il cookie di una scelta superata: vale la più recente. */
	function newer(o) {
		try {
			var last = JSON.parse(localStorage.getItem('fairconsent_choice'));
			return last && +last.t > (+o.t || 0) ? last : null;
		} catch (e) {
			return null;
		}
	}
	C.read = function () {
		try {
			var m = d.cookie.match(new RegExp('(?:^|; )' + C.cookie + '=([^;]*)'));
			/* Cookie cancellati: si chiede di nuovo. */
			if (!m) localStorage.removeItem('fairconsent_choice');
			var o = JSON.parse(decodeURIComponent(m[1]));
			var last = newer(o);
			if (last) C.write(o = last);
			return o && o.rev >= C.rev && Array.isArray(o.c) ? o : null;
		} catch (e) {
			return null;
		}
	};
	C.choice = C.read();

	/*
	 * Annunci di Google (C.ads, solo se scelto nel pannello): il consenso si raccoglie con il suo messaggio
	 * certificato e si legge con __tcfapi. In C.choice, g vale 'y' o 'n': l'ultima decisione sugli annunci.
	 */
	var A = C.ads, MESSAGES = 'fundingchoicesmessages.google.com';
	C.adsOn = function () {
		var c = C.choice, t = C.tc;
		/* Scopo 1: usare il dispositivo. 755: Google nell'elenco dei fornitori TCF. */
		return !!(t && t.purpose && t.purpose.consents[1] && t.vendor && t.vendor.consents[755]) &&
			(!c || (c.g ? c.g === 'y' : c.c.indexOf('marketing') > -1));
	};
	C.can = function (s) { return C.ads && s.k === 'adsense' ? C.adsOn() : C.allowed(s.c); };

	C.allowed = function (category) {
		return category.split(' ').every(function (c) {
			return c === 'necessary' || !!(C.choice && C.choice.c.indexOf(c) > -1);
		});
	};

	/* Un dominio valutato nel pannello si confronta per host, gli altri servizi per parte di indirizzo. */
	function hostname(url) {
		try { return new URL(url, d.baseURI).hostname; } catch (e) {}
	}
	function service(url) {
		var host = hostname(url);
		/* AdSense mostra gli annunci da doubleclick.net, che nel catalogo è di Google Ads. */
		if (C.ads && /(^|\.)doubleclick\.net$/.test(host) && !C.allowed('marketing')) url = 'googlesyndication.com';
		url = String(url).toLowerCase();
		return C.svc.find(function (s) {
			return s.k.indexOf('host_') ? s.m.some(function (m) { return url.indexOf(m) > -1; }) : s.n === host;
		});
	}
	function called(test) {
		return (String(new Error().stack).match(/https?:\/\/[^\s)]+/g) || []).some(test);
	}
	/* Il servizio a cui appartiene l'indirizzo, solo se ora è da bloccare. */
	C.blocks = function (url) {
		var s = service(url);
		if (s) s.seen = true;
		/* Il messaggio serve a chiedere il consenso: non può aspettarlo. */
		if (C.ads && !A.off && !A.held && hostname(url) === MESSAGES) return null;
		return s && !C.can(s) ? s : null;
	};

	/* Google Consent Mode v2 */
	w.dataLayer = w.dataLayer || [];
	function gtag() { w.dataLayer.push(arguments); }
	C.signal = function (command) {
		var stat = C.allowed('statistics') ? 'granted' : 'denied';
		var ads = C.allowed('marketing') ? 'granted' : 'denied';
		var ext = C.allowed('external') ? 'granted' : 'denied';
		var user = ads, personal = ads;
		if (C.ads && !A.off) {
			/* Tabella di Google da TCF a Consent Mode: scopo 7 per i dati, 3 e 4 per la personalizzazione. */
			var p = C.adsOn() ? C.tc.purpose.consents : {};
			ads = p[1] ? 'granted' : 'denied';
			user = p[1] && p[7] ? 'granted' : 'denied';
			personal = p[3] && p[4] ? 'granted' : 'denied';
		}
		var state = {
			ad_storage: ads, ad_user_data: user, ad_personalization: personal, analytics_storage: stat,
			functionality_storage: ext, personalization_storage: ext, security_storage: 'granted'
		};
		/* La scelta fatta nel messaggio di Google arriva un attimo dopo. */
		if (C.ads && command === 'default') state.wait_for_update = 500;
		gtag('consent', command, state);
	};
	C.signal('default');

	var setAttr = Element.prototype.setAttribute;

	function note(el, url) {
		if (!C.nonce || service(url)) return;
		/* Ciò che carica il messaggio di Google fa parte del messaggio. */
		if (C.ads && called(function (from) { return hostname(from) === MESSAGES; })) return;
		C.others.push([el, String(url)]);
	}

	function hold(el, url) {
		if (el.tagName !== 'IMG') note(el, url);
		if (!C.blocks(url)) {
			el.removeAttribute(ATTR);
			return false;
		}
		setAttr.call(el, ATTR, String(url));
		C.held.push(el);
		return true;
	}

	[[HTMLScriptElement, 'src'], [HTMLIFrameElement, 'src'], [HTMLImageElement, 'src'], [HTMLLinkElement, 'href']].forEach(function (pair) {
		var type = pair[0], src = Object.getOwnPropertyDescriptor(type.prototype, pair[1]);
		Object.defineProperty(type.prototype, pair[1], {
			configurable: true,
			enumerable: true,
			get: src.get,
			set: function (v) { if (!hold(this, v)) src.set.call(this, v); }
		});
	});

	Element.prototype.setAttribute = function (name, value) {
		name = String(name);
		if (/^(SCRIPT|IFRAME|IMG) src$|^LINK href$/i.test(this.tagName + ' ' + name) && hold(this, value)) return;
		return setAttr.call(this, name, value);
	};

	/* iframe, pixel e fogli di stile inseriti come testo HTML */
	function clean(html) {
		if (typeof html !== 'string' || !/<(iframe|img|link)\b/i.test(html)) return html;
		return html.replace(/<(iframe|img|link)\b[^>]*>/gi, function (tag, name) {
			var link = /link/i.test(name);
			var m = tag.match(link ? /\shref\s*=\s*("[^"]*"|'[^']*'|[^\s>]+)/i : /\ssrc\s*=\s*("[^"]*"|'[^']*'|[^\s>]+)/i);
			if (!m) return tag;
			var url = m[1].replace(/^["']|["']$/g, '');
			if (link ? /stylesheet/i.test(tag) : /iframe/i.test(name)) note(null, url);
			return C.blocks(url) ? tag.replace(link ? /(\s)href(\s*=)/i : /(\s)src(\s*=)/i, '$1' + ATTR + '$2') : tag;
		});
	}
	var inner = Object.getOwnPropertyDescriptor(Element.prototype, 'innerHTML');
	Object.defineProperty(Element.prototype, 'innerHTML', {
		configurable: true,
		enumerable: true,
		get: inner.get,
		set: function (v) { inner.set.call(this, clean(v)); }
	});
	var insert = Element.prototype.insertAdjacentHTML;
	Element.prototype.insertAdjacentHTML = function (where, html) { return insert.call(this, where, clean(html)); };

	/* Richieste di dati (fetch e XHR): si ferma solo ciò che è stato deciso nel pannello, il resto si segnala all'amministratore. */
	function stops(url) {
		var s = service(url);
		/* Le richieste fatte da un servizio già noto fanno parte di quel servizio. */
		if (C.nonce && !s && !called(function (from) { return service(from); })) C.others.push([null, String(url)]);
		return !!s && /^(host|custom)_/.test(s.k) && !C.allowed(s.c);
	}
	var X = XMLHttpRequest.prototype, open = X.open, send = X.send;
	X.open = function (method, url, async) {
		this.fairconsentStop = stops(url) && (arguments.length > 2 && !async ? 'sync' : 'async');
		return open.apply(this, arguments);
	};
	/* Per chi l'ha chiesta è come se la rete non rispondesse. */
	X.send = function () {
		var x = this;
		if (!x.fairconsentStop) return send.apply(x, arguments);
		if (x.fairconsentStop === 'sync') throw new DOMException('Blocked until consent', 'NetworkError');
		setTimeout(function () {
			['error', 'loadend'].forEach(function (type) { x.dispatchEvent(new ProgressEvent(type)); });
		});
	};
	var ask = w.fetch;
	w.fetch = function (input) {
		if (stops(input && input.url || input)) return Promise.reject(new TypeError('Blocked until consent'));
		return ask.apply(w, arguments);
	};
	/* shortcut: document.write, sendBeacon e WebSocket non sono intercettati, da aggiungere se un sito usa servizi che li richiedono. */

	if (!A) return;
	/* banner.js, che parte dopo, si mette al posto di tell e riceve anche ciò che è già successo. */
	A.news = [];
	A.tell = function (what, was) { A.news.push([what, was]); };
	try {
		A.ask = sessionStorage.getItem('fairconsent_ask');
	} catch (e) {}
	/* Chi ha già rifiutato non deve rivedere la domanda, a meno che non sia lui a riaprirla: il messaggio non si carica proprio. */
	A.held = !A.ask && !!C.choice && (C.choice.g ? C.choice.g === 'n' : C.choice.c.indexOf('marketing') < 0);
	if (A.held) return;
	var timer;
	function wait(ms) {
		clearTimeout(timer);
		timer = setTimeout(fail, ms);
	}
	/* Da qui in poi il messaggio di Google non può più comparire: un solo avviso. */
	function fail() {
		if (A.shown || A.off || !C.ads || C.tc) return;
		A.off = true;
		C.signal('update');
		A.tell('off');
	}
	function heard(t, ok) {
		if (!ok || !C.ads || (A.off && t.eventStatus !== 'cmpuishown')) return;
		/* Dopo proceed(false) Google risponde «GDPR non applicabile» a chiunque: per questo con A.off non si ascolta. */
		if (t.gdprApplies === false) {
			clearTimeout(timer);
			C.ads = null;
			C.signal('update');
			A.tell('outside');
		} else if (t.eventStatus === 'cmpuishown') {
			clearTimeout(timer);
			A.shown = true;
			A.off = false; /* Arrivato in ritardo: prende il posto del banner. */
			A.tell('shown');
		} else if (t.eventStatus === 'tcloaded' || t.eventStatus === 'useractioncomplete') {
			clearTimeout(timer);
			A.shown = false;
			var was = C.adsOn();
			C.tc = t;
			if (t.eventStatus === 'tcloaded') C.signal('update');
			A.tell(t.eventStatus, was);
		}
	}
	var G = w.googlefc = w.googlefc || {};
	G.callbackQueue = G.callbackQueue || [];
	G.controlledMessagingFunction = function (message) {
		if (!A.off) wait(3000);
		message.proceed(!A.off);
	};
	G.callbackQueue.push({ CONSENT_API_READY: function () { w.__tcfapi('addEventListener', 2, heard); } });
	/* Due componenti che mandano segnali di Consent Mode si contraddirebbero: 1 e 2 significano che lo fa anche Google. */
	if (C.nonce) G.callbackQueue.push({ CONSENT_MODE_DATA_READY: function () {
		var v = G.getGoogleConsentModeValues() || {};
		A.conflict = Object.keys(v).some(function (k) { return v[k] === 1 || v[k] === 2; });
	} });
	var tag = d.createElement('script');
	tag.async = true;
	tag.onerror = fail;
	/* Se il messaggio non è pubblicato lo script arriva, ma non succede altro. */
	tag.onload = function () { if (!w.__tcfapi) wait(1500); };
	tag.src = 'https://' + MESSAGES + '/i/' + A.pub + '?ers=1';
	d.head.appendChild(tag);
	wait(4000);
})(window, document);
