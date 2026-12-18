(() => {
 const api='../../../backend/php/api/',message=document.getElementById('message'),list=document.getElementById('schedule-list');
 const token=()=>document.querySelector('#calendar-form [name=token]').value;
 async function request(path,body){
  const response=await fetch(api+'orchestrator/'+path,body===undefined?{cache:'no-store'}:{method:'POST',headers:{'Content-Type':'application/json','X-App-Token':token()},body:JSON.stringify(body)});
  const data=await response.json().catch(()=>({}));if(!response.ok)throw Error(data.error||'Request failed');return data;
 }
 async function projects(){
  try{const response=await fetch(api+'projects/index.php');const data=await response.json();const select=document.getElementById('schedule-project');select.replaceChildren(new Option('Select project',''));for(const p of data.projects||[])select.add(new Option('#'+p.id+' '+p.title,String(p.id)));}
  catch(e){message.textContent=e.message;}
 }
 async function refresh(){
  try{const data=await request('schedules.php');list.replaceChildren();
   for(const s of data.schedules){const row=document.createElement('p');row.textContent='#'+s.id+' · '+s.channel_name+' · '+s.topic+' · every '+s.interval_hours+'h · next UTC '+s.next_run_at+' · '+(Number(s.enabled)?'Enabled':'Disabled');
    const button=document.createElement('button');button.textContent=Number(s.enabled)?'Disable':'Enable';
    button.addEventListener('click',async()=>{const enable=!Number(s.enabled);if(!confirm((enable?'Enable':'Disable')+' schedule #'+s.id+'?'))return;try{await request('schedule_toggle.php',{schedule_id:Number(s.id),enabled:enable});await refresh();}catch(e){message.textContent=e.message;}});
    row.append(button);list.append(row);
   }if(!data.schedules.length)list.textContent='No AI schedules.';
  }catch(e){list.textContent='Scheduler unavailable: '+e.message+' (migration 008 required)';}
 }
 document.getElementById('schedule-form').addEventListener('submit',async e=>{e.preventDefault();
  const date=new Date(document.getElementById('schedule-first').value);
  if(Number.isNaN(date.getTime())){message.textContent='Invalid first run time';return;}
  try{const result=await request('schedules.php',{project_id:Number(document.getElementById('schedule-project').value),topic:document.getElementById('schedule-topic').value.trim(),format:document.getElementById('schedule-format').value,interval_hours:Number(document.getElementById('schedule-hours').value),next_run_at_utc:date.toISOString().replace('.000Z','Z')});message.textContent='Schedule #'+result.schedule_id+' created disabled.';await refresh();}catch(e){message.textContent=e.message;}
 });
 document.getElementById('schedule-tick').addEventListener('click',async()=>{if(!confirm('Queue one due Planner task? No AI execution or publishing.'))return;try{const result=await request('schedule_tick.php',{});message.textContent=result.status==='queued'?'Queued Planner task #'+result.task_id:'No due schedules';await refresh();}catch(e){message.textContent=e.message;}});
 document.getElementById('schedule-refresh').addEventListener('click',refresh);
 projects();refresh();
})();