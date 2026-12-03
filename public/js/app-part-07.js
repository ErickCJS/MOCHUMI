window.editOffice=id=>{let o=offices.find(x=>+x.id===+id)||null;let modal=simpleModal(o?'Editar oficina':'Registrar oficina',`<form id="officeForm" class="modalgrid">${[['name','Nombre de oficina'],['organ','Órgano o unidad orgánica'],['location','Ubicación física'],['address','Dirección'],['manager','Responsable'],['dni','DNI'],['email','Correo electrónico'],['phone','Teléfono']].map(([k,l])=>formField(k,l,o?.[k]||'','text',k==='name')).join('')}<input type="hidden" name="id" value="${o?.id||''}"></form>`,`<button class="btn btn-primary" id="saveOffice">Guardar</button>`);modal.querySelector('#saveOffice').onclick=async()=>{let form=modal.querySelector('#officeForm');if(!form.reportValidity())return;let d=Object.fromEntries(new FormData(form));if(!d.id)delete d.id;try{await api('office-save',d);modal.close();await officePage();toast('Oficina guardada')}catch(e){toast(e.message)}}};window.toggleOffice=async(id,active)=>{if(!confirm((active?'Desactivar':'Activar')+' esta oficina?'))return;try{await api('office-toggle',{id});await officePage()}catch(e){toast(e.message)}};
async function userPage(){try{users=(await api('users')).users;if(page!=='users')return;$('page').innerHTML=`<div class="heading"><div><h1>Usuarios</h1><p>Administra accesos, oficinas asignadas y solicitudes pendientes.</p></div><button class="btn btn-primary" onclick="editUser()">＋ Crear usuario</button></div><section class="panel"><div class="tablewrap"><table><thead><tr><th>Nombre</th><th>Usuario</th><th>DNI / correo</th><th>Oficina</th><th>Perfil</th><th>Estado</th><th></th></tr></thead><tbody>${users.map(u=>`<tr><td>${esc(u.full_name)}</td><td>${esc(u.username)}</td><td>${esc(u.dni)}<small>${esc(u.email)}</small></td><td>${esc(u.office_name||'Sin oficina')}</td><td>${u.role==='admin'?'Administrador':'Usuario'}</td><td>${u.active?'Activo':'Pendiente / inactivo'}</td><td><button class="btn btn-sm btn-outline-secondary rowbtn" onclick="editUser(${u.id})">✎</button><button class="btn btn-sm btn-outline-secondary rowbtn" onclick="toggleUser(${u.id},${u.active})">${u.active?'⊘':'✓'}</button></td></tr>`).join('')}</tbody></table></div></section>`}catch(error){if(page==='users')toast('No se pudieron cargar los usuarios: '+error.message)}}
window.editUser=id=>{let u=users.find(x=>+x.id===+id)||null;let modal=simpleModal(u?'Editar usuario':'Crear usuario',`<form id="userForm" class="modalgrid">${formField('full_name','Nombres y apellidos',u?.full_name||'','text',true)}${formField('dni','DNI',u?.dni||'','text')}${formField('email','Correo electrónico',u?.email||'','email')}${formField('username','Usuario',u?.username||'','text',true)}<div class="field"><label>Oficina</label><select name="office_id"><option value="">Sin oficina</option>${offices.map(o=>`<option value="${o.id}" ${+u?.office_id===+o.id?'selected':''}>${esc(o.name)}</option>`).join('')}</select></div><div class="field"><label>Perfil</label><select name="role"><option value="usuario" ${u?.role==='usuario'?'selected':''}>Usuario</option><option value="admin" ${u?.role==='admin'?'selected':''}>Administrador</option></select></div>${formField('password',u?'Restablecer contraseña (opcional)':'Contraseña inicial','','password',!u)}<input type="hidden" name="id" value="${u?.id||''}"></form>`,`<button class="btn btn-primary" id="saveUser">Guardar cuenta</button>`);modal.querySelector('#saveUser').onclick=async()=>{let form=modal.querySelector('#userForm');if(!form.reportValidity())return;let d=Object.fromEntries(new FormData(form));if(!d.id)delete d.id;else d.id=+d.id;if(!d.password)delete d.password;try{await api('user-save',d);modal.close();await userPage();toast('Usuario guardado')}catch(e){toast(e.message)}}};window.toggleUser=async(id,active)=>{if(!confirm(active?'¿Desactivar esta cuenta?':'¿Aprobar o reactivar esta cuenta?'))return;try{await api('user-toggle',{id});await userPage();toast('Estado actualizado')}catch(e){toast(e.message)}};
async function importPage(){$('page').innerHTML=`<div class="heading"><div><h1>Importar inventario Excel</h1><p>Carga una ficha XLSX, revisa duplicados y confirma antes de guardar.</p></div></div><section class="panel reportbox"><form id="uploadForm"><div class="field"><label>Archivo de ficha (.xlsx)</label><input type="file" name="workbook" accept=".xlsx,.xls" required></div><button class="btn btn-primary">Analizar y mostrar vista previa</button></form><div id="importPreview" style="margin-top:18px"></div></section>`;$('uploadForm').onsubmit=async e=>{e.preventDefault();let fd=new FormData(e.currentTarget);try{let r=await api('import-preview',fd,'',true),items=r.preview;window.importToken=r.token;$('importPreview').innerHTML=`<div class="notice"><b>${esc(r.office)}</b> · ${r.total} filas válidas · ${r.duplicates} duplicadas · ${r.invalid} sin denominación</div><div class="tablewrap"><table><thead><tr><th>Código</th><th>Denominación</th><th>Marca / modelo</th><th>Estado</th><th>Resultado</th></tr></thead><tbody>${items.map(a=>`<tr><td>${esc(a.code)}</td><td>${esc(a.name)}</td><td>${esc(a.brand)} · ${esc(a.model)}</td><td>${esc(a.state)}</td><td>${a.duplicate?'Duplicado; se omitirá':'Listo para importar'}</td></tr>`).join('')}</tbody></table></div><button class="btn btn-primary" style="margin-top:15px" onclick="confirmImport()">Confirmar importación de ${r.total-r.duplicates} bienes</button>`}catch(x){toast(x.message)}}}
window.confirmImport=async()=>{if(!window.importToken||!confirm('¿Confirmas importar las filas válidas? Los códigos duplicados se omitirán.'))return;try{let r = await api('import-confirm',{token:window.importToken});window.importToken='';await reload();toast(`Importación confirmada: ${r.imported}. Duplicados o rechazados: ${r.rejected}.`);$('importPreview').innerHTML=`<div class="notice">Importación finalizada. ${r.imported} bienes agregados; ${r.rejected} duplicados o rechazados.</div>`}catch(e){toast(e.message)}};
async function activityPage(){try{let events=(await api('activity')).events;if(page!=='activity')return;$('page').innerHTML=`<div class="heading"><div><h1>Historial de operaciones</h1><p>Trazabilidad de altas, cambios, movimientos, bajas y accesos.</p></div></div><section class="panel"><div class="tablewrap"><table><thead><tr><th>Fecha y hora</th><th>Usuario</th><th>Acción</th><th>Registro</th><th>Detalle</th></tr></thead><tbody>${events.map(x=>`<tr><td>${esc(x.created_at)}</td><td>${esc(x.actor||'Sistema')}</td><td>${esc(x.action)}</td><td>${esc(x.entity)} #${esc(x.entity_id)}</td><td><button class="btn btn-light border" onclick="showJson(${x.id})">Ver datos</button></td></tr>`).join('')||'<tr><td colspan="5" class="empty">Aún no hay actividad.</td></tr>'}</tbody></table></div></section>`;window.showJson=id=>{let e=events.find(x=>+x.id===+id);simpleModal(`Detalle · ${e.action}`,`<pre>${esc(JSON.stringify({antes:e.before_data,nuevo:e.after_data},null,2))}</pre>`)}}catch(error){if(page==='activity')toast('No se pudo cargar la auditoría: '+error.message)}}
function securityPage(){$('page').innerHTML=`<div class="heading"><div><h1>Configuración de cuenta</h1><p>Cambia tu contraseña de acceso.</p></div></div><section class="panel reportbox" style="max-width:620px"><form id="passwordForm">${formField('old_password','Contraseña actual','','password',true)}${formField('new_password','Nueva contraseña (8 caracteres o más)','','password',true)}<button class="btn btn-primary">Actualizar contraseña</button></form></section>`;$('passwordForm').onsubmit=async e=>{e.preventDefault();try{await api('change-password',Object.fromEntries(new FormData(e.currentTarget)));e.currentTarget.reset();toast('Contraseña actualizada')}catch(x){toast(x.message)}}}
function exportUrl(kind){
 let params=new URLSearchParams();
 if(page==='report'){
  const map={reportOffice:'office',reportPerson:'responsible',reportState:'state',reportSituation:'situation'};
  for(const [source,target] of Object.entries(map)){
   const value=$(source)?.value;
   if(value)params.set(target,value);
  }
  params.set('official','1');
 }else if(page==='inventory'){
  if(inventoryFilters.office)params.set('office',inventoryFilters.office);
  if(inventoryFilters.state)params.set('state',inventoryFilters.state);
  if(inventoryFilters.situation)params.set('situation',inventoryFilters.situation==='-'?'-':inventoryFilters.situation);
 }
 return `${APP_BASE}/exports/${kind==='export_excel'?'excel':'pdf'}?${params.toString()}`;
}
window.downloadExcel=()=>location.href=exportUrl('export_excel');window.downloadPDF=()=>location.href=exportUrl('export_pdf');window.printReport=()=>{let url=exportUrl('export_pdf');window.open(url+(url.includes('?')?'&':'?')+'inline=1','_blank','noopener')};
// Add an approved self-registration route; new accounts wait for administrator activation.
function addRegistration(){let b=document.createElement('button');b.type='button';b.className='btn soft';b.style.marginTop='12px';b.textContent='Solicitar una cuenta';$('loginForm').appendChild(b);b.onclick=async()=>{let list=(await api('public-offices')).offices;let modal=simpleModal('Solicitar acceso al sistema',`<form id="registerForm" class="modalgrid">${formField('first_name','Nombres','','text',true)}${formField('last_name','Apellidos','','text',true)}${formField('dni','DNI (8 dígitos)','','text',true)}${formField('email','Correo electrónico','','email',true)}${formField('username','Usuario','','text',true)}${formField('password','Contraseña (mínimo 8 caracteres)','','password',true)}<div class="field"><label>Oficina</label><select name="office_id" required><option value="">Seleccionar</option>${list.map(o=>`<option value="${o.id}">${esc(o.name)}</option>`).join('')}</select></div></form>`,`<button class="btn btn-primary" id="sendRequest">Enviar solicitud</button>`);modal.querySelector('#sendRequest').onclick=async()=>{let form=modal.querySelector('#registerForm');if(!form.reportValidity())return;try{await api('register',Object.fromEntries(new FormData(form)));modal.close();toast('Solicitud enviada; el administrador debe aprobarla')}catch(e){toast(e.message)}}}}
function init(){
 const root=document.documentElement,body=document.body;
 const syncTheme=()=>{
  const dark=root.classList.contains('dark-mode')||body.classList.contains('dark-mode')||
   root.getAttribute('data-bs-theme')==='dark'||body.getAttribute('data-bs-theme')==='dark';
  const next=dark?'dark':'light';
  if(root.getAttribute('data-bs-theme')!==next)root.setAttribute('data-bs-theme',next);
 };
 syncTheme();
 if('MutationObserver' in window){
  const themeObserver=new MutationObserver(syncTheme);
  themeObserver.observe(root,{attributes:true,attributeFilter:['class','data-bs-theme']});
  themeObserver.observe(body,{attributes:true,attributeFilter:['class','data-bs-theme']});
 }
 const pageRoot=$('page');
 if(pageRoot&&window.initMochumiTables){
  const tableObserver=new MutationObserver(()=>window.initMochumiTables(pageRoot));
  tableObserver.observe(pageRoot,{childList:true,subtree:true});
  window.initMochumiTables(pageRoot);
 }
 const today=$('today');
 const updateClock=()=>{
  if(!today)return;
  const now=new Date();
  const date=new Intl.DateTimeFormat('es-PE',{dateStyle:'full'}).format(now);
  const time=new Intl.DateTimeFormat('es-PE',{hour:'2-digit',minute:'2-digit',second:'2-digit',hour12:false}).format(now);
  today.textContent=`${date} · ${time}`;
  today.dateTime=now.toISOString();
 };
 updateClock();
 window.setInterval(updateClock,1000);

 // Un solo manejador en captura evita que AdminLTE duplique o anule los clics.
 document.addEventListener('click',event=>{
  const link=event.target.closest('.app-sidebar [data-page]');
  if(!link)return;
  event.preventDefault();
  event.stopPropagation();
  window.setPage(link.dataset.page);
 },true);

 window.addEventListener('hashchange',()=>{
  const name=window.location.hash.replace(/^#/,'');
  if(name)setPage(name);
 });

 const assetModal=$('modal');
 const closeAsset=()=>assetModal?.classList.remove('show');
 const closeButton=$('close'),cancelButton=$('cancel');
 if(closeButton)closeButton.addEventListener('click',closeAsset);
 if(cancelButton)cancelButton.addEventListener('click',closeAsset);
 if(assetModal)assetModal.addEventListener('click',event=>{if(event.target===assetModal)closeAsset()});

 const moveModal=$('moveModal');
 if(moveModal)moveModal.addEventListener('click',event=>{if(event.target===moveModal)closeMove()});

 document.addEventListener('keydown',event=>{
  if(event.key!=='Escape')return;
  document.querySelectorAll('.backdrop.show').forEach(element=>{if(element.close)element.close();else element.classList.remove('show')});
 });

 const loginForm=$('loginForm');
 if(loginForm)loginForm.onsubmit=async event=>{
  event.preventDefault();
  const error=$('loginError');
  if(error)error.textContent='';
  try{
   const data=Object.fromEntries(new FormData(event.currentTarget));
   const result=await api('login',data);
   csrf=result.csrf||'';
   await start(result.user);
  }catch(exception){
   if(error)error.textContent=exception.message||'No se pudo iniciar sesión.';
  }
 };

 // El botón de salida vive en la barra superior y solicita confirmación antes de cerrar.

 api('me').then(async result=>{
  csrf=result.csrf||'';
  if(result.user)await start(result.user);
  else if(loginForm)addRegistration();
 }).catch(exception=>{
  const app=$('app'),login=$('login');
  if(app)app.classList.add('d-none');
  if(login)login.style.display='';
  toast('No se pudo comprobar la sesión: '+(exception.message||'Error de conexión'));
 });
}

init();
