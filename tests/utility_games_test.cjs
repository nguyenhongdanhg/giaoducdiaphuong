/* Offline structural tests for public classroom utilities. */
const assert=require('node:assert/strict');
const fs=require('node:fs');
const vm=require('node:vm');
const read=p=>fs.readFileSync(p,'utf8');
const main=read('public/tien-ich.php');
const egg=read('public/tien-ich-goi-ten.php');
const dog=read('public/tien-ich-muc.php');
for(const [path,s] of [['utilities',main],['egg/ufo',egg],['Mực',dog]]){
 assert.ok(s.includes('lang="vi"'),path+' should use Vietnamese');
 assert.ok(s.includes('viewport'),path+' must support mobile');
 assert.ok(!/require_login\(\)|csdl_students_all\(/.test(s),path+' must not depend on private CDS rosters');
}
for(const target of ['/tien-ich-goi-ten.php?game=egg','/tien-ich-goi-ten.php?game=ufo','/tien-ich-muc.php'])
 assert.ok(main.includes(target),'missing game link '+target);
assert.ok(!/\.wrap\{max-width:1200px/.test(main),'unscoped wrap would stretch header');
assert.ok(main.includes('<main class="toolkit-app">'),'utilities layout must be scoped');
assert.ok(!/\.btn\{display:inline-flex/.test(main),'global button rule breaks header login');
assert.ok(egg.includes('/assets/js/gddp-calling-roster.js'),'roster bridge missing');
assert.ok(egg.includes('/assets/goi-ten/games.js'),'animated CDS game engine missing');
assert.ok(dog.includes('/assets/cds-muc.js'),'original CDS Muc scene missing');
assert.ok(dog.includes('/assets/js/gddp-muc-roster.js'),'Muc local roster missing');
assert.ok(!/CDSCallingAudio\?\.start\(/.test(egg),'unexpected server audio integration');
for(const p of ['assets/goi-ten/games.js','assets/goi-ten/games.css','assets/goi-ten/assets.js','assets/js/gddp-calling-roster.js','assets/cds-muc.js','assets/cds-muc-scene.js','assets/cds-muc-motion.js','assets/cds-muc-engine.js','assets/js/gddp-muc-roster.js'])
 assert.ok(fs.statSync(p).size>20,'asset missing: '+p);
const rosterScript=read('assets/js/gddp-calling-roster.js');
const fields={rosterData:{textContent:''},classSelect:{value:'',querySelector(){return {textContent:''}}},list:{addEventListener(){}}};
const context={localStorage:{getItem(k){assert.equal(k,'gddp_wheel_names');return 'An\nBình\nChi'}},document:{getElementById(id){return fields[id]}}};
vm.runInNewContext(rosterScript,context);
const data=JSON.parse(fields.rosterData.textContent);
assert.equal(data.my.length,3,'shared local names');
assert.equal(data.my[1].name,'Bình');
assert.equal(fields.classSelect.value,'my');
const inline=[...main.matchAll(/<script(?![^>]*\bsrc=)[^>]*>([\s\S]*?)<\/script>/g)].map(m=>m[1]).filter(Boolean);
for(const script of inline)new vm.Script(script,{filename:'inline-utilities.js'});
console.log('PASS: utility structure, roster isolation, game routes, shared-header CSS isolation and inline JavaScript');
