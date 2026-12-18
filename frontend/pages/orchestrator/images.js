(() => {
 const form=document.getElementById('image-form'),output=document.getElementById('image-result');
 form.addEventListener('submit',async event=>{
  event.preventDefault();
  const prompt=document.getElementById('image-prompt').value.trim();
  if(!confirm('Generate a local AI image from this reviewed prompt? Model inference may take several minutes.'))return;
  const button=form.querySelector('button');button.disabled=true;output.textContent='Generating locally...';
  try{
   const response=await fetch('../../../backend/php/api/orchestrator/image_generate.php',{
    method:'POST',headers:{'Content-Type':'application/json','X-App-Token':document.getElementById('token').value},
    body:JSON.stringify({prompt,aspect:document.getElementById('image-aspect').value,seed:42,confirmation:'GENERATE_LOCAL_IMAGE'})
   });
   const data=await response.json();
   if(!response.ok)throw Error(data.error||'Image generation failed');
   output.textContent='Image staged: '+data.staged_filename+'. Review the image locally before using it in the Media Queue.';
  }catch(error){output.textContent='Error: '+error.message;}
  finally{button.disabled=false;}
 });
})();