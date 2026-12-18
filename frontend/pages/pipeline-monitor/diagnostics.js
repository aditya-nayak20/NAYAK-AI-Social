const diagArea=document.getElementById('system-diagnostics'),diagStatus=document.getElementById('diagnostics-status');
const diagNode=(tag,text)=>{const n=document.createElement(tag);if(text!==undefined)n.textContent=String(text);return n;};
async function loadDiagnostics(){
 diagStatus.textContent='Checking localhost services...';diagArea.replaceChildren();
 try{
  const r=await fetch('../../../backend/php/api/orchestrator/system_diagnostics.php',{cache:'no-store'});
  const data=await r.json();if(!r.ok)throw Error(data.error||'Diagnostics unavailable');
  for(const check of data.checks){
   const card=diagNode('article');card.className='card';
   card.append(diagNode('h3',check.name));
   const state=diagNode('p','Status: '+check.status);state.className=check.status==='ok'||check.status==='configured'?'ok':check.status==='disabled'||check.status==='not_verified'?'muted':'warning';card.append(state);
   card.append(diagNode('p',check.detail));diagArea.append(card);
  }
  diagStatus.textContent='Checked '+data.checked_at+' (UTC). Read-only checks; FFmpeg and OpenRouter execution not tested.';
 }catch(e){diagStatus.textContent='Diagnostics error: '+e.message;}
}
document.getElementById('refresh-diagnostics').addEventListener('click',loadDiagnostics);
loadDiagnostics();
