// Crea dist/ con zip, update.json e note. Con --publish crea anche la release su GitHub.
// Uso: node tools/release.mjs [--publish] [--guida-ok]
import { execFileSync } from 'node:child_process';
import { mkdirSync, readFileSync, rmSync, writeFileSync } from 'node:fs';

const run = (cmd, ...args) => execFileSync(cmd, args, { encoding: 'utf8' }).trim();
const fail = (message) => { console.error(message); process.exit(1); };

// Si legge dal commit, non dai file: lo zip contiene esattamente ciò che si verifica qui.
if (run('git', 'status', '--porcelain')) fail('Ci sono modifiche non salvate in un commit.');
// Anche la guida del pannello deve essere al passo: si confronta con l'ultima versione pubblicata.
run('git', 'fetch', '--tags', '--quiet', 'origin');
try {
	execFileSync('node', ['tools/guide.mjs', ...process.argv.slice(2)], { stdio: 'inherit' });
} catch { process.exit(1); }
const main = readFileSync('fairconsent/fairconsent.php', 'utf8');
const changelog = readFileSync('fairconsent/CHANGELOG.md', 'utf8');
const header = (name) => main.match(new RegExp(`^ \\* ${name}: (.+?)\\r?$`, 'm'))[1];

const version = header('Version');
if (!main.includes(`FAIRCONSENT_VERSION     = '${version}'`)) fail('Version e FAIRCONSENT_VERSION non coincidono.');
const notes = changelog.split(/^(?=## )/m).find((part) => part.startsWith(`## ${version} `));
if (!notes) fail(`Manca la versione ${version} in CHANGELOG.md.`);

rmSync('dist', { recursive: true, force: true });
mkdirSync('dist');
run('git', 'archive', '--format=zip', '--prefix=fairconsent/', '-o', 'dist/fairconsent.zip', 'HEAD:fairconsent');
writeFileSync('dist/notes.md', notes);
writeFileSync('dist/update.json', JSON.stringify({
	version,
	requires: header('Requires at least'),
	requires_php: header('Requires PHP'),
	tested: readFileSync('tools/tested.txt', 'utf8').trim(),
	changelog,
}, null, 2));
console.log(`Pronta la versione ${version} in dist/`);

if (process.argv.includes('--publish')) {
	run('git', 'push', 'origin', 'HEAD');
	console.log(run('gh', 'release', 'create', `v${version}`, 'dist/fairconsent.zip', 'dist/update.json', '--target', run('git', 'rev-parse', 'HEAD'), '--title', `v${version}`, '--notes-file', 'dist/notes.md'));
}
