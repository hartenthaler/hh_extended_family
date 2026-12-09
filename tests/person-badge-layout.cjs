// node tests/person-badge-layout.cjs [playwright-module] [browser-executable] [artifact-directory] [old-css]
const assert = require('node:assert/strict');
const fs = require('node:fs/promises');
const path = require('node:path');
const {chromium} = require(process.argv[2] || 'playwright');
const root = path.resolve(__dirname, '..');

const fixture = (text, width, compact, rtl, sosa, thumbnail) => `<!doctype html><html dir="${rtl ? 'rtl' : 'ltr'}">
<meta charset="utf-8"><style>
*{box-sizing:border-box}body{font-family:Arial,sans-serif;margin:12px}
#hh_extended_family_content,#hh_extended_family_content_compact{width:${width}px;--hh-extended-family-columns:1;margin:0}
.wt-chart-box-f{padding:5px;background:#eddcf3}.hh_extended_family_name,.hh_extended_family_birth_death{display:block;width:100%}
.photo{float:inline-start;width:55px;height:60px;background:#aaa;margin-inline-end:6px}
</style><div id="hh_extended_family_content${compact ? '_compact' : ''}" style="width:${width}px;--hh-extended-family-columns:1;margin:0"><div class="wt-chart-box-f">
${thumbnail ? '<div class="photo"></div>' : ''}<span class="hh_extended_family_name">Marie Dupont</span>
<span class="hh_extended_family_birth_death">1900–1980</span>
<span class="hh_extended_family_label_box hh-blood-relationship" title="Biological relationship">${text}</span>
${sosa ? '<span class="hh_extended_family_label_box hh-extended-family-sosa-label">Sosa 9</span>&nbsp;' : ''}
</div></div></html>`;

const measure = page => page.locator('.wt-chart-box-f').evaluate(box => {
  const rect = node => {const r = node.getBoundingClientRect();return {x:r.x,y:r.y,right:r.right,bottom:r.bottom};};
  return {box:rect(box), badges:[...box.querySelectorAll('.hh_extended_family_label_box')].map(node => {
    const range=document.createRange();range.selectNodeContents(node);
    return {rect:rect(node),fragments:node.getClientRects().length,scroll:node.scrollWidth,client:node.clientWidth,
      lines:[...range.getClientRects()].map(r=>({x:r.x,y:r.y,right:r.right,bottom:r.bottom}))};
  })};
});

(async()=>{
  const css=await fs.readFile(path.join(root,'resources/css/hh_extended_family.css'),'utf8');
  const browser=await chromium.launch({headless:true,...(process.argv[3]?{executablePath:process.argv[3]}:{})});
  let count=0;
  try{
    const page=await browser.newPage();
    if(process.argv[5]){
      await page.setContent(fixture('De même origine biologique',160,false,false,true,false));
      await page.addStyleTag({content:await fs.readFile(process.argv[5],'utf8')});
      assert.ok((await measure(page)).badges.some(b=>b.fragments>1),'Original fragmented inline badge reproduced');
    }
    for(const text of ['De même origine biologique','Also biologically related','ZusätzlicheBlutsverwandtschaftsverbindung','קשר ביולוגי נוסף']){
      for(const width of [160,236,340]) for(const compact of [false,true]) for(const rtl of [false,true]) for(const sosa of [false,true]){
        for(const thumbnail of (compact?[false]:[false,true])){
          await page.setContent(fixture(text,width,compact,rtl,sosa,thumbnail));
          await page.addStyleTag({content:css});
          const result=await measure(page);
          for(const badge of result.badges){
            assert.equal(badge.fragments,1,'A badge must have one continuous border box');
            assert.ok(badge.rect.x>=result.box.x-1&&badge.rect.right<=result.box.right+1,'Badge stays inside card');
            assert.ok(badge.scroll<=badge.client+1,'No horizontal text clipping');
            for(const line of badge.lines) assert.ok(line.x>=badge.rect.x-1&&line.right<=badge.rect.right+1
              &&line.y>=badge.rect.y-1&&line.bottom<=badge.rect.bottom+1,'All text stays inside its badge');
          }
          if(sosa){
            const [a,b]=result.badges.map(b=>b.rect);
            assert.ok(a.right<=b.x||b.right<=a.x||a.bottom<=b.y||b.bottom<=a.y,'Biological and SOSA badges never overlap');
          }
          ++count;
        }
      }
    }
    if(process.argv[4]){
      await fs.mkdir(process.argv[4],{recursive:true});
      await page.setContent(fixture('De même origine biologique',160,false,false,true,false));
      await page.addStyleTag({content:css});
      await page.screenshot({path:path.join(process.argv[4],'person-badge-fr.png')});
    }
    console.log(`${count} translated badge layout cases passed (French/English/German/Hebrew, narrow cards, SOSA, thumbnails, compact and RTL).`);
  }finally{await browser.close();}
})().catch(error=>{console.error(error);process.exitCode=1;});
