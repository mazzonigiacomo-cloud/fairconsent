// Crea in tools/lite/assets/ le immagini per la pagina su WordPress.org, con dati finti.
// Uso: node tools/lite.mjs, poi node tools/lite/shots.mjs
import { execFileSync, spawn } from 'node:child_process';
import { copyFileSync, readFileSync } from 'node:fs';
import { chromium } from 'playwright-core';

const PORT = 9404, HOME = `http://127.0.0.1:${PORT}`, OUT = 'tools/lite/assets';
const win = process.platform === 'win32';
const server = spawn(`npx -y @wp-playground/cli@3.1.73 server --port=${PORT} --mount-dir ./dist-lite/fairconsent /wordpress/wp-content/plugins/fairconsent --blueprint=tools/lite/shots.json`, { shell: true, stdio: 'ignore', detached: !win });
const browser = await chromium.launch({ channel: 'chrome' });
let code = 0;
try {
	const svg = readFileSync('fairconsent/assets/icon.svg', 'utf8');
	copyFileSync('fairconsent/assets/icon.svg', `${OUT}/icon.svg`);
	const draw = async (name, width, height, scale, html) => {
		const page = await (await browser.newContext({ viewport: { width, height }, deviceScaleFactor: scale })).newPage();
		await page.setContent(`<style>*{margin:0;box-sizing:border-box}body{width:${width}px;height:${height}px;overflow:hidden;font-family:"Segoe UI",Arial,sans-serif}svg{display:block}</style>${html}`);
		await page.screenshot({ path: `${OUT}/${name}`, omitBackground: true });
		await page.context().close();
	};
	const icon = `<div style="width:128px;height:128px">${svg.replace('<svg', '<svg width="128" height="128"')}</div>`;
	const cover = `<div style="display:flex;align-items:center;gap:36px;height:250px;padding:0 64px;background:#f6f3ec;color:#1f2937"><div style="flex:none">${svg.replace('<svg', '<svg width="120" height="120"')}</div><div><div style="font-size:50px;font-weight:700;line-height:1.1">FairConsent</div><div style="font-size:21px;line-height:1.4;margin-top:10px">Cookie banner, consent log and policy drafts.<br>The log stays in your own database.</div></div></div>`;
	await draw('icon-128x128.png', 128, 128, 1, icon);
	await draw('icon-256x256.png', 128, 128, 2, icon);
	await draw('banner-772x250.png', 772, 250, 1, cover);
	await draw('banner-1544x500.png', 772, 250, 2, cover);

	let up = false;
	for (let i = 0; i < 90 && !up; i++) {
		up = await fetch(HOME).then((r) => r.text()).then((t) => t.includes('Olive Hill') && t.includes('data-fairconsent-src')).catch(() => false);
		if (!up) await new Promise((r) => setTimeout(r, 1000));
	}
	if (!up) throw new Error('Il WordPress di prova non è partito.');
	const context = await browser.newContext({ viewport: { width: 1280, height: 800 } });
	await context.route((u) => u.hostname !== '127.0.0.1', (r) => r.abort());
	const page = await context.newPage();
	const errors = [];
	page.on('pageerror', (e) => errors.push(e.message));
	const shot = async (n) => { await page.waitForTimeout(700); await page.screenshot({ path: `${OUT}/screenshot-${n}.png` }); };
	await page.goto(HOME);
	await shot(1);
	await page.getByRole('button', { name: 'Customise', exact: true }).click();
	await shot(2);
	await page.getByRole('button', { name: 'Reject all', exact: true }).click();
	await page.waitForTimeout(500);
	await page.getByRole('button', { name: 'Allow and show' }).scrollIntoViewIfNeeded();
	await shot(3);
	await page.goto(HOME + '/cookie-policy/');
	await shot(4);
	await page.goto(HOME + '/wp-login.php');
	if (await page.locator('#user_login').count()) { await page.fill('#user_login', 'admin'); await page.fill('#user_pass', 'password'); await page.click('#wp-submit'); await page.waitForURL('**/wp-admin/**'); }
	for (const [n, tab] of [[5, 'panoramica'], [6, 'banner'], [7, 'servizi'], [8, 'registro']]) {
		await page.goto('about:blank');
		await page.goto(`${HOME}/wp-admin/options-general.php?page=fairconsent#fc-${tab}`);
		if (tab === 'banner') await page.waitForTimeout(4000);
		await shot(n);
	}
	if (errors.length) throw new Error('Errori JavaScript: ' + [...new Set(errors)].join(' | '));
	console.log('Immagini create');
} catch (e) { code = 1; console.error(e.message); } finally {
	await browser.close();
	try { win ? execFileSync('taskkill', ['/PID', String(server.pid), '/T', '/F'], { stdio: 'ignore' }) : process.kill(-server.pid); } catch { /* già chiuso */ }
}
process.exit(code);
