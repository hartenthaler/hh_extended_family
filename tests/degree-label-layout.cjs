// node tests/degree-label-layout.cjs [path-to-playwright] [browser-executable] [artifact-directory]
// Requires Playwright; exercises the production stylesheet in a real browser.
const assert = require('node:assert/strict');
const fs = require('node:fs/promises');
const path = require('node:path');
const { chromium } = require(process.argv[2] || 'playwright');

const root = path.resolve(__dirname, '..');
const fixture = (direction, sex, degrees, layout = 'enriched') => {
    const name = direction === 'rtl' ? 'יוסף הרטנטלר' : 'Josef Hartenthaler';
    const label = `<span class="hh_extended_family_label_box hh-extended-family-degree-label" title="Degree paths">${degrees}</span>`;
    const content = `<span class="hh_extended_family_name">${name}</span><span class="hh_extended_family_birth_death">Birth: 18 March 1863<br>Death: 1 August 1932</span>${label}`;
    const boxes = layout === 'chain'
        ? `<div class="hh-extended-family-partner-chain-node">${content}</div>`
        : `<div id="hh_extended_family_content${layout === 'compact' ? '_compact' : ''}"><div class="wt-chart-box-${sex}">${content}</div></div>`;
    return `<!doctype html><html dir="${direction}" lang="${direction === 'rtl' ? 'he' : 'en'}"><meta charset="utf-8">
        <style>body{font-family:Arial,sans-serif;font-size:16px;margin:20px}
        #hh_extended_family_content,#hh_extended_family_content_compact{--hh-extended-family-columns:1}
        #hh_extended_family_content>div{min-height:110px;background:#cff0fc}
        .hh_extended_family_name{padding:10px;display:inline-block}
        .hh_extended_family_birth_death{display:block;padding:10px}</style>${boxes}</html>`;
};

(async () => {
    const css = await fs.readFile(path.join(root, 'resources/css/hh_extended_family.css'), 'utf8');
    const browser = await chromium.launch({
        headless: true,
        ...(process.argv[3] ? { executablePath: process.argv[3] } : {}),
    });
    let checks = 0;
    try {
        const page = await browser.newPage();
        const measure = async (direction, sex, degrees, layout, stylesheet = css) => {
            await page.setContent(fixture(direction, sex, degrees, layout));
            await page.addStyleTag({ content: stylesheet });
            return page.locator('.hh-extended-family-degree-label').evaluate(label => {
                const rect = element => {
                    const r = element.getBoundingClientRect();
                    return { x: r.x, y: r.y, width: r.width, height: r.height, right: r.right, bottom: r.bottom };
                };
                return {
                    label: rect(label),
                    box: rect(label.parentElement),
                    name: rect(label.parentElement.querySelector('.hh_extended_family_name')),
                    position: getComputedStyle(label).position,
                    tooltip: label.title,
                };
            });
        };
        // Recreate the original conflicting rule: prove this fixture detects #340.
        await page.setViewportSize({ width: 1100, height: 650 });
        const broken = await measure('rtl', 'm', '3', 'enriched', css + '\n#hh_extended_family_content .wt-chart-box-m .hh-extended-family-degree-label { right: 5px; }');
        assert(broken.label.width > broken.box.width * 0.8, 'Fixture must reproduce the original RTL bar');

        for (const width of [360, 1100]) {
            await page.setViewportSize({ width, height: 650 });
            for (const sex of ['m', 'f', 'u']) {
                for (const degrees of ['3', '3, 5, 7']) {
                    const ltr = await measure('ltr', sex, degrees, 'enriched');
                    const rtl = await measure('rtl', sex, degrees, 'enriched');
                    for (const [direction, result] of [['ltr', ltr], ['rtl', rtl]]) {
                        assert(result.label.width < 100, 'Degree label must keep its content width');
                        assert(result.label.x >= result.box.x && result.label.right <= result.box.right, 'Label must stay inside its box');
                        const edge = direction === 'ltr' ? result.box.right - result.label.right : result.label.x - result.box.x;
                        assert(Math.abs(edge - 6) < 1, 'Label must sit at the inline end, including the box border');
                        assert(result.label.right <= result.name.x || result.label.x >= result.name.right, 'Degree label must not obscure the name');
                        assert.equal(result.tooltip, 'Degree paths');
                        ++checks;
                    }
                    assert(Math.abs(ltr.label.width - rtl.label.width) < 1, 'Directions must have equal label widths');
                }
            }
            for (const direction of ['ltr', 'rtl']) {
                for (const layout of ['compact', 'chain']) {
                    const result = await measure(direction, 'm', '3', layout);
                    assert.equal(result.position, 'static', 'Compact and partner-chain labels must stay in normal flow');
                    assert(result.label.width < 100, 'Inline labels must remain small');
                    ++checks;
                }
            }
        }
        if (process.argv[4]) {
            await fs.mkdir(process.argv[4], { recursive: true });
            await page.setViewportSize({ width: 700, height: 300 });
            await measure('rtl', 'm', '3', 'enriched');
            await page.screenshot({ path: path.join(process.argv[4], 'degree-label-rtl.png') });
        }
        console.log(`${checks} layout cases passed; original RTL bar reproduced.`);
    } finally {
        await browser.close();
    }
})().catch(error => { console.error(error); process.exitCode = 1; });
