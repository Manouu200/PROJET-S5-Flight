const R=JSON.parse(sessionStorage.pzu||'null');if(!R)location='login.html';
const RL={user:'Employé',manager:'Gestionnaire',admin:'Administrateur'};
const NAV={user:[['dash','Tableau de bord'],['new','Nouvelle commande'],['orders','Commandes'],['hist','Historique personnel'],['cli','Clients']],
manager:[['dash','Tableau de bord'],['menu','Gestion du menu'],['orders','Commandes'],['fin','Finances'],['cli','Clients'],['log','Historique global']],
admin:[['dash','Tableau de bord'],['acc','Comptes et rôles'],['req','Inscriptions'],['log','Journal des activités']]};
let view='dash',flt='',cp=1,cid=null,cy='',cform=null,cf=null,cerr={},flash='';
const PER=6;/* clients par page */
const esc=s=>String(s??'').replace(/[&<>"]/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]));
const pend=()=>S.requests.filter(r=>r.st=='pending').length;
const nb=c=>S.orders.filter(o=>o.cid==c.id).length;
document.body.insertAdjacentHTML('beforeend','<dialog id="dlg"></dialog>');
const $=s=>document.querySelector(s),tot=o=>o.lines.reduce((s,l)=>s+l.p*l.q,0),sum=a=>a.reduce((s,o)=>s+tot(o),0);
const log=a=>{S.log.unshift({t:new Date().toLocaleString('fr-FR'),w:R.name,a});save()};
const kpi=(l,v,c)=>`<div class="kpi" style="--c:${c}"><b>${v}</b><span>${l}</span></div>`;
const pill=o=>`<span class="pill s${o.st}">${STAT[o.st]}</span>`;
const pay=o=>`<span class="pill ${o.paid?'ok':'no'}">${o.paid?'Payée':'En attente'}</span>`;
function chart(){const d=[...Array(7)].map((_,i)=>day(6-i)),v=d.map(x=>sum(S.orders.filter(o=>o.day==x))),m=Math.max(...v,1);
return `<svg viewBox="0 0 420 180" style="width:100%;max-width:640px">${v.map((x,i)=>{const h=x/m*130;return `<rect x="${i*60+14}" y="${150-h}" width="38" height="${h}" rx="10" fill="${i==6?'#B11125':'#2D7369'}"/><text x="${i*60+33}" y="170" text-anchor="middle" font-size="11">${d[i].slice(5)}</text><text x="${i*60+33}" y="${144-h}" text-anchor="middle" font-size="10">${Math.round(x/1000)}k</text>`}).join('')}</svg>`}
const V={
dash(){const O=S.orders,t=day(0);
if(R.role=='user')return `<div class="kpis">${kpi('Reçues aujourd\'hui',O.filter(o=>o.day==t).length,'#7BBFC1')+kpi('En préparation',O.filter(o=>o.st==1).length,'#F1A941')+kpi('En livraison',O.filter(o=>o.st==2).length,'#F97C61')+kpi('Livrées',O.filter(o=>o.st==3).length,'#2D7369')+kpi('Paiements en attente',O.filter(o=>!o.paid).length,'#B11125')}</div><div class="panel"><h3>Prochaine action</h3><p>Prenez un appel : <a href="#" data-v="new" class="btn sm">Nouvelle commande</a></p></div>`;
if(R.role=='manager'){const top={};O.forEach(o=>o.lines.forEach(l=>top[l.n]=(top[l.n]||0)+l.q));
return `<div class="kpis">${kpi('Chiffre d\'affaires',fmt(sum(O)),'#2D7369')+kpi('Encaissé',fmt(sum(O.filter(o=>o.paid))),'#F1A941')+kpi('En attente',fmt(sum(O.filter(o=>!o.paid))),'#B11125')}</div><div class="panel"><h3>Ventes des 7 derniers jours</h3>${chart()}</div><div class="panel"><h3>Pizzas les plus vendues</h3>${Object.entries(top).sort((a,b)=>b[1]-a[1]).slice(0,4).map(([n,q])=>`<p>${n} : <b>${q}</b></p>`).join('')}</div>`}
const c=r=>S.users.filter(u=>u.role==r).length;
return `<div class="kpis">${kpi('Comptes',S.users.length,'#2D7369')+kpi('Comptes actifs',S.users.filter(u=>u.on).length,'#F1A941')+kpi('Employés',c('user'),'#7BBFC1')+kpi('Gestionnaires',c('manager'),'#F97C61')+kpi('Administrateurs',c('admin'),'#B11125')+kpi('Demandes en attente',pend(),'#F97C61')}</div>${V.log(5)}`},
new(){return `<div class="panel"><h3>Nouvelle commande téléphonique</h3><div class="row"><label>Client*<input id="nc"></label><label>Téléphone*<input id="nt"></label><label>Adresse de livraison<input id="na"></label></div>
<table style="margin-top:1rem"><tr><th>Pizza</th><th>Prix</th><th style="width:90px">Qté</th></tr>${S.pizzas.filter(p=>p.on).map(p=>`<tr><td>${p.n}</td><td>${fmt(p.p)}</td><td><input type="number" min="0" value="0" data-q="${p.id}"></td></tr>`).join('')}</table>
<p style="margin:1rem 0"><b>Total : <span id="tt">0 ${CFG.cur}</span></b></p><p class="err" id="er"></p><button class="btn" data-a="save">Enregistrer la commande</button></div>`},
orders(own){const L=S.orders.filter(o=>(!own||o.by==R.name)&&(flt===''||o.st==flt));
return `<div class="panel"><div class="row" style="margin-bottom:1rem"><label>Filtrer par statut<select data-f><option value="">Tous</option>${STAT.map((s,i)=>`<option value="${i}" ${flt==i&&flt!==''?'selected':''}>${s}</option>`).join('')}</select></label></div>
<table><tr><th>N°</th><th>Client</th><th>Pizzas</th><th>Total</th><th>Livraison</th><th>Paiement</th><th>Par</th>${R.role=='user'&&!own?'<th>Actions</th>':''}</tr>${L.map(o=>`<tr><td>${o.id}</td><td>${esc(o.client)}</td><td>${o.lines.map(l=>l.q+'× '+l.n).join(', ')}</td><td>${fmt(tot(o))}</td><td>${pill(o)}</td><td>${pay(o)}</td><td>${o.by}</td>${R.role=='user'&&!own?`<td>${o.st<3?`<button class="btn sm" data-a="adv" data-id="${o.id}">Avancer</button> `:''}${!o.paid?`<button class="btn sm alt" data-a="pay" data-id="${o.id}">Encaisser</button>`:''}</td>`:''}</tr>`).join('')||'<tr><td colspan="8">Aucune commande.</td></tr>'}</table></div>`},
hist(){return V.orders(1)},
menu(){return `<div class="panel"><h3>Catalogue</h3><table><tr><th>Pizza</th><th>Catégorie</th><th>Prix (${CFG.cur})</th><th>Disponible</th></tr>${S.pizzas.map(p=>`<tr><td>${p.n}</td><td>${p.c}</td><td><input type="number" value="${p.p}" data-pr="${p.id}"></td><td><button class="btn sm ${p.on?'alt':''}" data-a="tog" data-id="${p.id}">${p.on?'Disponible':'Indisponible'}</button></td></tr>`).join('')}</table></div>
<div class="panel"><h3>Ajouter une pizza</h3><div class="row"><label>Nom<input id="pn"></label><label>Catégorie<select id="pc">${CATS.map(c=>`<option>${c}</option>`).join('')}</select></label><label>Prix<input id="pp" type="number"></label><button class="btn" data-a="addp">Ajouter</button></div></div>`},
fin(){const ca=sum(S.orders.filter(o=>o.paid)),dep=S.expenses.reduce((s,e)=>s+e.a,0);
return `<div class="kpis">${kpi('Encaissé',fmt(ca),'#2D7369')+kpi('Dépenses',fmt(dep),'#F97C61')+kpi(ca-dep>=0?'Bénéfice':'Perte',fmt(ca-dep),ca-dep>=0?'#F1A941':'#B11125')}</div>
<div class="panel"><h3>Dépenses</h3><table><tr><th>Date</th><th>Libellé</th><th>Montant</th></tr>${S.expenses.map(e=>`<tr><td>${e.day}</td><td>${e.l}</td><td>${fmt(e.a)}</td></tr>`).join('')}</table>
<div class="row" style="margin-top:1rem"><label>Libellé<input id="el"></label><label>Montant<input id="ea" type="number"></label><button class="btn" data-a="exp">Ajouter</button></div></div>`},
acc(){return `<div class="panel"><table><tr><th>Nom</th><th>Identifiant</th><th>Rôle</th><th>Statut</th></tr>${S.users.map(u=>`<tr><td>${u.name}</td><td>${u.login}</td><td><select data-r="${u.login}">${Object.entries(RL).map(([k,v])=>`<option value="${k}" ${u.role==k?'selected':''}>${v}</option>`).join('')}</select></td><td><button class="btn sm ${u.on?'alt':''}" data-a="act" data-id="${u.login}">${u.on?'Actif':'Désactivé'}</button></td></tr>`).join('')}</table></div>`},
cli(){
if(cform!==null){const c=cform=='new'?{}:S.clients.find(x=>x.id==cform),f=cf||c,e=cerr;
return `<div class="panel"><h3>${cform=='new'?'Nouveau client':'Modifier : '+esc(c.name)}</h3>
<div class="row"><label>Nom*<input id="cfn" value="${esc(f.name)}">${e.name?`<small class="err">${e.name}</small>`:''}</label><label>Téléphone*<input id="cft" value="${esc(f.tel)}">${e.tel?`<small class="err">${e.tel}</small>`:''}</label><label>Adresse<input id="cfa" value="${esc(f.addr)}"></label></div>
${e.dup?`<p class="err" style="margin-top:1rem">Ce client existe déjà : <a href="#" data-a="cdet" data-id="${e.dup.id}">${esc(e.dup.name)}</a> (${esc(e.dup.tel)}). Aucun doublon n'a été créé.</p>`:''}
<div class="row" style="margin-top:1.2rem"><button class="btn" data-a="csave">Enregistrer</button><button class="btn ghost" data-a="cback">Annuler</button></div></div>`}
const c=S.clients.find(x=>x.id==cid);
if(c){const all=S.orders.filter(o=>o.cid==c.id),ys=[...new Set([...all.map(o=>o.day.slice(0,4)),String(new Date().getFullYear())])].sort().reverse(),L=all.filter(o=>o.day.slice(0,4)==cy);
return `<div class="row" style="margin-bottom:1rem"><button class="btn sm ghost" data-a="clist">← Retour à la liste</button><button class="btn sm alt" data-a="cedit" data-id="${c.id}">Modifier</button><button class="btn sm" data-a="cdel" data-id="${c.id}">Supprimer</button></div>
<div class="panel"><h3>${esc(c.name)}</h3><p>${esc(c.tel)} · ${esc(c.addr)||'Adresse non renseignée'}</p></div>
<div class="kpis">${kpi('Achats (total)',all.length,'#2D7369')+kpi('Achats en '+cy,L.length,'#F1A941')+kpi('Montant en '+cy,fmt(sum(L)),'#F97C61')}</div>
<div class="panel"><div class="row" style="margin-bottom:1rem"><label>Année<select data-y>${ys.map(y=>`<option ${y==cy?'selected':''}>${y}</option>`).join('')}</select></label></div>
<table><tr><th>N°</th><th>Date</th><th>Pizzas</th><th>Total</th><th>Livraison</th><th>Paiement</th></tr>${L.map(o=>`<tr><td>${o.id}</td><td>${o.day}</td><td>${o.lines.map(l=>l.q+'× '+l.n).join(', ')}</td><td>${fmt(tot(o))}</td><td>${pill(o)}</td><td>${pay(o)}</td></tr>`).join('')||'<tr><td colspan="6">Aucune commande en '+cy+'.</td></tr>'}</table></div>`}
const pages=Math.max(1,Math.ceil(S.clients.length/PER));cp=Math.min(cp,pages);const L=S.clients.slice((cp-1)*PER,cp*PER);
return `<div class="row" style="justify-content:space-between;align-items:center;margin-bottom:1rem"><b>${S.clients.length} client(s)</b><button class="btn sm" data-a="cnew">Nouveau client</button></div>
<div class="panel"><table><tr><th>Nom</th><th>Téléphone</th><th>Adresse</th><th>Achats</th><th>Actions</th></tr>${L.map(c=>`<tr><td>${esc(c.name)}</td><td>${esc(c.tel)}</td><td>${esc(c.addr)}</td><td>${nb(c)}</td><td style="white-space:nowrap"><button class="btn sm" data-a="cdet" data-id="${c.id}">Détail</button> <button class="btn sm alt" data-a="cedit" data-id="${c.id}">Modifier</button> <button class="btn sm ghost" data-a="cdel" data-id="${c.id}">Supprimer</button></td></tr>`).join('')||'<tr><td colspan="5">Aucun client.</td></tr>'}</table>
${pages>1?`<div class="row" style="margin-top:1rem;justify-content:center;align-items:center"><button class="btn sm ghost" data-a="cpg" data-id="${Math.max(1,cp-1)}">Précédent</button>${[...Array(pages)].map((_,i)=>`<button class="btn sm ${i+1==cp?'':'ghost'}" data-a="cpg" data-id="${i+1}">${i+1}</button>`).join('')}<button class="btn sm ghost" data-a="cpg" data-id="${Math.min(pages,cp+1)}">Suivant</button></div>`:''}</div>`},
req(){const L=S.requests.filter(r=>r.st=='pending');
return `<div class="panel"><h3>Demandes en attente (${L.length})</h3><table><tr><th>Nom</th><th>Identifiant</th><th>Reçue le</th><th>Rôle à attribuer</th><th>Actions</th></tr>${L.map(r=>`<tr><td>${esc(r.name)}</td><td>${esc(r.login)}</td><td>${r.date}</td><td><select data-rr="${r.id}">${Object.entries(RL).map(([k,v])=>`<option value="${k}">${v}</option>`).join('')}</select></td><td style="white-space:nowrap"><button class="btn sm alt" data-a="rok" data-id="${r.id}">Valider</button> <button class="btn sm ghost" data-a="rno" data-id="${r.id}">Refuser</button></td></tr>`).join('')||'<tr><td colspan="5">Aucune demande en attente.</td></tr>'}</table></div>`},
log(n){return `<div class="panel"><h3>${n?'Dernières activités':'Journal'}</h3><table><tr><th>Date</th><th>Auteur</th><th>Action</th></tr>${S.log.slice(0,n||60).map(l=>`<tr><td>${l.t}</td><td>${l.w}</td><td>${l.a}</td></tr>`).join('')||'<tr><td colspan="3">Aucune activité.</td></tr>'}</table></div>`}};
function draw(){const t=NAV[R.role].find(n=>n[0]==view);
$('#side').innerHTML=`<div class="logo">Pizzeta</div>${NAV[R.role].map(n=>`<button data-v="${n[0]}" class="${n[0]==view?'on':''}">${n[1]}${n[0]=='req'&&pend()?` <span class="pill no">${pend()}</span>`:''}</button>`).join('')}<div class="me"><b>${R.name}</b><br>${RL[R.role]}<br><button data-a="out" style="padding:.4em 0;text-decoration:underline">Déconnexion</button> · <a href="index.html" style="font-size:.85rem">Site public</a></div>`;
$('#main').innerHTML=`<h2>${t[1]}</h2>`+(flash?`<p class="panel" style="border-left:8px solid var(--miel)">${flash}</p>`:'')+V[view]();flash=''}
document.addEventListener('click',e=>{const t=e.target.closest('[data-v],[data-a]');if(!t)return;e.preventDefault();sync();
if(t.dataset.v){view=t.dataset.v;cid=null;cform=null;cf=null;cerr={};return draw()}
const a=t.dataset.a,id=t.dataset.id,o=S.orders.find(x=>x.id==id);
if(a=='out'){sessionStorage.removeItem('pzu');location='login.html'}
if(a=='adv'){o.st++;log(`Commande ${id} : ${STAT[o.st]}`)}
if(a=='pay'){o.paid=1;log(`Commande ${id} : paiement enregistré`)}
if(a=='tog'){const p=S.pizzas.find(x=>x.id==id);p.on=p.on?0:1;log(`${p.n} : ${p.on?'disponible':'indisponible'}`)}
if(a=='act'){const u=S.users.find(x=>x.login==id);u.on=u.on?0:1;log(`Compte ${id} : ${u.on?'activé':'désactivé'}`)}
if(a=='addp'&&pn.value&&pp.value){S.pizzas.push({id:Date.now(),n:pn.value,c:pc.value,p:+pp.value,on:1,img:FALLBACK,d:'Nouvelle recette.'});log('Pizza ajoutée : '+pn.value)}
if(a=='exp'&&el.value&&ea.value){S.expenses.push({id:Date.now(),l:el.value,a:+ea.value,day:day(0)});log('Dépense : '+el.value)}
if(a=='rok'){const r=S.requests.find(x=>x.id==id),role=document.querySelector(`[data-rr="${id}"]`).value;S.users.push({login:r.login,name:r.name,role,on:1,pw:r.pw});S.requests=S.requests.filter(x=>x.id!=id);log(`Inscription validée : ${r.login} (${RL[role]})`);flash=`Compte « ${esc(r.login)} » créé avec le rôle ${RL[role]}. La personne peut maintenant se connecter.`}
if(a=='rno'){const r=S.requests.find(x=>x.id==id);r.st='refused';log('Inscription refusée : '+r.login);flash=`Demande de « ${esc(r.login)} » refusée.`}
if(a=='cnew'){cform='new';cf=null;cerr={}}
if(a=='cedit'){cform=+id;cf=null;cerr={}}
if(a=='cdet'){cid=+id;cy=String(new Date().getFullYear());cform=null;cf=null;cerr={};view='cli'}
if(a=='cback'){cform=null;cf=null;cerr={}}
if(a=='clist'){cid=null}
if(a=='cpg')cp=+id;
if(a=='cdel'){const c=S.clients.find(x=>x.id==id),n=nb(c);dlg.innerHTML=`<div><h3>Supprimer ce client ?</h3><p style="margin:.6rem 0">${esc(c.name)} (${esc(c.tel)}) — ${n} achat(s).</p><p style="font-size:.9rem">${n?'Ses commandes restent dans l\'historique mais ne seront plus rattachées à une fiche client. ':''}Cette action est définitive.</p><div class="row" style="margin-top:1.2rem"><button class="btn" data-a="cdelok" data-id="${c.id}">Oui, supprimer</button><button class="btn ghost" data-a="cdelno">Annuler</button></div></div>`;dlg.showModal();return}
if(a=='cdelno'){dlg.close();return}
if(a=='cdelok'){const c=S.clients.find(x=>x.id==id);S.clients=S.clients.filter(x=>x.id!=id);S.orders.forEach(x=>{if(x.cid==id)x.cid=null});log('Client supprimé : '+c.name);dlg.close();cid=null;flash='Client « '+esc(c.name)+' » supprimé.'}
if(a=='csave'){cf={name:cfn.value.trim(),tel:cft.value.trim(),addr:cfa.value.trim()};cerr=checkClient(cf.name,cf.tel);
if(!cerr.name&&!cerr.tel){const d=findClient(cf.name,cf.tel,cform=='new'?0:cform);
if(d)cerr.dup=d;
else if(cform=='new'){const c={id:Date.now(),...cf};S.clients.push(c);log('Client créé : '+c.name);flash='Client « '+esc(c.name)+' » créé.';cform=null;cf=null}
else{const c=S.clients.find(x=>x.id==cform);Object.assign(c,cf);S.orders.forEach(x=>{if(x.cid==c.id){x.client=c.name;x.tel=c.tel}});log('Client modifié : '+c.name);flash='Client « '+esc(c.name)+' » modifié.';cform=null;cf=null}}}
if(a=='save'){const lines=[...document.querySelectorAll('[data-q]')].filter(i=>+i.value>0).map(i=>{const p=S.pizzas.find(x=>x.id==i.dataset.q);return{n:p.n,p:p.p,q:+i.value}});
if(!nc.value.trim()||!lines.length)return er.textContent='Indiquez un client et au moins une pizza.';
const ck=checkClient(nc.value,nt.value);if(ck.name||ck.tel)return er.textContent=ck.name||ck.tel;
let c=findClient(nc.value,nt.value);
if(c){if(!c.addr&&na.value.trim())c.addr=na.value.trim();flash=`Client existant « ${esc(c.name)} » : achat n°${nb(c)+1} ajouté, aucun doublon créé.`}
else{c={id:Date.now(),name:nc.value.trim(),tel:nt.value.trim(),addr:na.value.trim()};S.clients.push(c);flash=`Nouveau client créé : ${esc(c.name)}.`}
const n=Math.max(...S.orders.map(x=>x.id))+1;S.orders.unshift({id:n,cid:c.id,client:c.name,tel:c.tel,addr:na.value.trim()||c.addr,lines,st:0,paid:false,by:R.name,day:day(0)});log('Commande '+n+' créée');view='orders'}
save();draw()});
document.addEventListener('input',e=>{if(e.target.dataset.q!==undefined)$('#tt').textContent=fmt([...document.querySelectorAll('[data-q]')].reduce((s,i)=>s+i.value*S.pizzas.find(p=>p.id==i.dataset.q).p,0));
if(e.target.dataset.pr){sync();const p=S.pizzas.find(x=>x.id==e.target.dataset.pr);p.p=+e.target.value;save()}});
document.addEventListener('change',e=>{sync();if(e.target.dataset.f!==undefined){flt=e.target.value;draw()}
if(e.target.dataset.y!==undefined){cy=e.target.value;draw()}
if(e.target.dataset.r){const u=S.users.find(x=>x.login==e.target.dataset.r);u.role=e.target.value;log(`Rôle de ${u.login} : ${RL[u.role]}`);draw()}});
/* mise à jour automatique quand une autre page/onglet écrit (ex. nouvelle demande d'inscription) */
const live=['dash','req','acc','log'],refresh=()=>{sync();if(live.includes(view))draw()};
addEventListener('storage',e=>{if(e.key=='pizzeta')refresh()});
addEventListener('focus',refresh);
draw();
