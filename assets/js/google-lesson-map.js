'use strict';
// Google owns the embedded rendering; no Google boundary geometry is extracted.
window.gddpGoogleQuery=(ctx,value)=>{
 const q=ctx.queries.find(p=>p.id===value);if(q)return q.query;
 const p=ctx.places.find(p=>p.id===value);if(p)return p.name+', Tuyên Quang, Việt Nam';
 return 'Tuyên Quang, Việt Nam';
};
(()=>{const $=id=>document.getElementById(id),ctx=JSON.parse($('mapContext').textContent),mode=$('mode'),frame=$('googleMap');let active=false,oldStatus='';
for(const p of [...ctx.places,...ctx.queries]){const option=document.createElement('option');option.value=p.id;option.textContent=p.name;$('place').append(option);}
$('place').value=ctx.place||'';
function update(){const query=window.gddpGoogleQuery(ctx,$('place').value);const src='https://maps.google.com/maps?'+new URLSearchParams({q:query,hl:'vi',output:'embed'});if(frame.getAttribute('src')!==src)frame.src=src;$('openGoogle').href='https://www.google.com/maps/search/?'+new URLSearchParams({api:'1',query});$('mapStatus').textContent='Google Maps · '+query+' · thử nghiệm hiển thị đường bao của Google.';}
mode.addEventListener('change',event=>{if(mode.value==='google'){event.stopImmediatePropagation();if(!active)oldStatus=$('mapStatus').textContent;active=true;$('map').hidden=true;frame.hidden=false;$('googleNote').hidden=false;$('showReference').parentElement.hidden=true;$('currentBoundaryControl').hidden=true;$('boundaryStatus').hidden=true;$('placeInfo').hidden=true;update();}else if(active){active=false;frame.hidden=true;frame.removeAttribute('src');$('map').hidden=false;$('googleNote').hidden=true;$('showReference').parentElement.hidden=false;$('currentBoundaryControl').hidden=$('showBoundaries').disabled;$('boundaryStatus').hidden=false;$('placeInfo').hidden=false;$('mapStatus').textContent=oldStatus;requestAnimationFrame(()=>{window.dispatchEvent(new Event('resize'));$('place').dispatchEvent(new Event('change'));});}},true);
$('place').addEventListener('change',event=>{if(!active)return;event.stopImmediatePropagation();update();},true);
$('overview').addEventListener('click',event=>{if(!active)return;event.stopImmediatePropagation();$('place').value='';update();},true);
frame.addEventListener('load',()=>{if(active)$('mapStatus').textContent='Bản đồ nhúng Google Maps. Nếu thiếu đường bao, thử “Mở trên Google Maps”.';});
if(new URLSearchParams(location.search).get('mode')==='google'){mode.value='google';mode.dispatchEvent(new Event('change'));}
})();
