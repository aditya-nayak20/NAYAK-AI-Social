/* Phase 123: exact filtered statistics and local CSV downloads. */
const el=id=>document.getElementById(id);
const form=el('report-filters'), message=el('report-message'), note=el('report-note'), summary=el('report-summary'), preview=el('report-preview');
const download=el('report-download'), statsDownload=el('report-summary-download');
const api='../../../backend/php/api/orchestrator/production_audit_action_management.php';
let request,applied=null,busy=false;
function line(parent,tag,value){const node=document.createElement(tag);node.textContent=value;parent.append(node);return node;}
function enable(){download.disabled=statsDownload.disabled=!applied||busy;}
function panel(title,values){const card=document.createElement('section');card.className='management-panel';line(card,'h3',title);for(const [key,value] of Object.entries(values))line(card,'p',key.replaceAll('_',' ')+': '+value);summary.append(card);}
function filters(){
 const channel=el('report-channel').value.trim();
 if(channel&&!/^[1-9][0-9]{0,14}$/.test(channel))throw Error('Enter a valid channel ID.');
 const params=new URLSearchParams({status:el('report-status').value,priority:el('report-priority').value,owner_type:el('report-owner').value,deadline_state:el('report-deadline').value,escalated:el('report-escalated').value});
 if(channel)params.set('channel_id',channel);return params;
}
async function generate(){
 if(busy)return;
 if(request)request.abort();
 const current=new AbortController();request=current;applied=null;enable();summary.replaceChildren();preview.replaceChildren();note.textContent='';
 try{
  const selected=filters(),params=new URLSearchParams(selected);params.set('limit','50');
  message.textContent='Generating report...';
  const response=await fetch(api+'?'+params,{cache:'no-store',signal:current.signal});
  const data=await response.json();if(current!==request)return;if(!response.ok)throw Error(data.error||'Report unavailable');
  const s=data.summary;panel('Management statistics',{'Matching actions':s.total,'Pending':s.status.open+s.status.in_progress,'Completed':s.status.completed,'Dismissed':s.status.dismissed,'Pending escalations':s.pending_escalated,'Total escalation markers':s.escalated});
  panel('Progress',s.status);panel('Priority',s.priority);panel('Responsibility',s.owner_type);panel('Deadline state',s.deadline_state);
  note.textContent='As of '+data.as_of_utc+' UTC. Statistics cover all matching actions. CSV export uses the applied filters with a fresh snapshot; exported action rows are capped. Manual review metadata is not verified compliance or publishing approval.';
  line(preview,'p','Showing '+data.actions.length+' of '+s.total+' matching actions.');
  for(const row of data.actions){const card=document.createElement('article');card.className='management-action';line(card,'h3','#'+row.id+' · '+row.channel_name);line(card,'p',row.recommendation_code+' · '+row.status+' · '+row.priority+' · '+row.owner_type+(row.owner_label?' ('+row.owner_label+')':''));line(card,'p',row.deadline_state+(row.due_at?' · '+row.due_at+' UTC':''));preview.append(card);}
  if(!data.actions.length)line(preview,'p','No matching actions.');
  applied=selected.toString();enable();message.textContent='Report ready.';
 }catch(error){if(current===request&&error.name!=='AbortError')message.textContent='Could not generate: '+error.message;}
}
async function exportCsv(format){
 if(!applied&&applied!=='')return;
 if(busy)return;
 busy=true;enable();message.textContent='Preparing CSV...';
 try{
  const params=new URLSearchParams(applied);params.set('format',format);
  if(format==='csv')params.set('limit',el('report-export-limit').value);
  const response=await fetch(api+'?'+params,{cache:'no-store'});
  if(!response.ok){const data=await response.json();throw Error(data.error||'Export failed');}
  if(!(response.headers.get('Content-Type')||'').startsWith('text/csv'))throw Error('Unexpected export format');
  const total=response.headers.get('X-Report-Total'),rows=response.headers.get('X-Report-Rows'),truncated=response.headers.get('X-Report-Truncated')==='1';
  const blob=await response.blob(),url=URL.createObjectURL(blob),a=document.createElement('a');a.href=url;a.download=format==='csv'?'audit-actions.csv':'audit-action-summary.csv';document.body.append(a);a.click();a.remove();setTimeout(()=>URL.revokeObjectURL(url),1000);
  message.textContent=format==='csv'?'CSV download requested: '+rows+' of '+total+' matching actions'+(truncated?' (truncated by limit).':'.'):'Statistics CSV download requested for '+total+' matching actions.';
 }catch(error){message.textContent='Could not export: '+error.message;}
 finally{busy=false;enable();}
}
form.addEventListener('submit',event=>{event.preventDefault();generate();});
form.addEventListener('change',()=>{if(request)request.abort();applied=null;enable();message.textContent='Filters changed. Generate report before exporting.';});
download.addEventListener('click',()=>exportCsv('csv'));statsDownload.addEventListener('click',()=>exportCsv('summary_csv'));
const prefill=new URLSearchParams(location.search).get('channel_id');
if(prefill&&/^[1-9][0-9]{0,14}$/.test(prefill))el('report-channel').value=prefill;
generate();
