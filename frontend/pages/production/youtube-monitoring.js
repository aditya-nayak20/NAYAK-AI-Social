const uploadHistory=document.getElementById('youtube-upload-history');
async function loadUploadHistory(){
 try{
  const response=await fetch('../../../backend/php/api/orchestrator/youtube_upload_status.php',{cache:'no-store'});
  const data=await response.json();if(!response.ok)throw Error(data.error||'Upload history unavailable');
  uploadHistory.replaceChildren();
  for(const attempt of data.attempts){
   const card=document.createElement('article');card.className='channel-card';
   const heading=document.createElement('h3');heading.textContent='#'+attempt.media_job_id+' · '+attempt.channel_name+' · '+attempt.status;card.append(heading);
   const info=document.createElement('p');info.textContent='Video ID: '+(attempt.youtube_video_id||'not confirmed')+' · Updated: '+attempt.updated_at;card.append(info);
   if(attempt.status==='uploaded'&&attempt.youtube_video_id){
    const button=document.createElement('button');button.type='button';button.textContent='Verify with YouTube';
    button.addEventListener('click',async()=>{
     button.disabled=true;
     try{
      const result=await write('youtube_verify_upload.php',{media_job_id:Number(attempt.media_job_id),confirmation:'VERIFY_YOUTUBE_UPLOAD'});
      const p=document.createElement('p');p.textContent='Verification: '+result.verification+' · Privacy: '+(result.privacy||'unknown')+' · Processing: '+(result.processing_status||'unknown');card.append(p);
     }catch(e){document.getElementById('status').textContent=e.message;}
     finally{button.disabled=false;}
    });card.append(button);
   }else if(attempt.status==='uncertain'||attempt.status==='uploading'){
    const note=document.createElement('p');note.textContent='Unresolved upload: inspect YouTube Studio and logs. Do not retry automatically.';card.append(note);
   }
   uploadHistory.append(card);
  }
  if(!data.attempts.length)uploadHistory.textContent='No YouTube upload attempts yet.';
 }catch(e){uploadHistory.textContent='Upload history unavailable: '+e.message;}
}
document.getElementById('refresh').addEventListener('click',loadUploadHistory);loadUploadHistory();
