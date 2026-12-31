// Crea dist-lite/ con la versione per WordPress.org: lo stesso plugin senza aggiornamenti da GitHub.
// Uso: node tools/lite.mjs   (non pubblica nulla)
import { execFileSync } from 'node:child_process';
import { cpSync, mkdirSync, readFileSync, rmSync, writeFileSync } from 'node:fs';
import { resolve } from 'node:path';

const fail = (message) => { console.error(message); process.exit(1); };
const run = (cmd, ...args) => execFileSync(cmd, args, { encoding: 'utf8' }).trim();
if (run('git', 'status', '--porcelain', 'fairconsent', 'tools')) fail('Ci sono modifiche non salvate in un commit.');

const out = 'dist-lite/fairconsent';
rmSync('dist-lite', { recursive: true, force: true });
mkdirSync('dist-lite');
cpSync('fairconsent', out, { recursive: true });
rmSync(`${out}/inc/updater.php`);
cpSync('tools/lite/readme.txt', `${out}/readme.txt`);

function edit(file, changes) {
	let code = readFileSync(`${out}/${file}`, 'utf8');
	for (const [from, to] of changes) {
		if (code.split(from).length !== 2) fail(`${file}: atteso una volta sola: ${from}`);
		code = code.replace(from, () => to);
	}
	writeFileSync(`${out}/${file}`, code);
}
edit('fairconsent.php', [
	[' * Update URI: https://github.com/mazzonigiacomo-cloud/fairconsent\n', ''],
	["const FAIRCONSENT_REPO        = 'https://github.com/mazzonigiacomo-cloud/fairconsent';\n", ''],
	[", 'admin-page', 'updater' )", ", 'admin-page' )"],
]);

const version = readFileSync(`${out}/fairconsent.php`, 'utf8').match(/^ \* Version: (\S+)/m)[1];
const readme = readFileSync(`${out}/readme.txt`, 'utf8');
if (!readme.includes(`Stable tag: ${version}`) || !readme.includes(`= ${version} =`)) fail(`readme.txt non riporta la versione ${version}.`);
if (!readme.includes(`Tested up to: ${readFileSync('tools/tested.txt', 'utf8').trim()}`)) fail('readme.txt e tools/tested.txt non coincidono.');
run('git', '-c', 'core.autocrlf=false', 'archive', '--format=zip', '--prefix=fairconsent/', '-o', 'dist-lite/fairconsent.zip', tree());
console.log(`Pronta la Lite ${version} in dist-lite/`);

/** Un albero git della cartella preparata: lo zip esce senza strumenti esterni. */
function tree() {
	const env = { ...process.env, GIT_INDEX_FILE: resolve('dist-lite/index') };
	execFileSync('git', ['-c', 'core.autocrlf=false', '--work-tree', out, 'add', '-A', '-f', '.'], { env });
	const id = execFileSync('git', ['write-tree'], { env, encoding: 'utf8' }).trim();
	rmSync('dist-lite/index');
	return id;
}
