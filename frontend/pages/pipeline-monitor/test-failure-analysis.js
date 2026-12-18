const analysisArea=document.getElementById('test-failure-analysis'),analysisStatus=document.getElementById('test-failure-status');
async function loadTestFailureAnalysis(){
 analysisArea.replaceChildren();analysisStatus.textContent='Loading failed test diagnostics...';
 try{
  const response=await fetch('../../../backend/php/api/orchestrator/test_failure_analysis.php',{cache:'no-store'});
  const data=await response.json();if(!response.ok)throw Error(data.error||'Analysis unavailable');
  for(const a of data.analyses){
   const card=document.createElement('article');card.className='card';
   const title=document.createElement('h3');title.textContent='Test #'+a.test_id+' · '+a.reported_result;
   const category=document.createElement('p');category.textContent='Possible issue: '+a.category.replaceAll('_',' ');
   const stages=document.createElement('p');stages.textContent=a.stages.map(s=>s.agent+': '+s.status).join(' | ');
   const advice=document.createElement('p');advice.textContent=a.suggestion;
   card.append(title,category,stages,advice);analysisArea.append(card);
  }
  analysisStatus.textContent=data.analyses.length+' failed/incomplete tests inspected. Suggestions are heuristic; no automatic retry.';
  if(!data.analyses.length)analysisArea.textContent='No failed or incomplete tests recorded.';
 }catch(e){analysisStatus.textContent='Analysis error: '+e.message;}
}
document.getElementById('refresh-test-failures').addEventListener('click',loadTestFailureAnalysis);
loadTestFailureAnalysis();
