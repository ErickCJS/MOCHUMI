const FIELDS=[
 ['code','Código patrimonial'],['internal_code','Código interno'],['name','Denominación'],['brand','Marca'],['model','Modelo'],['type','Tipo'],['color','Color'],['serial','Serie'],['dimensions','Dimensiones'],['processor','Tipo de procesador'],['ram','Memoria RAM'],['situation','Situación'],['state','Estado de conservación'],['obs','Observación'],
 ['office','Oficina'],['organ','Órgano o unidad orgánica'],['location','Ubicación física'],['address','Dirección'],['responsible','Responsable']
];
const $=id=>document.getElementById(id), esc=s=>String(s??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const APP_BASE=(window.MOCHUMI_BASE_URL||document.querySelector('meta[name="app-url"]')?.content||'').replace(/\/$/,'');
let me=null,csrf='',assets=[],offices=[],users=[],page='dashboard',editing=null,inventoryPage=1,inventoryFilters={q:'',office:'',state:'',situation:'',brand:''};
function toast(message){let el=$('toast');if(!el)return;let body=el.querySelector('.toast-body');if(body)body.textContent=message;else el.textContent=message;if(window.bootstrap?.Toast){window.bootstrap.Toast.getOrCreateInstance(el,{delay:3400}).show()}else{el.classList.add('show')}}
const API_PATHS={me:'/api/me',login:'/api/login',logout:'/api/logout',register:'/api/register','public-offices':'/api/offices/public',list:'/api/assets','assets-table':'/api/assets/table',history:'/api/assets/history',activity:'/api/activity','return-requests':'/api/return-requests','return-request':'/api/return-requests','return-request-close':'/api/return-requests/close',offices:'/api/offices','office-save':'/api/offices','office-toggle':'/api/offices/toggle',save:'/api/assets','delete':'/api/assets/delete',move:'/api/assets/movements',users:'/api/users','user-save':'/api/users','user-toggle':'/api/users/toggle','import-preview':'/api/import/preview','import-confirm':'/api/import/confirm','change-password':'/api/account/password'};
async function api(action,data=null,query='',upload=false){let options={method:data===null?'GET':'POST',headers:{'Accept':'application/json','X-CSRF-TOKEN':csrf}};if(data!==null){if(upload)options.body=data;else{options.headers['Content-Type']='application/json';options.body=JSON.stringify(data)}}let suffix=query?('?'+query.replace(/^[?&]/,'')):'';let response=await fetch(APP_BASE+(API_PATHS[action]||('/api/'+encodeURIComponent(action)))+suffix,options);let result;try{result=await response.json()}catch{result={error:'Respuesta no válida del servidor'}}if(!response.ok)throw Error(result.error||result.message||'No se pudo completar la operación');return result}
async function reload(){let result=await api('list');assets=result.assets;render()}
function setText(id,value){const el=$(id);if(el)el.textContent=value??''}
function updateNavbarUser(user){
 const header=document.querySelector('.app-header');
 if(!header)return;
 let list=header.querySelector('.navbar-nav.ms-auto')||header.querySelector('.navbar-nav:last-of-type');
 if(!list){
  const nav=header.querySelector('.navbar');
  if(!nav)return;
  list=document.createElement('ul');
  list.className='navbar-nav ms-auto align-items-center';
  nav.appendChild(list);
 }
 let item=$('mochumi-navbar-user-item');
 if(!item){
  item=document.createElement('li');
  item.id='mochumi-navbar-user-item';
  item.className='nav-item d-flex align-items-center';
  const wrap=document.createElement('div');
  wrap.id='mochumi-navbar-user';
  wrap.className='mochumi-navbar-user';
  wrap.setAttribute('aria-label','Usuario conectado');
  const avatar=document.createElement('span');
  avatar.className='mochumi-navbar-avatar';
  avatar.id='mochumi-navbar-avatar';
  const copy=document.createElement('span');
  copy.className='mochumi-navbar-copy';
  const strong=document.createElement('strong');
  strong.id='mochumi-navbar-name';
  const small=document.createElement('small');
  small.id='mochumi-navbar-role';
  copy.append(strong,small);
  wrap.append(avatar,copy);
  item.appendChild(wrap);
 }
 if(item.parentElement!==list)list.appendChild(item);
 let logoutItem=$('mochumi-navbar-logout-item');
 if(!logoutItem){
  logoutItem=document.createElement('li');logoutItem.id='mochumi-navbar-logout-item';logoutItem.className='nav-item d-flex align-items-center ms-1';
  const logout=document.createElement('button');logout.type='button';logout.id='mochumi-logout';logout.className='btn btn-outline-danger btn-sm mochumi-logout';
  logout.innerHTML='<i class="bi bi-box-arrow-right me-1" aria-hidden="true"></i><span>Cerrar sesión</span>';logout.setAttribute('aria-label','Cerrar sesión');logout.title='Cerrar sesión';
  logout.addEventListener('click',()=>window.confirmMochumiLogout?.());logoutItem.appendChild(logout);
 }
 if(logoutItem.parentElement!==list)list.appendChild(logoutItem);
 const name=user.name||user.username||'Usuario';
 const role=user.role==='admin'?'Administrador':(user.office||'Usuario');
 setText('mochumi-navbar-avatar',String(name).trim().charAt(0).toUpperCase()||'U');
 setText('mochumi-navbar-name',name);
 setText('mochumi-navbar-role',role);
}
function updateAdminNavigation(){
 const isAdmin=admin();
 document.querySelectorAll('.app-sidebar [data-admin="true"]').forEach(link=>{
  const item=link.closest('.nav-item')||link;
  item.hidden=!isAdmin;
 });
 document.querySelectorAll('.app-sidebar .nav-sidebar .has-treeview').forEach(group=>{
  const visibleChild=[...group.querySelectorAll('.nav-treeview [data-page]')].some(link=>!link.closest('.nav-item')?.hidden);
  group.hidden=!visibleChild;
 }); 
 document.querySelectorAll('.app-sidebar .nav-header').forEach(header=>{
  let item=header.nextElementSibling,hasVisible=false;
  while(item&&!item.classList.contains('nav-header')){
   if(item.classList.contains('nav-item')&&!item.hidden)hasVisible=true;
   item=item.nextElementSibling;
  }
  header.hidden=!hasVisible;
 });
}
async function start(user){
 me=user;
 const login=$('login'),app=$('app');
 if(login)login.style.display='none';
 if(app){app.classList.remove('d-none');app.style.display='block'}
 const name=user.name||user.username||'Usuario';
 const label=user.role==='admin'?'Administrador':(user.office||'Usuario');
 const initial=String(name).trim().charAt(0).toUpperCase()||'U';
 setText('profileName',name);
 setText('profileRole',label);
 setText('profileAvatar',initial);
 updateNavbarUser(user);
 updateAdminNavigation();

 try{
  offices=(await api(user.role==='admin'?'offices':'public-offices')).offices||[];
 }catch(exception){
  offices=[];
  toast('No se pudieron cargar las oficinas: '+(exception.message||'Error de conexión'));
 }
 try{
  // No renderizar durante la carga: primero se completa el estado y luego
  // se pinta una sola vez la sección solicitada.
  assets=(await api('list')).assets||[];
 }catch(exception){
  assets=[];
  toast('No se pudo cargar el inventario: '+(exception.message||'Error de conexión'));
 }
 const initialPage=window.location.hash.replace(/^#/,'');
 setPage(initialPage||'dashboard');
}
function setPage(name){
 const adminPages=['assignment','offices','import','users','activity'];
 if(!['dashboard','inventory','report','assignment','returns','offices','users','import','activity','security'].includes(name))name='dashboard';
 if(!admin()&&adminPages.includes(name))name='dashboard';
 page=name;
 inventoryPage=1;
 if(window.location.hash!==('#'+name)){
  window.history.replaceState(null,'','#'+name);
 }
 const titles={dashboard:'Panel de control',inventory:'Inventario de bienes',report:'Reportes patrimoniales',assignment:'Asignaciones y movimientos',returns:'Devoluciones',offices:'Oficinas y unidades orgánicas',users:'Usuarios y perfiles',import:'Importar fichas patrimoniales',activity:'Auditoría e historial',security:'Mi cuenta y seguridad'};
 document.querySelectorAll('.app-sidebar .nav-sidebar [data-page]').forEach(item=>{
  const link=item.matches('.nav-link')?item:item.querySelector('.nav-link');
  const active=item.dataset.page===name;
  item.classList.toggle('active',active);
  if(link){
   link.classList.toggle('active',active);
   if(active)link.setAttribute('aria-current','page');else link.removeAttribute('aria-current');
  }
 });
 document.querySelectorAll('.app-sidebar .nav-sidebar .has-treeview').forEach(group=>{
  const active=!!group.querySelector('.nav-treeview [data-page="'+name+'"]');
  group.classList.toggle('menu-open',active);
  const trigger=group.querySelector(':scope > .nav-link');
  if(trigger)trigger.classList.toggle('active',active);
 });
 setText('crumb',titles[name]||'Panel de control');
 try {
  render();
 } catch (exception) {
  console.error('Error al renderizar la sección:', exception);
  const pageElement=$('page');
  if(pageElement){
   pageElement.innerHTML='<section class="panel reportbox"><h2>No se pudo mostrar esta sección</h2><p>Recargue la página o vuelva al panel de control.</p><button class="btn btn-primary" onclick="setPage(\'dashboard\')">Volver al panel</button></section>';
  }
 }
}
window.setPage=setPage;
function admin(){return me?.role==='admin'}function sitLabel(s){return s==='U'?'En uso':s==='D'?'Devuelto':'En almacén'}
function badge(s){let cls=String(s||'').normalize('NFD').replace(/[\u0300-\u036f]/g,'').replace(/\s+/g,'-');return `<span class="badge ${esc(cls)}">${esc(s||'—')}</span>`}
