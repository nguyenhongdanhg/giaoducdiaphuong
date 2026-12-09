'use strict';
(()=>{
 const cfg=window.GDDP_LESSON,questions=window.GDDP_PRACTICE||[];
 const storage='gddp-'+cfg.key+'-'+(window.GDDP_LEARNER||'guest');
 let state={answers:{},practice:{},gallery:cfg.defaultGallery||'slides'};
 try{const old=JSON.parse(localStorage.getItem(storage)||'null');if(old&&old.answers&&old.practice&&typeof old.answers==='object'&&typeof old.practice==='object')state={...state,...old};}catch{}
 function save(){try{localStorage.setItem(storage,JSON.stringify(state));}catch{}}
 window.pilot={getState:()=>state};
 document.querySelectorAll('[data-note]').forEach(x=>{x.value=typeof state.answers[x.dataset.note]==='string'?state.answers[x.dataset.note]:'';x.addEventListener('input',()=>{state.answers[x.dataset.note]=x.value;save();});});
 function node(tag,text,cls){const x=document.createElement(tag);if(text!==undefined)x.textContent=text;if(cls)x.className=cls;return x;}
 const workspace=document.getElementById('practiceWorkspace');
 function correct(q,v){if(q.type==='multiple')return JSON.stringify([...v].sort((a,b)=>a-b))===JSON.stringify(q.answer);return JSON.stringify(v)===JSON.stringify(q.answer);}
 function score(){let done=0,good=0;questions.forEach(q=>{if(state.practice[q.id]?.checked){done++;if(correct(q,state.practice[q.id].value))good++;}});document.getElementById('practiceScore').textContent=done?'Đã kiểm tra '+done+'/'+questions.length+' câu · '+good+' câu đúng.':'';}
 let practiceIndex=0;
 function setupPracticePager(){
  if(cfg.practiceView!=='cards')return;
  const cards=[...workspace.querySelectorAll('.sl-quiz')];if(!cards.length)return;
  practiceIndex=Math.max(0,Math.min(practiceIndex,cards.length-1));
  const controls=node('nav',undefined,'sl-practice-pager');controls.setAttribute('aria-label','Chuyển câu luyện tập');
  const previous=node('button','Câu trước','button outline'),label=node('span'),next=node('button','Câu tiếp','button dark');previous.type=next.type='button';label.setAttribute('aria-live','polite');
  function select(index,focus){practiceIndex=index;cards.forEach((card,i)=>card.hidden=i!==index);label.textContent='Câu '+(index+1)+' / '+cards.length;previous.disabled=index===0;next.disabled=index===cards.length-1;if(focus){cards[index].tabIndex=-1;cards[index].focus({preventScroll:true});}}
  previous.onclick=()=>select(Math.max(0,practiceIndex-1),true);next.onclick=()=>select(Math.min(cards.length-1,practiceIndex+1),true);controls.append(previous,label,next);workspace.append(controls);select(practiceIndex,false);
 }
 function render(){workspace.replaceChildren();questions.forEach((q,i)=>{
  const card=node('form',undefined,'sl-quiz');card.id=q.id;const group=node('fieldset');group.append(node('legend',(i+1)+'. '+q.q));const inputs=[];
  const old=state.practice[q.id]?.value;
  if(q.image){const img=node('img');img.src='/hoclieu/'+cfg.key+'/'+q.image;img.alt=q.alt||'Ảnh câu hỏi';img.className='sl-quiz-image';group.append(img);}
  if(['tf','match','order'].includes(q.type)){
   const rows=q.type==='order'?q.items.map((_,n)=>'Bước '+(n+1)):q.items;
   rows.forEach((text,n)=>{const label=node('label',text,'sl-select-row'),select=node('select');select.name='item-'+n;select.required=true;select.append(new Option('Chọn…',''));const choices=q.type==='tf'?['Đúng','Sai']:q.type==='order'?q.items:q.choices;choices.forEach((c,j)=>select.append(new Option(c,q.type==='tf'?(j===0?'true':'false'):String(j))));if(Array.isArray(old))select.value=old[n]??'';label.append(select);group.append(label);inputs.push(select);});
  }else q.options.forEach((text,n)=>{const label=node('label',undefined,'sl-option'),input=node('input');input.type=q.type==='multiple'?'checkbox':'radio';input.name=q.id;input.value=String(n);input.checked=q.type==='multiple'?Array.isArray(old)&&old.includes(n):old===n;label.append(input,node('span',text));group.append(label);inputs.push(input);});
  const check=node('button','Kiểm tra','button dark');check.type='submit';const feedback=node('p',undefined,'sl-feedback');feedback.setAttribute('role','status');
  function value(){if(['tf','match','order'].includes(q.type))return inputs.map(x=>x.value);if(q.type==='multiple')return inputs.filter(x=>x.checked).map(x=>Number(x.value));const x=inputs.find(x=>x.checked);return x?Number(x.value):null;}
  function show(v){const good=correct(q,v);feedback.className='sl-feedback '+(good?'good':'again');feedback.textContent=(good?'Chính xác! ':'Em thử xem lại nhé. ')+q.explain+' Nguồn: '+q.source;}
  card.append(group,check,feedback);const kind=node('small','Chuyển thể từ hoạt động nguồn · tự luyện tập','sl-source');card.append(kind);
  card.addEventListener('submit',e=>{e.preventDefault();const v=value();if(v===null||Array.isArray(v)&&(!v.length||v.includes(''))){feedback.textContent='Em hãy chọn đủ câu trả lời trước khi kiểm tra.';return;}if(q.type==='order'&&new Set(v).size!==v.length){feedback.textContent='Mỗi bước chỉ dùng một lần. Em hãy kiểm tra lại thứ tự.';return;}state.practice[q.id]={value:v,checked:true};save();show(v);score();document.dispatchEvent(new CustomEvent('practice-checked',{detail:{question:q.id,value:v}}));});
  card.addEventListener('change',()=>{state.practice[q.id]={value:value(),checked:false};feedback.textContent='';save();score();});
  if(state.practice[q.id]?.checked)show(old);workspace.append(card);
 });score();setupPracticePager();}
 render();document.getElementById('resetPractice').onclick=()=>{state.practice={};save();render();};
 const galleryButton=document.getElementById('toggleGallery');function gallery(){const grid=state.gallery==='grid';document.querySelectorAll('.sl-gallery').forEach(x=>x.classList.toggle('sl-slides',!grid));galleryButton.textContent='Ảnh: chuyển sang dạng '+(grid?'trượt ngang':'lưới');}gallery();galleryButton.onclick=()=>{state.gallery=state.gallery==='grid'?'slides':'grid';save();gallery();};
 document.querySelectorAll('.sl-gallery').forEach(x=>x.addEventListener('keydown',e=>{if(e.target!==x||!['ArrowLeft','ArrowRight'].includes(e.key))return;e.preventDefault();x.scrollBy({left:(e.key==='ArrowRight'?1:-1)*250,behavior:'smooth'});}));
 const dialog=document.getElementById('imageDialog');document.querySelectorAll('[data-full]').forEach(x=>x.onclick=()=>{dialog.querySelector('img').src=x.dataset.full;dialog.querySelector('img').alt=x.querySelector('img').alt;dialog.querySelector('p').textContent=x.closest('figure').querySelector('figcaption').textContent;dialog.showModal();});document.getElementById('closeImage').onclick=()=>dialog.close();
 function reveal(id){const target=document.getElementById(id);if(!target)return;let el=target;while(el){if(el.tagName==='DETAILS')el.open=true;el=el.parentElement;}target.scrollIntoView({behavior:matchMedia('(prefers-reduced-motion: reduce)').matches?'instant':'smooth',block:'start'});}
 document.addEventListener('click',e=>{const a=e.target.closest('a[href^="#"]');if(a)reveal(a.getAttribute('href').slice(1));});window.addEventListener('hashchange',()=>reveal(location.hash.slice(1)));if(location.hash)reveal(location.hash.slice(1));
 const read=document.getElementById('readLesson'),speechStatus=document.getElementById('speechStatus');
 if(read&&speechStatus){
  const audio=new Audio();
  let run=0, controller, url='', waitingForTap=false, usingDevice=false, currentPart=0, pausedByUser=false, playbackRate=1;
  const speech=cfg.speech;
  function releaseAudio(){
   audio.onended=null;
   audio.onerror=null;
   audio.pause();
   audio.removeAttribute('src');
   if(url)URL.revokeObjectURL(url);
   url='';
  }
  function stopReading(message=''){
   document.dispatchEvent(new CustomEvent('lesson-narration-stop',{detail:{message}}));
   run++;
   pausedByUser=false;
   controller?.abort();
   controller=null;
   waitingForTap=false;
   releaseAudio();
   if(usingDevice&&'speechSynthesis'in window)speechSynthesis.cancel();
   usingDevice=false;
   read.setAttribute('aria-pressed','false');
   speechStatus.textContent=message;
  }
  function readOnDevice(id,startPart=0){
   if(id!==run||usingDevice)return;
   releaseAudio();
   controller?.abort();
   controller=null;
   if(!('speechSynthesis'in window)){
    stopReading('Thiết bị chưa hỗ trợ đọc văn bản.');
    return;
   }
   const fallback=[cfg.title,...[...document.querySelectorAll('.sl-reading-column [data-lesson-prose] > p')].map(el=>el.textContent)];
   const source=cfg.readingParts?.length?cfg.readingParts.slice(startPart):fallback;
   const phrases=source.flatMap((part,i)=>(part.replace(/\s+/gu,' ').match(/.{1,280}(?:\s|$)|.{1,280}/gu)||[]).map(text=>({text,index:startPart+i})));
   waitingForTap=false;
   usingDevice=true;
   speechStatus.textContent=startPart>0?'Gemini chưa phát được đoạn tiếp theo. Đang đọc phần còn lại bằng giọng thiết bị.':'Đang đọc bằng giọng thiết bị · bấm lại để dừng.';
   const voice=speechSynthesis.getVoices().find(item=>/^vi(?:-|$)/i.test(item.lang))||null;
   let cursor=0;
   function speakNext(){
    if(id!==run)return;
    if(cursor===phrases.length){stopReading('Đã đọc xong.');return;}
    const phrase=phrases[cursor++];
    document.dispatchEvent(new CustomEvent('lesson-narration-part',{detail:{index:phrase.index}}));
    const utterance=new SpeechSynthesisUtterance(phrase.text.trim());
    utterance.lang='vi-VN';
    utterance.rate=.85*playbackRate;
    utterance.voice=voice;
    utterance.onend=speakNext;
    utterance.onerror=()=>{if(id===run)stopReading('Thiết bị chưa phát được giọng đọc tiếng Việt.');};
    speechSynthesis.speak(utterance);
    if(pausedByUser)speechSynthesis.pause();
   }
   speakNext();
  }
  async function playAudio(id){
   try{
    if(pausedByUser)return;
    audio.playbackRate=playbackRate;
    await audio.play();
    document.dispatchEvent(new CustomEvent('lesson-narration-audio',{detail:{audio}}));
    if(id===run&&!usingDevice)speechStatus.textContent='Đang đọc bằng giọng Gemini · đoạn '+(currentPart+1)+'/'+speech.parts+' · bấm lại để dừng.';
   }catch(error){
    if(id!==run)return;
    if(usingDevice)return;
    if(error.name==='NotAllowedError'){
     waitingForTap=true;
     speechStatus.textContent='Âm thanh đã sẵn sàng. Bấm lại để phát.';
    }else readOnDevice(id,currentPart);
   }
  }
  async function readPart(index,id){
   if(index===speech.parts){stopReading('Đã đọc xong.');return;}
   currentPart=index;
   document.dispatchEvent(new CustomEvent('lesson-narration-part',{detail:{index}}));
   releaseAudio();
   speechStatus.textContent='Đang chuẩn bị đoạn '+(index+1)+'/'+speech.parts+'…';
   try{
    const response=await fetch('/nghe-bai-hoc.php',{
     method:'POST', signal:controller.signal,
     body:new URLSearchParams({lesson:cfg.key,part:String(index),csrf:speech.csrf})
    });
    if(!response.ok||!response.headers.get('Content-Type')?.startsWith('audio/wav'))throw new Error('Speech unavailable');
    const blob=await response.blob();
    if(id!==run)return;
    url=URL.createObjectURL(blob);
    audio.src=url;
    audio.onended=()=>{if(id===run)readPart(index+1,id);};
    audio.onerror=()=>readOnDevice(id,index);
    await playAudio(id);
   }catch(error){
    if(id!==run)return;
    readOnDevice(id,index);
   }
  }
  read.addEventListener('click',()=>{
   if(waitingForTap){waitingForTap=false;void playAudio(run);return;}
   if(controller||usingDevice){stopReading('Đã dừng nghe đọc.');return;}
   const id=++run;
   read.setAttribute('aria-pressed','true');
   if(speech?.parts){controller=new AbortController();void readPart(0,id);}
   else readOnDevice(id);
  });
  window.GDDP_NARRATION={start(index=0){stopReading();const id=++run;read.setAttribute('aria-pressed','true');if(speech?.parts){controller=new AbortController();void readPart(index,id);}else readOnDevice(id,index);},stop:()=>stopReading(),setRate(rate){playbackRate=rate;audio.playbackRate=rate;},pause(){pausedByUser=true;if(usingDevice)speechSynthesis.pause();else audio.pause();},resume(){pausedByUser=false;if(usingDevice)speechSynthesis.resume();else if(audio.src)void playAudio(run);},get audio(){return usingDevice?null:audio;}};
  window.addEventListener('pagehide',()=>stopReading());
 }
 document.querySelectorAll('[data-load-lesson-map]').forEach(button=>button.addEventListener('click',()=>{const frame=button.parentElement.querySelector('[data-lesson-map]');frame.src='/ban-do-bai-hoc.php?lesson='+encodeURIComponent(button.dataset.loadLessonMap);frame.hidden=false;button.hidden=true;}));
 // Reader controls never modify lesson content or answer state.
 const fontSizes=[-2,0,2,4];let fontStep=1;
 try{const saved=Number(localStorage.getItem('gddp-font-step'));if(Number.isInteger(saved)&&saved>=0&&saved<4&&localStorage.getItem('gddp-font-step')!==null)fontStep=saved;}catch{}
 const baseSize=Number(cfg.grade)<=5?19:17;
 function resizeText(){document.body.style.setProperty('--lesson-body-size',(baseSize+fontSizes[fontStep])+'px');try{localStorage.setItem('gddp-font-step',String(fontStep));}catch{}}
 resizeText();document.getElementById('fontDown')?.addEventListener('click',()=>{fontStep=Math.max(0,fontStep-1);resizeText();});document.getElementById('fontUp')?.addEventListener('click',()=>{fontStep=Math.min(3,fontStep+1);resizeText();});
 const parts=[...document.querySelectorAll('.sl-reading-column > .sl-section')];const fold=document.getElementById('toggleSections');
 function updateFold(){if(fold)fold.textContent=parts.some(x=>x.open)?'Thu gọn các phần':'Mở các phần';} parts.forEach(x=>x.addEventListener('toggle',updateFold)); fold?.addEventListener('click',()=>{const collapse=parts.some(x=>x.open);parts.forEach(x=>x.open=!collapse);updateFold();});updateFold();
 document.getElementById('shareLesson')?.addEventListener('click',async()=>{const status=document.getElementById('shareStatus');const url=new URL('/bai-hoc.php',location.origin);url.searchParams.set('lesson',cfg.key);try{if(navigator.share)await navigator.share({title:cfg.title,url:url.href});else if(navigator.clipboard){await navigator.clipboard.writeText(url.href);status.textContent='Đã sao chép liên kết bài học.';}else{status.textContent='Liên kết bài học: '+url.href;}}catch(error){if(error.name!=='AbortError')status.textContent='Liên kết bài học: '+url.href;}});
 let scheduled=false;function updateReading(){scheduled=false;const links=[...document.querySelectorAll('.sl-contents a[href^="#"]')];let current=links[0];for(const a of links){const section=document.querySelector(a.getAttribute('href'));if(section&&section.getBoundingClientRect().top<=160)current=a;}links.forEach(a=>{if(a===current)a.setAttribute('aria-current','location');else a.removeAttribute('aria-current');});const start=document.querySelector('.sl-workspace')?.offsetTop||0;const length=document.documentElement.scrollHeight-innerHeight-start;const value=length>0?Math.round(Math.min(1,Math.max(0,(scrollY-start)/length))*100):0;const bar=document.getElementById('lessonProgress');if(bar)bar.value=value;const label=document.getElementById('lessonPercent');if(label)label.textContent=value+'%';}
 window.addEventListener('scroll',()=>{if(!scheduled){scheduled=true;requestAnimationFrame(updateReading);}},{passive:true});window.addEventListener('resize',updateReading);updateReading();
 window.dispatchEvent(new Event('lesson-ready'));
})();
