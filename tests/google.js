// Imita il messaggio di Google come osservato dal vero: stesse chiamate, stessi eventi __tcfapi, stesso ordine.
(function () {
	var MODE = '@@', PUB = /unpublished/.test(MODE);
	if (PUB) return; // Messaggio non pubblicato: lo script arriva e non succede altro.
	var G = window.googlefc = window.googlefc || {}, heard = [], box;
	window.messaggi = window.messaggi || 0;
	function saved() { var m = document.cookie.match(/FCCDCF=([^;]*)/); return m ? m[1].split('.').filter(Boolean) : null; }
	function data(status, yes) {
		var p = {}, v = {};
		(yes || []).forEach(function (n) { if (n === 'v') v[755] = true; else p[n] = true; });
		return { gdprApplies: MODE !== 'outside', eventStatus: status, cmpId: 300, tcString: yes ? 'x' : '', purpose: yes && { consents: p }, vendor: yes && { consents: v } };
	}
	function tell(d) { heard.forEach(function (f) { f(d, true); }); }
	window.__tcfapi = function (command, version, callback) {
		if (command !== 'addEventListener') return;
		heard.push(callback);
		callback(data(null), true);
	};
	function show() {
		if (box) return;
		window.messaggi++;
		box = document.createElement('div');
		box.id = 'messaggio-google';
		box.style.cssText = 'position:fixed;inset:0;z-index:2147483645;background:#fff';
		[['Acconsento', '1.2.3.4.5.6.7.8.9.10.11.v'], ['Non acconsento', ''], ['Solo scopo 1 e 7', '1.7.v'], ['Senza scopo 1', '2.3.4.v'], ['Senza Google', '1.2.3']].forEach(function (b) {
			var n = document.createElement('button');
			n.textContent = b[0];
			n.onclick = function () {
				document.cookie = 'FCCDCF=' + (b[1] || '.') + ';path=/;max-age=9999';
				box.remove(); box = null;
				tell(data('useractioncomplete', b[1].split('.').filter(Boolean)));
			};
			box.append(n);
		});
		document.body.append(box);
		tell(data('cmpuishown', saved()));
	}
	G.showRevocationMessage = function () { document.cookie = 'FCCDCF=;path=/;max-age=0'; show(); };
	G.getGoogleConsentModeValues = function () { return { adStoragePurposeConsentStatus: MODE === 'conflict' ? 2 : 4 }; };
	var answer;
	(G.controlledMessagingFunction || function (m) { m.proceed(true); })({ proceed: function (ok) { answer = ok; } });
	if (answer === false) MODE = 'outside';
	(G.callbackQueue || []).forEach(function (o) { Object.keys(o).forEach(function (k) { if (k !== 'CONSENT_DATA_READY') o[k](); }); });
	setTimeout(function () {
		if (MODE === 'outside') return;
		if (saved()) tell(data('tcloaded', saved())); else show();
	}, MODE === 'slow' ? 3500 : 200);
})();
