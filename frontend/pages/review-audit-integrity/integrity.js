/* Phase 109: read-only integrity scan with DOM-safe output. */
const integrityStatus=document.getElementById('integrity-status');
const integrityResults=document.getElementById('integrity-results');
async function runReviewIntegrityScan(){
 integrityResults.replaceChildren();integrityStatus.textContent='Checking stored review records...';
 const raw=document.getElementById('integrity-project').value.trim();
 if(raw&&!/^[1-9][0-9]{0,14}$/.test(raw)){integrityStatus.textContent='Enter a valid project ID.';return;}
 const params=new URLSearchParams({limit:document.getElementById('integrity-limit').value});
 if(raw)params.set('project_id',raw);
 try{
  const response=await fetch('../../../backend/php/api/orchestrator/review_audit_integrity.php?'+params,{cache:'no-store'});
  const data=await response.json();if(!response.ok)throw Error(data.error||'Scan unavailable');
  const summary=document.createElement('p');summary.textContent='Issues: '+data.issue_count+' · Scanned: '+Object.entries(data.scanned).map(([kind,count])=>kind+' '+count).join(', ')+'. No repairs performed.';integrityResults.append(summary);
  for(const issue of data.issues){
   const card=document.createElement('article');card.className='card';
   const title=document.createElement('h3');title.textContent=issue.kind+' #'+issue.item_id+' · '+issue.code;
   const detail=document.createElement('p');detail.textContent='Current status: '+(issue.status||'N/A')+(issue.audit_count===undefined?'':' · Decision events: '+issue.audit_count);
   card.append(title,detail);integrityResults.append(card);
  }
  if(!data.issues.length){const empty=document.createElement('p');empty.textContent='No inconsistencies found in this bounded scan. This is not proof of audit integrity.';integrityResults.append(empty);}
  const caveat=document.createElement('p');caveat.textContent=data.caveats.join(' ');integrityResults.append(caveat);
  integrityStatus.textContent='Read-only scan completed.';
 }catch(error){integrityStatus.textContent='Integrity scan failed: '+error.message;}
}
document.getElementById('integrity-refresh').addEventListener('click',runReviewIntegrityScan);
