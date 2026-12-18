(() => {
 const panel=document.getElementById('profile-editor'),form=document.getElementById('profile-form'),message=document.getElementById('message');
 const endpoint='../../../backend/php/api/channels/ai_profile.php';
 const get=id=>document.getElementById('profile-'+id);
 document.addEventListener('click',async event=>{
  const button=event.target.closest('[data-ai-channel]');
  if(!button)return;
  const id=Number(button.dataset.aiChannel);
  try{
   const response=await fetch(endpoint+'?channel_id='+id,{cache:'no-store'}),data=await response.json();
   if(!response.ok)throw Error(data.error||'Profile unavailable (migration 007 required)');
   const p=data.profile;get('channel').value=id;get('niche').value=p.niche||'General';
   get('language').value=p.language||'Hindi';get('format').value=p.video_format||'shorts';
   get('voice').value=p.voice_language||'hi';get('seconds').value=p.scene_seconds||5;
   get('instructions').value=p.content_instructions||'';panel.hidden=false;panel.scrollIntoView({behavior:'smooth'});
  }catch(error){message.textContent=error.message;}
 });
 form.addEventListener('submit',async event=>{
  event.preventDefault();
  const token=document.querySelector('#channel-form [name=token]').value;
  const body={channel_id:Number(get('channel').value),niche:get('niche').value.trim(),
   language:get('language').value,video_format:get('format').value,voice_language:get('voice').value,
   scene_seconds:Number(get('seconds').value),content_instructions:get('instructions').value.trim()};
  try{
   const response=await fetch(endpoint,{method:'POST',headers:{'Content-Type':'application/json','X-App-Token':token},body:JSON.stringify(body)});
   const data=await response.json();if(!response.ok)throw Error(data.error||'Save failed');
   message.textContent='AI profile saved for channel #'+data.channel_id+'. No automatic publishing.';
  }catch(error){message.textContent=error.message;}
 });
})();
