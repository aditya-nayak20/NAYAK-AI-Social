const setupArea=document.getElementById('setup-check'),setupStatus=document.getElementById('setup-status');
async function loadSetup(){
 setupArea.replaceChildren();setupStatus.textContent='Checking PHP and database installation...';
 try{
  const r=await fetch('../../../backend/php/api/orchestrator/setup_check.php',{cache:'no-store'});
  const data=await r.json();if(!r.ok)throw Error(data.error||'Setup check failed');
  for(const item of data.items){
   const card=document.createElement('article');card.className='card';
   const h=document.createElement('h3');h.textContent=item.name;
   const p=document.createElement('p');p.textContent=item.status==='ok'?'OK':'Needs attention';p.className=item.status==='ok'?'ok':'warning';
   const hint=document.createElement('p');hint.textContent=item.next_step;
   card.append(h,p,hint);setupArea.append(card);
  }
  setupStatus.textContent='Read-only check complete. Run scripts/windows/check-installation.ps1 locally to inspect Python, FFmpeg and Windows tasks.';
 }catch(e){setupStatus.textContent='Setup check error: '+e.message;}
}
document.getElementById('refresh-setup').addEventListener('click',loadSetup);
loadSetup();
