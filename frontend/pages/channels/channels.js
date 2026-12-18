const endpoint='../../../backend/php/api/channels/index.php';
const list=document.getElementById('channels'),message=document.getElementById('message'),form=document.getElementById('channel-form');
async function loadChannels(){
 list.textContent='Loading...';
 try {
  const response=await fetch(endpoint,{cache:'no-store'}),data=await response.json();
  if(!response.ok||!Array.isArray(data.channels))throw new Error(data.error||'Cannot load channels');
  list.replaceChildren();
  if(!data.channels.length){list.textContent='No channels added yet.';return;}
  for(const channel of data.channels){
   const item=document.createElement('p');
   item.textContent=channel.platform.toUpperCase()+' · '+channel.name+' · '+(Number(channel.enabled)?'Enabled':'Not connected');
   list.append(item);
   if(channel.platform==='youtube'){
     const button=document.createElement('button');button.type='button';button.textContent=Number(channel.enabled)?'Reconnect YouTube':'Connect YouTube';
     button.addEventListener('click',async()=>{
       const token=form.querySelector('[name=token]').value;
       if(token.length<24){message.textContent='Enter your local write token in the form above first.';return;}
       button.disabled=true;message.textContent='Preparing Google authorization...';
       try{const response=await fetch('../../../backend/php/api/channels/youtube_start.php',{method:'POST',headers:{'Content-Type':'application/json','X-App-Token':token},body:JSON.stringify({channel_id:Number(channel.id)})});
         const result=await response.json();if(!response.ok||!result.authorization_url)throw Error(result.error||'OAuth setup failed');
         window.location.assign(result.authorization_url);
       }catch(error){message.textContent='Error: '+error.message;button.disabled=false;}
     });list.append(button);
   }
  }
 }catch(error){list.textContent='Error: '+error.message;}
}
form.addEventListener('submit',async event=>{
 event.preventDefault();
 const data=new FormData(form),button=form.querySelector('button');
 button.disabled=true;message.textContent='Saving...';
 try{
  const response=await fetch(endpoint,{method:'POST',headers:{'Content-Type':'application/json','X-App-Token':String(data.get('token'))},
   body:JSON.stringify({name:String(data.get('name')).trim(),platform:String(data.get('platform'))})});
  const result=await response.json();
  if(!response.ok)throw new Error(result.error||'Save failed');
  message.textContent='Channel record saved. OAuth connection is not configured.';
  form.querySelector('[name=name]').value='';
  await loadChannels();
 }catch(error){message.textContent='Error: '+error.message;}
 finally{button.disabled=false;}
});
document.getElementById('refresh').addEventListener('click',loadChannels);
loadChannels();
