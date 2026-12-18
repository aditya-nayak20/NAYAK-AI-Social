document.getElementById('form').addEventListener('submit',async e=>{
e.preventDefault();const f=new FormData(e.currentTarget),out=document.getElementById('result');out.textContent='Planning...';
try{const r=await fetch('http://127.0.0.1:8018/api/plan',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({topic:f.get('topic'),format:f.get('format')})});out.textContent=JSON.stringify(await r.json(),null,2)}
catch{out.textContent='Local FastAPI is not running or CORS is not configured. Test using /docs at port 8018.'}
});
