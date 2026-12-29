/* Legge dalla pagina i colori principali del sito. Caricato solo per gli amministratori. */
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

	/* Il colore più usato, con preferenza per quelli vivaci: sono di solito quelli del marchio. */
	function main(selector, property) {
		var score = {}, best = null;
		d.querySelectorAll(selector).forEach(function (n) {
			if (n.closest('#wpadminbar,#fairconsent,.fairconsent-footer') || !n.getClientRects().length) return;
			var c = rgb(getComputedStyle(n)[property]);
			if (!c) return;
			var k = hex(c);
			score[k] = (score[k] || 0) + 0.2 + vivid(c);
			if (!best || score[k] > score[best]) best = k;
		});
		return best;
	}

	w.fairconsent.detect = function () {
		var body = getComputedStyle(d.body);
		var bg = rgb(body.backgroundColor) || rgb(getComputedStyle(d.documentElement).backgroundColor) || [255, 255, 255];
		var fg = rgb(body.color) || [26, 26, 26];
		return {
			accent: main('button,[type=submit],[role=button],a[class*=button],a[class*=btn]', 'backgroundColor') || main('a', 'color') || hex(fg),
			bg: hex(bg),
			fg: hex(fg)
		};
	};
})(window, document);
