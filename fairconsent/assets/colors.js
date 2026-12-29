/* Legge dalla pagina i colori principali e gli angoli dei pulsanti del sito. Caricato solo per gli amministratori. */
(function (w, d) {
	if (!w.fairconsent) return;
	var ctx = d.createElement('canvas').getContext('2d', { willReadFrequently: true });

	/* Il canvas converte qualsiasi formato CSS (oklch, color-mix...); null se trasparente. */
	function rgb(css) {
		ctx.clearRect(0, 0, 1, 1);
		ctx.fillStyle = 'rgba(0,0,0,0)';
		ctx.fillStyle = css;
		ctx.fillRect(0, 0, 1, 1);
		var p = ctx.getImageData(0, 0, 1, 1).data;
		return p[3] > 200 ? [p[0], p[1], p[2]] : null;
	}
	function hex(c) { return '#' + c.map(function (v) { return ('0' + v.toString(16)).slice(-2); }).join(''); }
	function vivid(c) { return (Math.max.apply(0, c) - Math.min.apply(0, c)) / 255; }

	var BUTTONS = 'button,[type=submit],[role=button],a[class*=button],a[class*=btn],.bricks-button';

	/* Conta i valori letti dagli elementi visibili del sito e restituisce il più votato. */
	function top(selector, read) {
		var score = {}, best = '';
		d.querySelectorAll(selector).forEach(function (n) {
			if (n.closest('#wpadminbar,#fairconsent,.fairconsent-footer') || !n.getClientRects().length) return;
			var vote = read(n);
			if (!vote) return;
			score[vote[0]] = (score[vote[0]] || 0) + vote[1];
			if (!best || score[vote[0]] > score[best]) best = vote[0];
		});
		return best;
	}

	/* Preferenza per i colori vivaci: sono di solito quelli del marchio. */
	function color(property) {
		return function (n) {
			var c = rgb(getComputedStyle(n)[property]);
			return c && [hex(c), 0.2 + vivid(c)];
		};
	}

	/* I quattro angoli in px, massimo 50: oltre, un pulsante è comunque una pillola. */
	function corners(accent) {
		return top(BUTTONS, function (n) {
			var s = getComputedStyle(n), c = rgb(s.backgroundColor);
			if (!c || hex(c) !== accent) return null;
			return [['TopLeft', 'TopRight', 'BottomRight', 'BottomLeft'].map(function (k) {
				var v = s['border' + k + 'Radius'].split(' ')[0];
				var px = parseFloat(v) * (v.slice(-1) === '%' ? n.offsetHeight / 100 : 1);
				return Math.min(50, Math.round(px) || 0) + 'px';
			}).join(' '), 1];
		});
	}

	w.fairconsent.detect = function () {
		var body = getComputedStyle(d.body);
		var bg = rgb(body.backgroundColor) || rgb(getComputedStyle(d.documentElement).backgroundColor) || [255, 255, 255];
		var fg = rgb(body.color) || [26, 26, 26];
		var accent = top(BUTTONS, color('backgroundColor')) || top('a', color('color')) || hex(fg);
		return {
			accent: accent,
			bg: hex(bg),
			fg: hex(fg),
			corners: corners(accent)
		};
	};
})(window, document);
