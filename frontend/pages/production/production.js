const select=document.getElementById('channel-filter'),status=document.getElementById('status'),cards=document.getElementById('channels'),totals=document.getElementById('totals');
const labels={projects:'Projects',tasks_queued:'AI tasks queued',tasks_failed:'AI tasks failed',quality_pending:'Quality reviews',scenes_pending:'Scenes to review',images_queued:'Images queued',images_failed:'Images failed',images_pending_review:'Images to review',media_pending:'Media to approve',media_ready:'Media ready to render',videos_rendered:'Videos rendered',renders_failed:'Render failures'};
function metric(parent,key,value){const wrap=document.createElement('div');wrap.className='total';const label=document.createElement('span');label.textContent=labels[key]||key;const number=document.createElement('strong');number.textContent=String(value);wrap.append(number,label);parent.append(wrap);}
async function refresh(){
 status.textContent='Loading local production status...';
 try{
  const response=await fetch('../../../backend/php/api/orchestrator/production_dashboard.php',{cache:'no-store'});
  const data=await response.json();if(!response.ok)throw Error(data.error||'Failed to load');
  const healthResponse=await fetch('../../../backend/php/api/orchestrator/production_status.php',{cache:'no-store'});
  const health=await healthResponse.json();if(!healthResponse.ok)throw Error(health.error||'Health unavailable');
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
   card.append(list);card.dataset.channelId=String(c.channel_id);cards.append(card);
  }
  const pausedById=new Map(health.channels.map(x=>[String(x.channel_id),Number(x.paused)===1]));
  for(const c of data.channels){
   const card=[...cards.children].find(x=>x.dataset.channelId===String(c.channel_id));
   if(!card)continue;
   const paused=pausedById.get(String(c.channel_id))||false;
   const btn=document.createElement('button');btn.type='button';btn.textContent=paused?'Resume Image Queue':'Pause Image Queue';
   btn.addEventListener('click',async()=>{if(!confirm((paused?'Resume':'Pause')+' new scene image claims for '+c.channel_name+'?'))return;
    try{await write('production_control.php',{channel_id:Number(c.channel_id),paused:!paused,confirmation:'CHANGE_PRODUCTION_STATE'});await refresh();}
    catch(e){status.textContent=e.message;}
   });card.append(btn);
  }
  const workers=document.getElementById('worker-health'),failures=document.getElementById('failed-images');workers.replaceChildren();failures.replaceChildren();
  const stale=document.createElement('p');stale.textContent='Potentially stale running image jobs (>20 min): '+health.stale_running_images;workers.append(stale);
  for(const w of health.worker_heartbeats){const item=document.createElement('p');item.textContent=w.worker_name+': '+w.last_status+' · last finished '+(w.last_finished_at||'never')+' · '+w.detail;workers.append(item);}
  for(const failed of health.failed_images){const item=document.createElement('p');item.textContent='Scene #'+failed.scene_id+' · '+(failed.channel_name||'Unassigned')+' · attempts '+failed.attempts+' · '+(failed.error_message||'Failed');
   const btn=document.createElement('button');btn.type='button';btn.textContent='Retry Failed Image';btn.disabled=Number(failed.attempts)>=3;
   btn.addEventListener('click',async()=>{if(!confirm('Retry failed scene #'+failed.scene_id+' after checking logs?'))return;
    try{await write('scene_image_retry.php',{scene_id:Number(failed.scene_id),confirmation:'RETRY_SCENE_IMAGE'});await refresh();}
    catch(e){status.textContent=e.message;}
   });item.append(btn);failures.append(item);
  }
  if(!data.channels.length)cards.textContent='No channels created yet.';
  document.getElementById('unassigned').textContent='Projects without a channel: '+data.unassigned_projects;
  status.textContent='Read-only snapshot loaded. Refresh to update.';
 }catch(e){status.textContent='Error: '+e.message;}
}
async function write(path,body){
 const token=document.getElementById('write-token').value;
 if(token.length<24)throw Error('Enter local write token first');
 const response=await fetch('../../../backend/php/api/orchestrator/'+path,{method:'POST',headers:{'Content-Type':'application/json','X-App-Token':token},body:JSON.stringify(body)});
 const data=await response.json();if(!response.ok)throw Error(data.error||'Action failed');return data;
}
select.addEventListener('change',refresh);
document.getElementById('refresh').addEventListener('click',refresh);refresh();
