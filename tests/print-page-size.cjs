// Requires Playwright, Chromium, and Poppler's pdfinfo.
// CHROMIUM_PATH=/path/to/chromium node --test tests/print-page-size.cjs
const assert = require('node:assert/strict');
const { execFileSync } = require('node:child_process');
const { readFileSync } = require('node:fs');
const { join } = require('node:path');
const { test } = require('node:test');
const { chromium } = require('playwright');

const root = join(__dirname, '..');
const css = readFileSync(join(root, 'resources/css/hh_extended_family.css'), 'utf8');
const template = readFileSync(join(root, 'resources/views/print.phtml'), 'utf8');
const printStyles = [...template.matchAll(/<style>([\s\S]*?)<\/style>/g)].map((match) => match[0]).join('\n');
const portraitRule = '<style>@page { size: portrait; }</style>';

test('Extended Family PDF page size', async (t) => {
    const browser = await chromium.launch({ executablePath: process.env.CHROMIUM_PATH });
    t.after(() => browser.close());
    const page = await browser.newPage({ offline: true });
    t.diagnostic(`Chromium ${browser.version()}`);

    const cases = [
        ['ordinary individual page', '', '', '', [612, 792], true],
        ['dedicated Print/PDF page', '', printStyles, '', [792, 612], true],
        ['earlier theme portrait rule', portraitRule, printStyles, '', [792, 612], true],
        ['later global module portrait rule', '', printStyles, portraitRule, [792, 612], true],
        ['dedicated report with renderer defaults', '', printStyles, '', [792, 612], false],
    ];

    for (const [name, theme, report, globalModule, expected, preferCSSPageSize] of cases) {
        await t.test(name, async () => {
            // Match the stylesheet order in the webtrees default layout.
            await page.setContent(`<!doctype html><html><head>${theme}<style>${css}</style>${report}${globalModule}</head>
                <body><main><h1>Extended Family</h1><p>Synthetic report</p></main></body></html>`);
            const pdf = await page.pdf({ format: 'Letter', preferCSSPageSize });
            const info = execFileSync('pdfinfo', ['-box', '-'], {
                input: pdf,
                encoding: 'utf8',
                env: { ...process.env, LC_ALL: 'C' },
            });
            assert.match(info, /^Pages:\s+1$/m);
            const box = info.match(/^MediaBox:\s+0(?:\.0+)?\s+0(?:\.0+)?\s+(\S+)\s+(\S+)$/m);
            assert.ok(box, info);
            const actual = box.slice(1).map(Number);
            t.diagnostic(`${name}: ${actual.join(' × ')} pt`);
            assert.deepEqual(actual, expected);
        });
    }
});
