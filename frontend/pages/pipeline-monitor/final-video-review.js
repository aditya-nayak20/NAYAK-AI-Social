// Phase 62: project-scoped final human review. No automatic publishing.
async function renderFinalVideoReviews(projectId){
 const host=document.getElementById('video-final-reviews');host.replaceChildren();
 try{
  const r=await fetch('../../../backend/php/api/orchestrator/project_video_reviews.php?project_id='+encodeURIComponent(projectId),{cache:'no-store'});
  const data=await r.json();if(!r.ok)throw Error(data.error||'Review list unavailable');
  const heading=document.createElement('h3');heading.textContent='Final video reviews';host.append(heading);
  if(!data.videos.length){const p=document.createElement('p');p.textContent='No rendered videos for this project.';host.append(p);return;}
  for(const video of data.videos){
   const panel=document.createElement('article');panel.className='card';panel.dataset.reviewVideoId=String(video.media_job_id);
   const title=document.createElement('h4');title.textContent='Media job #'+video.media_job_id+' · '+(video.decision||'awaiting final review');panel.append(title);
   const file=document.createElement('p');file.textContent='MP4 filename: '+(video.output_filename||'unknown')+' (preview available below; inspect before approval)';panel.append(file);
   const preview=document.createElement('video');preview.controls=true;preview.preload='none';preview.style.maxWidth='100%';preview.style.width='min(100%,480px)';
   preview.src='../../../backend/php/api/orchestrator/video_preview.php?media_job_id='+encodeURIComponent(video.media_job_id);
   panel.append(preview);
   const verify=document.createElement('button');verify.type='button';verify.textContent='Verify MP4 metadata';
   const verification=document.createElement('p');verification.textContent='Verification not run. Watch the video before approval.';
   verify.addEventListener('click',async()=>{
    verification.textContent='Checking MP4 with ffprobe...';
    try{
     const response=await fetch('../../../backend/php/api/orchestrator/video_verify.php?media_job_id='+encodeURIComponent(video.media_job_id),{cache:'no-store'});
     const meta=await response.json();
     if(!response.ok)throw Error(meta.error||'Verification failed');
     verification.textContent=(meta.valid?'Metadata valid':'Metadata invalid')+' · '+meta.duration_seconds+'s · '+meta.width+'×'+meta.height+' · '+meta.video_codec+' · Audio: '+(meta.has_audio?'yes':'no')+'. Watch the full video before approving.';
    }catch(error){verification.textContent='Verification unavailable: '+error.message;}
   });panel.append(verify,verification);
   if(video.decision){const note=document.createElement('p');note.textContent='Decision: '+video.decision+(video.notes?' · Notes: '+video.notes:'');panel.append(note);}
   else{
    const label=document.createElement('label');label.textContent='Review notes (required for rejection; max 1000 characters)';panel.append(label);
    const notes=document.createElement('textarea');notes.maxLength=1000;notes.rows=3;panel.append(notes);
    for(const decision of ['approved','rejected']){
     const button=document.createElement('button');button.type='button';button.textContent=decision==='approved'?'Approve final video':'Reject final video';
     button.addEventListener('click',async()=>{
      if(videoBusy)return;
      const reviewNotes=notes.value.trim();
      if(decision==='rejected'&&!reviewNotes){videoStatus.textContent='Rejection requires notes.';return;}
      if(!window.confirm((decision==='approved'?'Approve':'Reject')+' final video #'+video.media_job_id+'? This is a one-time decision. It does NOT upload or publish.'))return;
      const token=window.prompt('Enter local APP_WRITE_TOKEN (not saved):');if(!token)return;
      videoBusy=true;button.disabled=true;videoStatus.textContent='Submitting final review...';
      try{
       const response=await fetch('../../../backend/php/api/orchestrator/video_reviews.php',{method:'POST',headers:{'Content-Type':'application/json','X-App-Token':token},body:JSON.stringify({media_job_id:Number(video.media_job_id),decision,notes:reviewNotes,confirmation:'REVIEW_RENDERED_VIDEO'}),cache:'no-store'});
       const result=await response.json();if(!response.ok)throw Error(result.error||'Review rejected');
       await renderFinalVideoReviews(projectId);videoStatus.textContent='Final review recorded: '+decision+'. No publishing performed.';
      }catch(error){videoStatus.textContent='Final review failed: '+error.message;button.disabled=false;}
      finally{videoBusy=false;}
     });panel.append(button);
    }
   }
   host.append(panel);
  }
 }catch(error){host.textContent='Final reviews unavailable: '+error.message;}
}
