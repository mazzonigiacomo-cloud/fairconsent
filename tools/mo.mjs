// Compila languages/*.po in .mo e controlla che ogni testo del codice abbia la traduzione.
// Uso: node tools/mo.mjs [cartella del plugin] [dominio]
import { readFileSync, readdirSync, writeFileSync } from 'node:fs';

const [dir = 'fairconsent', domain = 'fairconsent'] = process.argv.slice(2);
const text = (s) => JSON.parse(`"${s}"`);

function parse(po) {
	const out = new Map();
	for (const block of po.split(/\r?\n\r?\n/)) {
		const get = (name) => {
			const m = block.match(new RegExp(`^${name.replace(/[[\]]/g, '\\$&')} ((?:"(?:[^"\\\\]|\\\\.)*"\\s*)+)`, 'm'));
			return m && [...m[1].matchAll(/"((?:[^"\\]|\\.)*)"/g)].map((x) => text(x[1])).join('');
		};
		const id = get('msgid');
		if (id === null) continue;
		const plural = get('msgid_plural');
		out.set(plural === null ? id : `${id}\0${plural}`, plural === null ? get('msgstr') : `${get('msgstr[0]')}\0${get('msgstr[1]')}`);
	}
	return out;
}

function compile(map) {
	const rows = [...map].map(([k, v]) => [Buffer.from(k), Buffer.from(v)]).sort((a, b) => Buffer.compare(a[0], b[0]));
	const head = Buffer.alloc(28 + rows.length * 16);
	[0x950412de, 0, rows.length, 28, 28 + rows.length * 8, 0, 28 + rows.length * 16].forEach((n, i) => head.writeUInt32LE(n, i * 4));
	const body = [];
	let at = head.length;
	for (const side of [0, 1]) rows.forEach((row, i) => {
		head.writeUInt32LE(row[side].length, 28 + side * rows.length * 8 + i * 8);
		head.writeUInt32LE(at, 32 + side * rows.length * 8 + i * 8);
		body.push(row[side], Buffer.from([0]));
		at += row[side].length + 1;
	});
	return Buffer.concat([head, ...body]);
}

const used = new Set();
for (const file of readdirSync(dir, { recursive: true }).filter((f) => f.endsWith('.php'))) {
	const code = readFileSync(`${dir}/${file}`, 'utf8');
	const str = "'((?:[^'\\\\]|\\\\.)*)'";
	const php = (s) => s.replace(/\\(['\\])/g, '$1');
	for (const m of code.matchAll(new RegExp(`(?:__|_e)\\( ${str}, '${domain}'`, 'g'))) used.add(php(m[1]));
	for (const m of code.matchAll(new RegExp(`_n\\( ${str}, ${str}`, 'g'))) used.add(`${php(m[1])}\0${php(m[2])}`);
	const header = code.match(/^ \* Description: (.+?)\r?$/m);
	if (header) used.add(header[1]);
}
for (const file of readdirSync(`${dir}/languages`).filter((f) => f.endsWith('.po'))) {
	const map = parse(readFileSync(`${dir}/languages/${file}`, 'utf8'));
	const wrong = [...[...used].filter((s) => !map.get(s)).map((s) => `manca: ${s}`), ...[...map.keys()].filter((s) => s && !used.has(s)).map((s) => `non usato: ${s}`)];
	if (wrong.length) { console.error(`${file}\n${wrong.join('\n')}`); process.exit(1); }
	writeFileSync(`${dir}/languages/${file.replace(/po$/, 'mo')}`, compile(map));
	console.log(`${file}: ${map.size - 1} testi`);
}
