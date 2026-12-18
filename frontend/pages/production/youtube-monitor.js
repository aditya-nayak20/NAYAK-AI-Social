const monitor=document.getElementById('youtube-upload-monitor');
async function loadUploadMonitor(){
 try{
  const response=await fetch('../../../backend/php/api/orchestrator/youtube_upload_status.php',{cache:'no-store'});
  const data=await response.json();if(!response.ok)throw Error(data.error||'Upload status unavailable');
  monitor.replaceChildren();
  for(const attempt of data.attempts){
   const card=document.createElement('article');card.className='channel-card';
   const heading=document.createElement('h3');heading.textContent='#'+attempt.media_job_id+' · '+attempt.channel_name+' · '+attempt.status;card.append(heading);
   const details=document.createElement('p');details.textContent='Video ID: '+(attempt.youtube_video_id||'Unknown')+' · Created: '+attempt.created_at+' · Updated: '+attempt.updated_at;card.append(details);
   if(attempt.error_message){const error=document.createElement('p');error.textContent=attempt.error_message;card.append(error);}
   if(attempt.youtube_video_id){
    const verify=document.createElement('button');verify.type='button';verify.textContent='Verify on YouTube';
    verify.addEventListener('click',async()=>{try{const result=await write('youtube_verify_upload.php',{media_job_id:Number(attempt.media_job_id),confirmation:'VERIFY_YOUTUBE_UPLOAD'});document.getElementById('status').textContent='Video #'+attempt.media_job_id+': '+result.verification+' · '+(result.privacy||'')+' · '+(result.processing_status||'');}catch(e){document.getElementById('status').textContent=e.message;}});card.append(verify);
   }
   if(attempt.status==='uncertain'){
    const input=document.createElement('input');input.placeholder='Existing video ID from YouTube Studio';input.maxLength=11;card.append(input);
    const reconcile=document.createElement('button');reconcile.type='button';reconcile.textContent='Verify & Reconcile Existing Private Video';
    reconcile.addEventListener('click',async()=>{if(!confirm('Confirm the video already exists on the correct channel? This will NOT reupload.'))return;
     try{await write('youtube_reconcile_upload.php',{media_job_id:Number(attempt.media_job_id),youtube_video_id:input.value.trim(),confirmation:'RECONCILE_EXISTING_YOUTUBE_VIDEO'});await loadUploadMonitor();}catch(e){document.getElementById('status').textContent=e.message;}
    });card.append(reconcile);
   }
   monitor.append(card);
  }
  if(!data.attempts.length)monitor.textContent='No private upload attempts recorded.';
 }catch(e){monitor.textContent='Upload monitoring unavailable: '+e.message;}
}
document.getElementById('refresh').addEventListener('click',loadUploadMonitor);loadUploadMonitor();
