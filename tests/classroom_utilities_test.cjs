/* Regression checks for standalone public classroom utilities.
 * Run with: node tests/classroom_utilities_test.cjs
 */
const assert=require('node:assert/strict');
const fs=require('node:fs');
const read=p=>fs.readFileSync(p,'utf8');
const page=read('public/tien-ich.php'),games=read('public/tro-choi-goi-ten.php'),css=read('assets/css/tien-ich-refresh.css');
assert.match(page,/dirname\(__DIR__\).*inc\/site_ui\.php/,'PHP include fallback must locate the shared root inc directory');
assert.match(page,/<body class="gddp-utilities">/);
assert.match(page,/tien-ich-refresh\.css/);
assert.match(page,/swStartTimer\(/,'stopwatch start function must not conflict with its timestamp variable');
assert.match(page,/location\.hash==='#call'/);
for(const game of ['muc','egg','ufo'])assert.ok(page.includes('/tro-choi-goi-ten.php?game='+game),'missing launcher for '+game);
assert.match(css,/gddp-unified/,'header size guard missing');
assert.match(css,/\.gddp-unified\s*\.nav/,'shared navigation layout guard missing');
assert.match(games,/id="rosterData"/);
assert.match(games,/classroom-roster\.js/);
assert.match(games,/data-game=/);
assert.match(games,/id="classSelect"/);
for(const file of ['assets/js/classroom-roster.js','assets/goi-ten/assets.js','assets/goi-ten/audio.js','assets/goi-ten/games.js','assets/goi-ten/games.css','assets/cds-muc.js','assets/cds-muc-engine.js','assets/cds-muc-motion.js','assets/cds-muc-scene.js','assets/cds-muc-voice.js','assets/cds-muc-audio.js','assets/cds-muc.css']) assert.ok(fs.statSync(file).size>100,file+' missing or empty');
for(const file of ['assets/muc/actors-v2.json','assets/muc/chaos-props-v1.json','assets/muc/panic-v1.json','assets/muc/standing-fear-v1.json'])JSON.parse(read(file));
for(const file of ['assets/muc/school-xin-man-v1.webp','assets/muc/street.webp','assets/muc/actors-v2.webp','assets/muc/panic-v1.webp','assets/muc/dog-bark.mp3','assets/goi-ten/bg_egg.webp','assets/goi-ten/bg_ufo.webp','assets/goi-ten/hen_sleep.webp','assets/goi-ten/ufo.webp','assets/goi-ten/audio/ga_cuc_tac.mp3'])assert.ok(fs.statSync(file).size>500,'media file missing or too small: '+file);
const assetNames=Object.values(JSON.parse(read('assets/goi-ten/assets.js').match(/const ASSETS=(\{[^;]+\});/)?.[1]||'{}'));
assert.ok(assetNames.length>=14,'sprite asset catalogue unexpectedly small');
for(const location of assetNames){const file=location.replace(/^\//,'');assert.ok(fs.existsSync(file),'missing sprite: '+location);}
const roster=read('assets/js/classroom-roster.js');
assert.match(roster,/localStorage/);
assert.match(roster,/GDDP_CALL_ROSTERS/);
for(const gameJS of ['assets/cds-muc.js','assets/goi-ten/games.js'])assert.match(read(gameJS),/GDDP_CALL_ROSTERS/,'game must receive local roster');
console.log('PASS: utility header/paths/stopwatch, three games, local roster, JSON and media presence');
