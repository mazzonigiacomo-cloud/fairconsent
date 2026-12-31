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

	C.allowed = function (category) {
		return category.split(' ').every(function (c) {
			return c === 'necessary' || !!(C.choice && C.choice.c.indexOf(c) > -1);
		});
	};

	/* Un dominio valutato nel pannello si confronta per host, gli altri servizi per parte di indirizzo. */
	function service(url) {
		var host;
		try { host = new URL(url, d.baseURI).hostname; } catch (e) {}
		url = String(url).toLowerCase();
		return C.svc.find(function (s) {
			return s.k.indexOf('host_') ? s.m.some(function (m) { return url.indexOf(m) > -1; }) : s.n === host;
		});
	}
	/* Il servizio a cui appartiene l'indirizzo, solo se ora è da bloccare. */
	C.blocks = function (url) {
		var s = service(url);
		if (s) s.seen = true;
		return s && !C.allowed(s.c) ? s : null;
	};

	/* Google Consent Mode v2 */
	w.dataLayer = w.dataLayer || [];
	function gtag() { w.dataLayer.push(arguments); }
	C.signal = function (command) {
		var stat = C.allowed('statistics') ? 'granted' : 'denied';
		var ads = C.allowed('marketing') ? 'granted' : 'denied';
		var ext = C.allowed('external') ? 'granted' : 'denied';
		gtag('consent', command, {
			ad_storage: ads, ad_user_data: ads, ad_personalization: ads, analytics_storage: stat,
			functionality_storage: ext, personalization_storage: ext, security_storage: 'granted'
		});
	};
	C.signal('default');

	var setAttr = Element.prototype.setAttribute;

	function note(el, url) {
		if (C.nonce && !service(url)) C.others.push([el, String(url)]);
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
		if (C.nonce && !s && !(String(new Error().stack).match(/https?:\/\/[^\s)]+/g) || []).some(function (from) { return service(from); })) C.others.push([null, String(url)]);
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
})(window, document);
