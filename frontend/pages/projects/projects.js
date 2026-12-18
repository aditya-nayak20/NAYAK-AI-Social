const projectsEndpoint='../../../backend/php/api/projects/index.php';
const channelsEndpoint='../../../backend/php/api/channels/index.php';
const form=document.getElementById('project-form'),list=document.getElementById('projects'),message=document.getElementById('message');
async function load(){
 try{
  const [pr,cr]=await Promise.all([fetch(projectsEndpoint,{cache:'no-store'}),fetch(channelsEndpoint,{cache:'no-store'})]);
  const [projects,channels]=await Promise.all([pr.json(),cr.json()]);
  if(!pr.ok||!cr.ok||!Array.isArray(projects.projects)||!Array.isArray(channels.channels))throw new Error('Database API unavailable');
  const picker=document.getElementById('channel-picker'),selected=picker.value;
  picker.replaceChildren(new Option('Unassigned',''));
  for(const channel of channels.channels)picker.add(new Option(channel.name+' ('+channel.platform+')',String(channel.id)));
  picker.value=selected;
  list.replaceChildren();
  if(!projects.projects.length){list.textContent='No projects yet.';return;}
  for(const project of projects.projects){
   const row=document.createElement('p');
   row.textContent='#'+project.id+' · '+project.title+' · '+project.status+' · channel '+(project.channel_id||'unassigned');
   list.append(row);
  }
 }catch(error){list.textContent='Error: '+error.message;}
}
form.addEventListener('submit',async event=>{
 event.preventDefault();const data=new FormData(form),button=form.querySelector('button');button.disabled=true;message.textContent='Saving...';
 try{
  const response=await fetch(projectsEndpoint,{method:'POST',headers:{'Content-Type':'application/json','X-App-Token':String(data.get('token'))},
   body:JSON.stringify({title:String(data.get('title')).trim(),channel_id:data.get('channel_id')||null})});
  const result=await response.json();if(!response.ok)throw new Error(result.error||'Save failed');
  message.textContent='Draft project created. No publishing action taken.';
  form.querySelector('[name=title]').value='';await load();
 }catch(error){message.textContent='Error: '+error.message;}
 finally{button.disabled=false;}
});
document.getElementById('refresh').addEventListener('click',load);
load();
