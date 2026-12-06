// node tests/dna-support.cjs <webtrees-root> <fixture.json from tests/dna-support.php>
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
        let requests = 0;
        page.on('pageerror', error => errors.push(error.message));
        await page.route('http://dna.test/**', async route => {
            const url = new URL(route.request().url());
            if (url.pathname === '/') {
                const levels = [1, 2, 3].map(level => data.icon.replace('data-dna-level="3"',
                    `data-dna-level="${level}"`)).join(' ');
                await route.fulfill({contentType: 'text/html; charset=utf-8', body: `<!doctype html>
                    <html lang="en"><head><meta name="csrf" content="fixture">
                    <link rel="stylesheet" href="/css/vendor.min.css">
                    <link rel="stylesheet" href="/module.css"></head><body>${levels}
                    <script src="/js/vendor.min.js"></script>
                    <script src="/js/webtrees.min.js"></script>${data.modal}</body></html>`});
            } else if (url.pathname.startsWith('/route/')) {
                requests++;
                await route.fulfill({contentType: 'text/html; charset=utf-8', body: data.dialog});
            } else {
                const file = url.pathname === '/module.css'
                    ? path.join(__dirname, '../resources/css/hh_extended_family.css')
                    : path.join(core, 'public', url.pathname);
                await route.fulfill({path: file, contentType: url.pathname.endsWith('.js')
                    ? 'text/javascript; charset=utf-8' : 'text/css; charset=utf-8'});
            }
        });
        await page.goto('http://dna.test/');
        const buttons = page.locator('.hh-dna-support');
        assert.equal(await buttons.count(), 3);
        assert.equal(requests, 0, 'Details are loaded on demand');
        const opacities = await page.locator('.hh-dna-helix').evaluateAll(elements =>
            elements.map(element => Number(getComputedStyle(element).opacity)));
        assert.deepEqual(opacities, [0.65, 0.82, 1]);
        assert.match(await buttons.first().getAttribute('aria-label'), /DNA-supported connection/);
        await buttons.last().focus();
        await buttons.last().press('Enter');
        const modal = page.locator('#wt-ajax-modal');
        await modal.locator('.hh-dna-details').waitFor({timeout: 5000});
        assert.match(await modal.innerText(), /Match One/);
        assert.match(await modal.innerText(), /Match Two/);
        assert.match(await modal.innerText(), /not a probability/);
        assert.match(await modal.innerText(), /Qualifying matches: 2\. Qualifying match groups: 2\./);
        assert.equal(await modal.locator('li > strong').count(), 1);
        assert.match(await modal.locator('li > strong').innerText(), /^Dark:/);
        await page.keyboard.press('Escape');
        await modal.waitFor({state: 'hidden'});
        await page.waitForFunction(() => document.activeElement === document.querySelectorAll('.hh-dna-support')[2]);
        await page.setViewportSize({width: 375, height: 812});
        await buttons.first().click();
        await modal.locator('.hh-dna-details').waitFor();
        assert.equal(await modal.evaluate(element => element.scrollWidth <= element.clientWidth), true,
            'Dialog fits a narrow viewport');
        await modal.locator('.btn-close').click();
        await modal.waitFor({state: 'hidden'});
        await page.emulateMedia({media: 'print'});
        assert.equal(await buttons.first().isVisible(), false);
        assert.equal(await page.locator('.hh-dna-print').first().isVisible(), true);
        assert.deepEqual(errors, []);
        console.log('DNA helix levels, AJAX details, keyboard/focus, narrow viewport and print passed.');
    } finally {
        await browser.close();
    }
})().catch(error => { console.error(error); process.exit(1); });
