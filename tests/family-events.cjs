// node tests/family-events.cjs <webtrees-root> <JSON from tests/family-events.php>
const fs = require('node:fs');
const path = require('node:path');
const assert = require('node:assert/strict');
const {chromium} = require('playwright');

(async () => {
    const [core, fixture] = process.argv.slice(2);
    const data = JSON.parse(fs.readFileSync(fixture, 'utf8'));
    const executablePath = [
        'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe',
        'C:/Program Files/Google/Chrome/Application/chrome.exe',
    ].find(fs.existsSync);
    const browser = await chromium.launch({headless: true, ...(executablePath ? {executablePath} : {})});
    try {
        const page = await browser.newPage();
        const errors = [];
        const requests = [];
        page.on('pageerror', error => errors.push(error.message));
        page.on('console', message => {
            if (message.type() === 'error') errors.push(message.text());
        });
        await page.route('http://family.test/**', async route => {
            const url = new URL(route.request().url());
            if (url.pathname === '/') {
                await route.fulfill({contentType: 'text/html', body: `<!doctype html>
                    <html lang="en"><head><meta name="csrf" content="fixture">
                    <link rel="stylesheet" href="/css/vendor.min.css"></head><body>
                    <div id="first">${data.icon}</div>
                    <div id="second">${data.icon.replaceAll('xref=F317', 'xref=F318')}</div>
                    <script src="/js/vendor.min.js"></script>
                    <script src="/js/webtrees.min.js"></script>${data.modal}</body></html>`});
            } else if (url.pathname.startsWith('/route/')) {
                requests.push(url.searchParams.get('xref'));
                await route.fulfill({contentType: 'text/html', body:
                    url.searchParams.get('xref') === 'F318' ? data.otherDialog : data.dialog});
            } else {
                await route.fulfill({path: path.join(core, 'public', url.pathname), contentType:
                    url.pathname.endsWith('.js') ? 'text/javascript; charset=utf-8' : 'text/css; charset=utf-8'});
            }
        });
        await page.goto('http://family.test/');
        assert.deepEqual(requests, [], 'Details load only on demand');
        const first = page.locator('#first button');
        const modal = page.locator('#wt-ajax-modal');
        await first.focus();
        await first.press('Enter');
        await modal.waitFor({state: 'visible'});
        await modal.locator('.hh-extended-family-events').waitFor({timeout: 5000}).catch(error => {
            throw new Error(`${error.message}\nBrowser errors: ${errors}\nRequests: ${requests}`);
        });
        assert.match(await modal.innerText(), /First city/);
        assert.equal(await modal.locator('.hh-extended-family-events tbody tr').count(), 6);
        assert.equal(await modal.locator('.hh-extended-family-events-children tbody tr').count(), 3);
        assert.doesNotMatch(await modal.innerText(), /Hidden city|Restricted|Link Secret|2037/);
        await modal.locator('.btn-close').click();
        await modal.waitFor({state: 'hidden'});
        await page.waitForFunction(() => document.activeElement === document.querySelector('#first button'));
        await page.locator('#second button').click();
        await modal.locator('.hh-extended-family-events').waitFor();
        await page.waitForFunction(() => document.querySelector('#wt-ajax-modal').textContent.includes('Other family'));
        assert.doesNotMatch(await modal.innerText(), /First city/);
        await page.keyboard.press('Escape');
        await modal.waitFor({state: 'hidden'});
        await first.click();
        await modal.locator('.hh-extended-family-events-children').waitFor();
        await modal.locator('.modal-footer [data-bs-dismiss="modal"]').click();
        await modal.waitFor({state: 'hidden'});
        assert.deepEqual(requests, ['F317', 'F318', 'F317'], 'Each opening loads the chosen family once');
        await page.emulateMedia({media: 'print'});
        assert.equal(await first.isVisible(), false, 'Print hides the information icon');
        assert.deepEqual(errors, [], 'No browser errors');
        console.log('Core AJAX modal: keyboard, events/children, family switch, close, Escape, focus and print passed.');
    } finally {
        await browser.close();
    }
})().catch(error => { console.error(error); process.exit(1); });
