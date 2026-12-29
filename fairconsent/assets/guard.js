/* Primo script della pagina: blocca ciò che JavaScript prova a caricare senza consenso. */
(function (w, d) {
	var C = w.fairconsent;
	var ATTR = 'data-fairconsent-src';
	C.held = [];
	/* Indirizzi non riconosciuti, raccolti solo per l'amministratore. */
	C.others = [];

	C.read = function () {
		try {
			var m = d.cookie.match(new RegExp('(?:^|; )' + C.cookie + '=([^;]*)'));
			var o = JSON.parse(decodeURIComponent(m[1]));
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

	/* Il servizio a cui appartiene l'indirizzo, solo se ora è da bloccare. */
	C.blocks = function (url) {
		url = String(url).toLowerCase();
		var s = C.svc.find(function (s) {
			return s.m.some(function (m) { return url.indexOf(m) > -1; });
		});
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

	function known(url) {
		url = String(url).toLowerCase();
		return C.svc.some(function (s) { return s.m.some(function (m) { return url.indexOf(m) > -1; }); });
	}
	function note(el, url) {
		if (C.nonce && !known(url)) C.others.push([el, String(url)]);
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

	/* iframe e pixel inseriti come testo HTML */
	function clean(html) {
		if (typeof html !== 'string' || !/<(iframe|img)\b/i.test(html)) return html;
		return html.replace(/<(?:iframe|img)\b[^>]*>/gi, function (tag) {
			var m = tag.match(/\ssrc\s*=\s*("[^"]*"|'[^']*'|[^\s>]+)/i);
			if (m && /^<iframe/i.test(tag)) note(null, m[1].replace(/^["']|["']$/g, ''));
			return m && C.blocks(m[1]) ? tag.replace(/(\s)src(\s*=)/i, '$1' + ATTR + '$2') : tag;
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
	/* shortcut: document.write e fetch non sono intercettati, da aggiungere se un sito usa servizi che li richiedono. */
})(window, document);
