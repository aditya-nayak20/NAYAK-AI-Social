const reliabilityArea=document.getElementById('reliability-data'),reliabilityStatus=document.getElementById('reliability-status');
async function loadReliability(){
 reliabilityArea.replaceChildren();reliabilityStatus.textContent='Loading reliability snapshot...';
 try{
  const days=document.getElementById('reliability-days').value;
  const r=await fetch('../../../backend/php/api/orchestrator/pipeline_reliability.php?days='+encodeURIComponent(days),{cache:'no-store'});
  const data=await r.json();if(!r.ok)throw Error(data.error||'Reliability unavailable');
  const summary=document.createElement('article');summary.className='card';
  const h=document.createElement('h3');h.textContent='Reported pass rate: '+(data.reported_pass_rate_percent===null?'N/A':data.reported_pass_rate_percent+'%');
  const p=document.createElement('p');p.textContent='Total '+data.total_tests+' · Passed '+data.test_totals.passed+' · Failed '+data.test_totals.failed+' · Incomplete '+data.test_totals.incomplete;
  summary.append(h,p);reliabilityArea.append(summary);
  for(const row of data.daily){
   const item=document.createElement('p');item.textContent=row.day+' · '+row.result+': '+row.total;reliabilityArea.append(item);
  }
  const title=document.createElement('h3');title.textContent='Agent task statuses (all projects)';reliabilityArea.append(title);
  for(const row of data.agent_task_statuses){
   const item=document.createElement('p');item.textContent=row.agent+' · '+row.status+': '+row.total;reliabilityArea.append(item);
  }
  reliabilityStatus.textContent='Last '+data.days+' days. Test results are recorded reports; agent task counts are not test-specific.';
 }catch(e){reliabilityStatus.textContent='Reliability error: '+e.message;}
}
document.getElementById('refresh-reliability').addEventListener('click',loadReliability);
loadReliability();
