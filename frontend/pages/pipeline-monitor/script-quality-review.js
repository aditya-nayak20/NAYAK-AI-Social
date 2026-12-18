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
  const note=document.createElement('p');note.textContent='Read-only inspection. Existing manual quality approval controls must be used separately. No approval or upload is performed.';
  panel.append(status,draftHeading,draft,warningsHeading,warnings,note);
 }catch(e){const error=document.createElement('p');error.textContent='Unable to load script: '+e.message;panel.append(error);}
}
