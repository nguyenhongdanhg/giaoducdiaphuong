'use strict';
(()=>{const root=document.getElementById('ai-answer');if(!root)return;
const raw=root.textContent;const lines=raw.replace(/\r\n?/g,'\n').split('\n');const out=document.createDocumentFragment();
function inline(el,s){const re=/(\*\*[^*\n]+\*\*|__[^_\n]+__|\*[^*\n]+\*|`[^`\n]+`|\[\d+\])/g;let last=0;for(const m of s.matchAll(re)){el.append(document.createTextNode(s.slice(last,m.index)));let tag='strong',v=m[0];if(v[0]==='['){tag='span'}else if(v.startsWith('**')||v.startsWith('__')){v=v.slice(2,-2)}else{tag=v[0]==='*'?'em':'code';v=v.slice(1,-1)}const n=document.createElement(tag);n.textContent=v;if(tag==='span')n.className='ai-source-ref';el.append(n);last=m.index+m[0].length}el.append(document.createTextNode(s.slice(last)))}
function add(tag,s,parent=out){const e=document.createElement(tag);inline(e,s);parent.append(e);return e}
const cells=s=>s.trim().replace(/^\||\|$/g,'').split('|').map(x=>x.trim());
const sep=s=>/^\s*\|?\s*:?-{3,}:?\s*(?:\|\s*:?-{3,}:?\s*)+\|?\s*$/.test(s||'');
let i=0;while(i<lines.length){let line=lines[i].trim();if(!line){i++;continue}let m;
if((m=line.match(/^(#{1,6})\s+(.+)$/))){add(m[1].length<=2?'h2':'h3',m[2]);i++;continue}
if(/^\*\*[^*]+\*\*:?$/.test(line)){add('h3',line.replace(/^\*\*|\*\*(?=:?$)/g,''));i++;continue}
if(/^(-{3,}|\*{3,})$/.test(line)){out.append(document.createElement('hr'));i++;continue}
if(line.includes('|')&&sep(lines[i+1])){const wrap=document.createElement('div');wrap.className='ai-table-wrap';const table=document.createElement('table');const head=table.createTHead().insertRow();const headers=cells(line);headers.forEach(x=>add('th',x,head));const body=table.createTBody();i+=2;while(i<lines.length&&lines[i].includes('|')&&lines[i].trim()){const row=body.insertRow();cells(lines[i++]).forEach(x=>add('td',x,row))}wrap.append(table);out.append(wrap);continue}
if((m=line.match(/^([-+*]|\d+[.)])\s+(.+)$/))){const ordered=/^\d/.test(m[1]);const list=document.createElement(ordered?'ol':'ul');if(ordered)list.start=parseInt(m[1],10);while(i<lines.length){const item=lines[i].trim().match(/^([-+*]|\d+[.)])\s+(.+)$/);if(!item||/^\d/.test(item[1])!==ordered)break;add('li',item[2],list);i++}out.append(list);continue}
if(line.startsWith('>')){const quote=[];while(i<lines.length&&lines[i].trim().startsWith('>'))quote.push(lines[i++].trim().replace(/^>\s?/,''));add('blockquote',quote.join('\n'));continue}
add('p',line);i++}
root.replaceChildren(out);root.classList.add('ai-formatted');
})();