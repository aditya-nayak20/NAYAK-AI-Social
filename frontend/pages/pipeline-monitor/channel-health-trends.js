/* Phase 98: read-only trend from manually saved health snapshots. */
const trendStatus=document.getElementById('channel-health-trends-status');
const trendList=document.getElementById('channel-health-trends-list');
async function refreshChannelHealthTrends(){
 trendStatus.textContent='Loading saved trends...';trendList.replaceChildren();
 try{
  const days=document.getElementById('channel-health-trends-days').value;
  const response=await fetch('../../../backend/php/api/orchestrator/channel_health_trends.php?days='+encodeURIComponent(days),{cache:'no-store'});
  const data=await response.json();if(!response.ok)throw Error(data.error||'Request failed');
  for(const c of data.channels){
   const article=document.createElement('article');article.className='card';
   const title=document.createElement('h3');title.textContent=c.channel_name+' · '+c.trend.trend.replaceAll('_',' ');
   const detail=document.createElement('p');
   detail.textContent='Latest '+(c.trend.latest_score??'N/A')+' · Previous '+(c.trend.previous_score??'N/A')+' · Change '+(c.trend.delta===null?'N/A':(c.trend.delta>0?'+':'')+c.trend.delta)+' points · Saved snapshots '+c.snapshot_count;
   const note=document.createElement('p');note.textContent=c.trend.note;
   article.append(title,detail,note);trendList.append(article);
  }
  trendStatus.textContent='Manual snapshots only. Trends do not certify YouTube policy compliance or automatically change production.';
 }catch(e){trendStatus.textContent='Error: '+e.message;}
}
document.getElementById('refresh-channel-health-trends').addEventListener('click',refreshChannelHealthTrends);
refreshChannelHealthTrends();
