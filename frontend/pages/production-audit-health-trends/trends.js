/* Phase 113: read-only, safe audit snapshot trend rendering. */
const trendStatus=document.getElementById('trend-status');
const trendSummary=document.getElementById('trend-summary');
const trendPoints=document.getElementById('trend-points');
async function loadTrends(){
 trendSummary.replaceChildren();trendPoints.replaceChildren();
 const channel=document.getElementById('trend-channel').value.trim();
 if(!/^[1-9][0-9]{0,14}$/.test(channel)){trendStatus.textContent='Enter a valid channel ID.';return;}
 trendStatus.textContent='Comparing stored snapshots...';
 const params=new URLSearchParams({channel_id:channel,limit:document.getElementById('trend-limit').value});
 const sample=document.getElementById('trend-sample').value;if(sample)params.set('sample_limit',sample);
 try{
  const response=await fetch('../../../backend/php/api/orchestrator/production_audit_health_trends.php?'+params,{cache:'no-store'});
  const data=await response.json();if(!response.ok)throw Error(data.error||'Trend data unavailable');
  const heading=document.createElement('h2');heading.textContent=(data.channel_name||'Channel #'+channel)+' · '+data.point_count+' snapshots';
  const summary=document.createElement('p');summary.textContent='Latest vs previous: '+data.latest_vs_previous.trend+(data.latest_vs_previous.comparable?' · Issue-rate change: '+data.latest_vs_previous.issue_rate_delta_percentage_points+' percentage points':' · No directly comparable pair');
  trendSummary.append(heading,summary);
  for(const point of data.points){
   const item=document.createElement('p');item.textContent=point.sampled_at+' UTC · Limit '+point.sample_limit+' · Reviewed '+point.reviewed+' · Issues '+point.issues+' · Rate '+(point.issue_rate_percent===null?'N/A':point.issue_rate_percent+'%');trendPoints.append(item);
  }
  const note=document.createElement('p');note.textContent=data.note;trendSummary.append(note);
  trendStatus.textContent='Read-only comparison loaded.';
 }catch(error){trendStatus.textContent='Unable to load trends: '+error.message;}
}
document.getElementById('trend-load').addEventListener('click',loadTrends);
const prefill=new URLSearchParams(location.search).get('channel_id');
if(prefill&&/^[1-9][0-9]{0,14}$/.test(prefill)){document.getElementById('trend-channel').value=prefill;loadTrends();}
