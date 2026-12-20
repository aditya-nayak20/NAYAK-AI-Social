'use strict';
const el=id=>document.getElementById(id);
let plans=[],loaded=false,busy=false;
function text(parent,tag,value){const n=document.createElement(tag);n.textContent=value;parent.append(n);return n;}
function render(){
 const root=el('plans');root.replaceChildren();
 if(!loaded)return;
 const q=el('search').value.trim().toLowerCase(),state=el('filter').value;
 const matches=plans.filter(p=>(!state||p.editorial_status===state)&&(!el('issues').checked||p.integrity_warnings.length)&&(!q||(p.topic+' '+p.project_title).toLowerCase().includes(q)));
 text(root,'p',matches.length+' of '+plans.length+' latest plans shown (maximum 100).');
 for(const p of matches){
  const card=document.createElement('article');root.append(card);
  text(card,'h2',p.topic);
  text(card,'p',p.project_title+' · Plan #'+p.id+' · '+p.language+' · '+p.format_type+' · '+p.editorial_status);
  const stages=document.createElement('div');stages.className='stages';card.append(stages);
  for(const name of ['planner','script','seo']){
   const box=document.createElement('div');stages.append(box);text(box,'strong',name.toUpperCase());
   if(p[name+'_id']==null){text(box,'p','No verified linked task');continue;}
   text(box,'p','#'+p[name+'_id']+' · '+p[name+'_status']);text(box,'small','Updated '+p[name+'_updated']);
  }
  for(const issue of p.integrity_warnings)text(card,'p',issue).className='warning';
 }
}
el('load').addEventListener('submit',async event=>{
 event.preventDefault();if(busy)return;busy=true;loaded=false;plans=[];render();el('status').textContent='Loading…';
 const button=event.currentTarget.querySelector('button');button.disabled=true;
 try{
  const response=await fetch('../../../backend/php/api/planning/handoffs.php',{method:'POST',cache:'no-store',headers:{'X-App-Token':el('token').value}});
  const data=await response.json();
  if(!response.ok||data.read_only!==true||data.publishing_enabled!==false||!Array.isArray(data.plans))throw Error(data.error||'Invalid tracker response');
  plans=data.plans;loaded=true;render();el('status').textContent='Snapshot loaded. No production action taken.';
 }catch(error){el('status').textContent='Unable to load: '+error.message;}
 finally{busy=false;button.disabled=false;el('token').value='';}
});
el('search').addEventListener('input',render);el('filter').addEventListener('change',render);el('issues').addEventListener('change',render);
