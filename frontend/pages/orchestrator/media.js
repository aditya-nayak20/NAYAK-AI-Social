(() => {
 const base='../../../backend/php/api/orchestrator/',jobs=document.getElementById('media-jobs'),form=document.getElementById('media-form'),message=document.getElementById('message');
 const headers=()=>({'Content-Type':'application/json','X-App-Token':document.getElementById('token').value});
 async function call(path,body){
  const response=await fetch(base+path,body===undefined?{cache:'no-store'}:{method:'POST',headers:headers(),body:JSON.stringify(body)});
  const data=await response.json().catch(()=>({}));
  if(!response.ok)throw Error(data.error||'Request failed ('+response.status+')');return data;
 }
 async function projects(){
  try{const response=await fetch('../../../backend/php/api/projects/index.php');const data=await response.json();const picker=document.getElementById('media-project');picker.replaceChildren(new Option('Choose project',''));for(const p of data.projects||[])picker.add(new Option('#'+p.id+' '+p.title,String(p.id)));}
  catch(error){message.textContent=error.message;}
 }
 async function refresh(){
  try{const data=await call('media.php');jobs.replaceChildren();
   for(const job of data.jobs){const line=document.createElement('p');line.textContent='#'+job.id+' · project '+job.project_id+' · '+job.status+(job.output_filename?' · '+job.output_filename:'');jobs.append(line);
    if(job.status==='pending_review'){const button=document.createElement('button');button.textContent='Approve Media';button.addEventListener('click',async()=>{if(!confirm('Have you reviewed narration, images, copyrights and captions for job #'+job.id+'?'))return;try{await call('media_approve.php',{job_id:Number(job.id),confirmation:'APPROVE_MEDIA'});await refresh();}catch(e){message.textContent=e.message;}});line.append(button);}
   }
  }catch(error){jobs.textContent='Media queue unavailable: '+error.message+' (migration 006 required)';}
 }
 form.addEventListener('submit',async e=>{e.preventDefault();
  const lines=id=>document.getElementById(id).value.split(/\r?\n/).map(s=>s.trim()).filter(Boolean);
  try{const data=await call('media.php',{project_id:Number(document.getElementById('media-project').value),narration:document.getElementById('media-narration').value.trim(),images:lines('media-images'),captions:lines('media-captions'),language:document.getElementById('media-language').value,format:document.getElementById('media-format').value,scene_seconds:Number(document.getElementById('media-seconds').value)});message.textContent='Media job #'+data.job_id+' queued for review.';await refresh();}
  catch(error){message.textContent=error.message;}
 });
 document.getElementById('media-run').addEventListener('click',async()=>{if(!confirm('Render one approved job locally? This may take several minutes. No upload.'))return;message.textContent='Rendering...';try{const data=await call('media_run.php',{});message.textContent=data.status==='rendered'?'Rendered '+data.filename:'Media worker status: '+data.status;await refresh();}catch(error){message.textContent=error.message;}});
 projects();refresh();
})();