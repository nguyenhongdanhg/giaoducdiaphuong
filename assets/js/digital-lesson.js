'use strict';
(()=>{
 const cfg=window.GDDP_LESSON,questions=window.GDDP_PRACTICE||[];
 const storage='gddp-'+cfg.key+'-'+(window.GDDP_LEARNER||'guest');
 let state={answers:{},practice:{},gallery:'slides'};
 try{const old=JSON.parse(localStorage.getItem(storage)||'null');if(old&&old.answers&&old.practice&&typeof old.answers==='object'&&typeof old.practice==='object')state={...state,...old};}catch{}
 function save(){try{localStorage.setItem(storage,JSON.stringify(state));}catch{}}
 window.pilot={getState:()=>state};
 document.querySelectorAll('[data-note]').forEach(x=>{x.value=typeof state.answers[x.dataset.note]==='string'?state.answers[x.dataset.note]:'';x.addEventListener('input',()=>{state.answers[x.dataset.note]=x.value;save();});});
 function node(tag,text,cls){const x=document.createElement(tag);if(text!==undefined)x.textContent=text;if(cls)x.className=cls;return x;}
 const workspace=document.getElementById('practiceWorkspace');
 function correct(q,v){if(q.type==='multiple')return JSON.stringify([...v].sort((a,b)=>a-b))===JSON.stringify(q.answer);return JSON.stringify(v)===JSON.stringify(q.answer);}
 function score(){let done=0,good=0;questions.forEach(q=>{if(state.practice[q.id]?.checked){done++;if(correct(q,state.practice[q.id].value))good++;}});document.getElementById('practiceScore').textContent=done?'Đã kiểm tra '+done+'/'+questions.length+' câu · '+good+' câu đúng.':'';}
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
 });score();}
 render();document.getElementById('resetPractice').onclick=()=>{state.practice={};save();render();};
 const galleryButton=document.getElementById('toggleGallery');function gallery(){const grid=state.gallery==='grid';document.querySelectorAll('.sl-gallery').forEach(x=>x.classList.toggle('sl-slides',!grid));galleryButton.textContent='Ảnh: chuyển sang dạng '+(grid?'trượt ngang':'lưới');}gallery();galleryButton.onclick=()=>{state.gallery=state.gallery==='grid'?'slides':'grid';save();gallery();};
 document.querySelectorAll('.sl-gallery').forEach(x=>x.addEventListener('keydown',e=>{if(e.target!==x||!['ArrowLeft','ArrowRight'].includes(e.key))return;e.preventDefault();x.scrollBy({left:(e.key==='ArrowRight'?1:-1)*250,behavior:'smooth'});}));
 const dialog=document.getElementById('imageDialog');document.querySelectorAll('[data-full]').forEach(x=>x.onclick=()=>{dialog.querySelector('img').src=x.dataset.full;dialog.querySelector('img').alt=x.querySelector('img').alt;dialog.querySelector('p').textContent=x.closest('figure').querySelector('figcaption').textContent;dialog.showModal();});document.getElementById('closeImage').onclick=()=>dialog.close();
 function reveal(id){const target=document.getElementById(id);if(!target)return;let el=target;while(el){if(el.tagName==='DETAILS')el.open=true;el=el.parentElement;}target.scrollIntoView({behavior:matchMedia('(prefers-reduced-motion: reduce)').matches?'instant':'smooth',block:'start'});}
 document.addEventListener('click',e=>{const a=e.target.closest('a[href^="#"]');if(a)reveal(a.getAttribute('href').slice(1));});window.addEventListener('hashchange',()=>reveal(location.hash.slice(1)));if(location.hash)reveal(location.hash.slice(1));
 const read=document.getElementById('readLesson'),status=document.getElementById('speechStatus');let reading=false;
 read.onclick=()=>{if(!('speechSynthesis'in window)){status.textContent='Thiết bị chưa hỗ trợ đọc văn bản.';return;}if(reading){speechSynthesis.cancel();reading=false;status.textContent='Đã dừng nghe đọc.';return;}const text=[cfg.title,...document.querySelectorAll('#kien-thuc .sl-content > div > p')].map(x=>typeof x==='string'?x:x.textContent).join('. ');const u=new SpeechSynthesisUtterance(text);u.lang='vi-VN';u.rate=.85;u.onend=()=>{reading=false;status.textContent='Đã đọc xong.';};u.onerror=()=>{reading=false;status.textContent='Thiết bị chưa phát được giọng đọc tiếng Việt.';};reading=true;status.textContent='Đang đọc bằng giọng của thiết bị · bấm lại để dừng.';speechSynthesis.speak(u);};window.addEventListener('pagehide',()=>{if('speechSynthesis'in window)speechSynthesis.cancel();});
 window.dispatchEvent(new Event('lesson-ready'));
})();
