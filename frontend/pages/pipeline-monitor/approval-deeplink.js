/* Phase 102: safe, non-mutating deep link from the approval inbox. */
(function(){
 const params=new URLSearchParams(window.location.search);
 const project=params.get('project_id');
 if(!project||!/^[1-9][0-9]{0,14}$/.test(project))return;
 const input=document.getElementById('video-project-id');
 const inspect=document.getElementById('inspect-video-pipeline');
 if(!input||!inspect)return;
 input.value=project;
 const note=document.createElement('p');
 const kind=params.get('review_kind');
 const item=params.get('review_item_id');
 const validKinds=['scripts','scenes','images','videos'];
 note.textContent='Opened from Approval Center: project #'+project+
  (validKinds.includes(kind)&&item&&/^[1-9][0-9]{0,14}$/.test(item)?' · '+kind+' item #'+item:'')+
  '. Inspect project to review. No approval is performed automatically.';
 input.insertAdjacentElement('afterend',note);
 inspect.focus();
})();
