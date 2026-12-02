/* Local-only roster manager, shared by all three public calling games. */
(()=>{'use strict';
const $=id=>document.getElementById(id);
const select=$('classSelect'),data=$('rosterData'),className=$('className'),classNames=$('classNames'),save=$('saveClass');
if(!select||!data||!save)return;
const key='gddp.calling.rosters.v1';
window.GDDP_CALL_ROSTERS={};
const isMuc=document.body.dataset.game==='muc';
let rosters={};
try{const stored=JSON.parse(localStorage.getItem(key)||'{}');if(stored&&typeof stored==='object'&&!Array.isArray(stored))rosters=stored;}catch{}
function rows(raw){return raw.split(/[\r\n]+/).map(x=>x.trim()).filter(Boolean).slice(0,150);}
function render(){window.GDDP_CALL_ROSTERS=rosters;const previous=select.value;select.querySelectorAll('option:not(:first-child)').forEach(x=>x.remove());Object.keys(rosters).sort((a,b)=>a.localeCompare(b,'vi')).forEach(name=>{const opt=document.createElement('option');opt.value=name;opt.textContent=name+' · '+rosters[name].length+' học sinh';select.append(opt)});data.textContent=JSON.stringify(rosters);if(Object.prototype.hasOwnProperty.call(rosters,previous))select.value=previous;}
render();window.GDDP_CALL_ROSTERS=rosters;
function syncEditor(){const name=select.value;className.value=name;classNames.value=name?(rosters[name]||[]).map(s=>s.name).join('\n'):'';}
save.addEventListener('click',()=>{
const name=className.value.trim().slice(0,70),names=rows(classNames.value);
if(!name||!names.length){alert('Nhập tên lớp và ít nhất một học sinh.');return;}
rosters[name]=names.map((n,i)=>({id:name+':'+(i+1),name:n,gender:''}));
try{localStorage.setItem(key,JSON.stringify(rosters));}catch{alert('Không lưu được danh sách; trình duyệt có thể đang chặn lưu trữ.');}
render();select.value=name;data.textContent=JSON.stringify(rosters);select.dispatchEvent(new Event('change',{bubbles:true}));syncEditor();
});
select.addEventListener('change',syncEditor);
const first=Object.keys(rosters)[0];if(first&&select.value===''){select.value=first;/* game initializes after this script, taking select.value */}
syncEditor();
})();