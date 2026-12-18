/* Phase 104: read-only script review detail, safe DOM text rendering. */
async function renderScriptQualityReview(projectId,taskId){
 const host=document.getElementById('video-script-quality-review');
 host.replaceChildren();
 if(!Number.isSafeInteger(projectId)||projectId<1||!Number.isSafeInteger(taskId)||taskId<1)return;
 const panel=document.createElement('article');panel.className='card';panel.dataset.reviewScriptId=String(taskId);
 const heading=document.createElement('h3');heading.textContent='Script quality review · Task #'+taskId;panel.append(heading);
 host.append(panel);
 try{
  const url='../../../backend/php/api/orchestrator/script_quality_review_detail.php?project_id='+encodeURIComponent(projectId)+'&task_id='+encodeURIComponent(taskId);
  const response=await fetch(url,{cache:'no-store'});const data=await response.json();
  if(!response.ok)throw Error(data.error||'Script detail unavailable');
  const status=document.createElement('p');status.textContent='Task: '+data.task_status+' · Quality: '+(data.quality.status||'Not scanned')+' · Heuristic score: '+(data.quality.score??'N/A');
  const draftHeading=document.createElement('h4');draftHeading.textContent='Script draft';
  const draft=document.createElement('pre');draft.textContent=data.draft||'No script draft saved';draft.style.whiteSpace='pre-wrap';draft.style.overflowWrap='anywhere';
  const warningsHeading=document.createElement('h4');warningsHeading.textContent='Quality warnings';
  const warnings=document.createElement('pre');warnings.style.whiteSpace='pre-wrap';warnings.style.overflowWrap='anywhere';
  warnings.textContent=data.quality.warnings.length?JSON.stringify(data.quality.warnings,null,2):'No warnings recorded (not proof of originality or accuracy).';
  const note=document.createElement('p');note.textContent='Human quality decision only; approval does not render or publish. Verify originality, factual accuracy, copyright and channel policies.';
  panel.append(status,draftHeading,draft,warningsHeading,warnings,note);
  if(data.task_status==='awaiting_review'&&data.quality.status==='needs_review'&&typeof data.draft==='string'){
   const label=document.createElement('label');label.textContent='Review notes (required for rejection, minimum 10 characters)';
   const notes=document.createElement('textarea');notes.rows=3;notes.maxLength=1000;
   panel.append(label,notes);
   for(const decision of ['approved','rejected']){
    const button=document.createElement('button');button.type='button';button.textContent=decision==='approved'?'Approve script quality':'Reject script quality';
    button.addEventListener('click',async()=>{
     if(typeof videoBusy!=='undefined'&&videoBusy)return;
     const reviewNotes=notes.value.trim();
     if(decision==='rejected'&&reviewNotes.length<10){videoStatus.textContent='Rejection requires at least 10 characters of review notes.';return;}
     if(!window.confirm((decision==='approved'?'Approve':'Reject')+' script #'+taskId+' for project #'+projectId+'? This is a one-time quality decision. No video will be uploaded.'))return;
     const token=window.prompt('Enter APP_WRITE_TOKEN for this single review decision (not saved):');if(!token)return;
     button.disabled=true;videoBusy=true;videoStatus.textContent='Recording human script decision...';
     try{
      const response=await fetch('../../../backend/php/api/orchestrator/script_quality_decision.php',{method:'POST',headers:{'Content-Type':'application/json','X-App-Token':token},body:JSON.stringify({task_id:taskId,project_id:projectId,decision,notes:reviewNotes,confirmation:'REVIEW_SCRIPT_QUALITY'}),cache:'no-store'});
      const result=await response.json();if(!response.ok)throw Error(result.error||'Decision rejected');
      await renderScriptQualityReview(projectId,taskId);
      videoStatus.textContent='Script #'+taskId+' '+decision+'. Audit event recorded. No publishing performed.';
     }catch(error){videoStatus.textContent='Script review failed: '+error.message;button.disabled=false;}
     finally{videoBusy=false;}
    });panel.append(button);
   }
  }
 }catch(e){const error=document.createElement('p');error.textContent='Unable to load script: '+e.message;panel.append(error);}
}
