/* Explicit, local-token-protected research calls; no auto-generation. */
const el=id=>document.getElementById(id);
const form=el('research-form'), message=el('research-status'), results=el('research-results'), ideas=el('research-ideas');
let busy=false;
function line(parent,tag,value){const node=document.createElement(tag);node.textContent=value;parent.append(node);return node;}
async function run(operation){
 if(busy||!form.reportValidity())return;
 if(!el('topic').value.trim()){message.textContent='Enter a topic.';return;}
 const token=el('token').value;
 const body={operation,confirmation:'RESEARCH_TOPICS',topic:el('topic').value.trim(),language:el('language').value,format:el('format').value,days:Number(el('days').value),region:el('region').value,order:el('order').value};
 if(!confirm(operation==='discover'?'Send this search query to YouTube Data API? This uses API quota.':'Send this topic to the configured free AI model?'))return;
 busy=true;el('discover').disabled=el('ideas').disabled=true;message.textContent='Research request running...';
 if(operation==='discover')results.replaceChildren();else ideas.replaceChildren();
 try{
  const response=await fetch('../../../backend/php/api/research/topics.php',{method:'POST',headers:{'Content-Type':'application/json','X-App-Token':token},body:JSON.stringify(body),cache:'no-store'});
  const data=await response.json();if(!response.ok)throw Error(data.error||'Research unavailable');
  if(operation==='discover'){
   line(results,'p',data.source+' · '+data.query+' · '+data.region+' · '+data.days+' days · '+data.fetched_at);
   line(results,'p',data.note);
   for(const video of data.videos){
    if(!/^[A-Za-z0-9_-]{11}$/.test(video.video_id))continue;
    const card=document.createElement('article');card.className='management-action';
    const a=line(card,'a',video.title);a.href='https://www.youtube.com/watch?v='+encodeURIComponent(video.video_id);a.target='_blank';a.rel='noopener noreferrer';
    line(card,'p',video.channel_title+' · Published '+(video.published_at||'unavailable'));
    line(card,'p','Views: '+(video.view_count??'Unavailable'));results.append(card);
   }
   if(!data.videos.length)line(results,'p','No available results for this sample.');
  }else{line(ideas,'p',data.source+' · '+data.model);line(ideas,'p',data.draft);}
  message.textContent='Research ready for human review.';
 }catch(error){message.textContent='Research failed: '+error.message;}
 finally{busy=false;el('discover').disabled=el('ideas').disabled=false;el('token').value='';}
}
form.addEventListener('submit',event=>event.preventDefault());
el('discover').addEventListener('click',()=>run('discover'));
el('ideas').addEventListener('click',()=>run('ideas'));
