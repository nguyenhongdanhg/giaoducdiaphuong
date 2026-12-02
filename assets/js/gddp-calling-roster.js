/* Standalone public learning games: the roster stays in this browser, never sent to a server. */
(function(){
  const key='gddp_wheel_names';
  const $=id=>document.getElementById(id);
  const names=()=>{try{return (localStorage.getItem(key)||'').split(/[\n,;]+/).map(x=>x.trim()).filter(Boolean)}catch(e){return []}};
  const data=names(),rosterData=$('rosterData'),sel=$('classSelect'),opt=sel.querySelector('option[value="my"]');
  rosterData.textContent=JSON.stringify({my:data.map((name,i)=>({id:'local-'+i,name,gender:''}))});
  if(opt)opt.textContent='Danh sách của tôi · '+data.length+' học sinh';
  if(data.length)sel.value='my';
  const list=$('list');
  if(list)list.addEventListener('input',()=>{try{localStorage.setItem(key,list.value)}catch(e){}});
})();
