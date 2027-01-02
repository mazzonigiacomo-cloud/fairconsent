(function (w, d) {
	var C = w.fairconsent;
	if (!C) return;
	var T = C.str;
	var ATTR = 'data-fairconsent-src';
	var OPTIONAL = ['external', 'statistics', 'marketing'];

	var S = C.style;
	/* Amministratore in home: rilegge colori e angoli del sito e, se cambiati, li salva per tutti. */
	if (C.detect) {
		var site = C.detect();
		if (['accent', 'bg', 'fg', 'corners'].some(function (k) { return site[k] !== C.site[k]; })) {
			fetch(C.ajax, { method: 'POST', credentials: 'same-origin', body: new URLSearchParams(Object.assign({ action: 'fairconsent_colors', _wpnonce: C.nonce }, site)) }).catch(function () {});
		}
		if (C.auto.colors) Object.assign(S, { accent: site.accent, bg: site.bg, fg: site.fg });
		if (C.auto.corners && site.corners) S.corners = site.corners;
	}
	/* I pulsanti a pillola sono belli, un riquadro di testo a pillola no. */
	var round = Math.min(16, Math.max.apply(0, S.corners.split(' ').map(parseFloat))) + 'px';

	function light(hex) {
		var v = [1, 3, 5].map(function (i) {
			var x = parseInt(hex.substr(i, 2), 16) / 255;
			return x <= 0.03928 ? x / 12.92 : Math.pow((x + 0.055) / 1.055, 2.4);
		});
		return 0.2126 * v[0] + 0.7152 * v[1] + 0.0722 * v[2];
	}
	function contrast(a, b) {
		var x = light(a), y = light(b);
		return (Math.max(x, y) + 0.05) / (Math.min(x, y) + 0.05);
	}
	function onto(bg) { return contrast(bg, '#ffffff') >= contrast(bg, '#000000') ? '#ffffff' : '#000000'; }

	/* Qualunque colore si scelga, il testo resta leggibile e i pulsanti visibili. */
	var fg = contrast(S.bg, S.fg) >= 4.5 ? S.fg : onto(S.bg);
	/* Colori scelti nel pannello per le singole parti; senza, si calcolano. Un testo quasi invisibile non si accetta: nasconderebbe anche il rifiuto. */
	var faint = [], ignored = fg === S.fg ? [] : ['fg'];
	function pick(part, bg, auto) {
		var c = S[part];
		if (!c) return auto;
		if (contrast(c, bg) < 2) { ignored.push(part); return auto; }
		if (contrast(c, bg) < (part === 'c_icon' ? 3 : 4.5)) faint.push(part);
		return c;
	}
	var heading = pick('c_title', S.bg, fg);
	var link = pick('c_link', S.bg, fg);
	var line = S.c_line || fg;
	var ink = pick('c_ink', S.accent, onto(S.accent));
	var edge = S.c_edge || (contrast(S.accent, S.bg) >= 3 ? S.accent : fg);
	var tab = S.c_tab || S.accent;
	var icon = pick('c_icon', tab, S.c_tab ? onto(tab) : ink);
	var check = S.c_check || S.accent;
	/* Il pannello mostra i colori calcolati e avvisa se qualcosa si legge male. */
	if (C.preview) C.look = { faint: faint, ignored: ignored, colors: { accent: S.accent, bg: S.bg, fg: fg, c_title: heading, c_link: link, c_line: line, c_ink: ink, c_edge: edge, c_tab: tab, c_icon: icon, c_check: check } };
	var font = (+S.font ? getComputedStyle(d.body).fontFamily + ',' : '') + 'system-ui,sans-serif';
	var side = C.side === 'right' ? 'right' : 'left';
	var PLACE = {
		box: 'left:16px;right:16px;bottom:16px;max-width:760px;margin:auto',
		bar: 'left:0;right:0;bottom:0;border-radius:0;border-width:1px 0 0;padding:20px max(20px,calc(50vw - 600px))',
		corner: side + ':16px;bottom:16px;width:min(420px,calc(100vw - 32px))',
		center: 'left:50%;top:50%;transform:translate(-50%,-50%);width:min(560px,calc(100vw - 32px))'
	};
	var SMALL = {
		box: 'left:8px;right:8px;bottom:8px',
		bar: '',
		corner: 'left:8px;right:8px;bottom:8px;width:auto',
		center: 'width:calc(100vw - 16px)'
	};

	var CSS = ':host{all:initial}*{box-sizing:border-box;font-family:' + font + '}' +
		'.box{background:' + S.bg + ';color:' + fg + ';font-size:16px;line-height:1.5;border:1px solid ' + line + ';border-radius:' + round + '}' +
		'h2,h3{color:' + heading + '}h2{font-size:20px;margin:0 56px 8px 0}h3{font-size:16px;margin:0 0 4px}p{margin:0 0 12px}a{color:' + link + '}' +
		'button{min-height:44px;min-width:44px;padding:10px 18px;border:2px solid ' + edge + ';border-radius:' + S.corners + ';background:' + S.accent + ';color:' + ink + ';font-size:16px;font-weight:600;cursor:pointer}' +
		'button:focus-visible,a:focus-visible,input:focus-visible{outline:3px solid ' + fg + ';outline-offset:3px}' +
		'.x{position:absolute;top:12px;right:12px;padding:0;line-height:1}' +
		'.row{display:flex;flex-wrap:wrap;gap:10px;margin-top:12px}.row button{flex:1 1 150px}' +
		'.banner{position:fixed;z-index:2147483000;max-height:85vh;overflow:auto;padding:20px;box-shadow:0 8px 32px rgba(0,0,0,.3);' + (PLACE[S.layout] || PLACE.box) + '}' +
		'dialog{width:min(680px,calc(100vw - 24px));max-height:90vh;overflow:auto;padding:20px}dialog::backdrop{background:rgba(0,0,0,.6)}' +
		'.cat{border-top:1px solid ' + line + ';padding:12px 0}.cat label{display:flex;justify-content:space-between;align-items:center;gap:12px;font-weight:600;min-height:32px}.cat p{font-size:14px;margin:4px 0}.cat ul{font-size:14px;margin:4px 0;padding-left:20px}input{width:24px;height:24px;flex:none;accent-color:' + check + '}' +
		/* Linguetta sul bordo dello schermo, più in alto delle chat che di solito stanno nell'angolo. */
		'.fab{position:fixed;z-index:2147482999;bottom:var(--fairconsent-bottom,96px);display:flex;align-items:center;width:30px;min-width:0;height:44px;box-shadow:0 1px 6px rgba(0,0,0,.2);transition:width .2s;background:' + tab + ';color:' + icon + ';border-color:' + (S.c_tab || edge) + ';' +
		(side === 'left' ? 'left:0;justify-content:flex-end;padding:0 4px 0 0;border-width:1px 1px 1px 0;border-radius:0 10px 10px 0}' : 'right:0;padding:0 0 0 4px;border-width:1px 0 1px 1px;border-radius:10px 0 0 10px}') +
		'.fab:hover,.fab:focus-visible{width:42px}.fab:focus-visible{outline-offset:-4px;outline-color:currentColor}.fab svg{flex:none;width:22px;height:22px}@media(prefers-reduced-motion:reduce){.fab{transition:none}}' +
		'.ph{padding:20px;text-align:center}' +
		/* Su telefono Accetta e Rifiuta stanno affiancati: impilati, sugli schermi bassi il rifiuto finiva fuori vista. Con caratteri molto grandi vanno a capo insieme. */
		'@media(max-width:480px){.row button{flex-basis:100%}.banner{padding:14px 16px;' + (S.layout in SMALL ? SMALL[S.layout] : SMALL.box) + '}' +
		'.banner h2{font-size:17px;line-height:1.3;margin:0 52px 12px 0}.banner p{font-size:14px;line-height:1.45;margin:0 0 8px}.banner .x{top:4px;right:4px}' +
		'.banner .row{gap:8px;margin-top:8px}.banner .row button{flex-basis:calc(50% - 4px);min-width:min-content;padding:8px 12px}.banner .row button:nth-child(3){flex-basis:100%}}';

	/* Crea un elemento; il testo passa sempre da textContent. */
	function el(tag, props, children) {
		var n = d.createElement(tag);
		Object.keys(props || {}).forEach(function (k) {
			if (k === 'text') n.textContent = props[k];
			else if (k === 'click') n.addEventListener('click', props[k]);
			else if (props[k] !== false) n.setAttribute(k, props[k]);
		});
		(children || []).forEach(function (c) { if (c) n.appendChild(c); });
		return n;
	}
	function shadow(host) {
		var root = host.attachShadow({ mode: 'open' });
		root.appendChild(el('style', { text: CSS }));
		return root;
	}

	var host = el('div', { id: 'fairconsent' });
	var root = shadow(host);
	d.body.insertBefore(host, d.body.firstChild);

	function links() {
		var p = el('p');
		[[C.policy, T.policy], [C.privacy, T.privacy]].forEach(function (l) {
			if (!l[0]) return;
			if (p.childNodes.length) p.appendChild(d.createTextNode(' · '));
			p.appendChild(el('a', { href: l[0], text: l[1] }));
		});
		return p.childNodes.length ? p : null;
	}

	function show(node) {
		root.querySelectorAll('.banner,.fab,dialog').forEach(function (n) { n.remove(); });
		if (node) root.appendChild(node);
		return node;
	}

	function banner() {
		show(el('div', { 'class': 'box banner', role: 'dialog', lang: C.lang, 'aria-labelledby': 't', 'aria-describedby': 'x' }, [
			el('h2', { id: 't', text: T.title }),
			el('p', { id: 'x', text: T.text }),
			links(),
			el('div', { 'class': 'row' }, [
				el('button', { type: 'button', text: T.accept, click: function () { save(OPTIONAL, 'accept_all'); } }),
				el('button', { type: 'button', text: T.reject, click: function () { save([], 'reject_all'); } }),
				el('button', { type: 'button', text: T.customize, click: preferences })
			]),
			el('button', { type: 'button', 'class': 'x', 'aria-label': T.close, text: '✕', click: function () { save([], 'close'); } })
		]));
	}

	/* Il logo di assets/icon.svg, con i colori della linguetta. */
	var LOGO = '<svg viewBox="38 44 176 176" aria-hidden="true" fill="' + tab + '"><circle cx="126" cy="132" r="88" fill="' + icon + '"/><circle cx="204" cy="62" r="40"/><path d="M82 136l32 32 58-62" fill="none" stroke="' + tab + '" stroke-width="24" stroke-linecap="round" stroke-linejoin="round"/><circle cx="96" cy="84" r="10"/><circle cx="64" cy="118" r="8"/><circle cx="78" cy="184" r="9"/><circle cx="154" cy="188" r="10"/><circle cx="190" cy="140" r="8"/></svg>';
	function tabButton() {
		var button = el('button', { type: 'button', 'class': 'fab', 'aria-label': T.review, title: T.review, click: preferences });
		button.innerHTML = LOGO;
		return button;
	}
	function fab() { show(tabButton()); }

	/* Annunci di Google con il suo messaggio: A resta anche quando guard.js azzera C.ads perché il visitatore è fuori dalle aree previste. */
	var A = C.ads;

	function idle() {
		if (A && A.shown) show(null);
		else if (C.choice && !C.preview) fab();
		/* Un solo avviso: quello di Google. Il banner compare solo se il messaggio non arriva. */
		else if (C.ads && !A.off) {
			if (!C.tc) show(null);
			else if (!root.querySelector('.fab')) fab();
		}
		else if (C.preview || needed()) {
			banner();
			/* Nell'anteprima si vede anche la linguetta, che di solito compare dopo la scelta. */
			if (C.preview) root.appendChild(tabButton());
		}
		else show(null);
	}

	/* Con i soli cookie tecnici il banner non serve (Linee guida, par. 7.1), salvo scelta nel pannello. */
	function needed() {
		return C.always || C.svc.some(function (s) { return s.on && s.c !== 'necessary'; }) || C.held.length || d.querySelector('[' + ATTR + ']');
	}

	function preferences() {
		var current = C.choice ? C.choice.c : [];
		var boxes = {};
		var list = ['necessary'].concat(OPTIONAL).map(function (c) {
			var fixed = c === 'necessary';
			var input = el('input', { type: 'checkbox', 'aria-describedby': 'd-' + c, disabled: fixed && '' });
			input.checked = fixed || current.indexOf(c) > -1;
			if (!fixed) boxes[c] = input;
			var ul = el('ul');
			C.svc.forEach(function (s) {
				if (!(s.on || s.seen) || s.c.split(' ').indexOf(c) < 0 || (C.ads && s.k === 'adsense')) return;
				ul.appendChild(el('li', {}, [s.p ? el('a', { href: s.p, target: '_blank', rel: 'noopener', text: s.n }) : el('span', { text: s.n })]));
			});
			return el('div', { 'class': 'cat' }, [
				el('label', {}, [el('span', { text: T.cats[c][0] + (fixed ? ' (' + T.always.toLowerCase() + ')' : '') }), input]),
				el('p', { id: 'd-' + c, text: T.cats[c][1] }),
				ul.childNodes.length ? ul : null
			]);
		});
		var names = current.map(function (c) { return T.cats[c] ? T.cats[c][0] : c; }).join(', ') || T.none;
		var dialog = show(el('dialog', { 'class': 'box', lang: C.lang, 'aria-labelledby': 'p' }, [
			el('h2', { id: 'p', text: T.prefs }),
			el('p', { text: T.prefs_text }),
			el('p', { text: T.status + ' ' + names }),
			links()
		].concat(list, C.ads ? [
			el('div', { 'class': 'cat' }, [
				el('h3', { text: T.ads }),
				el('p', { text: T.ads_text + ' ' + (A.off ? T.ads_off : C.adsOn() ? T.ads_yes : T.ads_no) }),
				A.off ? null : el('button', { type: 'button', text: T.ads_review, click: function () { dialog.close(); revise(); } })
			])
		] : [], [
			el('div', { 'class': 'row' }, [
				el('button', { type: 'button', text: T.save, click: function () { save(OPTIONAL.filter(function (c) { return boxes[c].checked; }), 'custom'); } }),
				el('button', { type: 'button', text: T.accept_all, click: function () { save(OPTIONAL, 'accept_all'); } }),
				el('button', { type: 'button', text: T.reject_all, click: function () { save([], 'reject_all'); } })
			]),
			el('button', { type: 'button', 'class': 'x', 'aria-label': T.back, text: '✕', click: function () { dialog.close(); } })
		])));
		dialog.addEventListener('close', idle);
		dialog.showModal();
	}

	/* Riapre il messaggio di Google. Se in questa pagina non è stato caricato serve ricominciare, con la richiesta di mostrarlo. */
	function revise() {
		if (C.tc && w.googlefc && w.googlefc.showRevocationMessage) {
			w.googlefc.showRevocationMessage();
			return;
		}
		try { sessionStorage.setItem('fairconsent_ask', '1'); } catch (e) {}
		location.reload();
	}
	function asked() {
		try { sessionStorage.removeItem('fairconsent_ask'); } catch (e) {}
		A.ask = null;
	}

	/* La scelta fatta nel messaggio di Google: si registra come le altre, ma non dice nulla sulle categorie di FairConsent. */
	function chosen(was) {
		var consents = C.tc.purpose && C.tc.purpose.consents || {};
		var yes = Object.keys(consents).filter(function (n) { return consents[n]; });
		var google = !!(C.tc.vendor && C.tc.vendor.consents[755]);
		save(C.choice ? C.choice.c : [], !yes.length ? 'google_reject' : yes.length > 10 && google ? 'google_accept' : 'google_custom', {
			g: consents[1] && google ? 'y' : 'n', tcf: yes.concat(google ? 'v755' : []).join(','), was: was
		});
	}

	function news(what, was) {
		if (what === 'useractioncomplete') chosen(was);
		else {
			if (what === 'shown') {
				asked();
				show(null);
			} else if (what === 'tcloaded' && A.ask) {
				asked();
				w.googlefc.showRevocationMessage();
			} else if (!root.querySelector('dialog')) {
				/* Voleva rivedere la scelta ma il messaggio non è arrivato: le preferenze spiegano perché. */
				if (A.ask && what === 'off') preferences();
				else idle();
				asked();
			}
			release();
		}
		report(what);
	}

	/* Il pannello sa se l'integrazione funziona solo da ciò che vede il browser di un amministratore. */
	function report(what) {
		if (!C.nonce) return;
		setTimeout(function () {
			var state = A.conflict ? 'conflict' : { off: 'missing', outside: 'outside' }[what] || 'ok';
			if (state !== A.state) fetch(C.ajax, { method: 'POST', credentials: 'same-origin', body: new URLSearchParams({ action: 'fairconsent_ads', _wpnonce: C.nonce, state: state, pub: A.pub }) }).catch(function () {});
			A.state = state;
		}, 500);
	}

	function newId() {
		return Array.from(crypto.getRandomValues(new Uint8Array(16)), function (b) { return ('0' + b.toString(16)).slice(-2); }).join('');
	}

	/* L'ultima scelta non ancora confermata dal server: è una prova, si ritenta alla pagina dopo. */
	var PENDING = 'fairconsent_pending';
	function pending(value) {
		try {
			if (value === undefined) return localStorage.getItem(PENDING);
			if (value === null) localStorage.removeItem(PENDING);
			else localStorage.setItem(PENDING, value);
		} catch (e) {}
		return null;
	}
	/* Con retry il server registra la scelta senza scrivere il cookie. */
	function send(body, retry) {
		return fetch(C.ajax, { method: 'POST', body: new URLSearchParams(body + (retry ? '&retry=1' : '')), credentials: 'same-origin', keepalive: true }).then(function (r) {
			/* 400: scelta non valida, ritentare non serve. */
			if ((r.ok || r.status === 400) && pending() === body) pending(null);
			/* Se nel frattempo la scelta è cambiata, rimette a posto il cookie. */
			C.read();
		}).catch(function () {});
	}

	/* google: solo per la scelta fatta nel suo messaggio. */
	function save(categories, action, google) {
		if (C.preview) {
			idle();
			return;
		}
		var before = C.choice ? C.choice.c : [];
		var ran = C.ads && (google ? google.was : C.adsOn());
		var refused = /^(reject_all|close)$/.test(action);
		var g = google ? google.g : C.ads && refused ? 'n' : C.choice && C.choice.g;
		var id = C.choice ? C.choice.id : newId();
		var time = String(Math.max(Date.now(), C.choice ? (+C.choice.t || 0) + 1 : 0));
		C.choice = { id: id, rev: C.rev, t: time, c: categories };
		if (g) C.choice.g = g;
		C.write(C.choice);

		var data = { action: 'fairconsent_consent', id: id, rev: C.rev, choice: action, categories: categories.join(','), lang: C.lang, version: C.version, t: time };
		if (g) data.g = g;
		if (google) data.tcf = google.tcf;
		var body = new URLSearchParams(data).toString();
		pending(body);
		/* Senza localStorage non si riconosce una risposta in ritardo, che rimetterebbe una scelta superata: basta il cookie scritto qui. */
		var sent = send(body, C.unstored);

		C.signal('update');
		/* Con un rifiuto dato qui sparisce anche la scelta conservata da Google; quella data nel suo messaggio resta, o la richiederebbe. */
		C.forgetGoogle = refused;
		if ((ran && !C.adsOn()) || before.some(function (c) { return categories.indexOf(c) < 0; })) {
			/* Uno script già partito non si può fermare: via i suoi dati e si ricarica. */
			forget();
			Promise.race([sent, new Promise(function (r) { setTimeout(r, 1500); })]).then(function () {
				forget();
				location.reload();
			});
			return;
		}
		if (g === 'n') forget();
		fab();
		release();
	}

	/* Passa a remove i nomi dei servizi non consentiti. Quelli di FairConsent restano sempre: contengono la scelta e la sua prova. */
	function sweep(names, remove) {
		C.svc.forEach(function (s) {
			if (C.can(s)) return;
			s.ck.forEach(function (pattern) {
				if (C.ads && pattern === 'FCCDCF' && !C.forgetGoogle) return;
				var prefix = pattern.slice(-1) === '*' ? pattern.slice(0, -1) : null;
				names.forEach(function (name) {
					if (name.indexOf('fairconsent_') === 0 || (prefix === null ? name !== pattern : name.indexOf(prefix) !== 0)) return;
					remove(name);
				});
			});
		});
	}
	function forget() {
		sweep(d.cookie.split('; ').map(function (c) { return c.split('=')[0]; }), function (name) {
			var parts = location.hostname.split('.');
			var gone = name + '=;path=/;max-age=0';
			d.cookie = gone;
			for (; parts.length > 1; parts.shift()) d.cookie = gone + ';domain=.' + parts.join('.');
		});
		['sessionStorage', 'localStorage'].forEach(function (type) {
			/* Se il browser blocca l'archivio, la revoca deve comunque finire. */
			try {
				var store = window[type];
				sweep(Object.keys(store), function (name) { store.removeItem(name); });
			} catch (e) {}
		});
	}

	/* Carica ciò che la scelta attuale consente, nell'ordine della pagina. */
	function release() {
		var nodes = Array.from(d.querySelectorAll('[' + ATTR + ']'));
		C.held.forEach(function (n) { if (nodes.indexOf(n) < 0) nodes.push(n); });
		C.held = [];
		nodes.forEach(function (n) {
			var src = n.getAttribute(ATTR);
			if (!src) return;
			if (C.blocks(src)) {
				C.held.push(n);
				return;
			}
			if (n.fairconsentBox) {
				n.fairconsentBox.remove();
				n.fairconsentBox = null;
				n.style.display = n.fairconsentDisplay;
			}
			n.removeAttribute(ATTR);
			if (n.tagName !== 'SCRIPT' || n.type !== 'text/plain') {
				n[n.tagName === 'LINK' ? 'href' : 'src'] = src;
				return;
			}
			/* Uno script marcato text/plain dal server parte solo se ricreato. */
			var copy = d.createElement('script');
			Array.from(n.attributes).forEach(function (a) {
				if (a.name !== 'type' && a.name !== 'data-fairconsent-type') copy.setAttribute(a.name, a.value);
			});
			if (n.hasAttribute('data-fairconsent-type')) copy.type = n.getAttribute('data-fairconsent-type');
			copy.async = n.hasAttribute('async');
			copy.src = src;
			n.replaceWith(copy);
		});
		placeholders();
	}

	function placeholders() {
		d.querySelectorAll('iframe[' + ATTR + ']').forEach(function (n) {
			var s = C.blocks(n.getAttribute(ATTR));
			if (!s || (C.ads && s.k === 'adsense') || n.fairconsentBox || n.closest('noscript') || n.style.display === 'none' || n.width === '0') return;
			var cats = s.c.split(' ');
			var box = el('div', { 'class': 'fairconsent-placeholder' });
			shadow(box).appendChild(el('div', { 'class': 'box ph', lang: C.lang }, [
				el('p', { text: T.blocked.replace('%s', s.n).replace('%c', cats.map(function (c) { return T.cats[c][0]; }).join(', ')) }),
				el('button', {
					type: 'button', text: T.show, click: function () {
						var now = C.choice ? C.choice.c : [];
						save(OPTIONAL.filter(function (c) { return now.indexOf(c) > -1 || cats.indexOf(c) > -1; }), 'embed');
					}
				})
			]));
			n.fairconsentBox = box;
			n.fairconsentDisplay = n.style.display;
			n.style.display = 'none';
			n.parentNode.insertBefore(box, n);
		});
	}

	/* Per primo e senza passare il clic agli altri: page builder e scorrimenti morbidi lo prendono per un'ancora e portano la pagina in alto. */
	window.addEventListener('click', function (e) {
		/* Nei page builder si può scrivere solo l'indirizzo: basta che finisca con #fairconsent. */
		var link = e.target.closest && e.target.closest('[data-fairconsent-open],a[href$="#fairconsent"]');
		if (link && (link.hasAttribute('data-fairconsent-open') || link.hostname === location.hostname)) {
			e.preventDefault();
			e.stopImmediatePropagation();
			preferences();
		}
	}, true);

	/* «Nel footer del sito»: i link mancanti vanno accanto a quelli delle policy che il footer ha già. Se non ce ne sono resta la riga in fondo. */
	function address(href) {
		try {
			var u = new URL(href, location.href);
			return u.hostname.replace(/^www\./, '') + u.pathname.replace(/\/+$/, '') + u.search;
		} catch (e) { return ''; }
	}
	function siteFooter(a) {
		var f = a.closest('footer,[role=contentinfo],[class*=footer i],[id*=footer i]');
		return f && f !== d.body && !f.querySelector('main') && !a.closest('main,article,#wpadminbar,.fairconsent-footer') && a.getClientRects().length ? f : null;
	}
	/* L'elemento da ripetere: il link, oppure la voce di elenco o il blocco che contiene solo lui e ha accanto altri blocchi uguali con un link. */
	function entry(a) {
		var n = a, best = a, top = siteFooter(a);
		while (best.tagName !== 'LI' && n.parentNode !== top && n.parentNode.children.length === 1 && n.parentNode.textContent.trim() === n.textContent.trim()) {
			n = n.parentNode;
			if (n.tagName === 'LI' || Array.from(n.parentNode.children).some(function (s) { return s !== n && s.tagName === n.tagName && s.className === n.className && s.querySelector('a[href]'); })) best = n;
		}
		return best;
	}
	/* Molti page builder danno lo stile con l'id, che in una copia non si può ripetere: si riportano i valori. */
	var LOOKS = ['color', 'fontFamily', 'fontSize', 'fontWeight', 'fontStyle', 'lineHeight', 'letterSpacing', 'textTransform', 'textDecorationLine', 'display', 'opacity', 'backgroundColor', 'paddingTop', 'paddingRight', 'paddingBottom', 'paddingLeft', 'marginTop', 'marginRight', 'marginBottom', 'marginLeft'];
	function family(n) { return [n].concat(Array.from(n.querySelectorAll('*'))); }
	function addLink(like, after, href, text) {
		var item = entry(like), copy = item.cloneNode(true), before = item.previousSibling, sign = item.previousElementSibling;
		var old = family(item), now = family(copy), link = now[old.indexOf(like)];
		now.forEach(function (n) {
			n.removeAttribute('id');
			n.removeAttribute('aria-current');
			n.removeAttribute('onclick');
			Array.from(n.classList).forEach(function (c) { if (/current|active/i.test(c)) n.classList.remove(c); });
		});
		['target', 'title', 'aria-label', 'rel'].forEach(function (k) { link.removeAttribute(k); });
		link.setAttribute('href', href);
		if (href === '#fairconsent') link.setAttribute('data-fairconsent-open', '');
		/* Il testo nuovo va nel primo pezzo di testo, così icone e contenitori restano. */
		var texts = d.createTreeWalker(link, NodeFilter.SHOW_TEXT), t, done = false;
		while ((t = texts.nextNode())) {
			if (!t.nodeValue.trim()) continue;
			t.nodeValue = done ? '' : text;
			done = true;
		}
		if (!done) link.textContent = text;
		/* Ripete anche il separatore: testo tra i link, oppure un elemento con un solo segno. */
		var gap = before && before.nodeType === 3 && before.previousSibling ? before.nodeValue : '';
		var mark = sign && !sign.querySelector('a') && sign.tagName !== 'A' && /^\S{1,2}$/.test(sign.textContent.trim()) ? sign.cloneNode(true) : null;
		/* Link in linea senza un modello da seguire: un punto li tiene distinti. Flex e grid li distanziano da soli. */
		var beside = Array.from(item.parentNode.childNodes).some(function (n) { return n.nodeType === 3 && n.nodeValue.trim(); });
		if (item.tagName === 'A' && !gap.trim() && !mark && (beside || (item.parentNode.children.length === 1 && !/flex|grid/.test(getComputedStyle(item.parentNode).display)))) gap = ' · ';
		[d.createTextNode(gap || ' '), mark, mark && d.createTextNode(' '), copy].forEach(function (n) {
			if (!n) return;
			after.parentNode.insertBefore(n, after.nextSibling);
			after = n;
		});
		old.forEach(function (n, i) {
			if (!n.id) return;
			var a = getComputedStyle(n), b = getComputedStyle(now[i]);
			LOOKS.forEach(function (k) {
				/* shortcut: un margine auto si legge già in pixel; oltre 40 si considera tale, da rivedere se un footer usa davvero margini così ampi. */
				if (a[k] !== b[k] && !(/^margin/.test(k) && parseFloat(a[k]) > 40)) now[i].style[k] = a[k];
			});
		});
		return copy;
	}
	function useSiteFooter() {
		var row = d.querySelector('.fairconsent-footer');
		if (!row) return;
		var all = Array.from(d.querySelectorAll('a[href]')).filter(siteFooter);
		var wanted = [[C.policy, T.policy], [C.privacy, T.privacy]].filter(function (l) { return l[0]; });
		var has = function (href) { return all.filter(function (a) { return address(a.href) === address(href); }); };
		var found = wanted.reduce(function (list, l) { return list.concat(has(l[0])); }, []);
		var state = 'missing';
		if (found.length) {
			var missing = wanted.filter(function (l) { return !has(l[0]).length; });
			if (!all.some(function (a) { return a.matches('[data-fairconsent-open],a[href$="#fairconsent"]'); })) missing.push(['#fairconsent', T.prefs]);
			/* Si parte dall'ultimo della riga; come modello va meglio un link che non sia quello della pagina aperta. */
			var last = all.filter(function (a) { return found.indexOf(a) > -1; }).pop();
			var like = has(last.href).concat(found).filter(function (a) { return entry(a).parentNode === entry(last).parentNode && address(a.href) !== address(location.href); })[0] || last;
			var after = entry(last);
			missing.forEach(function (l) { after = addLink(like, after, l[0], l[1]); });
			row.remove();
			state = missing.length ? 'added' : 'complete';
		}
		/* Il pannello racconta cosa ha visto l'amministratore nella home. */
		if (C.nonce && C.footer.state !== undefined && C.footer.state !== state) fetch(C.ajax, { method: 'POST', credentials: 'same-origin', body: new URLSearchParams({ action: 'fairconsent_footer', _wpnonce: C.nonce, state: state }) }).catch(function () {});
	}

	/* Moduli che raccolgono dati senza una casella sulla privacy. */
	var DATA = 'input[type=email],input[type=tel],textarea';
	var SKIP = '[role=search],#commentform,.woocommerce-checkout,.woocommerce-cart-form,.woocommerce-form,.cart,#wpadminbar form';
	var BOX = '.fairconsent-privacy';
	function collecting() {
		return Array.from(d.forms).filter(function (f) {
			return f.querySelector(DATA) && !f.matches(SKIP) && !f.querySelector('input[type=password]');
		});
	}
	function aboutPrivacy(i) {
		var near = i.closest('label,p,li,[class*=field],[class*=group],[class*=acceptance]');
		var text = Array.from(i.labels).concat(near && i.form !== near && i.form.contains(near) ? near : []).map(function (n) { return n.textContent; }).join(' ') + ' ' + (i.getAttribute('aria-label') || '');
		return /privacy|informativa|dati personali|gdpr|personal data|data protection/i.test(text);
	}
	function lacking() {
		return collecting().filter(function (f) {
			return !Array.from(f.querySelectorAll('input[type=checkbox]')).some(function (i) { return !i.closest(BOX) && aboutPrivacy(i); });
		});
	}

	/* Quali dati chiedono i moduli, per la privacy policy: solo il tipo o l'etichetta dei campi, mai il contenuto. */
	function title(node) {
		if (!node) return '';
		var copy = node.cloneNode(true);
		copy.querySelectorAll('input,select,textarea,button,script,style,svg').forEach(function (n) { n.remove(); });
		return copy.textContent.replace(/\([^)]*\)/g, ' ').replace(/[*<>]/g, ' ').replace(/\s+/g, ' ').replace(/[\s:]+$/, '').trim().slice(0, 80);
	}
	function asks(i) {
		var type = i.type;
		if (/^(hidden|submit|button|image|reset)$/.test(type) || i.closest(BOX) || /captcha|honeypot|(^|_)hp(_|$)/i.test(i.name + ' ' + i.id + ' ' + i.className)) return [];
		/* Trappole per lo spam; i menu a tendina invece possono essere nascosti da un componente grafico. */
		if (i.tagName !== 'SELECT' && (i.tabIndex < 0 || i.closest('[aria-hidden=true]'))) return [];
		var known = { email: '@email', tel: '@phone', url: '@url', file: '@file', textarea: '@message' }[type];
		if (known) return [known];
		var label = title(i.labels[0]) || title(d.getElementById(i.getAttribute('aria-labelledby'))) || (i.getAttribute('aria-label') || i.placeholder || '').trim().slice(0, 80);
		/* «Inserisci il tuo nome» chiede il nome: conta ciò che segue. */
		var bare = label.replace(/^(inserisci|scrivi|enter|type) (qui )?(il tuo|la tua|i tuoi|le tue|your) /i, '');
		if (bare !== label) label = bare.charAt(0).toUpperCase() + bare.slice(1).replace(/[\s:*.…]+$/, '');
		if (type === 'checkbox' || type === 'radio') {
			if (type === 'checkbox' && aboutPrivacy(i)) return [];
			var group = i.closest('fieldset,[role=group],[role=radiogroup],[class*=group]');
			var head = group && i.form.contains(group) && group !== i.form && (group.querySelector('legend') || Array.from(group.querySelectorAll('label')).find(function (l) { return !l.control; }));
			return [title(head) || label || '@other'];
		}
		var name = i.name + ' ' + i.autocomplete, out = [];
		if (/^(indirizzo (di )?)?e-?mail\b/i.test(label)) return ['@email'];
		if (/^(numero di )?(telefono|cellulare)\b|^(phone|mobile)\b/i.test(label)) return ['@phone'];
		if (/^(messaggio|message)$/i.test(label)) return ['@message'];
		if (/^(il tuo |your )?(nome|name|first name|full name)( e cognome| completo)?$/i.test(label) || /first_?name|given-name|full_?name|your-name/i.test(name)) out.push('@name');
		if (/cognome|surname|last name/i.test(label) || /last_?name|family-name/i.test(name)) out.push('@surname');
		return out.length ? out : [label || '@other'];
	}
	function fields() {
		var all = [];
		collecting().forEach(function (f) {
			var own = [].concat.apply([], Array.from(f.elements).filter(function (i) { return i.matches('input,select,textarea'); }).map(asks));
			/* Solo email, ed eventualmente il nome: è un'iscrizione, non una richiesta. */
			if (own.indexOf('@email') > -1 && own.every(function (x) { return /^@(email|name|surname)$/.test(x); })) own = ['@newsletter'];
			all = all.concat(own);
		});
		return all.filter(function (x, n) { return all.indexOf(x) === n; }).slice(0, 40);
	}
	function boxes() {
		if (!C.box) return;
		lacking().forEach(function (f) {
			var node = f.querySelector('[type=submit],button:not([type])');
			if (!node || f.querySelector(BOX)) return;
			/* Si risale dal pulsante fino al blocco che sta accanto ai campi. */
			while (node.parentNode !== f && !node.parentNode.querySelector(DATA)) node = node.parentNode;
			var label = el('label', { style: 'display:flex;gap:8px;align-items:baseline;margin:0' });
			var text = T.read.split('%s');
			label.appendChild(el('input', { type: 'checkbox', required: '', name: 'fairconsent_privacy', value: '1', style: 'flex:none;width:auto;margin:0' }));
			label.appendChild(el('span', {}, [d.createTextNode(text[0]), el('a', { href: C.privacy, target: '_blank', rel: 'noopener', text: T.privacy }), d.createTextNode(text[1])]));
			var side = getComputedStyle(node).paddingLeft;
			var box = el('div', { 'class': 'fairconsent-privacy', lang: C.lang, style: 'flex:0 0 100%;width:100%;box-sizing:border-box;margin:0 0 12px;padding:0 ' + side }, [label]);
			var row = getComputedStyle(node.parentNode);
			/* Campo e pulsante sulla stessa riga: la casella va sotto, non in mezzo. */
			if (node.parentNode !== f && /flex/.test(row.display) && row.flexWrap === 'nowrap' && !/column/.test(row.flexDirection)) node.parentNode.after(box);
			else node.before(box);
		});
	}
	/* Molti plugin per moduli disattivano i controlli del browser e inviano da soli: ci si mette prima di loro. */
	function guardForm(e) {
		var button = e.type === 'click' && e.target.closest && e.target.closest('[type=submit],button:not([type])');
		var f = button ? button.form : e.type === 'submit' && e.target;
		var input = f && (f.noValidate || !button) && f.querySelector(BOX + ' input');
		if (!input || input.checked) return;
		e.preventDefault();
		e.stopImmediatePropagation();
		input.reportValidity();
	}
	w.addEventListener('submit', guardForm, true);
	w.addEventListener('click', guardForm, true);

	/* Contenuti aggiunti dopo il caricamento, per esempio dai page builder. */
	var timer;
	new MutationObserver(function () {
		clearTimeout(timer);
		timer = setTimeout(function () {
			placeholders();
			boxes();
			if (!C.choice && !root.querySelector('.banner,dialog')) idle();
		}, 100);
	}).observe(d.body, { childList: true, subtree: true });

	/* Solo per gli amministratori: segnala i servizi caricati da script, che il server non può vedere. */
	if (C.nonce) setTimeout(function () {
		var found = C.svc.filter(function (s) { return s.seen && !s.on; }).map(function (s) { return s.k; });
		var hosts = C.others.map(function (o) {
			var url;
			try { url = new URL(o[1], location.href); } catch (e) { return ''; }
			/* Un link può essere altro, per esempio un'icona: contano solo i fogli di stile. */
			if (!/^https?:$/.test(url.protocol) || (o[0] && o[0].tagName === 'LINK' && !/stylesheet/i.test(o[0].rel) && o[0].as !== 'style')) return '';
			return url.hostname;
		}).filter(function (h, i, all) { return h && h !== location.hostname && all.indexOf(h) === i; });
		var forms = lacking().length, data = JSON.stringify(fields());
		var fresh = found.length || hosts.length || forms !== C.forms || data !== JSON.stringify(C.fields);
		var body = new URLSearchParams({ action: 'fairconsent_seen', _wpnonce: C.nonce, found: found.join(','), hosts: hosts.join(','), forms: forms, fields: data, lang: C.lang, path: C.path });
		/* Durante la scansione salva il pannello, una pagina alla volta. */
		if (w.name === 'fairconsent-scan' && w.parent !== w) w.parent.postMessage({ fairconsent: fresh ? body.toString() : '' }, new URL(C.ajax, location.href).origin);
		else if (fresh) fetch(C.ajax, { method: 'POST', credentials: 'same-origin', body: body }).catch(function () {});
	}, 4000);

	if (!C.preview && pending()) send(pending(), true);
	release();
	boxes();
	if (C.footer) useSiteFooter();
	idle();
	if (A) {
		var early = A.news;
		A.tell = news;
		if (early) early.forEach(function (n) { news(n[0], n[1]); });
	}
})(window, document);
