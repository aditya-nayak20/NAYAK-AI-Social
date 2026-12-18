/* Phase 124: current snapshots and recorded event flow, no inferred SLA. */
const el=id=>document.getElementById(id);
const form=el('analytics-filters'), message=el('analytics-message'), note=el('analytics-note'), summary=el('analytics-summary'), workload=el('analytics-workload'), flow=el('analytics-flow');
const api='../../../backend/php/api/orchestrator/production_audit_action_analytics.php';
let request;
function line(parent,tag,value){const node=document.createElement(tag);node.textContent=value;parent.append(node);return node;}
function pct(value){return value===null?'N/A':value+'%';}
function panel(title,values){const card=document.createElement('section');card.className='management-panel';line(card,'h3',title);for(const [key,value] of Object.entries(values))line(card,'p',key+': '+value);summary.append(card);}
function table(parent,caption,heads){
 const t=document.createElement('table');t.className='analytics-table';line(t,'caption',caption);
 const head=document.createElement('thead'),row=document.createElement('tr');
 for(const value of heads){const cell=line(row,'th',value);cell.scope='col';}head.append(row);t.append(head);
 const body=document.createElement('tbody');t.append(body);parent.append(t);return body;
}
function barCell(row,value,max,out=false){
 const cell=line(row,'td',String(value));cell.className='analytics-flow-cell';
 if(value>0){const bar=document.createElement('div');bar.className='analytics-bar'+(out?' analytics-bar-out':'');bar.style.width=(100*value/max)+'%';bar.setAttribute('aria-hidden','true');cell.append(bar);}
}
async function load(){
 if(request)request.abort();
 const current=new AbortController();request=current;summary.replaceChildren();workload.replaceChildren();flow.replaceChildren();note.textContent='';
 const channel=el('analytics-channel').value.trim();
 if(channel&&!/^[1-9][0-9]{0,14}$/.test(channel)){message.textContent='Enter a valid channel ID.';return;}
 const params=new URLSearchParams({days:el('analytics-days').value});if(channel)params.set('channel_id',channel);
 message.textContent='Loading analytics...';
 try{
  const response=await fetch(api+'?'+params,{cache:'no-store',signal:current.signal});
  const data=await response.json();if(current!==request)return;if(!response.ok)throw Error(data.error||'Analytics unavailable');
  const s=data.summary,d=data.deadlines,p=d.pending_states;
  panel('Current actions',{'Total':s.total,'Open':s.status.open,'In progress':s.status.in_progress,'Completed':s.status.completed,'Dismissed':s.status.dismissed});
  panel('Current completion shares',{'Completed / all':pct(s.completion_share_percent),'Closed / all':pct(s.closed_share_percent),'Pending':s.pending});
  panel('Pending deadline indicators',{'No deadline':p.unscheduled,'Scheduled':p.scheduled,'Due soon':p.due_soon,'Overdue':p.overdue,'Overdue / dated pending':pct(d.overdue_share_of_dated_pending_percent)});
  panel('Closed actions with current deadlines',{'Completed':d.completed_with_current_deadline,'Dismissed':d.dismissed_with_current_deadline});
  note.textContent='Snapshot '+data.as_of_utc+' UTC. Trend calendar clock: '+data.trend_clock_db+' (database clock). '+data.note;
  if(data.workload_truncated)line(workload,'p','Showing the 100 largest responsibility-label groups; overall summary is not capped.');
  if(data.workload.length){
   const body=table(workload,'Current pending actions',['Responsibility','Pending','In progress','Overdue']);
   for(const item of data.workload){const row=document.createElement('tr');line(row,'td',item.owner_type==='unassigned'?'Unassigned':item.owner_type+': '+item.owner_label);line(row,'td',String(item.pending));line(row,'td',String(item.in_progress));line(row,'td',String(item.overdue));body.append(row);}
  }else line(workload,'p','No pending actions.');
  const body=table(flow,'Daily activity · database calendar dates',['Date','Created','Entered pending','Left pending','Net flow','Reopened','Completed events','Dismissed events']);
  const max=Math.max(1,...data.daily.flatMap(day=>[day.entered_pending,day.left_pending]));
  for(const day of data.daily){const row=document.createElement('tr');line(row,'td',day.date);line(row,'td',String(day.created));barCell(row,day.entered_pending,max);barCell(row,day.left_pending,max,true);line(row,'td',String(day.net_pending_flow));line(row,'td',String(day.reopened_events));line(row,'td',String(day.completed_events));line(row,'td',String(day.dismissed_events));body.append(row);}
  message.textContent='Analytics loaded.';
 }catch(error){if(current===request&&error.name!=='AbortError')message.textContent='Could not load analytics: '+error.message;}
}
form.addEventListener('submit',event=>{event.preventDefault();load();});
const prefill=new URLSearchParams(location.search).get('channel_id');
if(prefill&&/^[1-9][0-9]{0,14}$/.test(prefill))el('analytics-channel').value=prefill;
load();
