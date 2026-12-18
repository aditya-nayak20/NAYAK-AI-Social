const channel=document.getElementById('channel'),summary=document.getElementById('summary'),pipelines=document.getElementById('pipelines'),status=document.getElementById('status');
const make=(tag,value)=>{const n=document.createElement(tag);if(value!==undefined)n.textContent=String(value);return n;};
function taskClass(s){return s==='failed'?'error':s==='awaiting_review'?'warning':s==='running'?'ok':'muted';}
async function refresh(){
 status.textContent='Loading pipeline status...';summary.replaceChildren();pipelines.replaceChildren();
 try{
  const url='../../../backend/php/api/orchestrator/pipeline_monitor.php'+(channel.value?'?channel_id='+encodeURIComponent(channel.value):'');
  const response=await fetch(url,{cache:'no-store'}),data=await response.json();
  if(!response.ok)throw Error(data.error||'Unable to load monitor');
  const selected=channel.value;channel.replaceChildren();
  const all=make('option','All channels');all.value='';channel.append(all);
  for(const c of data.channels){
   const option=make('option',c.channel_name+' ('+c.platform+')');option.value=c.channel_id;channel.append(option);
   const card=make('article');card.className='card';card.append(make('h3',c.channel_name));
   card.append(make('p',(Number(c.paused)?'Paused':'Active')+' · '+c.pipelines+' pipelines · '+c.tasks+' tasks'));
   card.append(make('p','Queued '+c.queued+' · Running '+c.running+' · Review '+c.awaiting_review+' · Failed '+c.failed));summary.append(card);
  }
  channel.value=selected;
  for(const p of data.pipelines){
   const card=make('article');card.className='card';card.append(make('h3',p.project_title));
   card.append(make('p',p.channel_name+' · Project #'+p.project_id+' · Idea #'+p.idea_id));
   for(const agent of ['planner','script','seo']){
    const matching=p.tasks.filter(t=>t.agent===agent);
    if(!matching.length){const line=make('p',agent.toUpperCase()+' · Not queued yet');line.className='muted';card.append(line);continue;}
    for(const t of matching){
     const line=make('div');line.className='task';line.append(make('strong',agent.toUpperCase()+' #'+t.task_id));
     const badge=make('span',t.status);badge.className='status '+taskClass(t.status);line.append(badge);
     if(t.quality_status)line.append(make('p','Quality: '+t.quality_status+(t.quality_score===null?'':' · score '+t.quality_score)));
     line.append(make('p','Attempts '+t.attempts+'/'+t.max_attempts+' · '+t.updated_at));card.append(line);
    }
   }
   pipelines.append(card);
  }
  if(!data.pipelines.length)pipelines.textContent='No approved-idea pipelines started yet.';
  if(!data.channels.length)summary.textContent='No channels configured.';
  status.textContent='Updated. This view does not execute tasks.';
 }catch(e){status.textContent='Monitor error: '+e.message;}
}
document.getElementById('refresh').addEventListener('click',refresh);
channel.addEventListener('change',refresh);refresh();
