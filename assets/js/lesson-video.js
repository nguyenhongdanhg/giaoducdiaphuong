'use strict';
(()=>{
const cfg=window.GDDP_LESSON, launch=document.getElementById('watchLesson'), narration=window.GDDP_NARRATION;
if(!launch||!narration||!cfg?.readingParts?.length)return;
const make=(tag,text,cls)=>{const e=document.createElement(tag);if(text)e.textContent=text;if(cls)e.className=cls;return e;};
const norm=s=>(s||'').normalize('NFC').replace(/\s+/gu,' ').trim();
const sections=[...document.querySelectorAll('.sl-reading-column > .sl-section, #lessonSections > section')].map(el=>({title:el.querySelector('summary, .section-head h2')?.textContent||cfg.title,text:norm(el.textContent),photos:[...el.querySelectorAll('figure img')].map(img=>({src:img.closest('[data-full]')?.dataset.full||img.currentSrc||img.src,caption:img.closest('figure')?.querySelector('figcaption')?.textContent||img.alt}))}));
const hero=document.querySelector('.sl-hero figure img, .hero img');
const fallback=hero?{src:hero.currentSrc||hero.src,caption:cfg.title}:null;
const scenes=cfg.readingParts.map((part,index)=>{const fragments=part.split(/\n+/).map(norm).filter(s=>s.length>25);const ranked=sections.map(s=>({s,score:fragments.reduce((n,f)=>n+(s.text.includes(f.slice(0,100))?f.length:0),0)})).sort((a,b)=>b.score-a.score);const section=ranked[0]?.score>0?ranked[0].s:null;return {text:part,title:section?.title||cfg.title,photos:section?.photos.length?section.photos:fallback?[fallback]:[]};});
const d=make('dialog',null,'lv-dialog');d.setAttribute('aria-label','Video bài học');
const header=make('header',null,'lv-header'), title=make('strong',cfg.title), close=make('button','×');close.setAttribute('aria-label','Đóng video');header.append(title,close);
const stage=make('div',null,'lv-stage'), img=make('img'), caption=make('div',null,'lv-caption'), heading=make('h2'), photoCaption=make('p');caption.append(heading,photoCaption);stage.append(img,caption);
const subtitle=make('p',null,'lv-subtitle');stage.append(subtitle);
const transcript=make('details',null,'lv-transcript'), summary=make('summary','Lời đọc của cảnh'), words=make('p');transcript.append(summary,words);
const controls=make('div',null,'lv-controls'), prev=make('button','‹ Cảnh trước'), play=make('button','Phát'), next=make('button','Cảnh sau ›'), full=make('button','Toàn màn hình'), status=make('span'), progress=make('progress');progress.max=scenes.length;status.setAttribute('role','status');const speed=make('select');speed.setAttribute('aria-label','Tốc độ đọc');[.75,1,1.25,1.5].forEach(r=>speed.append(new Option(r+'×',r)));speed.value='1';speed.onchange=()=>narration.setRate?.(Number(speed.value));const cc=make('button','Phụ đề');cc.setAttribute('aria-pressed','true');cc.onclick=()=>{subtitle.hidden=!subtitle.hidden;cc.setAttribute('aria-pressed',String(!subtitle.hidden));};controls.append(prev,play,next,speed,cc,full,status,progress);d.append(header,stage,transcript,controls);document.body.append(d);
let index=0,photoIndex=-1,paused=false,active=false, switching=false;
function photo(n){const p=scenes[index].photos[n];if(!p){img.hidden=true;photoCaption.textContent='';return;}if(photoIndex===n)return;photoIndex=n;img.hidden=false;img.src=p.src;img.classList.remove('lv-fade');void img.offsetWidth;img.classList.add('lv-fade');img.alt=p.caption||'';photoCaption.textContent=p.caption||'';}
function show(i){index=Math.max(0,Math.min(scenes.length-1,i));photoIndex=-1;heading.textContent=scenes[index].title;words.textContent=scenes[index].text;subtitle.textContent='';progress.value=index;status.textContent='Cảnh '+(index+1)+' / '+scenes.length;prev.disabled=index===0;next.disabled=index===scenes.length-1;photo(0);}
function start(i){switching=true;narration.start(i);switching=false;paused=false;play.textContent='Tạm dừng';show(i);}
launch.onclick=()=>{d.showModal();active=true;start(0);};
close.onclick=()=>d.close();d.addEventListener('close',()=>{active=false;narration.stop();});
prev.onclick=()=>start(index-1);next.onclick=()=>start(index+1);
play.onclick=()=>{if(play.textContent==='Phát lại'){start(0);return;}paused=!paused;if(paused)narration.pause();else narration.resume();play.textContent=paused?'Tiếp tục':'Tạm dừng';};
full.onclick=()=>{if(document.fullscreenElement)document.exitFullscreen().catch(()=>{});else d.requestFullscreen?.().catch(()=>{});};
document.addEventListener('lesson-narration-part',e=>{if(active&&e.detail.index!==index)show(e.detail.index);});
document.addEventListener('lesson-narration-stop',e=>{if(active&&!switching){if(e.detail.message==='Đã đọc xong.')progress.value=scenes.length;play.textContent='Phát lại';status.textContent=e.detail.message||'Đã dừng';}});
function tick(){if(active&&!paused){const audio=narration.audio;const count=scenes[index].photos.length;if(audio&&Number.isFinite(audio.duration)&&audio.duration>0){const ratio=Math.min(.9999,audio.currentTime/audio.duration);if(count>1)photo(Math.floor(ratio*count));const chunks=scenes[index].text.match(/.{1,100}(?:\s|$)|.{1,100}/gu)||[];subtitle.textContent=chunks[Math.floor(ratio*chunks.length)]?.trim()||'';progress.value=index+ratio;}else subtitle.textContent='';}requestAnimationFrame(tick);}requestAnimationFrame(tick);
})();