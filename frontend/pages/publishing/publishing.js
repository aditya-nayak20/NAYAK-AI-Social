const base='../../../backend/php/api/';
const form=document.getElementById('queue-form'),picker=document.getElementById('channel');
const uploads=document.getElementById('uploads'),message=document.getElementById('message');
async function api(url,options={}){
 const response=await fetch(base+url,{cache:'no-store',...options});
 const data=await response.json();
 if(!response.ok)throw Error(data.error||'Request failed ('+response.status+')');
 return data;
}
async function refresh(){
 uploads.textContent='Loading...';
 try{
  const [channels,queue]=await Promise.all([api('channels/index.php'),api('publishing/youtube_queue.php')]);
  const selected=picker.value;picker.replaceChildren(new Option('Select connected channel',''));
  for(const channel of channels.channels||[]){
   if(channel.platform==='youtube'&&Number(channel.enabled))picker.add(new Option(channel.name+' (#'+channel.id+')',String(channel.id)));
  }
  picker.value=selected;
  uploads.replaceChildren();
  if(!queue.uploads?.length){uploads.textContent='No uploads queued.';return;}
  for(const job of queue.uploads){
   const box=document.createElement('div');
   const summary=document.createElement('p');
   summary.textContent='#'+job.id+' · '+job.title+' · '+job.channel_name+' · '+job.filename+' · '+job.status;
   box.append(summary);
   if(job.youtube_video_id){
    const link=document.createElement('a');link.href='https://studio.youtube.com/video/'+encodeURIComponent(job.youtube_video_id)+'/edit';
    link.target='_blank';link.rel='noopener noreferrer';link.textContent='View in YouTube Studio';box.append(link);
   }
   if(job.status==='pending_review'){
    const button=document.createElement('button');button.type='button';button.textContent='Upload Private';
    button.addEventListener('click',async()=>{
     const token=document.getElementById('token').value;
     if(token.length<24){message.textContent='Enter your local write token first.';return;}
     if(!window.confirm('Upload '+job.filename+' to '+job.channel_name+' as a PRIVATE YouTube video? This transfers the video to Google.'))return;
     button.disabled=true;message.textContent='Uploading private video. Please wait; do not submit again.';
     try{
      const result=await api('publishing/youtube_upload.php',{method:'POST',headers:{'Content-Type':'application/json','X-App-Token':token},
       body:JSON.stringify({upload_id:Number(job.id),confirmation:'UPLOAD_PRIVATE'})});
      message.textContent='Private upload complete. Video ID: '+result.video_id;
     }catch(error){message.textContent='Upload error: '+error.message+' Check YouTube Studio before retrying.';}
     finally{await refresh();}
    });box.append(button);
   }
   uploads.append(box);
  }
 }catch(error){uploads.textContent='Error: '+error.message+' (migration 004 may be missing)';}
}
form.addEventListener('submit',async event=>{
 event.preventDefault();
 const data=new FormData(form),button=form.querySelector('button');button.disabled=true;message.textContent='Adding to queue...';
 try{
  const result=await api('publishing/youtube_queue.php',{method:'POST',
   headers:{'Content-Type':'application/json','X-App-Token':String(data.get('token'))},
   body:JSON.stringify({channel_id:Number(data.get('channel_id')),filename:String(data.get('filename')).trim(),
    title:String(data.get('title')).trim(),description:String(data.get('description')).trim()})});
  message.textContent='Queue entry #'+result.id+' saved for review. No upload performed.';
  form.querySelector('[name=filename]').value='';form.querySelector('[name=title]').value='';
  await refresh();
 }catch(error){message.textContent='Error: '+error.message;}
 finally{button.disabled=false;}
});
document.getElementById('refresh').addEventListener('click',refresh);
refresh();
