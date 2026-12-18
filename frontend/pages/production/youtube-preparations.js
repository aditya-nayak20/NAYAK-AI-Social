const youtubePrep=document.getElementById('youtube-preparations');
async function loadYoutubePreparations(){
 try{
  const response=await fetch('../../../backend/php/api/orchestrator/youtube_preparations.php',{cache:'no-store'});
  const data=await response.json();if(!response.ok)throw Error(data.error||'YouTube preparations unavailable');
  youtubePrep.replaceChildren();
  for(const video of data.videos){
   const card=document.createElement('article');card.className='channel-card';
   const heading=document.createElement('h3');heading.textContent='#'+video.media_job_id+' · '+video.channel_name;card.append(heading);
   const info=document.createElement('p');info.textContent='File: '+video.output_filename+' · OAuth '+(Number(video.oauth_connected)?'connected':'not connected')+' · '+(video.status||'not prepared');card.append(info);
   const title=document.createElement('input');title.placeholder='YouTube title';title.maxLength=100;title.value=video.title||video.project_title||'';card.append(title);
   const description=document.createElement('textarea');description.placeholder='Description';description.maxLength=5000;description.value=video.description||'';card.append(description);
   const tags=document.createElement('input');tags.placeholder='Tags separated by commas';tags.value=video.tags_json?JSON.parse(video.tags_json).join(', '):'';card.append(tags);
   for(const ready of [false,true]){
    const btn=document.createElement('button');btn.type='button';btn.textContent=ready?'Mark Ready for Manual Private Upload':'Save Metadata Draft';
    btn.disabled=ready&&!Number(video.oauth_connected);
    btn.addEventListener('click',async()=>{
     if(!confirm((ready?'Mark metadata ready':'Save metadata draft')+' for '+video.channel_name+'? No upload will occur.'))return;
     try{await write('youtube_preparations.php',{media_job_id:Number(video.media_job_id),title:title.value,description:description.value,tags:tags.value.split(',').map(x=>x.trim()).filter(Boolean),ready,confirmation:'SAVE_PRIVATE_YOUTUBE_PREPARATION'});await loadYoutubePreparations();}
     catch(e){document.getElementById('status').textContent=e.message;}
    });card.append(btn);
   }
   if(video.status==='ready'&&Number(video.oauth_connected)){
    const upload=document.createElement('button');upload.type='button';upload.textContent='Manual PRIVATE YouTube Upload (Opt-in)';
    upload.addEventListener('click',async()=>{
     const expected='UPLOAD_PRIVATE_VIDEO_'+video.media_job_id;
     const typed=prompt('REAL YouTube upload to '+video.channel_name+' as PRIVATE. Type exactly '+expected+' to continue:');
     if(typed!==expected)return;
     upload.disabled=true;
     try{
      const result=await write('youtube_private_upload.php',{media_job_id:Number(video.media_job_id),confirmation:typed});
      document.getElementById('status').textContent='YouTube private upload completed. Video ID: '+result.youtube_video_id;
     }catch(e){document.getElementById('status').textContent='Upload not confirmed: '+e.message+' Check YouTube Studio before retry.';}
     finally{upload.disabled=false;}
    });card.append(upload);
   }
   if(video.status==='ready'&&Number(video.oauth_connected)===1){
    const note=document.createElement('p');note.textContent='Private upload is disabled unless ENABLE_YOUTUBE_UPLOAD=1. This action contacts Google and consumes quota.';card.append(note);
    const channelConfirm=document.createElement('input');channelConfirm.placeholder='Type exact Google channel ID: '+video.external_id;card.append(channelConfirm);
    const upload=document.createElement('button');upload.type='button';upload.textContent='Upload PRIVATE to YouTube (Manual)';
    upload.addEventListener('click',async()=>{
     if(channelConfirm.value.trim()!==video.external_id){document.getElementById('status').textContent='Exact Google channel ID required';return;}
     if(!confirm('Really upload video #'+video.media_job_id+' as PRIVATE to '+video.channel_name+'? This is a real external upload.'))return;
     upload.disabled=true;
     try{
      const result=await write('youtube_private_upload.php',{media_job_id:Number(video.media_job_id),confirm_channel_id:channelConfirm.value.trim(),confirmation:'UPLOAD_PRIVATE_VIDEO_'+video.media_job_id});
      document.getElementById('status').textContent='Private upload result: '+result.status+' · '+(result.youtube_video_id||'');
     }catch(e){document.getElementById('status').textContent=e.message;}
     finally{upload.disabled=false;}
    });card.append(upload);
   }
   youtubePrep.append(card);
  }
  if(!data.videos.length)youtubePrep.textContent='No final-approved rendered YouTube videos.';
 }catch(e){youtubePrep.textContent='Error: '+e.message;}
}
document.getElementById('refresh').addEventListener('click',loadYoutubePreparations);loadYoutubePreparations();
