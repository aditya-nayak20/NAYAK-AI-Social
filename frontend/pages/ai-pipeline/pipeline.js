(() => {
 const api='http://127.0.0.1:8018',form=document.getElementById('pipeline-form');
 const status=document.getElementById('status'),result=document.getElementById('result');
 const review=document.getElementById('review'),project=document.getElementById('project');
 const token=document.getElementById('token'),renderButton=document.getElementById('render-button');
 let selectedFormat='shorts',selectedLanguage='Hindi';
 async function check(response){
  const data=await response.json().catch(()=>({}));
  if(!response.ok)throw Error(data.detail||data.error||'Request failed ('+response.status+')');
  return data;
 }
 async function loadProjects(){
  try{
   const response=await fetch('../../../backend/php/api/projects/index.php',{cache:'no-store'});
   const data=await check(response);
   project.replaceChildren(new Option('Choose project',''));
   for(const item of data.projects)project.add(new Option('#'+item.id+' '+item.title,String(item.id)));
  }catch(error){status.textContent='Could not load projects: '+error.message;}
 }
 form.addEventListener('submit',async event=>{
  event.preventDefault();review.hidden=true;
  const data=new FormData(form),button=document.getElementById('draft-button');
  selectedFormat=String(data.get('format'));selectedLanguage=String(data.get('language'));
  button.disabled=true;status.textContent='Generating AI draft...';
  try{
   const response=await fetch(api+'/api/draft',{method:'POST',headers:{'Content-Type':'application/json','X-App-Token':token.value},
    body:JSON.stringify({topic:String(data.get('topic')).trim(),format:selectedFormat,language:selectedLanguage})});
   const output=await check(response);
   const draft=typeof output.draft==='string'?output.draft:JSON.stringify(output.draft,null,2);
   document.getElementById('draft').value=draft;
   document.getElementById('narration').value=draft.slice(0,3000);
   review.hidden=false;status.textContent='Draft ready for review. Edit voiceover to remove headings, SEO text and unverified claims.';
  }catch(error){status.textContent='Draft failed: '+error.message;}
  finally{button.disabled=false;}
 });
 renderButton.addEventListener('click',async()=>{
  const images=document.getElementById('images').value.split(/\r?\n/).map(x=>x.trim()).filter(Boolean);
  const captions=document.getElementById('captions').value.trim().split(/\r?\n/).map(x=>x.trim()).filter(Boolean);
  const narration=document.getElementById('narration').value.trim();
  if(!images.length||images.length>30||(captions.length&&captions.length!==images.length)||!narration){
   result.textContent='Enter 1–30 staged images, reviewed narration, and either no captions or one caption per image.';return;
  }
  if(!window.confirm('Render this reviewed script with your staged images? No upload will happen.'))return;
  renderButton.disabled=true;result.textContent='Rendering locally. This can take several minutes.';
  try{
   const response=await fetch(api+'/api/video/render',{method:'POST',headers:{'Content-Type':'application/json','X-App-Token':token.value},
    body:JSON.stringify({images,captions,narration,format:selectedFormat,scene_seconds:Number(document.getElementById('seconds').value),
      voice_language:selectedLanguage==='Hindi'?'hi':'en'})});
   const output=await check(response);
   result.textContent='Rendered: '+output.video.filename+'. Not uploaded. Open Upload Queue and enter this filename for review.';
  }catch(error){result.textContent='Render failed: '+error.message;}
  finally{renderButton.disabled=false;}
 });
 loadProjects();
})();
