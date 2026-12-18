const smokeArea=document.getElementById('smoke-checks'),smokeStatus=document.getElementById('smoke-status');
async function runSmokeReadiness(){
 smokeArea.replaceChildren();smokeStatus.textContent='Checking project structure...';
 try{
  const response=await fetch('../../../backend/php/api/orchestrator/smoke_readiness.php',{cache:'no-store'});
  const data=await response.json();if(!response.ok)throw Error(data.error||'Readiness unavailable');
  for(const check of data.checks){
   const item=document.createElement('article');item.className='card';
   const heading=document.createElement('h3');heading.textContent=check.name;
   const result=document.createElement('p');result.textContent=check.passed?'PASS':'CHECK';result.className=check.passed?'ok':'warning';
   item.append(heading,result);smokeArea.append(item);
  }
  smokeStatus.textContent=data.passed+'/'+data.total+' structural checks passed. Run the PowerShell smoke suite for HTTP endpoint checks.';
 }catch(e){smokeStatus.textContent='Smoke readiness error: '+e.message;}
}
document.getElementById('run-smoke').addEventListener('click',runSmokeReadiness);
