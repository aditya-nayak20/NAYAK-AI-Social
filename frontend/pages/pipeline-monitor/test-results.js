const testResults=document.getElementById('test-results'),testResultsStatus=document.getElementById('test-results-status');
async function loadTestResults(){
 testResults.replaceChildren();testResultsStatus.textContent='Loading recorded test results...';
 try{
  const response=await fetch('../../../backend/php/api/orchestrator/test_results.php',{cache:'no-store'});
  const data=await response.json();if(!response.ok)throw Error(data.error||'Test history unavailable');
  for(const run of data.runs){
   const card=document.createElement('article');card.className='card';
   const title=document.createElement('h3');title.textContent='Test #'+run.id+' · '+run.result;
   const info=document.createElement('p');info.textContent='Project '+(run.project_id||'not recorded')+' · '+run.created_at;
   const ids=document.createElement('p');ids.textContent='Planner '+(run.planner_task_id||'—')+' / Script '+(run.script_task_id||'—')+' / SEO '+(run.seo_task_id||'—');
   const notes=document.createElement('p');notes.textContent=run.notes||'No notes';
   card.append(title,info,ids,notes);testResults.append(card);
  }
  testResultsStatus.textContent=data.runs.length+' recent reported tests. Results are user-reported, not independently verified.';
  if(!data.runs.length)testResults.textContent='No test results recorded yet.';
 }catch(e){testResultsStatus.textContent='Test history error: '+e.message;}
}
document.getElementById('refresh-test-results').addEventListener('click',loadTestResults);
loadTestResults();
