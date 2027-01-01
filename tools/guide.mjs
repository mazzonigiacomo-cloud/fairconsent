// Controlla che la guida del pannello (guide-it.txt, guide-en.txt) segua il plugin. Lo esegue anche release.mjs.
// Uso: node tools/guide.mjs [--guida-ok]   --guida-ok: il pannello è cambiato ma la guida non ne risente.
import { execFileSync } from 'node:child_process';
import { readFileSync, readdirSync } from 'node:fs';

const DIR = 'fairconsent';
const PANEL = ['admin-page', 'admin', 'ads', 'strings'].map((f) => `${DIR}/inc/${f}.php`);
const GUIDES = { it: `${DIR}/guide-it.txt`, en: `${DIR}/guide-en.txt` };
const git = (...args) => execFileSync('git', args, { encoding: 'utf8' }).trim();
const plain = (s) => s.replace(/’|\\'/g, "'").replace(/\\"/g, '"');
const problems = [];

// Ogni nome citato tra virgolette deve esistere nel plugin: se un pulsante cambia nome, la guida va corretta.
const php = readdirSync(`${DIR}/inc`).map((f) => readFileSync(`${DIR}/inc/${f}`, 'utf8')).join('\n');
const known = { it: plain(php + readFileSync(`${DIR}/languages/fairconsent-it_IT.po`, 'utf8')), en: plain(php) };
const text = {};
for (const [lang, file] of Object.entries(GUIDES)) {
	text[lang] = readFileSync(file, 'utf8');
	for (const [, name] of text[lang].matchAll(lang === 'it' ? /«([^»]+)»/g : /“([^”]+)”/g)) {
		if (!known[lang].includes(plain(name))) problems.push(`${file}: nel plugin non c'è «${name}».`);
	}
}

// Le due lingue devono avere la stessa struttura.
const shape = (s) => s.split(/\r?\n/).map((l) => (l.match(/^(#+|-|\d+\.|\{\w+\})/) || [l ? 'p' : ''])[0]).join('|');
if (shape(text.it) !== shape(text.en)) problems.push('Le guide in italiano e in inglese non hanno la stessa struttura.');

// Dall'ultima versione pubblicata: pannello cambiato, guida no.
const tag = git('describe', '--tags', '--abbrev=0');
const changed = git('diff', '--name-only', tag).split('\n');
const panel = PANEL.filter((f) => changed.includes(f));
const guides = Object.values(GUIDES).filter((f) => changed.includes(f) || !git('ls-tree', '--name-only', tag, f));
if (guides.length === 1) problems.push(`È cambiata solo ${guides[0]}: aggiorna anche l'altra lingua.`);
if (panel.length && !guides.length && !process.argv.includes('--guida-ok')) {
	problems.push(`Dalla ${tag} è cambiato il pannello (${panel.join(', ')}) ma non la guida. Aggiornala, oppure aggiungi --guida-ok se non serve.`);
}

if (problems.length) { console.error(problems.join('\n')); process.exit(1); }
console.log('Guida allineata al plugin.');
