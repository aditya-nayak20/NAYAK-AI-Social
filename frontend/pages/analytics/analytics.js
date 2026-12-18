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
   cards.append(card);
  }
  if(!data.channels.length)cards.textContent='No YouTube channels configured.';
  status.textContent='Live channel snapshot loaded. Values are channel lifetime totals, not daily metrics.';
 }catch(e){status.textContent='Error: '+e.message;}
}
document.getElementById('refresh').addEventListener('click',loadAnalytics);loadAnalytics();
