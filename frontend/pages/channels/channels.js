fetch('../../../backend/php/api/channels/index.php').then(r=>r.json()).then(d=>{
const root=document.getElementById('channels');root.replaceChildren();
if(!Array.isArray(d.channels)){root.textContent='Database unavailable';return}
if(!d.channels.length){root.textContent='No channels configured';return}
for(const channel of d.channels){const p=document.createElement('p');p.textContent=channel.platform+' · '+channel.name+' · '+(Number(channel.enabled)?'enabled':'disabled');root.append(p)}
}).catch(()=>document.getElementById('channels').textContent='API unavailable');
