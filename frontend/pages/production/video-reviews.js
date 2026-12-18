const videoReviews=document.getElementById('video-reviews'),readiness=document.getElementById('publishing-readiness');
async function loadVideoReviews(){
 try{
  const [a,b]=await Promise.all([fetch('../../../backend/php/api/orchestrator/video_reviews.php',{cache:'no-store'}),fetch('../../../backend/php/api/orchestrator/publishing_readiness.php',{cache:'no-store'})]);
  const videos=await a.json(),ready=await b.json();if(!a.ok||!b.ok)throw Error('Final review API unavailable');
  videoReviews.replaceChildren();readiness.replaceChildren();
  for(const video of videos.videos){
   const item=document.createElement('article');item.className='channel-card';
   const heading=document.createElement('h3');heading.textContent='#'+video.media_job_id+' · '+video.project_title+' · '+(video.channel_name||'Unassigned');item.append(heading);
   const filename=document.createElement('p');filename.textContent='Inspect local MP4: '+video.output_filename;item.append(filename);
   if(video.decision){const decision=document.createElement('p');decision.textContent='Final review: '+video.decision+' · '+(video.notes||'No notes');item.append(decision);}
   else{
    const notes=document.createElement('textarea');notes.placeholder='Review notes (required for rejection)';notes.maxLength=1000;item.append(notes);
    for(const decision of ['approved','rejected']){
     const btn=document.createElement('button');btn.type='button';btn.textContent=decision==='approved'?'Approve Final Video':'Reject Final Video';
     btn.addEventListener('click',async()=>{if(!confirm('Record '+decision+' final review for video #'+video.media_job_id+'? This does NOT upload.'))return;
      try{await write('video_reviews.php',{media_job_id:Number(video.media_job_id),decision,notes:notes.value,confirmation:'REVIEW_RENDERED_VIDEO'});await loadVideoReviews();}
      catch(e){status.textContent=e.message;}
     });item.append(btn);
    }
   }
   videoReviews.append(item);
  }
  if(!videos.videos.length)videoReviews.textContent='No rendered videos awaiting or having final review.';
  for(const item of ready.ready_for_manual_publishing_preparation){const p=document.createElement('p');p.textContent='#'+item.media_job_id+' · '+item.channel_name+' ('+item.platform+') · '+item.output_filename+' · Approved for manual publishing preparation only';readiness.append(p);}
  if(!ready.ready_for_manual_publishing_preparation.length)readiness.textContent='No final-approved channel videos.';
 }catch(e){videoReviews.textContent='Video review unavailable: '+e.message;}
}
document.getElementById('refresh').addEventListener('click',loadVideoReviews);loadVideoReviews();
