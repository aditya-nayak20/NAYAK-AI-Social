const cards=document.getElementById('channels'),status=document.getElementById('status');
function el(tag,value){const x=document.createElement(tag);if(value!==undefined)x.textContent=String(value);return x;}
async function loadAnalytics(){
 status.textContent='Loading connected YouTube statistics...';cards.replaceChildren();
 try{
  const response=await fetch('../../../backend/php/api/orchestrator/youtube_analytics.php',{cache:'no-store'});
  const data=await response.json();if(!response.ok)throw Error(data.error||'Analytics unavailable');
  for(const c of data.channels){
   const card=el('article');card.className='analytics-card';card.append(el('h2',c.name));
   card.append(el('p',c.status==='ok'?'Connected · YouTube lifetime totals':c.status==='not_connected'?'Connect this YouTube channel to view stats':'Statistics unavailable; check Google OAuth token and API access'));
   const stats=el('div');stats.className='stats';
   for(const [label,key] of [['Subscribers','subscribers'],['Channel views','views'],['Videos','videos']]){
    const wrap=el('div');wrap.className='stat';wrap.append(el('strong',c[key]===null?'—':Number(c[key]).toLocaleString()),el('span',label));stats.append(wrap);
   }
   card.append(stats,el('h3','Recent local upload attempts'));
   const ul=el('ul');
   for(const u of c.recent_uploads){ul.append(el('li','#'+u.media_job_id+' · '+u.status+' · '+(u.youtube_video_id||'No confirmed video ID')));}
   if(!c.recent_uploads.length)card.append(el('p','No locally tracked uploads.'));
   else card.append(ul);
   if(c.status==='ok'){
    const button=el('button','Load video metrics');button.type='button';
    const details=el('div');details.className='video-metrics';
    button.addEventListener('click',async()=>{
     button.disabled=true;details.textContent='Loading verified video metrics...';
     try{
      const response=await fetch('../../../backend/php/api/orchestrator/youtube_video_analytics.php?channel_id='+encodeURIComponent(c.channel_id),{cache:'no-store'});
      const data=await response.json();if(!response.ok)throw Error(data.error||'Video analytics unavailable');
      details.replaceChildren();
      for(const video of data.videos){
       const item=el('article');item.className='stat';
       item.append(el('h4',video.title||'Video #'+video.media_job_id));
       item.append(el('p','Video ID: '+video.youtube_video_id));
       if(!video.available)item.append(el('p','Not available via connected YouTube account'));
       else for(const [label,key] of [['Views','views'],['Likes','likes'],['Comments','comments'],['Privacy','privacy'],['Processing','processing']]){
        item.append(el('p',label+': '+(video[key]===null?'Unavailable':video[key])));
       }
       details.append(item);
      }
      if(!data.videos.length)details.textContent='No confirmed local video uploads.';
     }catch(e){details.textContent='Error: '+e.message;}finally{button.disabled=false;}
    });
    card.append(button,details);
    const advisorButton=el('button','Analyze content performance');advisorButton.type='button';
    const advice=el('div');advice.className='video-metrics';
    advisorButton.addEventListener('click',async()=>{
     advisorButton.disabled=true;advice.textContent='Analyzing tracked public videos...';
     try{
      const response=await fetch('../../../backend/php/api/orchestrator/youtube_performance_advisor.php?channel_id='+encodeURIComponent(c.channel_id),{cache:'no-store'});
      const data=await response.json();if(!response.ok)throw Error(data.error||'Advisor unavailable');
      advice.replaceChildren();advice.append(el('p','Public video sample: '+data.sample_size+' · Rule-based recommendations, not AI predictions'));
      for(const item of data.recommendations)advice.append(el('p',item.text));
      for(const topic of data.topics)advice.append(el('p','Topic idea: '+topic.suggestion));
     }catch(e){advice.textContent='Error: '+e.message;}finally{advisorButton.disabled=false;}
    });
    card.append(advisorButton,advice);
    const strategyButton=el('button','Generate AI content strategy');strategyButton.type='button';
    const strategy=el('div');strategy.className='video-metrics';
    strategyButton.addEventListener('click',async()=>{
     const token=prompt('Enter local APP_WRITE_TOKEN to generate a draft (not saved or published):');
     if(!token||token.length<24)return;
     strategyButton.disabled=true;strategy.textContent='Generating original topic ideas with OpenRouter...';
     try{
      const response=await fetch('../../../backend/php/api/orchestrator/youtube_ai_strategy.php',{method:'POST',headers:{'Content-Type':'application/json','X-App-Token':token},body:JSON.stringify({channel_id:Number(c.channel_id),confirmation:'GENERATE_STRATEGY_DRAFT'})});
      const data=await response.json();if(!response.ok)throw Error(data.error||'Strategy unavailable');
      strategy.replaceChildren();
      strategy.append(el('p','AI draft · '+data.model+' · '+data.sample_size+' public videos considered · Human review required'));
      const output=el('pre',data.draft);output.style.whiteSpace='pre-wrap';output.style.overflowWrap='anywhere';strategy.append(output);
      const save=el('button','Save strategy for human review');save.type='button';
      save.addEventListener('click',async()=>{
       try{await strategyWrite({action:'save',channel_id:Number(c.channel_id),draft:data.draft,model:data.model,confirmation:'SAVE_STRATEGY_DRAFT'},token);await loadStrategyReviews(c.channel_id,reviews);status.textContent='Strategy saved for human review.';}
       catch(e){status.textContent=e.message;}
      });strategy.append(save);
      const copy=el('button','Copy draft');copy.type='button';copy.addEventListener('click',()=>navigator.clipboard.writeText(data.draft));strategy.append(copy);
     }catch(e){strategy.textContent='Error: '+e.message;}finally{strategyButton.disabled=false;}
    });
    const reviews=el('div');reviews.className='video-metrics';
    const reviewButton=el('button','View strategy reviews');reviewButton.type='button';
    reviewButton.addEventListener('click',()=>loadStrategyReviews(c.channel_id,reviews));
    card.append(strategyButton,strategy,reviewButton,reviews);


   }
   cards.append(card);
  }
  if(!data.channels.length)cards.textContent='No YouTube channels configured.';
  status.textContent='Live channel snapshot loaded. Values are channel lifetime totals, not daily metrics.';
 }catch(e){status.textContent='Error: '+e.message;}
}
document.getElementById('refresh').addEventListener('click',loadAnalytics);loadAnalytics();

async function strategyWrite(body,providedToken){
 const token=providedToken||prompt('Enter local APP_WRITE_TOKEN for review action:');
 if(!token||token.length<24)throw Error('Local write token required');
 const response=await fetch('../../../backend/php/api/orchestrator/strategy_review.php',{method:'POST',headers:{'Content-Type':'application/json','X-App-Token':token},body:JSON.stringify(body)});
 const data=await response.json();if(!response.ok)throw Error(data.error||'Review action failed');return data;
}
async function loadStrategyReviews(channelId,target){
 target.textContent='Loading saved strategy drafts...';
 try{
  const response=await fetch('../../../backend/php/api/orchestrator/strategy_review.php?channel_id='+encodeURIComponent(channelId),{cache:'no-store'});
  const data=await response.json();if(!response.ok)throw Error(data.error||'Review data unavailable');
  target.replaceChildren();
  for(const draft of data.drafts){
   const section=el('section');section.className='stat';section.append(el('h4','Strategy #'+draft.id+' · '+draft.status));
   const text=el('pre',draft.draft_text);text.style.whiteSpace='pre-wrap';text.style.overflowWrap='anywhere';section.append(text);
   if(draft.status==='pending_review'){
    const notes=el('textarea');notes.placeholder='Review notes (required on rejection)';section.append(notes);
    for(const decision of ['approved','rejected']){
     const btn=el('button',decision==='approved'?'Approve Strategy':'Reject Strategy');btn.type='button';
     btn.addEventListener('click',async()=>{if(!confirm('Record '+decision+' for strategy #'+draft.id+'?'))return;
      try{await strategyWrite({action:'review',strategy_id:Number(draft.id),decision,notes:notes.value,confirmation:'REVIEW_STRATEGY'});await loadStrategyReviews(channelId,target);}
      catch(e){status.textContent=e.message;}
     });section.append(btn);
    }
   }
   if(draft.status==='approved'){
    const title=el('input');title.placeholder='Enter one reviewed, original video idea title';title.maxLength=255;section.append(title);
    const propose=el('button','Propose Idea');propose.type='button';
    propose.addEventListener('click',async()=>{try{await strategyWrite({action:'propose_idea',strategy_id:Number(draft.id),title:title.value,confirmation:'PROPOSE_REVIEWED_IDEA'});await loadStrategyReviews(channelId,target);}catch(e){status.textContent=e.message;}});
    section.append(propose);
   }
   for(const idea of data.ideas.filter(x=>Number(x.strategy_id)===Number(draft.id))){
    const line=el('div');line.append(el('p','Idea #'+idea.id+' · '+idea.title+' · '+idea.status));
    if(idea.status==='proposed'){
     for(const decision of ['approved','rejected']){
      const btn=el('button',decision==='approved'?'Approve Idea':'Reject Idea');btn.type='button';
      btn.addEventListener('click',async()=>{try{await strategyWrite({action:'idea_decision',idea_id:Number(idea.id),decision,confirmation:'REVIEW_CONTENT_IDEA'});await loadStrategyReviews(channelId,target);}catch(e){status.textContent=e.message;}});
      line.append(btn);
     }
    }
    if(idea.status==='approved'){
     const btn=el('button','Create Draft Project');btn.type='button';
     btn.addEventListener('click',async()=>{if(!confirm('Create a DRAFT project only for this approved idea?'))return;
      try{const result=await strategyWrite({action:'convert',idea_id:Number(idea.id),confirmation:'CREATE_DRAFT_PROJECT'});status.textContent='Draft project #'+result.project_id+' created; no tasks queued.';await loadStrategyReviews(channelId,target);}
      catch(e){status.textContent=e.message;}
     });line.append(btn);
    }
    if(idea.status==='converted'&&idea.project_id){
     const start=el('button','Start Planner → Script → SEO');start.type='button';
     start.addEventListener('click',async()=>{
      if(!confirm('Queue AI draft generation for project #'+idea.project_id+'? No video will be uploaded.'))return;
      start.disabled=true;
      try{
       const result=await strategyPipelineWrite({idea_id:Number(idea.id),confirmation:'START_APPROVED_IDEA_PIPELINE'});
       status.textContent='Planner task #'+result.planner_task_id+' queued for draft project #'+result.project_id;
       await loadStrategyReviews(channelId,target);
      }catch(e){status.textContent=e.message;start.disabled=false;}
     });line.append(start);
    }
    section.append(line);
   }
   target.append(section);
  }
  if(!data.drafts.length)target.textContent='No saved strategy drafts yet.';
 }catch(e){target.textContent='Error: '+e.message;}
}

async function strategyPipelineWrite(body){
 const token=prompt('Enter local APP_WRITE_TOKEN to start approved idea pipeline:');
 if(!token||token.length<24)throw Error('Write token required');
 const response=await fetch('../../../backend/php/api/orchestrator/strategy_pipeline.php',{method:'POST',headers:{'Content-Type':'application/json','X-App-Token':token},body:JSON.stringify(body)});
 const result=await response.json();if(!response.ok)throw Error(result.error||'Pipeline start failed');return result;
}
