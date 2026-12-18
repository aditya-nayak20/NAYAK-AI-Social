const select=document.getElementById('channel-filter'),status=document.getElementById('status'),cards=document.getElementById('channels'),totals=document.getElementById('totals');
const labels={projects:'Projects',tasks_queued:'AI tasks queued',tasks_failed:'AI tasks failed',quality_pending:'Quality reviews',scenes_pending:'Scenes to review',images_queued:'Images queued',images_failed:'Images failed',images_pending_review:'Images to review',media_pending:'Media to approve',media_ready:'Media ready to render',videos_rendered:'Videos rendered',renders_failed:'Render failures'};
function metric(parent,key,value){const wrap=document.createElement('div');wrap.className='total';const label=document.createElement('span');label.textContent=labels[key]||key;const number=document.createElement('strong');number.textContent=String(value);wrap.append(number,label);parent.append(wrap);}
async function refresh(){
 status.textContent='Loading local production status...';
 try{
  const response=await fetch('../../../backend/php/api/orchestrator/production_dashboard.php',{cache:'no-store'});
  const data=await response.json();if(!response.ok)throw Error(data.error||'Failed to load');
  const selected=select.value;select.replaceChildren(new Option('All channels',''));
  for(const c of data.channels)select.add(new Option(c.name+' ('+c.platform+')',String(c.channel_id)));
  select.value=selected;
  totals.replaceChildren();cards.replaceChildren();
  for(const [key,value] of Object.entries(data.totals))metric(totals,key,value);
  for(const c of data.channels){
   if(selected&&String(c.channel_id)!==selected)continue;
   const card=document.createElement('article');card.className='channel-card';
   const title=document.createElement('h2');title.textContent=c.channel_name;card.append(title);
   const subtitle=document.createElement('p');subtitle.textContent=c.platform+' · '+(Number(c.enabled)?'Channel enabled':'Channel disabled');card.append(subtitle);
   const list=document.createElement('dl');
   for(const key of Object.keys(labels)){const dt=document.createElement('dt');dt.textContent=labels[key];const dd=document.createElement('dd');dd.textContent=String(c[key]??0);list.append(dt,dd);}
   card.append(list);cards.append(card);
  }
  if(!data.channels.length)cards.textContent='No channels created yet.';
  document.getElementById('unassigned').textContent='Projects without a channel: '+data.unassigned_projects;
  status.textContent='Read-only snapshot loaded. Refresh to update.';
 }catch(e){status.textContent='Error: '+e.message;}
}
select.addEventListener('change',refresh);
document.getElementById('refresh').addEventListener('click',refresh);refresh();
