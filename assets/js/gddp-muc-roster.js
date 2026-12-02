/* Public bridge for the original CDS Mực scene: user-supplied names only, local browser storage. */
(()=>{
'use strict';
const field=document.getElementById('rosterData');
const select=document.getElementById('classSelect');
if(!field||!select)return;
const key='gddp_wheel_names';
let raw='';
try{raw=localStorage.getItem(key)||''}catch(_){}
const names=raw.split(/[\n,;]+/).map(n=>n.trim()).filter(Boolean).slice(0,150);
field.textContent=JSON.stringify({my:names.map((name,i)=>({id:'gddp-local-'+i,name,gender:''}))});
const opt=select.querySelector('option[value="my"]');
if(opt){opt.textContent='Danh sách của tôi · '+names.length+' học sinh'}
if(names.length)select.value='my';
if(!names.length){
const helper=document.createElement('p');
helper.className='help';
const link=document.createElement('a');
link.href='/tien-ich.php#goi-ten';
link.textContent='Nhập tên học sinh từ tiện ích lớp học';
helper.append('Chưa có danh sách. ',link,' và quay lại trò chơi.');
select.parentElement?.append(helper);
}
})();
