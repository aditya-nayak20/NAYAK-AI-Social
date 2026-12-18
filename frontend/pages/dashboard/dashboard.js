fetch('../../../backend/php/api/analytics/index.php').then(r=>r.json()).then(d=>{
 const el=document.getElementById('stats');
 if(!d.counts){el.textContent='Database unavailable';return}
 el.textContent='Channels: '+d.counts.channels+' | Projects: '+d.counts.projects+' | Agent jobs: '+d.counts.agent_jobs;
}).catch(()=>document.getElementById('stats').textContent='API unavailable');
