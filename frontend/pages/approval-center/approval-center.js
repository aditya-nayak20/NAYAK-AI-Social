/* Phase 101: read-only approval inbox, DOM-safe rendering. */
const approvalStatus=document.getElementById('approval-status');
const approvalKinds=['scripts','scenes','images','videos'];
async function refreshApprovalInbox(){
 approvalStatus.textContent='Loading pending human reviews...';
 for(const kind of approvalKinds)document.getElementById('approval-'+kind).replaceChildren();
 try{
  const res=await fetch('../../../backend/php/api/orchestrator/production_approval_inbox.php?limit=50',{cache:'no-store'});
  const data=await res.json();if(!res.ok)throw Error(data.error||'Inbox unavailable');
  for(const kind of approvalKinds){
   const target=document.getElementById('approval-'+kind);
   const records=data.pending[kind]||[];
   if(!records.length){target.textContent='No pending items in this category.';continue;}
   for(const item of records){
    const article=document.createElement('article');article.className='card';
    const heading=document.createElement('h3');heading.textContent=(item.channel_name||'Unassigned channel')+' · '+(item.project_title||'Untitled project');
    const detail=document.createElement('p');detail.textContent='Item #'+item.item_id+' · '+item.review_status+' · '+item.submitted_at;
    const projectId=Number(item.project_id);
    if(Number.isSafeInteger(projectId)&&projectId>0){
     const link=document.createElement('a');
     const url=new URL('../pipeline-monitor/',window.location.href);
     url.searchParams.set('project_id',String(projectId));
     url.searchParams.set('review_kind',kind);
     url.searchParams.set('review_item_id',String(item.item_id));
     link.href=url.href;
     link.textContent='Open project review';
     link.setAttribute('aria-label','Open '+kind+' review for project '+projectId);
     article.append(heading,detail,link);
    }else{article.append(heading,detail);}
    target.append(article);
   }
  }
  approvalStatus.textContent='Pending items shown (up to 50 per category): '+approvalKinds.map(k=>k+' '+data.counts_returned[k]).join(' · ')+'. Review actions remain in existing dedicated controllers; no auto approval.';
 }catch(e){approvalStatus.textContent='Error: '+e.message;}
}
document.getElementById('approval-refresh').addEventListener('click',refreshApprovalInbox);
refreshApprovalInbox();
