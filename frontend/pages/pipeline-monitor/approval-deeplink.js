/* Phase 103: validated item-level highlight after explicit project inspection. */
const approvalLinkContext=(function(){
 const params=new URLSearchParams(window.location.search);
 const project=params.get('project_id');
 const kind=params.get('review_kind');
 const item=params.get('review_item_id');
 const positive=value=>typeof value==='string'&&/^[1-9][0-9]{0,14}$/.test(value)&&Number.isSafeInteger(Number(value));
 if(!positive(project))return null;
 const allowed=['scripts','scenes','images','videos'];
 const input=document.getElementById('video-project-id');
 const inspect=document.getElementById('inspect-video-pipeline');
 if(!input||!inspect)return null;
 input.value=project;
 const note=document.createElement('p');
 note.textContent='Approval Center link: project #'+project+(allowed.includes(kind)&&positive(item)?' · '+kind+' item #'+item:'')+'. Click Inspect video pipeline. No decision is automatic.';
 input.insertAdjacentElement('afterend',note);
 inspect.focus();
 return {project,kind:allowed.includes(kind)?kind:null,item:positive(item)?item:null,note};
})();
function highlightRequestedApprovalItem(data){
 const context=approvalLinkContext;
 if(!context||!context.kind||!context.item||String(data.project.id)!==context.project)return;
 let element=null;
 if(context.kind==='scenes'||context.kind==='images'){
  const candidates=document.querySelectorAll('[data-review-scene-id]');
  element=Array.from(candidates).find(node=>node.dataset.reviewSceneId===context.item)||null;
 }else if(context.kind==='scripts'){
  const candidates=document.querySelectorAll('[data-review-script-id]');
  element=Array.from(candidates).find(node=>node.dataset.reviewScriptId===context.item)||null;
 }else if(context.kind==='videos'){
  const candidates=document.querySelectorAll('[data-review-video-id]');
  element=Array.from(candidates).find(node=>node.dataset.reviewVideoId===context.item)||null;
 }
 if(!element){
  context.note.textContent='Project #'+context.project+' inspected. '+context.kind+' item #'+context.item+' is not in the rendered review panels. Inspect the dedicated review list manually; no decision made.';
  return;
 }
 const previous=document.querySelector('[data-approval-highlight="true"]');
 if(previous){previous.style.outline='';delete previous.dataset.approvalHighlight;}
 element.dataset.approvalHighlight='true';
 element.style.outline='3px solid #2563eb';
 element.style.outlineOffset='3px';
 element.scrollIntoView({behavior:'smooth',block:'center'});
 const focusTarget=element.querySelector('button,textarea,video');
 if(focusTarget)focusTarget.focus({preventScroll:true});
 context.note.textContent='Highlighted '+context.kind+' item #'+context.item+' for manual review. Confirm the correct item before taking any action.';
}
