const api='../../../backend/php/api/';
const form=document.getElementById('calendar-form');
const picker=document.getElementById('project-picker');
const jobs=document.getElementById('jobs');
const message=document.getElementById('message');
async function load(){
 try{
  const [pRes,jRes]=await Promise.all([fetch(api+'projects/index.php',{cache:'no-store'}),fetch(api+'publishing/index.php',{cache:'no-store'})]);
  const [p,j]=await Promise.all([pRes.json(),jRes.json()]);
  if(!pRes.ok||!jRes.ok||!Array.isArray(p.projects)||!Array.isArray(j.jobs))throw Error('Database API unavailable; import migration 002.');
  const selected=picker.value;picker.replaceChildren(new Option('Select project',''));
  for(const project of p.projects)picker.add(new Option('#'+project.id+' '+project.title,String(project.id)));
  picker.value=selected;
  jobs.replaceChildren();
  if(!j.jobs.length){jobs.textContent='No planned publishing slots.';return;}
  for(const job of j.jobs){
   const row=document.createElement('p');
   const date=new Date(job.scheduled_at_utc);
   row.textContent='#'+job.id+' · '+job.title+' · '+job.platform+' · '+job.status+' · '+(Number.isNaN(date.getTime())?'Invalid time':date.toLocaleString());
   jobs.append(row);
  }
 }catch(error){jobs.textContent='Error: '+error.message;}
}
form.addEventListener('submit',async event=>{
 event.preventDefault();const data=new FormData(form),button=form.querySelector('button');
 const date=new Date(String(data.get('local_time')));
 if(Number.isNaN(date.getTime())){message.textContent='Choose a valid date and time.';return;}
 button.disabled=true;message.textContent='Saving slot...';
 try{
  const response=await fetch(api+'publishing/index.php',{method:'POST',headers:{'Content-Type':'application/json','X-App-Token':String(data.get('token'))},
   body:JSON.stringify({project_id:Number(data.get('project_id')),platform:String(data.get('platform')),scheduled_at_utc:date.toISOString().replace('.000Z','Z')})});
  const result=await response.json();
  if(!response.ok)throw Error(result.error||'Could not save');
  message.textContent='Planned slot saved as pending_review. Nothing will auto-upload.';
  await load();
 }catch(error){message.textContent='Error: '+error.message;}
 finally{button.disabled=false;}
});
document.getElementById('refresh').addEventListener('click',load);
load();
