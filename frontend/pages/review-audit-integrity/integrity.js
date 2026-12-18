/* Phase 109: read-only integrity scan with DOM-safe output. */
const integrityStatus=document.getElementById('integrity-status');
const integrityResults=document.getElementById('integrity-results');
const exportButton=document.getElementById('integrity-export');
let lastIntegrityReport=null;
function csvCell(value){
 const text=String(value===null||value===undefined?'':value);
 const guarded=/^[\s\u0000-\u001f]*[=+@-]/.test(text)?"'"+text:text;
 return '"'+guarded.replace(/"/g,'""')+'"';
}
function exportIntegrityCsv(){
 if(!lastIntegrityReport){integrityStatus.textContent='Run a successful scan before exporting.';return;}
 const report=lastIntegrityReport;
 const rows=[['record_type','project_id','scan_limit','kind','item_id','issue_code','status','audit_count','scanned_script','scanned_scene','scanned_image','scanned_video','caveats']];
 rows.push(['summary',report.project_id??'',report.per_stage_limit,'','','','','',report.scanned.script,report.scanned.scene,report.scanned.image,report.scanned.video,report.caveats.join(' | ')]);
 for(const issue of report.issues)rows.push(['issue',report.project_id??'',report.per_stage_limit,issue.kind,issue.item_id,issue.code,issue.status??'',issue.audit_count??'','','','','','']);
 const csv='\uFEFF'+rows.map(row=>row.map(csvCell).join(',')).join('\r\n')+'\r\n';
 const blob=new Blob([csv],{type:'text/csv;charset=utf-8'});
 const url=URL.createObjectURL(blob);
 const link=document.createElement('a');link.href=url;link.download='nayak-review-audit-integrity-'+new Date().toISOString().replace(/[:.]/g,'-')+'.csv';
 document.body.append(link);link.click();link.remove();
 setTimeout(()=>URL.revokeObjectURL(url),1000);
 integrityStatus.textContent='CSV export requested for the last successful bounded scan. No new scan or database change.';
}
exportButton.addEventListener('click',exportIntegrityCsv);

async function runReviewIntegrityScan(){
 lastIntegrityReport=null;exportButton.disabled=true;
 integrityResults.replaceChildren();integrityStatus.textContent='Checking stored review records...';
 const raw=document.getElementById('integrity-project').value.trim();
 if(raw&&!/^[1-9][0-9]{0,14}$/.test(raw)){integrityStatus.textContent='Enter a valid project ID.';return;}
 const params=new URLSearchParams({limit:document.getElementById('integrity-limit').value});
 if(raw)params.set('project_id',raw);
 try{
  const response=await fetch('../../../backend/php/api/orchestrator/review_audit_integrity.php?'+params,{cache:'no-store'});
  const data=await response.json();if(!response.ok)throw Error(data.error||'Scan unavailable');
  if(!Array.isArray(data.issues)||!data.scanned||!Array.isArray(data.caveats)||data.read_only!==true)throw Error('Unexpected scan response');
  lastIntegrityReport=data;exportButton.disabled=false;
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
