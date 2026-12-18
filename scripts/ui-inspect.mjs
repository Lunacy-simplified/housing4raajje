#!/usr/bin/env node
/**
 * Live UI inspection for the Slate redesign.
 *
 * Usage:
 *   node scripts/ui-inspect.mjs <email> <password> <path> <out.png> [width] [height]
 *
 * Example:
 *   node scripts/ui-inspect.mjs owner@h4r.local SecretOwner123! /owner /tmp/h4r-shots/owner.png 1440 1000
 *
 * It launches ungoogled-chromium with a throwaway profile, signs in through the
 * real login form, navigates to the path, writes the screenshot, and saves the
 * rendered DOM beside it as <out>.html.
 */
import { spawn } from 'node:child_process';
import { mkdirSync, readFileSync, writeFileSync } from 'node:fs';
import { setTimeout as sleep } from 'node:timers/promises';

const [email, password, path = '/', out = '/tmp/h4r-shots/page.png', width = '1440', height = '1000'] = process.argv.slice(2);
const port = 9333 + Math.floor(Math.random() * 200);
const base = `http://127.0.0.1:${port}`;
const profile = `/tmp/h4r-prof-${process.pid}`;
const shotsDir = '/tmp/h4r-shots';
mkdirSync(shotsDir, { recursive: true });

const browser = spawn('/usr/bin/ungoogled-chromium', [
    '--headless=new',
    '--no-sandbox',
    '--disable-gpu',
    '--hide-scrollbars',
    `--remote-debugging-port=${port}`,
    `--user-data-dir=${profile}`,
    `--window-size=${width},${height}`,
    'about:blank',
], { stdio: 'ignore' });

async function waitForCdp() {
    for (let i = 0; i < 100; i++) {
        try {
            const res = await fetch(`${base}/json/list`);
            if (res.ok) return await res.json();
        } catch {
            // browser is still starting
        }
        await sleep(100);
    }
    throw new Error('Chromium did not expose the debugging port');
}

const targets = await waitForCdp();
const target = targets.find((t) => t.type === 'page');
const ws = new WebSocket(target.webSocketDebuggerUrl);
let nextId = 0;
const pending = new Map();

const send = (method, params = {}) => new Promise((resolve, reject) => {
    const id = ++nextId;
    pending.set(id, { resolve, reject });
    ws.send(JSON.stringify({ id, method, params }));
});

ws.onmessage = (event) => {
    const message = JSON.parse(event.data);
    if (!message.id || !pending.has(message.id)) return;
    const { resolve, reject } = pending.get(message.id);
    pending.delete(message.id);
    message.error ? reject(new Error(JSON.stringify(message.error))) : resolve(message.result);
};
await new Promise((resolve) => { ws.onopen = resolve; });

try {
    await send('Page.enable');
    await send('Runtime.enable');
    await send('Emulation.setDeviceMetricsOverride', {
        width: Number(width), height: Number(height), deviceScaleFactor: 1, mobile: false,
    });

    await send('Page.navigate', { url: 'http://localhost:8000/login' });
    await sleep(1200);

    const tokenResult = await send('Runtime.evaluate', {
        expression: 'document.querySelector(\'input[name="_token"]\').value',
        returnByValue: true,
    });
    const token = tokenResult.result.value;
    if (!token) throw new Error('Login form has no CSRF token');

    const login = await send('Runtime.evaluate', {
        expression: `(async () => {
            const body = new URLSearchParams();
            body.set('_token', ${JSON.stringify(token)});
            body.set('email', ${JSON.stringify(email)});
            body.set('password', ${JSON.stringify(password)});
            const res = await fetch('http://localhost:8000/login', { method: 'POST', body, redirect: 'follow' });
            return res.status;
        })()`,
        awaitPromise: true,
        returnByValue: true,
    });
    console.log(`login status ${login.result.value}`);

    // Admin and branch-manager logins are forced through email MFA. This stack
    // uses MAIL_MAILER=log locally, so read the newest code from the log; fall
    // back to Mailpit if the app has been switched to SMTP.
    // The login POST is a fetch, so open /mfa to reveal whether this account is
    // mid-login. Signed-in non-MFA roles are redirected from /mfa to their home.
    await send('Page.navigate', { url: 'http://localhost:8000/mfa' });
    await sleep(700);
    const afterLogin = await send('Runtime.evaluate', { expression: 'location.pathname', returnByValue: true });
    if (afterLogin.result.value === '/mfa') {
        let code = null;
        for (let i = 0; i < 40 && !code; i++) {
            try {
                const log = readFileSync('storage/logs/laravel.log', 'utf8');
                code = [...log.matchAll(/code is:\s*(\d{6})/gi)].at(-1)?.[1] ?? null;
            } catch {
                // log not written yet
            }
            if (!code) {
                try {
                    const list = await (await fetch('http://localhost:8025/api/v1/messages?limit=5')).json();
                    for (const message of list.messages ?? []) {
                        const detail = await (await fetch(`http://localhost:8025/api/v1/message/${message.ID}`)).json();
                        const text = `${detail.Text ?? ''}\n${detail.HTML ?? ''}`;
                        code = text.match(/code is:\s*(\d{6})/i)?.[1] ?? text.match(/\b(\d{6})\b/)?.[1] ?? null;
                        if (code) break;
                    }
                } catch {
                    // Mailpit is not running
                }
            }
            if (!code) await sleep(250);
        }
        if (!code) throw new Error('No MFA code arrived in the log or Mailpit');

        const mfa = await send('Runtime.evaluate', {
            expression: `(async () => {
                const body = new URLSearchParams();
                body.set('_token', document.querySelector('input[name="_token"]').value);
                body.set('code', ${JSON.stringify(code)});
                const res = await fetch(location.href, { method: 'POST', body, redirect: 'follow' });
                return res.status;
            })()`,
            awaitPromise: true,
            returnByValue: true,
        });
        console.log(`mfa status ${mfa.result.value}`);
    }

    await send('Page.navigate', { url: `http://localhost:8000${path}` });
    await sleep(1400);

    const html = await send('Runtime.evaluate', {
        expression: 'document.documentElement.outerHTML',
        returnByValue: true,
    });
    writeFileSync(out.replace(/\.png$/, '') + '.html', html.result.value);

    const metrics = await send('Page.getLayoutMetrics');
    const content = metrics.cssContentSize ?? metrics.contentSize;
    const shot = await send('Page.captureScreenshot', {
        format: 'png',
        captureBeyondViewport: true,
        clip: { x: 0, y: 0, width: content.width, height: content.height, scale: 1 },
    });
    writeFileSync(out, Buffer.from(shot.data, 'base64'));
    const finalPath = await send('Runtime.evaluate', { expression: 'location.pathname', returnByValue: true });
    console.log(`saved ${out} (${html.result.value.length} html chars, path ${finalPath.result.value})`);
} finally {
    ws.close();
    browser.kill('SIGTERM');
}
