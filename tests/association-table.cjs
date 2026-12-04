// Requires Playwright: node tests/association-table.cjs <webtrees-root> <rendered-html>
const fs = require('node:fs');
const path = require('node:path');
const assert = require('node:assert/strict');
const {chromium} = require('playwright');

(async () => {
    const [core, fixture] = process.argv.slice(2);
    assert.ok(core && fixture, 'Specify a webtrees root and HTML from tests/association-table.php');
    const html = fs.readFileSync(fixture, 'utf8');
    const scripts = [...html.matchAll(/<script>([\s\S]*?)<\/script>/g)].map(match => match[1]).join('\n');
    const executablePath = [
        'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe',
        'C:/Program Files/Google/Chrome/Application/chrome.exe',
    ].find(fs.existsSync);
    const browser = await chromium.launch({headless: true, ...(executablePath ? {executablePath} : {})});
    try {
        const page = await browser.newPage();
        const errors = [];
        page.on('pageerror', error => errors.push(error.message));
        await page.setContent(html.replace(/<script>[\s\S]*?<\/script>/g, ''));
        await page.addStyleTag({path: path.join(core, 'public/css/vendor.min.css')});
        const originalTable = await page.locator('table').first().evaluate(table => table.outerHTML);
        const initialRows = await page.locator('table').first().locator('tbody').innerText();
        await page.addScriptTag({path: path.join(core, 'public/js/vendor.min.js')});
        await page.addScriptTag({content: scripts});
        assert.equal(await page.evaluate(() => DataTable.tables().length), 2);
        const table = page.locator('table.hh-extended-family-association-table').first();
        assert.equal(await table.locator('tbody').innerText(), initialRows, 'Initial order stays unchanged');
        const compare = (a, b) => a.localeCompare(b, 'en', {sensitivity: 'base'});
        const waitForSort = async (tableIndex, column, direction) => page.waitForFunction(
            ({tableIndex, column, direction}) => document.querySelectorAll(
                'table.hh-extended-family-association-table'
            )[tableIndex].querySelectorAll('thead th')[column].getAttribute('aria-sort') === direction,
            {tableIndex, column, direction}, {timeout: 3000}
        );
        let directions = 0;
        for (let column = 0; column < 4; column++) {
            const header = table.locator('thead th').nth(column);
            for (const direction of ['ascending', 'descending']) {
                await header.click();
                await waitForSort(0, column, direction);
                assert.equal(await header.getAttribute('aria-sort'), direction);
                const values = await table.locator('tbody tr').evaluateAll((rows, column) =>
                    rows.map(row => row.cells[column].textContent.trim().replace(/\s+/g, ' ')), column);
                const expected = [...values].sort(compare);
                if (direction === 'descending') expected.reverse();
                assert.deepEqual(values, expected, `Column ${column}: ${direction}`);
                directions++;
            }
        }
        const header = table.locator('thead th').last();
        const button = header.locator('[tabindex="0"]');
        const keyboardTarget = await button.count() ? button.first() : header;
        await keyboardTarget.focus();
        await keyboardTarget.press('Enter');
        await waitForSort(0, 3, 'ascending');
        assert.equal(await header.getAttribute('aria-sort'), 'ascending', 'Keyboard sorting works');
        await page.locator('div[hidden]').evaluate(element => { element.hidden = false; });
        const second = page.locator('table.hh-extended-family-association-table').nth(1);
        await second.locator('thead th').first().click();
        await waitForSort(1, 0, 'ascending');
        assert.equal(await second.locator('thead th').first().getAttribute('aria-sort'), 'ascending');
        await page.locator('#dynamic').evaluate((element, html) => { element.innerHTML = html; }, originalTable);
        await page.addScriptTag({content: scripts});
        assert.equal(await page.evaluate(() => DataTable.tables().length), 3, 'Dynamic table initialized once');
        assert.equal(await header.getAttribute('aria-sort'), 'ascending', 'Existing sort survives repeated init');
        const third = page.locator('table.hh-extended-family-association-table').nth(2);
        await third.locator('thead th').nth(1).click();
        await waitForSort(2, 1, 'ascending');
        assert.equal(await third.locator('thead th').nth(1).getAttribute('aria-sort'), 'ascending');
        assert.equal(await table.locator('tbody tr').count(), 4, 'All rows stay on one page');
        assert.equal(await page.locator('.dt-search, .dt-paging, .dt-info').count(), 0);
        await page.emulateMedia({media: 'print'});
        assert.equal(await table.locator('tbody tr').count(), 4, 'Print retains all rows');
        assert.deepEqual(errors, [], 'No browser errors');
        console.log(`${directions} sort directions, keyboard, hidden/dynamic tables, repeat init and print passed.`);
    } finally {
        await browser.close();
    }
})().catch(error => { console.error(error); process.exit(1); });
