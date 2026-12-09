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
const download=make('button','Tải video');controls.insertBefore(download,status);
const exportStatus=make('p',null,'lv-export-status');exportStatus.setAttribute('role','status');d.append(exportStatus);
let exportAbort=null;
download.onclick=async()=>{
 if(exportAbort){exportAbort.abort();return;}
 if(!cfg.speech?.csrf||!window.MediaRecorder||!window.AudioContext||!HTMLCanvasElement.prototype.captureStream){exportStatus.textContent='Thiết bị hoặc dịch vụ giọng đọc chưa hỗ trợ xuất video.';return;}
 const mime=['video/mp4;codecs=avc1,mp4a.40.2','video/mp4','video/webm;codecs=vp9,opus','video/webm;codecs=vp8,opus','video/webm'].find(m=>MediaRecorder.isTypeSupported(m));
 if(!mime){exportStatus.textContent='Trình duyệt không hỗ trợ định dạng video phù hợp.';return;}
 const ac=new AudioContext(), abort=new AbortController();exportAbort=abort;download.textContent='Hủy xuất video';narration.stop();play.disabled=prev.disabled=next.disabled=true;
 let recorder,stream,source,raf,finished=false;const chunks=[];
 try{
 await ac.resume();
 const canvas=document.createElement('canvas');canvas.width=1280;canvas.height=720;const ctx=canvas.getContext('2d');
 const dest=ac.createMediaStreamDestination();stream=canvas.captureStream(25);dest.stream.getAudioTracks().forEach(t=>stream.addTrack(t));
 recorder=new MediaRecorder(stream,{mimeType:mime,videoBitsPerSecond:1800000});recorder.ondataavailable=e=>{if(e.data.size)chunks.push(e.data);};
 const done=new Promise(resolve=>recorder.onstop=resolve);
 const check=()=>{if(abort.signal.aborted)throw new DOMException('Cancelled','AbortError');};
 function wrap(text,x,y,max,step,limit){let line='',rows=0;for(const word of text.split(/\s+/)){if(ctx.measureText(line+' '+word).width>max&&line){ctx.fillText(line,x,y+rows*step);rows++;line=word;if(rows>=limit)return;}else line+=(line?' ':'')+word;}if(rows<limit)ctx.fillText(line,x,y+rows*step);}
 function draw(scene,picture,caption,ratio){ctx.fillStyle='#10263d';ctx.fillRect(0,0,1280,720);if(picture){const scale=Math.min(1280/picture.width,550/picture.height);ctx.drawImage(picture,(1280-picture.width*scale)/2,40+(550-picture.height*scale)/2,picture.width*scale,picture.height*scale);}ctx.fillStyle='#081726';ctx.fillRect(0,590,1280,130);ctx.fillStyle='white';ctx.font='bold 28px sans-serif';wrap(scene.title,32,625,1216,32,2);ctx.font='20px sans-serif';wrap(caption||'',32,685,1216,23,1);ctx.fillStyle='#facc15';ctx.fillRect(0,715,1280*ratio,5);}
 async function loadPhoto(p){if(!p)return null;try{const response=await fetch(p.src,{signal:abort.signal});if(!response.ok)return null;return await createImageBitmap(await response.blob());}catch{return null;}}
 for(let i=0;i<scenes.length;i++){
 check();exportStatus.textContent='Chuẩn bị âm thanh và ảnh '+(i+1)+'/'+scenes.length+'…';
 const response=await fetch('/nghe-bai-hoc.php',{method:'POST',signal:abort.signal,body:new URLSearchParams({lesson:cfg.key,part:String(i),csrf:cfg.speech.csrf})});
 if(!response.ok||!response.headers.get('Content-Type')?.startsWith('audio/wav'))throw Error('Không lấy được âm thanh Gemini ở cảnh '+(i+1)+'.');
 const buffer=await ac.decodeAudioData(await response.arrayBuffer());const scene=scenes[i], pictures=await Promise.all(scene.photos.map(loadPhoto));check();
 draw(scene,pictures[0],scene.photos[0]?.caption,i/scenes.length);
 if(recorder.state==='inactive')recorder.start(1000);else if(recorder.state==='paused')recorder.resume();
 source=ac.createBufferSource();source.buffer=buffer;source.connect(dest);const started=ac.currentTime;
 await new Promise((resolve,reject)=>{const cancel=()=>{try{source.stop();}catch{}reject(new DOMException('Cancelled','AbortError'));};abort.signal.addEventListener('abort',cancel,{once:true});source.onended=()=>{abort.signal.removeEventListener('abort',cancel);resolve();};source.start();function frame(){const fraction=Math.min(.9999,(ac.currentTime-started)/buffer.duration);const k=Math.max(0,Math.floor(fraction*pictures.length));draw(scene,pictures[k],scene.photos[k]?.caption,(i+fraction)/scenes.length);exportStatus.textContent='Đang xuất cảnh '+(i+1)+'/'+scenes.length+' · '+Math.round((i+fraction)/scenes.length*100)+'%';raf=requestAnimationFrame(frame);}frame();});
 cancelAnimationFrame(raf);pictures.forEach(p=>p?.close());source.disconnect();source=null;if(i<scenes.length-1)recorder.pause();
 }
 recorder.stop();await done;check();const blob=new Blob(chunks,{type:recorder.mimeType});const url=URL.createObjectURL(blob);const link=make('a');link.href=url;link.download=cfg.key+(recorder.mimeType.includes('mp4')?'.mp4':'.webm');link.click();setTimeout(()=>URL.revokeObjectURL(url),60000);finished=true;exportStatus.textContent='Đã tạo video '+(recorder.mimeType.includes('mp4')?'MP4':'WebM')+'.';
 }catch(e){exportStatus.textContent=e.name==='AbortError'?'Đã hủy xuất video.':e.message||'Không thể xuất video.';}finally{cancelAnimationFrame(raf);try{source?.stop();}catch{}if(recorder&&recorder.state!=='inactive')recorder.stop();stream?.getTracks().forEach(t=>t.stop());await ac.close().catch(()=>{});exportAbort=null;download.textContent='Tải video';play.disabled=false;prev.disabled=index===0;next.disabled=index===scenes.length-1;if(!finished)chunks.length=0;}
};
let index=0,photoIndex=-1,paused=false,active=false, switching=false;
function photo(n){const p=scenes[index].photos[n];if(!p){img.hidden=true;photoCaption.textContent='';return;}if(photoIndex===n)return;photoIndex=n;img.hidden=false;img.src=p.src;img.classList.remove('lv-fade');void img.offsetWidth;img.classList.add('lv-fade');img.alt=p.caption||'';photoCaption.textContent=p.caption||'';}
function show(i){index=Math.max(0,Math.min(scenes.length-1,i));photoIndex=-1;heading.textContent=scenes[index].title;words.textContent=scenes[index].text;subtitle.textContent='';progress.value=index;status.textContent='Cảnh '+(index+1)+' / '+scenes.length;prev.disabled=index===0;next.disabled=index===scenes.length-1;photo(0);}
function start(i){switching=true;narration.start(i);switching=false;paused=false;play.textContent='Tạm dừng';show(i);}
launch.onclick=()=>{d.showModal();active=true;start(0);};
close.onclick=()=>d.close();d.addEventListener('close',()=>{active=false;exportAbort?.abort();narration.stop();});
prev.onclick=()=>start(index-1);next.onclick=()=>start(index+1);
play.onclick=()=>{if(play.textContent==='Phát lại'){start(0);return;}paused=!paused;if(paused)narration.pause();else narration.resume();play.textContent=paused?'Tiếp tục':'Tạm dừng';};
full.onclick=()=>{if(document.fullscreenElement)document.exitFullscreen().catch(()=>{});else d.requestFullscreen?.().catch(()=>{});};
document.addEventListener('lesson-narration-part',e=>{if(active&&e.detail.index!==index)show(e.detail.index);});
document.addEventListener('lesson-narration-stop',e=>{if(active&&!switching){if(e.detail.message==='Đã đọc xong.')progress.value=scenes.length;play.textContent='Phát lại';status.textContent=e.detail.message||'Đã dừng';}});
function tick(){if(active&&!paused){const audio=narration.audio;const count=scenes[index].photos.length;if(audio&&Number.isFinite(audio.duration)&&audio.duration>0){const ratio=Math.min(.9999,audio.currentTime/audio.duration);if(count>1)photo(Math.floor(ratio*count));const chunks=scenes[index].text.match(/.{1,100}(?:\s|$)|.{1,100}/gu)||[];subtitle.textContent=chunks[Math.floor(ratio*chunks.length)]?.trim()||'';progress.value=index+ratio;}else subtitle.textContent='';}requestAnimationFrame(tick);}requestAnimationFrame(tick);
})();