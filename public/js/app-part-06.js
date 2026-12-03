function openAsset(id=null){if(!admin())return;editing=assets.find(a=>+a.id===+id)||null;$('modalTitle').textContent=editing?'Editar bien':'Registrar bien';let examples=editing?'':`<div class="example-panel span2"><div class="example-head"><div><b>Empieza con un ejemplo</b><small>Selecciona uno para completar el formulario; luego reemplaza los datos de muestra.</small></div><span>10 ejemplos</span></div><div class="example-list">${assetExamples.map((x,i)=>`<button type="button" class="example-chip" data-example="${i}"><span>${String(i+1).padStart(2,'0')}</span>${esc(x.name)}</button>`).join('')}</div><div class="example-notice">Los códigos que comienzan con DEMO y los números de serie son ficticios. Verifica los datos reales antes de guardar.</div></div>`;$('fields').innerHTML=examples+FIELDS.map(([k,l])=>{if(k==='state')return `<div class="field"><label>${l}</label><select name="state">${['Bueno','Regular','Malo'].map(s=>`<option ${editing?.state===s?'selected':''}>${s}</option>`).join('')}</select></div>`;if(k==='situation')return `<div class="field"><label>${l}</label><select name="situation"><option value="" ${!editing?.situation?'selected':''}>En almacén</option><option value="U" ${editing?.situation==='U'?'selected':''}>En uso</option><option value="D" ${editing?.situation==='D'?'selected':''}>Devuelto</option></select></div>`;if(k==='obs')return formField(k,l,editing?.[k]||'','textarea');return formField(k,l,editing?.[k]||'','text',['code','name'].includes(k))}).join('');$('fields').querySelectorAll('[data-example]').forEach(btn=>btn.onclick=()=>{let sample=assetExamples[+btn.dataset.example],form=$('assetForm');Object.entries({...sample,code:`DEMO-${String(+btn.dataset.example+1).padStart(3,'0')}`,internal_code:`DEMO-INT-${String(+btn.dataset.example+1).padStart(3,'0')}`,situation:sample.situation??''}).forEach(([key,value])=>{let input=form.elements.namedItem(key);if(input)input.value=value});$('fields').querySelectorAll('[data-example]').forEach(b=>b.classList.toggle('selected',b===btn));toast(`Ejemplo cargado: ${sample.name}. Revisa y reemplaza los datos.`)});$('modal').classList.add('show')};window.openAsset=openAsset;
$('assetForm').onsubmit=async e=>{e.preventDefault();let data=Object.fromEntries(new FormData(e.currentTarget));if(editing)data.id=editing.id;try{await api('save',data);$('modal').classList.remove('show');await reload();toast('Bien guardado')}catch(x){toast(x.message)}};window.deleteAsset=async id=>{let a=assets.find(x=>+x.id===+id);if(!confirm(`¿Dar de baja ${a.name} (${a.code})? Su historial se conservará.`))return;try{await api('delete',{id});await reload();toast('Bien dado de baja')}catch(e){toast(e.message)}};
function openMovement(id){let a=assets.find(x=>+x.id===+id);if(!a)return;let type=a.situation==='U'?'Devolución':'Asignación';$('moveTitle').textContent=`${type} · ${a.name}`;$('moveFields').innerHTML=`<input type="hidden" name="asset_id" value="${a.id}"><input type="hidden" name="movement_type" value="${type}">${type==='Asignación'?`<div class="field"><label>Oficina / unidad *</label><select name="office" required><option value="">Selecciona oficina</option>${offices.map(o=>`<option ${o.name===a.office?'selected':''}>${esc(o.name)}</option>`).join('')}</select></div>${formField('recipient','Responsable',a.responsible,'text',true)}${formField('organ','Órgano',a.organ)}${formField('location','Ubicación física',a.location)}${formField('address','Dirección',a.address)}${formField('movement_date','Fecha de asignación',new Date().toISOString().slice(0,10),'date',true)}${formField('notes','Observaciones','','textarea')}`:`<div class="field"><label>Estado de conservación al recibir *</label><select name="return_state" required><option value="">Selecciona</option>${['Bueno','Regular','Malo'].map(s=>`<option ${a.state===s?'selected':''}>${s}</option>`).join('')}</select></div>${formField('received_by','Personal que recibe',me.name,'text',true)}${formField('movement_date','Fecha de devolución',new Date().toISOString().slice(0,10),'date',true)}${formField('notes','Motivo / observaciones','','textarea')}`}`;$('moveModal').classList.add('show')};window.openMovement=openMovement;window.closeMove=()=>$('moveModal').classList.remove('show');$('moveForm').onsubmit=async e=>{e.preventDefault();try{await api('move',Object.fromEntries(new FormData(e.currentTarget)));closeMove();await reload();toast('Movimiento registrado')}catch(x){toast(x.message)}};
async function showHistory(id){try{let rows=(await api('history',null,'&id='+id)).movements,a=assets.find(x=>+x.id===+id),html=rows.length?rows.map(m=>`<div class="historyitem"><b>${esc(m.movement_type)}</b> · ${esc(m.movement_date)}<br>${esc(m.recipient)} · ${esc(m.office)} · ${esc(m.location)}<br><small>${esc(m.notes)} ${m.recorded_by?'· '+esc(m.recorded_by):''}</small></div>`).join(''):'<div class="empty">Sin movimientos registrados.</div>';simpleModal('Historial · '+(a?.name||''),html)}catch(e){toast(e.message)}}window.showHistory=showHistory;
function simpleModal(title,content,buttons=''){
 const el=document.createElement('div'),titleId='mochumi-modal-title-'+Date.now()+'-'+Math.random().toString(36).slice(2,7),previousFocus=document.activeElement;
 el.className='backdrop show modal-generated';el.setAttribute('aria-hidden','false');
 el.innerHTML='<section class="mochumi-dialog" role="dialog" aria-modal="true" aria-labelledby="'+titleId+'" tabindex="-1"><div class="modalhead"><h2 id="'+titleId+'">'+esc(title)+'</h2><button type="button" class="rowbtn modal-close" data-close aria-label="Cerrar ventana" title="Cerrar">×</button></div><div class="historylist">'+content+'</div><div class="modalfoot">'+buttons+'<button type="button" class="btn btn-outline-secondary" data-close>Cerrar</button></div></section>';
 const close=()=>{el.remove();if(!document.querySelector('.backdrop.show'))document.body.classList.remove('modal-open');if(previousFocus&&previousFocus.isConnected)previousFocus.focus()};
 document.body.appendChild(el);document.body.classList.add('modal-open');
 el.querySelectorAll('[data-close]').forEach(b=>b.addEventListener('click',close));
 el.addEventListener('click',event=>{if(event.target===el)close()});
 el.addEventListener('keydown',event=>{if(event.key==='Escape'){event.preventDefault();close()}});
 requestAnimationFrame(()=>{const focusable=el.querySelector('input:not([type=hidden]),select,textarea,button:not([data-close])');(focusable||el.querySelector('.mochumi-dialog'))?.focus()});
 el.close=close;return el;
}
window.confirmMochumiLogout=function(){
 const modal=simpleModal('¿Cerrar sesión?','<div class="modal-confirm-content"><span class="modal-confirm-icon"><i class="bi bi-box-arrow-right" aria-hidden="true"></i></span><div><p>Vas a salir de MOCHUMI.</p><small>Para volver a ingresar necesitarás tus credenciales institucionales.</small></div></div>','<button type="button" class="btn btn-outline-secondary" data-close>Seguir trabajando</button><button type="button" class="btn btn-danger" id="confirmMochumiLogout"><i class="bi bi-box-arrow-right me-1"></i>Cerrar sesión</button>');
 const confirm=modal.querySelector('#confirmMochumiLogout');
 confirm.addEventListener('click',async()=>{confirm.disabled=true;confirm.innerHTML='<span class="spinner-border spinner-border-sm me-1" aria-hidden="true"></span>Cerrando…';try{await api('logout',{});window.location.replace(APP_BASE+'/')}catch(error){confirm.disabled=false;confirm.innerHTML='<i class="bi bi-box-arrow-right me-1"></i>Cerrar sesión';toast(error.message||'No se pudo cerrar la sesión.')}});
}
function initMochumiTables(root=document){
 const jq=window.jQuery;
 if(!jq||!jq.fn||!jq.fn.DataTable||!root.querySelectorAll)return;
 root.querySelectorAll('table:not(.official-table):not(.dataTable)').forEach(table=>{
  if(table.closest('.dt-container')||table.dataset.dtReady==='1')return;
  const header=table.tHead?.rows?.[0];
  if(!header||!header.cells.length)return;
  const columnCount=header.cells.length;
  const body=table.tBodies?.[0];
  if(!body)return;
  // DataTables no admite filas de estado con colspan dentro de tbody.
  // Quitamos únicamente los placeholders vacíos; DataTables muestra su
  // propio emptyTable y conserva las columnas y el mensaje correctamente.
  [...body.rows].forEach(row=>{
   const cells=[...row.cells];
   const isPlaceholder=cells.length===1&&
    (Number(cells[0].colSpan)>1||cells[0].classList.contains('empty'))&&
    /no hay|sin |aún no|no se encontraron|no existen/i.test(cells[0].textContent.trim());
   if(isPlaceholder)row.remove();
  });
  const malformed=[...body.rows].find(row=>[...row.cells].reduce((sum,cell)=>sum+Math.max(1,Number(cell.colSpan)||1),0)!==columnCount);
  if(malformed){
   console.error('Tabla omitida: el número de celdas no coincide con sus encabezados.',table);
   return;
  }
  const last=header.cells[columnCount-1];
  const actionColumn=!!(last&&(!last.textContent.trim()||/acciones/i.test(last.textContent)));
  const isInventory=!!table.closest('.inventory-panel');
  try{
   table.dataset.dtReady='1';
   const options={
    autoWidth:false,deferRender:true,pageLength:10,
    lengthMenu:[[10,25,50,100],[10,25,50,100]],order:[],scrollX:true,
    stateSave:false,
    columnDefs:actionColumn?[{targets:-1,orderable:false,searchable:false}]:[],
    language:{
     emptyTable:'No hay registros disponibles',
     info:'Mostrando _START_ a _END_ de _TOTAL_ registros',
     infoEmpty:'Mostrando 0 a 0 de 0 registros',
     infoFiltered:'(filtrado de _MAX_ registros)',
     lengthMenu:'Mostrar _MENU_',loadingRecords:'Cargando…',
     processing:'Procesando…',search:'Buscar:',
     searchPlaceholder:'Escribe para filtrar…',
     zeroRecords:'No se encontraron coincidencias',
     paginate:{first:'Primero',last:'Último',next:'Siguiente',previous:'Anterior'}
    }
   };
   if(isInventory){
    options.serverSide=true;
    options.processing=true;
    options.search={search:inventoryFilters.q||''};
    options.searchDelay=350;
    options.ajax=(request,callback)=>{
     const params=new URLSearchParams();
     params.set('draw',request.draw);
     params.set('start',request.start);
     params.set('length',request.length);
     params.set('search[value]',request.search?.value||'');
     const order=request.order?.[0];
     if(order){params.set('order[0][column]',order.column);params.set('order[0][dir]',order.dir)}
     params.set('office',inventoryFilters.office||'');
     params.set('brand',inventoryFilters.brand||'');
     params.set('state',inventoryFilters.state||'');
     params.set('situation',inventoryFilters.situation||'');
     api('assets-table',null,params.toString())
      .then(callback)
      .catch(error=>{
       console.error('No se pudo cargar el inventario paginado:',error);
       toast('No se pudo cargar la tabla: '+error.message);
       callback({draw:request.draw,recordsTotal:0,recordsFiltered:0,data:[]});
      });
    };
    options.columns=[
     {data:null,orderable:false,searchable:false,render:(value,type,row,meta)=>meta.row+meta.settings._iDisplayStart+1},
     {data:'code',render:(value,type,row)=>esc(value)+'<small>Interno: '+esc(row.internal_code||'—')+'</small>'},
     {data:'name',render:(value,type,row)=>'<b>'+esc(value)+'</b><small>'+esc([row.brand,row.model].filter(Boolean).join(' · '))+'</small>'},
     {data:'office',render:(value,type,row)=>esc(value||'—')+'<small>'+esc(row.responsible||'')+'</small>'},
     {data:'state',render:value=>badge(value)},
     {data:'situation',render:value=>badge(sitLabel(value))},
     {data:'location',render:value=>esc(value||'—')},
     {data:null,orderable:false,searchable:false,render:(value,type,row)=>admin()
      ?'<button class="btn btn-sm btn-outline-secondary rowbtn" title="Editar" onclick="openAsset('+row.id+')">✎</button><button class="btn btn-sm btn-outline-secondary rowbtn" title="Asignar / devolver" onclick="openMovement('+row.id+')">↔</button><button class="btn btn-sm btn-outline-secondary rowbtn" title="Historial" onclick="showHistory('+row.id+')">◷</button><button class="btn btn-sm btn-outline-secondary rowbtn" title="Eliminar" onclick="deleteAsset('+row.id+')">⌫</button>'
      :'<button class="btn btn-sm btn-outline-secondary rowbtn" title="Solicitar devolución" onclick="requestReturn('+row.id+')">↩</button><button class="btn btn-sm btn-outline-secondary rowbtn" title="Historial" onclick="showHistory('+row.id+')">◷</button>'}
    ];
    options.layout={topStart:'pageLength',topEnd:null,bottomStart:'info',bottomEnd:'paging'};
   }
   const instance=jq(table).DataTable(options);
   if(isInventory){
    window.inventoryDataTable=instance;
    instance.on('draw',()=>{
     const info=instance.page.info(),count=document.getElementById('inventoryCount');
     if(count)count.textContent=info.recordsDisplay+' '+(info.recordsDisplay===1?'bien':'bienes');
    });
   }
  }catch(error){
   delete table.dataset.dtReady;
   console.error('No se pudo inicializar DataTables:',error);
  }
 });
}
window.initMochumiTables=initMochumiTables;
window.destroyMochumiTables=function(){
 const jq=window.jQuery;
 if(jq&&jq.fn&&jq.fn.dataTable){
  document.querySelectorAll('#page table').forEach(table=>{if(jq.fn.dataTable.isDataTable(table))jq(table).DataTable().destroy()});
 }
 window.inventoryDataTable=null;
};
async function assignmentPage(){let available=assets.filter(a=>a.situation!=='U');$('page').innerHTML=`<div class="heading"><div><h1>Asignación de bienes</h1><p>Selecciona uno o varios bienes para un mismo responsable.</p></div></div><section class="panel reportbox"><form id="assignmentForm"><div class="modalgrid"><div class="field"><label>Oficina *</label><select name="office" required><option value="">Seleccionar</option>${offices.filter(o=>o.active===undefined||+o.active===1).map(o=>`<option>${esc(o.name)}</option>`).join('')}</select></div>${formField('recipient','Responsable *','','text',true)}${formField('organ','Órgano / unidad orgánica')}${formField('location','Ubicación física')}${formField('address','Dirección')}${formField('movement_date','Fecha de asignación',new Date().toISOString().slice(0,10),'date',true)}${formField('notes','Observaciones','','textarea')}</div><div class="field"><label>Bienes disponibles (${available.length}) *</label><input id="assignSearch" placeholder="Buscar por código o denominación"></div><div class="select-assets" id="assignList">${available.map(a=>`<label><input type="checkbox" value="${a.id}"> <b>${esc(a.code)}</b> · ${esc(a.name)} <small>${esc(a.office||'Sin oficina')}</small></label>`).join('')||'<p class="empty">No hay bienes disponibles.</p>'}</div><div style="margin-top:18px"><button class="btn btn-primary">Registrar asignación</button></div></form></section>`;$('assignSearch').oninput=e=>document.querySelectorAll('#assignList label').forEach(l=>l.style.display=l.textContent.toLowerCase().includes(e.target.value.toLowerCase())?'flex':'none');$('assignmentForm').onsubmit=async e=>{e.preventDefault();let fd=Object.fromEntries(new FormData(e.currentTarget)),ids=[...document.querySelectorAll('#assignList input:checked')].map(x=>x.value);if(!ids.length){toast('Selecciona al menos un bien');return}try{for(let id of ids)await api('move',{asset_id:id,movement_type:'Asignación',...fd});await reload();setPage('inventory');toast(`${ids.length} asignación(es) registrada(s)`)}catch(x){toast(x.message)}}}
async function requestReturn(id){
 const asset=assets.find(a=>+a.id===+id);
 if(!asset||asset.situation!=='U')return;
 const modal=simpleModal('Solicitar devolución',`<div class="modal-context"><b>${esc(asset.name)}</b><small>${esc(asset.code)} · ${esc(asset.office||'Sin oficina')}</small></div><form id="returnRequestForm" class="modalgrid"><div class="field span2"><label for="returnRequestNotes">Motivo u observaciones</label><textarea id="returnRequestNotes" name="request_notes" rows="4" maxlength="5000" placeholder="Describe el motivo de la devolución…"></textarea></div></form>`,`<button type="button" class="btn btn-primary" id="sendReturnRequest">Enviar solicitud</button>`);
 modal.querySelector('#sendReturnRequest').addEventListener('click',async()=>{
  const form=modal.querySelector('#returnRequestForm');
  try{await api('return-request',{asset_id:id,request_notes:form.elements.request_notes.value});modal.close();toast('Solicitud enviada a Control Patrimonial')}
  catch(error){toast(error.message)}
 });
}
window.requestReturn=requestReturn;
async function returnPage(){try{let requests=(await api('return-requests')).requests;if(page!=='returns')return;$('page').innerHTML=`<div class="heading"><div><h1>Devolución de bienes</h1><p>${admin()?'Registra devoluciones o atiende las solicitudes de devolución.':'Consulta tus asignaciones y solicita una devolución.'}</p></div></div>${admin()?'<div class="panel reportbox"><h3>Registrar devolución directa</h3><p>En inventario, usa el botón ↔ junto al bien asignado.</p></div>':''}<section class="panel" style="margin-top:16px"><div class="panelhead"><div><h3>Solicitudes de devolución</h3><small>${requests.length} solicitudes</small></div></div><div class="tablewrap"><table><thead><tr><th>Bien</th><th>Responsable</th><th>Oficina</th><th>Solicitud</th><th>Fecha</th><th>Estado</th><th></th></tr></thead><tbody>${requests.map(r=>`<tr><td><b>${esc(r.asset_name)}</b><small>${esc(r.code)}</small></td><td>${esc(r.requester)}</td><td>${esc(r.office)}</td><td>${esc(r.request_notes)}</td><td>${esc(r.requested_at)}</td><td>${esc(r.request_state)}</td><td>${admin()&&r.request_state==='Pendiente'?`<button class="btn btn-light border" onclick="resolveRequest(${r.id})">Aprobar</button> <button class="btn btn-outline-danger" onclick="rejectRequest(${r.id})">Rechazar</button>`:''}</td></tr>`).join('')||'<tr><td colspan="7" class="empty">Sin solicitudes.</td></tr>'}</tbody></table></div></section>`}catch(error){if(page==='returns')toast('No se pudieron cargar las devoluciones: '+error.message)}}
window.resolveRequest=id=>{
 const modal=simpleModal('Aprobar devolución',`<form id="resolveReturnForm" class="modalgrid"><div class="field"><label for="returnState">Estado de conservación *</label><select id="returnState" name="return_state" required><option value="">Selecciona</option><option>Bueno</option><option>Regular</option><option>Malo</option></select></div><div class="field"><label for="returnReceiver">Personal que recibe *</label><input id="returnReceiver" name="received_by" value="${esc(me?.name||'')}" required maxlength="180"></div><div class="field span2"><label for="returnResolution">Observaciones de recepción</label><textarea id="returnResolution" name="resolution_notes" rows="3" maxlength="5000"></textarea></div></form>`,`<button type="button" class="btn btn-primary" id="confirmReturnApproval">Aprobar y registrar devolución</button>`);
 modal.querySelector('#confirmReturnApproval').addEventListener('click',async()=>{
  const form=modal.querySelector('#resolveReturnForm');
  if(!form.reportValidity())return;
  try{await api('return-request-close',{id,decision:'Aprobada',...Object.fromEntries(new FormData(form))});modal.close();await reload();toast('Devolución aprobada y bien liberado')}
  catch(error){toast(error.message)}
 });
};
window.rejectRequest=id=>{
 const modal=simpleModal('Rechazar solicitud',`<form id="rejectReturnForm" class="modalgrid"><div class="field span2"><label for="rejectReason">Motivo del rechazo</label><textarea id="rejectReason" name="resolution_notes" rows="4" maxlength="5000" placeholder="Explica por qué no procede la devolución…"></textarea></div></form>`,`<button type="button" class="btn btn-danger" id="confirmReturnRejection">Rechazar solicitud</button>`);
 modal.querySelector('#confirmReturnRejection').addEventListener('click',async()=>{
  const form=modal.querySelector('#rejectReturnForm');
  try{await api('return-request-close',{id,decision:'Rechazada',...Object.fromEntries(new FormData(form))});modal.close();await returnPage();toast('Solicitud rechazada')}
  catch(error){toast(error.message)}
 });
};
async function officePage(){try{offices=(await api('offices')).offices;if(page!=='offices')return;$('page').innerHTML=`<div class="heading"><div><h1>Oficinas y unidades orgánicas</h1><p>Directorio de oficinas, responsables y ubicaciones.</p></div><button class="btn btn-primary" onclick="editOffice()">＋ Registrar oficina</button></div><section class="panel"><div class="tablewrap"><table><thead><tr><th>Oficina</th><th>Órgano / unidad</th><th>Ubicación</th><th>Responsable</th><th>Correo</th><th>Estado</th><th></th></tr></thead><tbody>${offices.map(o=>`<tr><td><b>${esc(o.name)}</b></td><td>${esc(o.organ)}</td><td>${esc(o.location)}<small>${esc(o.address)}</small></td><td>${esc(o.manager)}<small>${esc(o.dni)}</small></td><td>${esc(o.email)}</td><td>${o.active?'Activa':'Inactiva'}</td><td><button class="btn btn-sm btn-outline-secondary rowbtn" onclick="editOffice(${o.id})">✎</button><button class="btn btn-sm btn-outline-secondary rowbtn" onclick="toggleOffice(${o.id},${o.active})">${o.active?'⊘':'✓'}</button></td></tr>`).join('')||'<tr><td colspan="7" class="empty">No hay oficinas.</td></tr>'}</tbody></table></div></section>`}catch(error){if(page==='offices')toast('No se pudieron cargar las oficinas: '+error.message)}}
