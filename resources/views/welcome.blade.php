<!DOCTYPE html>
  <html lang="en">
    <head>
      <meta charset="UTF-8">
      <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
      <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>MealMate: Meal Planning &amp; Food Reservation</title>
    <style>
      :root{--bg:#fbf7f1;--card:#fff;--ink:#2b2622;--mute:#7a7068;--line:#eadfd2;--brand:#e2622b;--brand-d:#c24f1e;--ok:#2e8b57;--warn:#c98a00;--bad:#c0392b;--r:14px;--soft:#f7efe5}
      *{box-sizing:border-box}

  body   
  
  {margin:0;font-family:system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;background:var(--bg);color:var(--ink);line-height:1.45}
h1,h2,h3{margin:0 0 .5rem}h2{font-size:1.35rem}h3{font-size:1.05rem}
button,input,select,textarea{font:inherit}
header.top{display:flex;flex-wrap:wrap;gap:.75rem;align-items:center;justify-content:space-between;padding:.8rem 1.25rem;background:var(--card);border-bottom:1px solid var(--line);position:sticky;top:0;z-index:5}
.brand{font-weight:800;font-size:1.25rem;color:var(--brand)}
nav{display:flex;gap:.25rem;flex-wrap:wrap}
nav button{background:none;border:0;padding:.5rem .9rem;border-radius:999px;cursor:pointer;color:var(--mute);font-weight:600}
nav button.on{background:var(--brand);color:#fff}
.who{display:flex;gap:.6rem;align-items:center;font-size:.9rem;color:var(--mute)}
main{max-width:1100px;margin:0 auto;padding:1.25rem}
.bar{display:flex;flex-wrap:wrap;gap:.6rem;align-items:center;justify-content:space-between;margin-bottom:1rem}
.filters{display:flex;gap:.5rem;flex-wrap:wrap}
input,select,textarea{padding:.55rem .7rem;border:1px solid var(--line);border-radius:10px;background:var(--card);width:100%}
.filters input,.filters select{width:auto}
label{display:block;font-size:.85rem;font-weight:600;margin:.7rem 0 .25rem}
.btn{background:var(--brand);color:#fff;border:0;border-radius:10px;padding:.55rem 1rem;cursor:pointer;font-weight:600}
.btn:hover{background:var(--brand-d)}.btn:disabled{opacity:.45;cursor:not-allowed}
.btn.ghost{background:var(--card);color:var(--ink);border:1px solid var(--line)}.btn.ghost:hover{background:var(--soft)}
.btn.danger{background:var(--bad)}.btn.sm{padding:.3rem .65rem;font-size:.82rem}
.grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(250px,1fr));gap:1rem}
.card{background:var(--card);border:1px solid var(--line);border-radius:var(--r);padding:1rem;display:flex;flex-direction:column;gap:.35rem}
.card .row{margin-top:auto;display:flex;gap:.5rem;flex-wrap:wrap;padding-top:.5rem}
.price{font-weight:800;color:var(--brand)}.mute{color:var(--mute);font-size:.88rem}
.pill{display:inline-block;padding:.12rem .6rem;border-radius:999px;font-size:.76rem;font-weight:700;background:#eee;color:#555}
.pill.Pending,.pill.low{background:var(--card)3d6;color:var(--warn)}.pill.Confirmed,.pill.Ready,.pill.ok{background:#dff3e7;color:var(--ok)}
.pill.Completed{background:#e3ecf9;color:#2d5fa8}.pill.Declined,.pill.Cancelled,.pill.out{background:#f9dedb;color:var(--bad)}
.table-scroll{max-width:100%;min-width:0}
.table-scroll-hint{display:none;color:var(--mute);font-size:.78rem;padding:0 .25rem .35rem}
.tablewrap{max-width:100%;min-width:0;overflow-x:auto;overscroll-behavior-x:contain;background:var(--card);border:1px solid var(--line);border-radius:var(--r)}
.tablewrap:focus-visible{outline:2px solid var(--brand);outline-offset:2px}
table{border-collapse:collapse;width:100%;min-width:560px}
th,td{padding:.65rem .8rem;text-align:left;border-bottom:1px solid var(--line);font-size:.9rem;vertical-align:middle}
th{background:var(--soft);font-size:.78rem;text-transform:uppercase;letter-spacing:.04em;color:var(--mute)}
tr:last-child td{border-bottom:0}
.acts{display:flex;gap:.35rem;flex-wrap:wrap}
.planner td{min-width:120px}.planner td.slot{background:var(--card)af4}
.cell{display:flex;flex-direction:column;gap:.25rem;font-size:.85rem}
.stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:1rem;margin-bottom:1.25rem}
.stat{background:var(--card);border:1px solid var(--line);border-radius:var(--r);padding:1rem}
.stat b{font-size:1.7rem;display:block;color:var(--brand)}
.empty{text-align:center;padding:2.5rem 1rem;color:var(--mute);background:var(--card);border:1px dashed var(--line);border-radius:var(--r)}
.auth{max-width:420px;margin:6vh auto;padding:0 1rem}
.auth .card{padding:1.5rem}.auth .brand{font-size:1.8rem;text-align:center;display:block}
.tabs{display:flex;gap:.4rem;margin:1rem 0 .5rem}.tabs button{flex:1}
.hint{font-size:.8rem;color:var(--mute);background:var(--soft);border-radius:10px;padding:.6rem .8rem;margin-top:1rem}
.err{color:var(--bad);font-size:.85rem;margin:.5rem 0 0;min-height:1.1em}
.modal-wrap{position:fixed;inset:0;background:rgba(30,20,10,.45);display:flex;align-items:center;justify-content:center;padding:1rem;overflow-y:auto;overscroll-behavior:contain;z-index:20}
.modal-wrap[hidden]{display:none}
.modal{background:var(--card);border-radius:var(--r);padding:1.25rem;width:100%;max-width:440px;max-height:90vh;max-height:90dvh;overflow:auto;overscroll-behavior:contain}
.two{display:grid;grid-template-columns:1fr 1fr;gap:.6rem}
.end{display:flex;justify-content:flex-end;gap:.5rem;margin-top:1rem}
#toast{position:fixed;bottom:1.25rem;left:50%;transform:translateX(-50%);max-width:calc(100vw - 2rem);box-sizing:border-box;overflow-wrap:anywhere;text-align:center;background:#DBEAFE;color:#1E40AF;padding:.6rem 1.1rem;border-radius:10px;opacity:0;pointer-events:none;transition:opacity .25s;z-index:30}
#toast.toast-success{background:#DCFCE7;color:#166534}
#toast.toast-error{background:#FEE2E2;color:#991B1B}
#toast.toast-warning{background:#FEF3C7;color:#92400E}
#toast.toast-info{background:#DBEAFE;color:#1E40AF}
#toast.show{opacity:1}
@media (max-width:600px){.table-scroll-hint{display:block}}
@media (min-width:601px) and (max-width:900px){.table-scroll--hint .table-scroll-hint{display:block}}
@media (max-width:1023px){
 .tablewrap td:has(.acts){position:sticky;right:0;background:var(--card);box-shadow:-.5rem 0 .7rem rgba(0,0,0,.12);z-index:1}
}
@media (min-width:601px) and (max-width:900px){.stats{grid-template-columns:repeat(3,minmax(0,1fr))}}
@media (max-width:900px){
 header.top{display:grid;grid-template-columns:minmax(0,1fr) auto;gap:.5rem .75rem;padding:.75rem 1rem}
 header.top>.brand{grid-column:1;grid-row:1;min-width:0}
 header.top>nav{grid-column:1/-1;grid-row:2;width:100%;justify-content:flex-start}
 header.top>.who{grid-column:2;grid-row:1;min-width:0}
 nav button{min-height:44px;padding:.5rem .8rem}
 .btn{min-height:44px}
 .btn.sm{min-height:44px;padding:.4rem .75rem}
 input,select,textarea{min-height:44px}
}
@media (max-width:600px){
 main{padding:.8rem}
 .two{grid-template-columns:1fr}
 .modal-wrap{align-items:flex-start;padding:.75rem}
 .modal{max-height:calc(100vh - 1.5rem);max-height:calc(100dvh - 1.5rem);padding:1rem}
}
@media (max-width:430px){
 header.top{grid-template-columns:minmax(0,1fr)}
 header.top>.brand{grid-column:1;grid-row:1}
 header.top>.who{grid-column:1;grid-row:2;justify-content:space-between;flex-wrap:wrap}
 header.top>nav{grid-column:1;grid-row:3}
}


/* Admin dashboard layout */
.admin-shell{min-height:100vh;display:grid;grid-template-columns:220px minmax(0,1fr);background:#1c1915;color:#f3ebe2}
.admin-sidebar{position:sticky;top:0;height:100vh;display:flex;flex-direction:column;padding:1rem .7rem;background:#211d18;border-right:1px solid #3a3128;gap:.35rem}
.admin-brand{display:flex;align-items:center;gap:.6rem;padding:.15rem .45rem 1.15rem;color:#f3ebe2;font-weight:800}
.admin-brand-mark{display:grid;place-items:center;width:34px;height:34px;border-radius:10px;background:#e2622b;color:white;font-size:1.15rem}
.admin-brand-image{width:34px;height:34px;object-fit:contain;border-radius:10px;background:#30271f;padding:.15rem}
.admin-brand small{display:block;color:#a69a8e;font-size:.68rem;font-weight:500}
.admin-nav-label{margin:.35rem .55rem;color:#968979;font-size:.68rem;font-weight:700;letter-spacing:.07em;text-transform:uppercase}
.admin-nav-btn{display:flex;align-items:center;gap:.65rem;width:100%;padding:.68rem .65rem;border:0;border-radius:9px;background:transparent;color:#c4b8a8;text-align:left;font-weight:600;cursor:pointer}
.admin-nav-btn:hover{background:#30271f;color:#fff}.admin-nav-btn.on{background:#493525;color:#fff;box-shadow:inset 3px 0 #e2622b}.admin-nav-btn:focus-visible{outline:2px solid #e2622b;outline-offset:2px}
.admin-nav-icon{width:18px;text-align:center;color:#c2a77f}.admin-nav-count{margin-left:auto;padding:.05rem .42rem;border-radius:999px;background:#7d3c20;color:#ffd2ad;font-size:.7rem}
.admin-sidebar-foot{margin-top:auto;padding:.8rem .55rem 0;border-top:1px solid #3a3128;color:#85796a;font-size:.68rem}
.admin-main{min-width:0}.admin-header{position:sticky;top:0;z-index:5;display:flex;align-items:center;justify-content:flex-end;min-height:54px;padding:.55rem 1.25rem;background:#211d18;border-bottom:1px solid #3a3128}
.admin-user{display:flex;align-items:center;gap:.55rem;color:#d7cbbc;font-size:.82rem}.admin-avatar{display:grid;place-items:center;width:30px;height:30px;border-radius:50%;background:#45382b;color:#fff;font-weight:700}
.admin-content{max-width:none;margin:0;padding:1.25rem}.admin-content h2,.admin-content h3{color:#f3ebe2}
.admin-content .card,.admin-content .stat,.admin-content .tablewrap{background:#262019;border-color:#3a3128}.admin-content th{background:#30271f;color:#a69a8e}.admin-content td{border-color:#3a3128}
.admin-content input,.admin-content select,.admin-content textarea{background:#211d18;color:#f3ebe2;border-color:#3a3128}.admin-content input::placeholder,.admin-content textarea::placeholder{color:#968979}
.settings-layout{display:grid;grid-template-columns:190px minmax(0,1fr);gap:1rem;align-items:start}.settings-nav{display:flex;flex-direction:column;gap:.3rem;padding:.45rem;background:#211d18;border:1px solid #3a3128;border-radius:12px}.settings-category-btn{padding:.62rem .7rem;border:0;border-radius:8px;background:transparent;color:#c4b8a8;text-align:left;font:inherit;font-size:.86rem;font-weight:600;cursor:pointer}.settings-category-btn:hover{background:#30271f;color:#fff}.settings-category-btn.on{background:#493525;color:#fff;box-shadow:inset 3px 0 #e2622b}.settings-panel{min-width:0}.settings-panel .card{margin-bottom:1rem}.settings-fields{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:.1rem .8rem}.settings-fields .wide{grid-column:1/-1}.settings-toggle{display:flex;align-items:flex-start;gap:.65rem;margin:.6rem 0;padding:.65rem;border:1px solid #3a3128;border-radius:9px;background:#211d18}.settings-toggle input{width:auto;min-height:0;margin-top:.2rem;accent-color:#e2622b}.settings-toggle small{display:block;color:#a69a8e;font-weight:400}.settings-actions{display:flex;justify-content:flex-end;gap:.5rem;margin-top:.85rem}.settings-inline{display:flex;gap:.7rem;align-items:center;flex-wrap:wrap}.settings-list{display:grid;gap:.55rem;list-style:none;padding:0;margin:.75rem 0}.settings-list li{display:flex;justify-content:space-between;align-items:center;gap:.7rem;flex-wrap:wrap;padding:.65rem;border:1px solid #3a3128;border-radius:9px;background:#211d18}.settings-logo-preview{max-width:100%;max-height:54px;object-fit:contain;background:#30271f;border-radius:8px;padding:.3rem}
.admin-nav-btn,.settings-category-btn{min-height:44px}
@media(max-width:760px){.admin-shell{grid-template-columns:1fr}.admin-sidebar{position:relative;height:auto;padding:.7rem;gap:.2rem}.admin-brand{padding-bottom:.55rem}.admin-nav-label,.admin-sidebar-foot{display:none}.admin-sidebar nav{display:flex;gap:.3rem;max-width:100%;overflow-x:auto;overscroll-behavior-x:contain;padding:.15rem .05rem .3rem;scrollbar-width:thin}.admin-nav-btn{flex:0 0 auto;width:auto;white-space:nowrap;font-size:.82rem;padding:.6rem}.admin-header{position:relative;min-height:46px;padding:.45rem .8rem}.admin-content{padding:.85rem}}
@media(max-width:420px){.admin-content{padding:.65rem}.admin-user{flex-wrap:wrap;justify-content:flex-end}}
@media(max-width:760px){.settings-layout{grid-template-columns:1fr}.settings-nav{flex-direction:row;overflow-x:auto;overscroll-behavior-x:contain;scrollbar-width:thin}.settings-category-btn{flex:0 0 auto;white-space:nowrap}.settings-fields{grid-template-columns:1fr}.settings-fields .wide{grid-column:auto}}

:root{box-sizing:border-box;padding-top:env(safe-area-inset-top,0px);padding-bottom:env(safe-area-inset-bottom,0px)}
@media (prefers-color-scheme:dark){:root{color-scheme:dark;--bg:#1c1814;--card:#262019;--ink:#f3ebe2;--mute:#a69a8e;--line:#3a3128;--soft:#2f2820}
.pill{background:#3a3128;color:#ddd}.pill.Pending,.pill.low{background:#4a3a12;color:#f0c24a}.pill.Confirmed,.pill.Ready,.pill.ok{background:#17402a;color:#6fd39b}
.pill.Completed{background:#1b3358;color:#8db4ee}.pill.Declined,.pill.Cancelled,.pill.out{background:#4d211c;color:#f08a7e}}

</style>
</head>
<body>
<div id="app"></div>
<div id="modal" class="modal-wrap" hidden></div>
<div id="toast" role="status" aria-live="polite"></div>
<script>
/* MealMate front end (HTML + CSS + JavaScript).
   Data is kept in localStorage as a stand-in for the Laravel + MySQL back end.
   Every place that should become an API call is marked with "API:". */
'use strict';
const DAYS=['Mon','Tue','Wed','Thu','Fri','Sat','Sun'],SLOTS=['Breakfast','Lunch','Dinner'];
const CATS=['Breakfast','Lunch','Dinner','Snacks','Drinks'];
const STATUSES=['Pending','Confirmed','Ready','Completed','Declined','Cancelled'];
const TABS={customer:[['menu','Menu'],['plan','Meal Plan'],['res','My Reservations']],
  provider:[['listings','Food Listings'],['incoming','Reservations']],
  admin:[['overview','Overview'],['users','User Accounts'],['applications','Provider Applications'],['records','Reservation Records'],['settings','Settings']]};
const TIMES=[];for(let h=7;h<=20;h++){TIMES.push(String(h).padStart(2,'0')+':00');if(h<20)TIMES.push(String(h).padStart(2,'0')+':30')}
const $=s=>document.querySelector(s);
const esc=s=>String(s??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const peso=n=>'₱'+Number(n).toFixed(2);
const uid=()=>Math.random().toString(36).slice(2,9);
const today=()=>{const d=new Date();return new Date(d-d.getTimezoneOffset()*6e4).toISOString().slice(0,10)};

/* ---------- data layer (API: replace with fetch() calls to Laravel) ---------- */
function seed(){
  const d={users:[
    {id:'u1',name:'Admin',email:'admin@mealmate.test',role:'admin',active:true},
    {id:'u2',name:'Campus Canteen',email:'canteen@mealmate.test',role:'provider',active:true},
    {id:'u3',name:'Juan Dela Cruz',email:'juan@mealmate.test',role:'customer',active:true}],
    meals:[],reservations:[],plans:{}};
  [['Chicken Adobo Rice','Lunch','Braised chicken in soy-vinegar sauce with steamed rice.',75,20],
   ['Tapsilog','Breakfast','Beef tapa, garlic rice and fried egg.',70,15],
   ['Pancit Canton','Lunch','Stir-fried noodles with vegetables and pork.',60,12],
   ['Sinigang na Baboy','Dinner','Pork in sour tamarind broth with vegetables.',90,10],
   ['Banana Cue (3pcs)','Snacks','Caramelized fried saba bananas.',25,30],
   ['Iced Tea','Drinks','Freshly brewed, lightly sweetened.',20,40],
   ['Longsilog','Breakfast','Sweet native sausage, garlic rice and egg.',65,0],
   ['Fried Chicken Meal','Dinner','Crispy chicken, rice and gravy.',85,18]]
   .forEach(([name,category,description,price,stock])=>d.meals.push({id:uid(),providerId:'u2',name,category,description,price,stock,available:true}));
  d.reservations.push({id:uid(),userId:'u3',providerId:'u2',mealId:d.meals[0].id,mealName:d.meals[0].name,price:75,qty:1,date:today(),time:'12:00',notes:'',status:'Pending',created:Date.now()});
  return d;
}
let db=null;try{db=JSON.parse(localStorage.getItem('mm_db'))}catch(e){}
if(!db||!db.users)db=seed();
db.users=db.users.map(({password,...user})=>user);
const save=()=>{try{localStorage.setItem('mm_db',JSON.stringify(db))}catch(e){}};
save();
let me=null,tab='',filters={q:'',cat:''};
let mysqlUsers=[];
let providerAppSearch='';
let providerAppFilter='All';
let settingsCategory='general';
let adminSettings={
 system_name:'MealMate',system_description:'Meal planning and food reservation for the campus community.',application_timezone:'Asia/Manila',support_email:'',system_logo_url:'',
 max_advance_booking_days:30,cancellation_rule:'pending_only',cancellation_cutoff_hours:0,reservation_start_time:'07:00',reservation_end_time:'20:30',min_reservation_quantity:1,max_reservation_quantity:20,reservation_workflow:'standard',
 notify_provider_applications:true,notify_new_reservations:true,notify_reservation_cancellations:true,notify_account_deactivation:true,
 session_timeout_minutes:120,password_min_length:8,password_require_mixed_case:true,password_require_numbers:true,password_require_symbols:false
};
let adminDatabase={status:'unavailable',driver:'unknown'},adminAbout={},backupHistory=[];
let reservationOptions={max_advance_booking_days:30,cancellation_statuses:['Pending'],cancellation_cutoff_hours:0,reservation_start_time:'07:00',reservation_end_time:'20:30',min_reservation_quantity:1,max_reservation_quantity:20,status_transitions:{Pending:['Confirmed','Declined'],Confirmed:['Ready'],Ready:['Completed']}};

const meal=id=>db.meals.find(m=>String(m.id)===String(id));
const user=id=>db.users.find(u=>u.id===id);
const planSlotKey=(day,slot)=>`${String(day).trim()}|${String(slot).trim()}`;
const plannedMeal=(day,slot)=>meal(db.plans?.[String(me.id)]?.[planSlotKey(day,slot)]);
const reservationCustomerLabel=r=>r.userId==null?'Deleted user':r.customer?.is_active===false?'Deactivated user':r.studentName||r.customer?.name||'Unknown';
function replaceMealPlanSlot(customerId,day,slot,mealId){
  const userId=String(customerId),key=planSlotKey(day,slot);
  const plans=db.plans&&typeof db.plans==='object'?{...db.plans}:{};
  const current=plans[userId]&&typeof plans[userId]==='object'?{...plans[userId]}:{};
  const updated={...db,plans:{...plans,[userId]:{...current,[key]:String(mealId)}}};
  localStorage.setItem('mm_db',JSON.stringify(updated));
  const persisted=JSON.parse(localStorage.getItem('mm_db')||'null');
  if(String(persisted?.plans?.[userId]?.[key])!==String(mealId))throw new Error('The meal plan selection was not saved.');
  db=updated;
}
const isOpen=m=>m.available&&m.stock>0;
const live=r=>!['Declined','Cancelled'].includes(r.status);
async function loadMealsFromMySQL() {
  try {
    const response = await fetch('/meals', {
      headers: { 'Accept': 'application/json' },
      credentials: 'same-origin'
    });

    const data = await response.json();

    if (!response.ok) {
      throw new Error(data.message || 'Failed to load meals.');
    }

    db.meals = (data.meals || []).map(m => ({
      id: m.id,
      providerId: m.provider_id,
      providerName: m.provider?.name || 'Provider',
      name: m.name,
      category: m.category,
      description: m.description || '',
      price: Number(m.price),
      stock: Number(m.stock),
      available: Boolean(m.available)
    }));
    return true;

  } catch (error) {
    console.error(error);
    toast('Could not load meals from MySQL.','error');
    return false;
  }
}

async function loadReservationsFromMySQL() {
  try {
    const response = await fetch('/reservations', {
      headers: { 'Accept': 'application/json' },
      credentials: 'same-origin'
    });

    const data = await response.json();

    if (!response.ok) {
      throw new Error(data.message || 'Failed to load reservations.');
    }

    db.reservations = (data.reservations || []).map(r => ({
      id: r.id,
      userId: r.customer_id,
      providerId: r.provider_id,
      mealId: r.meal_id,
      mealName: r.meal_name,
      price: Number(r.price),
      qty: Number(r.quantity),
      date: String(r.reservation_date).slice(0, 10),
      time: String(r.reservation_time).slice(0, 5),
      notes: r.notes || '',
      status: r.status,
      created: new Date(r.created_at).getTime(),
      studentName: r.student_name,
      studentEmail: r.student_email,
      customer: r.customer,
      provider: r.provider
    }));

  } catch (error) {
    console.error(error);
    toast('Could not load reservations from MySQL.','error');
  }
}

async function loadAdminUsers(){
  try {
    const response = await fetch('/admin/users', {
      headers: { 'Accept': 'application/json' },
      credentials: 'same-origin'
    });

    const data = await response.json();

    if (!response.ok) {
      throw new Error(data.message || 'Failed to load users.');
    }

    mysqlUsers = (data.users || []).map(u => ({
      ...u,
      active: Boolean(u.is_active)
    }));

  } catch (error) {
    console.error(error);
    toast('Could not load users from MySQL.','error');
    mysqlUsers = [];
  }
}

async function loadAdminSettings(){
  try{
    const response=await fetch('/admin/settings',{headers:{'Accept':'application/json'},credentials:'same-origin'});
    const data=await response.json().catch(()=>({}));
    if(!response.ok)throw new Error(data.message||'Failed to load settings.');
    adminSettings={...adminSettings,...data.settings};
    adminDatabase=data.database||adminDatabase;
    adminAbout=data.about||adminAbout;
    backupHistory=data.backups||[];
    document.title=`${adminSettings.system_name||'MealMate'} · Admin`;
  }catch(error){
    console.error(error);
    toast(error.message||'Could not load Admin settings.','error');
  }
}

async function loadReservationOptions(){
  try{
    const response=await fetch('/reservation-options',{headers:{'Accept':'application/json'},credentials:'same-origin'});
    const data=await response.json().catch(()=>({}));
    if(!response.ok)throw new Error(data.message||'Could not load reservation rules.');
    reservationOptions={...reservationOptions,...data.options};
  }catch(error){
    console.error(error);
    toast(error.message||'Could not load reservation rules.','error');
  }
}

/* ---------- ui helpers ---------- */
function toast(t,type='info'){const e=$('#toast');e.textContent=t;e.classList.remove('toast-success','toast-error','toast-warning','toast-info');e.classList.add(`toast-${type}`,'show');clearTimeout(toast.t);toast.t=setTimeout(()=>e.classList.remove('show'),2300)}
function openModal(title,body){$('#modal').innerHTML=`<div class="modal" role="dialog" aria-modal="true"><h3>${esc(title)}</h3>${body}</div>`;$('#modal').hidden=false}
const closeModal=()=>{$('#modal').hidden=true;$('#modal').innerHTML=''};
const opts=(arr,sel)=>arr.map(v=>`<option ${v===sel?'selected':''}>${esc(v)}</option>`).join('');
const pill=s=>`<span class="pill ${esc(s)}">${esc(s)}</span>`;
const empty=t=>`<div class="empty">${t}</div>`;
const table=(head,rows)=>{
 const showScrollHint=head.length>=7||rows.some(row=>row.includes('class="acts"'));
 return `<div class="table-scroll${showScrollHint?' table-scroll--hint':''}"><div class="table-scroll-hint" aria-hidden="true">Swipe horizontally to see more columns →</div><div class="tablewrap" role="region" tabindex="0" aria-label="Scrollable table; use horizontal scrolling to view all columns"><table><thead><tr>${head.map(h=>`<th>${h}</th>`).join('')}</tr></thead><tbody>${rows.join('')}</tbody></table></div></div>`;
};
const btn=(act,label,data='',cls='ghost sm')=>`<button class="btn ${cls}" data-act="${act}" ${data}>${label}</button>`;

/* ---------- auth ---------- */
function authView(mode='login'){
  return `<div class="auth"><span class="brand">🍽️ MealMate</span><p class="mute" style="text-align:center">Plan your meals. Reserve your food.</p>
  <div class="card"><div class="tabs">${btn('authmode','Log in','data-m="login"',mode==='login'?'':'ghost')}${btn('authmode','Create account','data-m="register"',mode==='register'?'':'ghost')}</div>
  <form data-form="${mode}" novalidate>
  ${mode==='register'?`<label>Full name / business name</label><input name="name" required>`:''}
  <label>Email</label><input name="email" type="email" required>
  <label>Password</label><input name="password" type="password" required minlength="6">
  ${mode==='register'?`<label>I am a</label><select name="role"><option value="customer">Customer (student, employee, individual)</option><option value="provider">Food service provider</option></select>`:''}
  <p class="err" id="autherr"></p><button class="btn" style="width:100%">${mode==='login'?'Log in':'Sign up'}</button></form>
  ${mode==='login'?`<div class="hint"><b>Demo accounts</b><br>Customer: juan@mealmate.test / juan123<br>Provider: canteen@mealmate.test / canteen123<br>Admin: admin@mealmate.test / admin123</div>`:''}</div></div>`;
}
const forms={
  

async login(f) {
  try {
    const response = await fetch('/login', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
      },
      credentials: 'same-origin',
      body: JSON.stringify({
        email: f.get('email').trim().toLowerCase(),
        password: f.get('password')
      })
    });

    const data = await response.json();

    if (!response.ok) {
      const message = data.errors
        ? Object.values(data.errors).flat()[0]
        : data.message || 'Login failed.';
      return authErr(message);
    }

    const u = {
      ...data.user,
      active: data.user.is_active
    };

    await startSession(u);

  } catch (error) {
    console.error(error);
    authErr('Unable to connect to the server. Please try again.');
  }
},


  async register(f) {
    try {
      const response = await fetch('/register', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
          'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
        },
        credentials: 'same-origin',
        body: JSON.stringify({
          name: f.get('name').trim(),
          email: f.get('email').trim().toLowerCase(),
          password: f.get('password'),
          role: f.get('role')
        })
      });

      const data = await response.json();

      if (!response.ok) {
        const message = data.errors
          ? Object.values(data.errors).flat()[0]
          : data.message || 'Registration failed.';
        return authErr(message);
      }

      const u = {
        ...data.user,
        active: data.user.is_active
      };

      await startSession(u);
      if (u.role === 'provider') {
        toast('Account created successfully! Your Provider account is waiting for Admin authorization.','success');
      }
    } catch (error) {
      authErr('Unable to connect to the server. Please try again.');
    }
  },

  
  async reserve(f) {
    try {
      const response = await fetch('/reservations', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
          'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
        },
        credentials: 'same-origin',
        body: JSON.stringify({
          meal_id: f.get('mealId'),
          quantity: Number(f.get('qty')),
          reservation_date: f.get('date'),
          reservation_time: f.get('time'),
          notes: f.get('notes').trim()
        })
      });

      const data = await response.json();

      if (!response.ok) {
        const message = data.errors
          ? Object.values(data.errors).flat()[0]
          : data.message || 'Reservation failed.';

        return modalErr(message);
      }

      await loadMealsFromMySQL();
      await loadReservationsFromMySQL();

      closeModal();
      render();
      toast('Reservation submitted successfully!','success');

    } catch (error) {
      console.error(error);
      modalErr('Unable to submit reservation. Please try again.');
    }
  },

  plan(f){ // Meal plans are stored per customer in localStorage.
    const day=String(f.get('day')||'').trim(),slot=String(f.get('slot')||'').trim(),mealId=String(f.get('mealId')||'');
    if(!DAYS.includes(day)||!SLOTS.includes(slot)||!db.meals.some(m=>String(m.id)===mealId))return modalErr('Select a valid food, day and meal time.');
    try{
      replaceMealPlanSlot(me.id,day,slot,mealId);
      closeModal();
      toast('Added to your meal plan','success');
      render();
    }catch(error){
      console.error(error);
      modalErr(error.message||'Unable to save your meal plan.');
    }
  },
  async listing(f){ // API: POST /meals
    const name=f.get('name').trim(),price=parseFloat(f.get('price')),stock=parseInt(f.get('stock'),10);
    if(!name||!(price>=0)||!(stock>=0))return modalErr('Enter a name, a valid price and stock.');
    const data={name,category:f.get('category'),description:f.get('description').trim(),price,stock},id=f.get('id');
    if(id){Object.assign(meal(id),data);save();closeModal();toast('Listing saved','success');render();return}

    try{
      const response=await fetch('/meals',{
        method:'POST',
        headers:{
          'Accept':'application/json',
          'Content-Type':'application/json',
          'X-CSRF-TOKEN':document.querySelector('meta[name="csrf-token"]').content
        },
        credentials:'same-origin',
        body:JSON.stringify(data)
      });
      const result=await response.json().catch(()=>({}));

      if(!response.ok){
        const message=result.errors?Object.values(result.errors).flat()[0]:result.message||`Failed to list food (${response.status}).`;
        throw new Error(message);
      }

      await loadMealsFromMySQL();
      if(!db.meals.some(m=>String(m.id)===String(result.meal?.id)))throw new Error('The food was saved, but the latest listings could not be refreshed.');

      closeModal();
      render();
      toast(result.message||'Listing saved','success');
    }catch(error){
      console.error(error);
      modalErr(error instanceof TypeError?'Unable to connect to the server. Please try again.':error.message||'Unable to list food. Please try again.');
    }
  },
  async saveSettings(f,form){
    const payload=Object.fromEntries(f.entries());
    for(const checkbox of form.querySelectorAll('input[type="checkbox"]'))payload[checkbox.name]=checkbox.checked;
    try{
      const response=await fetch('/admin/settings',{
        method:'PUT',headers:{'Accept':'application/json','Content-Type':'application/json','X-CSRF-TOKEN':document.querySelector('meta[name="csrf-token"]').content},
        credentials:'same-origin',body:JSON.stringify(payload)
      });
      const data=await response.json().catch(()=>({}));
      if(!response.ok){const message=data.errors?Object.values(data.errors).flat()[0]:data.message||`Settings could not be saved (${response.status}).`;throw new Error(message)}
      adminSettings={...adminSettings,...data.settings};
      if(payload.category==='reservations')await loadReservationOptions();
      document.title=`${adminSettings.system_name||'MealMate'} · Admin`;
      render();
      toast(data.message||'Settings saved successfully.','success');
    }catch(error){console.error(error);toast(error instanceof TypeError?'Unable to connect to the server. Please try again.':error.message||'Settings could not be saved.','error')}
  },
  async changeAdminPassword(f,form){
    try{
      const response=await fetch('/admin/settings/password',{
        method:'POST',headers:{'Accept':'application/json','Content-Type':'application/json','X-CSRF-TOKEN':document.querySelector('meta[name="csrf-token"]').content},
        credentials:'same-origin',body:JSON.stringify(Object.fromEntries(f.entries()))
      });
      const data=await response.json().catch(()=>({}));
      if(!response.ok){const message=data.errors?Object.values(data.errors).flat()[0]:data.message||`Password change failed (${response.status}).`;throw new Error(message)}
      form.reset();
      toast(data.message||'Password changed successfully.','success');
    }catch(error){console.error(error);toast(error instanceof TypeError?'Unable to connect to the server. Please try again.':error.message||'Password change failed.','error')}
  },
  async restoreDatabaseBackup(f,form){
    if(f.get('confirmation')!=='RESTORE'){toast('Type RESTORE to confirm this operation.','warning');return}
    if(!confirm('This will replace application data with the selected backup. A pre-restore snapshot will be saved first. Continue?'))return;
    try{
      const response=await fetch('/admin/settings/backups/restore',{
        method:'POST',headers:{'Accept':'application/json','X-CSRF-TOKEN':document.querySelector('meta[name="csrf-token"]').content},
        credentials:'same-origin',body:f
      });
      const data=await response.json().catch(()=>({}));
      if(!response.ok){const message=data.errors?Object.values(data.errors).flat()[0]:data.message||`Restore failed (${response.status}).`;throw new Error(message)}
      form.reset();
      await loadAdminSettings();
      render();
      toast(data.message||'Database backup restored.','success');
    }catch(error){console.error(error);toast(error instanceof TypeError?'Unable to connect to the server. Please try again.':error.message||'Database restore failed.','error')}
  }
};
function authErr(t){$('#autherr').textContent=t}
function modalErr(t){const e=$('#modal .err');if(e)e.textContent=t}
async function startSession(u){
  me = u;

  if (u.role === 'provider' && u.provider_authorization_status !== 'Approved') {
    tab = 'authorization';
    render();
    return;
  }

  tab = TABS[u.role][0][0];

  if(u.role==='admin')await Promise.all([loadAdminUsers(),loadAdminSettings()]);
  else await loadReservationOptions();

  await loadMealsFromMySQL();
  await loadReservationsFromMySQL();

  render();
}

async function restoreSession(){
  try {
    const response = await fetch('/me', {
      headers: { 'Accept': 'application/json' },
      credentials: 'same-origin'
    });

    if (!response.ok) {
      throw new Error('No active session');
    }

    const data = await response.json();
    await startSession(data.user);

  } catch (error) {
    me = null;
    render();
  }
}

/* ---------- views ---------- */
const views={
 menu(){
  const q=filters.q.toLowerCase(),list=db.meals.filter(m=>m.available!==undefined&&(!filters.cat||m.category===filters.cat)&&(m.name+m.description).toLowerCase().includes(q));
  return `<div class="bar"><h2>Food Menu</h2><div class="filters"><input id="q" placeholder="Search meals…" value="${esc(filters.q)}"><select id="cat"><option value="">All categories</option>${opts(CATS,filters.cat)}</select></div></div>`+
  (list.length?`<div class="grid">${list.map(m=>{const ok=isOpen(m);
   return `<div class="card"><div style="display:flex;justify-content:space-between;gap:.5rem"><h3>${esc(m.name)}</h3><span class="price">${peso(m.price)}</span></div>
     <span class="mute">${esc(m.category)} · ${esc(m.providerName||'Provider')}</span><p style="margin:.2rem 0">${esc(m.description)}</p>
   <div>${!ok?'<span class="pill out">Unavailable</span>':m.stock<=5?`<span class="pill low">Only ${m.stock} left</span>`:`<span class="pill ok">Available · ${m.stock}</span>`}</div>
   <div class="row">${btn('reserve','Reserve',`data-id="${m.id}" ${ok?'':'disabled'}`,'')}${btn('addplan','Add to plan',`data-id="${m.id}"`)}</div></div>`}).join('')}</div>`:empty('No meals match your search.'));
 },
  plan(){
  return `<div class="bar"><h2>Weekly Meal Plan</h2><span class="mute">Plan ahead, then reserve straight from your plan.</span></div>
  ${table(['Meal',...DAYS],SLOTS.map(s=>`<tr><td class="slot"><b>${s}</b></td>${DAYS.map(d=>{const m=plannedMeal(d,s);
   return `<td>${m?`<div class="cell"><b>${esc(m.name)}</b><span class="mute">${peso(m.price)}</span><div class="acts">${btn('reserve','Reserve',`data-id="${m.id}" ${isOpen(m)?'':'disabled'}`)}${btn('unplan','✕',`data-k="${d}|${s}" title="Remove"`)}</div></div>`
   :btn('addslot','+ Add',`data-d="${d}" data-s="${s}"`)}</td>`}).join('')}</tr>`))}`;
 },
 res(){
  const rs=db.reservations.filter(r=>r.userId===me.id).sort((a,b)=>b.created-a.created);
  return `<div class="bar"><h2>My Reservations</h2></div>`+(rs.length?table(['Meal','Qty','Date','Time','Total','Status',''],rs.map(r=>
   `<tr><td><b>${esc(r.mealName)}</b><div class="mute">${esc(user(r.providerId)?.name||'')}${r.notes?' · '+esc(r.notes):''}</div></td><td>${r.qty}</td><td>${r.date}</td><td>${r.time}</td><td>${peso(r.price*r.qty)}</td><td>${pill(r.status)}</td>
   <td>${reservationOptions.cancellation_statuses.includes(r.status)?btn('cancel','Cancel',`data-id="${r.id}"`):''}</td></tr>`)):empty('No reservations yet. Browse the menu to reserve a meal.'));
 },
 listings(){
  const ms=db.meals.filter(m=>String(m.providerId)===String(me.id));
  return `<div class="bar"><h2>My Food Listings</h2>${btn('editlist','+ Add food','','')}</div>`+(ms.length?table(['Food','Category','Price','Stock','Availability',''],ms.map(m=>
   `<tr><td><b>${esc(m.name)}</b><div class="mute">${esc(m.description)}</div></td><td>${esc(m.category)}</td><td>${peso(m.price)}</td><td>${m.stock}</td>
   <td>${isOpen(m)?'<span class="pill ok">Available</span>':'<span class="pill out">Unavailable</span>'}</td>
   <td><div class="acts">${btn('toggle','Toggle',`data-id="${m.id}"`)}${btn('editlist','Edit',`data-id="${m.id}"`)}${btn('dellist','Delete',`data-id="${m.id}"`,'danger sm')}</div></td></tr>`)):empty('You have no listings yet.'));
 },
 incoming(){
  const rs=db.reservations.filter(r=>r.providerId===me.id).sort((a,b)=>b.created-a.created);
  const next=reservationOptions.status_transitions||{Pending:['Confirmed','Declined'],Confirmed:['Ready'],Ready:['Completed']};
  return `<div class="bar"><h2>Customer Reservations</h2><span class="mute">${rs.filter(r=>r.status==='Pending').length} pending</span></div>`+(rs.length?table(['Customer','Meal','Qty','Date & time','Status','Update'],rs.map(r=>
   `<tr><td>${esc(reservationCustomerLabel(r))}</td><td><b>${esc(r.mealName)}</b>${r.notes?`<div class="mute">${esc(r.notes)}</div>`:''}</td><td>${r.qty}</td><td>${r.date} ${r.time}</td><td>${pill(r.status)}</td>
   <td><div class="acts">${(next[r.status]||[]).map(s=>btn('setstatus',s,`data-id="${r.id}" data-s="${s}"`,s==='Declined'?'danger sm':'sm')).join('')||'<span class="mute">—</span>'}</div></td></tr>`)):empty('No reservations received yet.'));
 },
 overview(){
  const c=r=>mysqlUsers.filter(u=>u.role===r).length,rs=db.reservations;
  return `<h2>System Overview</h2><div class="stats">${[['Total users',mysqlUsers.length],['Customers',c('customer')],['Providers',c('provider')],['Food items',db.meals.length],['Reservations',rs.length],['Pending',rs.filter(r=>r.status==='Pending').length]].map(([l,v])=>`<div class="stat"><b>${v}</b>${l}</div>`).join('')}</div>`;
 },
 users(){
  return `<div class="bar"><div><h2>User Accounts</h2><p class="mute">Manage registered users, roles, and account activity.</p></div></div>`+
  table(['Name','Email','Role','Account status',''],mysqlUsers.map(u=>
   `<tr><td><b>${esc(u.name)}</b></td><td>${esc(u.email)}</td><td>${esc(u.role)}</td><td>${u.active?'<span class="pill ok">Active</span>':'<span class="pill out">Deactivated</span>'}</td>
   <td><div class="acts">${u.role==='admin'?'':`${btn('useractive',u.active?'Deactivate':'Activate',`data-id="${u.id}"`)}${btn('deluser','Delete',`data-id="${u.id}"`,'danger sm')}`}</div></td></tr>`
  ));
 },
 applications(){
  const providers=mysqlUsers.filter(u=>u.role==='provider');
  const counts={Pending:providers.filter(u=>u.provider_authorization_status==='Pending').length,Approved:providers.filter(u=>u.provider_authorization_status==='Approved').length,Rejected:providers.filter(u=>u.provider_authorization_status==='Rejected').length};
  const filtered=providers.filter(u=>{
    const status=u.provider_authorization_status||'Pending';
    const matchesStatus=providerAppFilter==='All'||status===providerAppFilter;
    const matchesSearch=`${u.name||''} ${u.email||''}`.toLowerCase().includes(providerAppSearch.toLowerCase());
    return matchesStatus&&matchesSearch;
  });
  return `<div class="bar"><div><h2>Provider Applications</h2><p class="mute">Review and manage requests for Provider privileges.</p></div></div>
  <div class="stats">${[['Pending',counts.Pending,'#f0c24a'],['Approved',counts.Approved,'#6fd39b'],['Rejected',counts.Rejected,'#f08a7e']].map(([label,value,color])=>`<div class="stat"><span class="mute">${label}</span><b style="color:${color}">${value}</b></div>`).join('')}</div>
  <div class="bar"><h3>Application Management</h3><input id="provider-app-search" placeholder="Search applicant name or email..." value="${esc(providerAppSearch)}" style="max-width:100%;"></div>
  <div class="filters" style="margin-bottom:1rem">${['All','Pending','Approved','Rejected'].map(status=>`<button class="btn sm ${providerAppFilter===status?'':'ghost'}" data-act="providerAppFilter" data-s="${status}">${status}</button>`).join('')}</div>
  ${filtered.length?`<div class="grid">${filtered.map(u=>{const status=u.provider_authorization_status||'Pending';const cls=status==='Approved'?'ok':status==='Rejected'?'out':'Pending';return `<article class="card"><div style="display:flex;justify-content:space-between;gap:.6rem;align-items:flex-start"><div><h3>${esc(u.name)}</h3><div class="mute">${esc(u.email)}</div></div><span class="pill ${cls}">${esc(status)}</span></div><div class="mute" style="border-top:1px solid var(--line);padding-top:.65rem;margin-top:.4rem">Account activity: ${u.active?'<span class="pill ok">Active</span>':'<span class="pill out">Deactivated</span>'}</div><div class="row">${status!=='Approved'?btn('providerAuthorization','✓ Approve',`data-id="${u.id}" data-s="Approved"`,'sm'):''}${status!=='Rejected'?btn('providerAuthorization','× Reject',`data-id="${u.id}" data-s="Rejected"`,'danger sm'):''}</div></article>`}).join('')}</div>`:empty('No applications match your search or filter.')}`;
 },
 settings(){
  return adminSettingsView();
 },
 records(){
  const rs=[...db.reservations].sort((a,b)=>b.created-a.created);
  return `<div class="bar"><h2>Reservation Records</h2></div>`+(rs.length?table(['Customer','Provider','Meal','Qty','Date & time','Status'],rs.map(r=>
   `<tr><td>${esc(r.studentName||r.customer?.name||'Deleted user')}</td><td>${esc(r.provider?.name||'Deleted provider')}</td><td>${esc(r.mealName)}</td><td>${r.qty}</td><td>${r.date} ${r.time}</td><td>${pill(r.status)}</td></tr>`)):empty('No records.'));
 }
};

function settingsCheckbox(name,label,description=''){
  return `<label class="settings-toggle"><input type="checkbox" name="${name}" ${adminSettings[name]?'checked':''}><span><b>${label}</b>${description?`<small>${description}</small>`:''}</span></label>`;
}

function settingsSelect(name,label,options,value,wide=false){
  return `<div class="${wide?'wide':''}"><label>${label}</label><select name="${name}">${options.map(([key,text])=>`<option value="${esc(key)}" ${String(value)===String(key)?'selected':''}>${esc(text)}</option>`).join('')}</select></div>`;
}

function settingsInput(name,label,value,type='text',attributes='',wide=false){
  return `<div class="${wide?'wide':''}"><label>${label}</label><input name="${name}" type="${type}" value="${esc(value)}" ${attributes}></div>`;
}

function adminSettingsView(){
  const sections=[['general','General'],['reservations','Reservations'],['notifications','Notifications'],['security','Security'],['database','Database & Backup'],['about','About MealMate']];
  let panel='';

  if(settingsCategory==='general'){
    const zones=['Asia/Manila','UTC','America/Los_Angeles','America/New_York','Europe/London','Europe/Paris','Asia/Singapore','Asia/Tokyo','Australia/Sydney'].map(zone=>[zone,zone]);
    if(!zones.some(([zone])=>zone===adminSettings.application_timezone))zones.unshift([adminSettings.application_timezone,adminSettings.application_timezone]);
    panel=`<form data-form="saveSettings"><input type="hidden" name="category" value="general"><section class="card"><h3>General Settings</h3><p class="mute">Manage MealMate identity and support details.</p><div class="settings-fields">${settingsInput('system_name','System name',adminSettings.system_name,'text','maxlength="120" required')}${settingsInput('support_email','Support email',adminSettings.support_email,'email','maxlength="255"')}${settingsSelect('application_timezone','Application timezone',zones,adminSettings.application_timezone,true)}<div class="wide"><label>System description</label><textarea name="system_description" rows="3" maxlength="1000" required>${esc(adminSettings.system_description)}</textarea></div>${settingsInput('system_logo_url','System logo URL (optional)',adminSettings.system_logo_url,'url','maxlength="2048" placeholder="https://example.com/logo.png"',true)}${adminSettings.system_logo_url?`<div class="wide"><img class="settings-logo-preview" src="${esc(adminSettings.system_logo_url)}" alt="System logo preview" loading="lazy"></div>`:''}</div><div class="settings-actions"><button class="btn" type="submit">Save Changes</button></div></section></form>`;
  }else if(settingsCategory==='reservations'){
    panel=`<form data-form="saveSettings"><input type="hidden" name="category" value="reservations"><section class="card"><h3>Reservation Settings</h3><p class="mute">These limits are validated by the reservation API.</p><div class="settings-fields">${settingsInput('max_advance_booking_days','Maximum advance booking period (days)',adminSettings.max_advance_booking_days,'number','min="1" max="365" required')}${settingsInput('cancellation_cutoff_hours','Cancellation cutoff before reservation (hours)',adminSettings.cancellation_cutoff_hours,'number','min="0" max="720" required')}${settingsSelect('cancellation_rule','Cancellation eligibility',[['pending_only','Pending reservations only'],['pending_confirmed','Pending and Confirmed reservations']],adminSettings.cancellation_rule)}${settingsSelect('reservation_start_time','Reservation time starts',TIMES.map(time=>[time,time]),adminSettings.reservation_start_time)}${settingsSelect('reservation_end_time','Reservation time ends',TIMES.map(time=>[time,time]),adminSettings.reservation_end_time)}${settingsInput('min_reservation_quantity','Minimum quantity',adminSettings.min_reservation_quantity,'number','min="1" max="500" required')}${settingsInput('max_reservation_quantity','Maximum quantity',adminSettings.max_reservation_quantity,'number','min="1" max="500" required')}${settingsSelect('reservation_workflow','Reservation status rules',[['standard','Standard fulfillment flow'],['confirmation_only','Stop provider progression after confirmation']],adminSettings.reservation_workflow,true)}</div><div class="settings-actions"><button class="btn" type="submit">Save Changes</button></div></section></form>`;
  }else if(settingsCategory==='notifications'){
    panel=`<form data-form="saveSettings"><input type="hidden" name="category" value="notifications"><section class="card"><h3>Notification Preferences</h3><p class="mute">Preferences are saved for the notification system. Delivery integration is not available in this application yet.</p>${settingsCheckbox('notify_provider_applications','New Provider applications')}${settingsCheckbox('notify_new_reservations','New reservations')}${settingsCheckbox('notify_reservation_cancellations','Reservation cancellations')}${settingsCheckbox('notify_account_deactivation','Account deactivation')}<div class="settings-actions"><button class="btn" type="submit">Save Changes</button></div></section></form>`;
  }else if(settingsCategory==='security'){
    panel=`<form data-form="saveSettings"><input type="hidden" name="category" value="security"><section class="card"><h3>Security Policy</h3><p class="mute">Session timeout and password requirements are enforced by Laravel.</p><div class="settings-fields">${settingsInput('session_timeout_minutes','Session inactivity timeout (minutes)',adminSettings.session_timeout_minutes,'number','min="5" max="120" required')}${settingsInput('password_min_length','Minimum password length',adminSettings.password_min_length,'number','min="8" max="64" required')}</div>${settingsCheckbox('password_require_mixed_case','Require uppercase and lowercase letters')}${settingsCheckbox('password_require_numbers','Require a number')}${settingsCheckbox('password_require_symbols','Require a symbol')}<div class="settings-actions"><button class="btn" type="submit">Save Changes</button></div></section></form><section class="card"><h3>Change Admin Password</h3><p class="mute">Confirm your current password. Other authenticated browser sessions will be invalidated.</p><form data-form="changeAdminPassword">${settingsInput('current_password','Current password','','password','autocomplete="current-password" required')}${settingsInput('password','New password','','password','autocomplete="new-password" required')}${settingsInput('password_confirmation','Confirm new password','','password','autocomplete="new-password" required')}<div class="settings-actions"><button class="btn" type="submit">Update Password</button></div></form></section><section class="card"><h3>Login and Account Access</h3><ul class="settings-list"><li><span>Signed-in account</span><b>${esc(me.email)}</b></li><li><span>Role and account status</span><b>Administrator · Active</b></li><li><span>Authentication</span><b>Laravel session with CSRF protection</b></li><li><span>Provider privileges</span><b>Admin approval required</b></li></ul></section>`;
  }else if(settingsCategory==='database'){
    const status=adminDatabase.status==='connected';
    const backups=backupHistory.length?`<ul class="settings-list">${backupHistory.map(item=>`<li><div><b>${esc(item.name)}</b><small class="mute">${esc(item.created_at||'Date unavailable')} · ${item.tables??'—'} tables · ${Math.ceil((item.size_bytes||0)/1024)} KB</small></div><a class="btn ghost sm" href="/admin/settings/backups/${encodeURIComponent(item.name)}/download">Download</a></li>`).join('')}</ul>`:empty('No backups have been created yet.');
    panel=`<section class="card"><h3>Database Connection</h3><p class="settings-inline"><span class="pill ${status?'ok':'out'}">${status?'Connected':'Unavailable'}</span><span class="mute">Driver: ${esc(adminDatabase.driver||'unknown')}. Credentials are never shown.</span></p></section><section class="card"><div class="bar"><div><h3>Database Backups</h3><p class="mute">Data snapshots are stored privately outside the public directory. Migration, session, password-reset, cache, and queue tables are excluded.</p></div><button class="btn" type="button" data-act="createDatabaseBackup">Create Backup</button></div><h4>Backup history</h4>${backups}</section><section class="card"><h3>Restore a Backup</h3><p class="mute">Restoring replaces backed-up application table data. A safety snapshot is created first. The file must match the current database driver and schema, and must retain this active Admin account.</p><form data-form="restoreDatabaseBackup" enctype="multipart/form-data"><label>Backup JSON file</label><input type="file" name="backup_file" accept=".json,application/json" required><label>Type RESTORE to confirm</label><input name="confirmation" autocomplete="off" required><div class="settings-actions"><button class="btn danger" type="submit">Restore Backup</button></div></form></section>`;
  }else{
    panel=`<section class="card"><h3>About MealMate</h3><p class="mute">Application and runtime information.</p><ul class="settings-list"><li><span>Application</span><b>${esc(adminAbout.application_name||'MealMate')} ${esc(adminAbout.version||'Development build')}</b></li><li><span>Description</span><b>${esc(adminSettings.system_description||'')}</b></li><li><span>Development team</span><b>${esc(adminAbout.development_team||'MealMate Development Team')}</b></li><li><span>Technology stack</span><b>${esc(adminAbout.technology_stack||'Laravel · PHP · Database')}</b></li><li><span>System environment</span><b>${esc(adminAbout.environment||'')}</b></li><li><span>Database</span><b>${esc(adminDatabase.status||'unknown')} · ${esc(adminDatabase.driver||'unknown')}</b></li><li><span>Timezone</span><b>${esc(adminSettings.application_timezone||'UTC')}</b></li><li><span>Support contact</span><b>${esc(adminSettings.support_email||'Not configured')}</b></li><li><span>Copyright</span><b>${esc(adminAbout.copyright||'')}</b></li></ul></section>`;
  }

  return `<div class="bar"><div><h2>Settings</h2><p class="mute">Configure MealMate operations, access, and system information.</p></div></div><div class="settings-layout"><aside class="settings-nav" aria-label="Settings categories">${sections.map(([key,label])=>`<button type="button" class="settings-category-btn ${settingsCategory===key?'on':''}" data-act="settingsCategory" data-s="${key}">${label}</button>`).join('')}</aside><div class="settings-panel">${panel}</div></div>`;
}

function render(){
  const app=$('#app');
  if(!me){app.innerHTML=authView(render.mode);return}
  if(me.role==='provider' && me.provider_authorization_status!=='Approved'){
    const rejected=me.provider_authorization_status==='Rejected';
    app.innerHTML=`<header class="top"><span class="brand">🍽️ MealMate</span><div class="who"><span>${esc(me.name)} · Provider</span>${btn('refreshProviderAuthorization','Check authorization status')}${btn('logout','Log out')}</div></header><main><section class="card"><h2>${rejected?'Provider application rejected':'Account created successfully'}</h2><p>${rejected?'Contact the administrator for assistance.':'Your Provider account is waiting for Admin authorization.'}</p></section></main>`;
    return;
  }
  const tabs=TABS[me.role];if(!tabs.some(t=>t[0]===tab))tab=tabs[0][0];
  if(me.role==='admin'){
    const adminIcons={overview:'▦',users:'♙',applications:'♧',records:'▤',settings:'⚙'};
    const pendingProviders=mysqlUsers.filter(u=>u.role==='provider'&&u.provider_authorization_status==='Pending').length;
    app.innerHTML=`<div class="admin-shell">
      <aside class="admin-sidebar">
        <div class="admin-brand">${adminSettings.system_logo_url?`<img class="admin-brand-image" src="${esc(adminSettings.system_logo_url)}" alt="">`:'<span class="admin-brand-mark">🍴</span>'}<span>${esc(adminSettings.system_name||'MealMate')}<small>Administration Portal</small></span></div>
        <div class="admin-nav-label">Admin Menu</div>
        <nav>${tabs.map(([k,l])=>`<button class="admin-nav-btn ${k===tab?'on':''}" data-act="tab" data-t="${k}"><span class="admin-nav-icon">${adminIcons[k]||'•'}</span><span>${l}</span>${k==='applications'&&pendingProviders?`<span class="admin-nav-count">${pendingProviders}</span>`:''}</button>`).join('')}</nav>
        <div class="admin-sidebar-foot">MealMate Admin v1.0</div>
      </aside>
      <section class="admin-main">
        <header class="admin-header"><div class="admin-user"><span class="pill ok">Admin</span><span class="admin-avatar">${esc((me.name||'A').charAt(0).toUpperCase())}</span>${btn('logout','Log out')}</div></header>
        <main class="admin-content">${views[tab]()}</main>
      </section>
    </div>`;
    return;
  }
  app.innerHTML=`<header class="top"><span class="brand">🍽️ MealMate</span><nav>${tabs.map(([k,l])=>`<button data-act="tab" data-t="${k}" class="${k===tab?'on':''}">${l}</button>`).join('')}</nav>
  <div class="who"><span>${esc(me.name)} · ${me.role}</span>${btn('logout','Log out')}</div></header><main>${views[tab]()}</main>`;
}

/* ---------- actions ---------- */
const reserveTimes=()=>{
 const [startHour,startMinute]=reservationOptions.reservation_start_time.split(':').map(Number),[endHour,endMinute]=reservationOptions.reservation_end_time.split(':').map(Number);
 const start=startHour*60+startMinute,end=endHour*60+endMinute,times=[];
 for(let minute=start;minute<=end;minute+=30)times.push(`${String(Math.floor(minute/60)).padStart(2,'0')}:${String(minute%60).padStart(2,'0')}`);
 return opts(times,times.includes('12:00')?'12:00':times[0]);
};
const bookingMaxDate=()=>{const date=new Date();date.setDate(date.getDate()+Number(reservationOptions.max_advance_booking_days||30));return new Date(date-date.getTimezoneOffset()*60000).toISOString().slice(0,10)};
const A={
 authmode(d){render.mode=d.m;render()},
 async refreshProviderAuthorization(){
  try{
   const response=await fetch('/me',{headers:{'Accept':'application/json'},credentials:'same-origin'});
   const data=await response.json().catch(()=>({}));
   if(!response.ok)throw new Error(data.message||`Unable to check authorization (${response.status}).`);
   await startSession(data.user);
   if(data.user.provider_authorization_status==='Approved')toast('Provider authorization approved.','success');
  }catch(error){
   console.error(error);
   toast(error instanceof TypeError?'Unable to connect to the server. Please try again.':error.message||'Unable to check authorization.','error');
  }
 },
 settingsCategory(d){settingsCategory=d.s;render()},
 async createDatabaseBackup(){
  try{
   const response=await fetch('/admin/settings/backups',{method:'POST',headers:{'Accept':'application/json','X-CSRF-TOKEN':document.querySelector('meta[name="csrf-token"]').content},credentials:'same-origin'});
   const data=await response.json().catch(()=>({}));
   if(!response.ok)throw new Error(data.message||`Backup failed (${response.status}).`);
   await loadAdminSettings();
   render();
   toast(data.message||'Database backup created.','success');
  }catch(error){console.error(error);toast(error instanceof TypeError?'Unable to connect to the server. Please try again.':error.message||'Database backup failed.','error')}
 },
 tab: async function(d){
  tab = d.t;

  if(me?.role === 'customer' && (tab === 'menu' || tab === 'res')){
     await loadReservationOptions();
     if(tab==='menu')await loadMealsFromMySQL();
  } else if(me?.role === 'provider' && tab === 'incoming'){
     await loadReservationOptions();
   } else if(me?.role === 'admin' && tab === 'overview'){
    await Promise.all([
      loadAdminUsers(),
      loadMealsFromMySQL(),
      loadReservationsFromMySQL()
    ]);
  } else if(me?.role === 'admin' && (tab === 'users' || tab === 'applications')){
    await loadAdminUsers();
  } else if(me?.role === 'admin' && tab === 'settings'){
    await loadAdminSettings();
  }

  render();
},
 async logout(){
  try{
   const response=await fetch('/logout',{
    method:'POST',
    headers:{
     'Accept':'application/json',
     'X-CSRF-TOKEN':document.querySelector('meta[name="csrf-token"]').content
    },
    credentials:'same-origin'
   });
   const data=await response.json().catch(()=>({}));

   if(!response.ok)throw new Error(data.message||`Logout failed (${response.status}).`);

   try{localStorage.removeItem('mm_me')}catch(e){}
   window.location.reload();
  }catch(error){
   console.error(error);
   toast(error instanceof TypeError?'Unable to connect to the server. Please try again.':error.message||'Unable to log out. Please try again.','error');
  }
 },
 reserve(d){const m=meal(d.id),minimum=Number(reservationOptions.min_reservation_quantity||1),maximum=Math.min(Number(m.stock),Number(reservationOptions.max_reservation_quantity||20));openModal('Reserve: '+m.name,`<form data-form="reserve"><input type="hidden" name="mealId" value="${m.id}">
  <p class="mute">${peso(m.price)} each · ${m.stock} available</p><div class="two"><div><label>Date</label><input type="date" name="date" min="${today()}" max="${bookingMaxDate()}" value="${today()}" required></div>
  <div><label>Time</label><select name="time">${reserveTimes()}</select></div></div><label>Quantity</label><input type="number" name="qty" min="${minimum}" max="${maximum}" value="${minimum}" required>
  <label>Notes (optional)</label><textarea name="notes" rows="2" maxlength="200" placeholder="e.g. no onions"></textarea><p class="err"></p>
  ${maximum<minimum?'<p class="err">This listing does not have enough stock for the configured minimum quantity.</p>':''}<div class="end">${btn('close','Cancel')}<button class="btn" ${maximum<minimum?'disabled':''}>Submit reservation</button></div></form>`)},
 addplan(d){planModal(d.id)},
 addslot(d){planModal('',d.d,d.s)},
 unplan(d){delete db.plans[me.id][d.k];save();render()},
 async cancel(d){
  const r=db.reservations.find(x=>String(x.id)===String(d.id));
  if(!r||!reservationOptions.cancellation_statuses.includes(r.status)||!confirm('Cancel this reservation?'))return;

  try{
   const response=await fetch(`/reservations/${encodeURIComponent(d.id)}/cancel`,{
    method:'PATCH',
    headers:{
     'Accept':'application/json',
     'X-CSRF-TOKEN':document.querySelector('meta[name="csrf-token"]').content
    },
    credentials:'same-origin'
   });
   const data=await response.json().catch(()=>({}));

   if(!response.ok){
    const message=data.errors?Object.values(data.errors).flat()[0]:data.message||`Failed to cancel reservation (${response.status}).`;
    throw new Error(message);
   }

   await Promise.all([loadReservationsFromMySQL(),loadMealsFromMySQL()]);
   render();
   toast(data.message||'Reservation cancelled successfully!','success');
  }catch(error){
   console.error(error);
   toast(error instanceof TypeError?'Unable to connect to the server. Please try again.':error.message||'Unable to cancel reservation. Please try again.','error');
  }
 },
 async setstatus(d){
  try {
   const response=await fetch(`/reservations/${encodeURIComponent(d.id)}/status`,{
    method:'PATCH',
    headers:{
     'Accept':'application/json',
     'Content-Type':'application/json',
     'X-CSRF-TOKEN':document.querySelector('meta[name="csrf-token"]').content
    },
    credentials:'same-origin',
    body:JSON.stringify({status:d.s})
   });
   const data=await response.json().catch(()=>({}));

   if(!response.ok){
    const message=data.errors?Object.values(data.errors).flat()[0]:data.message||`Failed to update reservation (${response.status}).`;
    throw new Error(message);
   }

   await Promise.all([loadReservationsFromMySQL(),loadMealsFromMySQL()]);
   render();
   toast(data.message||`Reservation marked as ${d.s}.`,'success');
  }catch(error){
   console.error(error);
   toast(error.message||'Unable to update reservation. Please try again.','error');
  }
 },
 toggle(d){const m=meal(d.id);m.available=!m.available;save();render()},
 editlist(d){const m=d.id?meal(d.id):{name:'',category:'Lunch',description:'',price:'',stock:10};
  openModal(d.id?'Edit food':'Add food',`<form data-form="listing"><input type="hidden" name="id" value="${d.id||''}"><label>Name</label><input name="name" value="${esc(m.name)}" required>
  <label>Category</label><select name="category">${opts(CATS,m.category)}</select><label>Description</label><textarea name="description" rows="2">${esc(m.description)}</textarea>
  <div class="two"><div><label>Price (₱)</label><input name="price" type="number" min="0" step="0.01" value="${m.price}" required></div><div><label>Stock</label><input name="stock" type="number" min="0" value="${m.stock}" required></div></div>
  <p class="err"></p><div class="end">${btn('close','Cancel')}<button class="btn">Save</button></div></form>`)},
 async dellist(d){
  if(!confirm('Delete this listing? Existing reservations are kept.'))return;

  try{
   const response=await fetch(`/meals/${encodeURIComponent(d.id)}`,{
    method:'DELETE',
    headers:{
     'Accept':'application/json',
     'X-CSRF-TOKEN':document.querySelector('meta[name="csrf-token"]').content
    },
    credentials:'same-origin'
   });
   const data=await response.json().catch(()=>({}));

   if(!response.ok){
    const message=data.errors?Object.values(data.errors).flat()[0]:data.message||`Failed to delete meal (${response.status}).`;
    throw new Error(message);
   }

   if(!await loadMealsFromMySQL())return;
   if(db.meals.some(m=>String(m.id)===String(d.id)))throw new Error('The meal was not removed from the refreshed listings.');
   render();
   toast(data.message||'Meal deleted successfully.','success');
  }catch(error){
   console.error(error);
   toast(error instanceof TypeError?'Unable to connect to the server. Please try again.':error.message||'Unable to delete meal. Please try again.','error');
  }
 },

async useractive(d) {
  const u = mysqlUsers.find(u => String(u.id) === String(d.id));
  if (!u) return;

  const nextStatus = !u.active;

  try {
    const response = await fetch(`/admin/users/${u.id}`, {
      method: 'PATCH',
      headers: {
        'Accept': 'application/json',
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
      },
      credentials: 'same-origin',
      body: JSON.stringify({
        is_active: nextStatus
      })
    });

    const data = await response.json();

    if (!response.ok) {
      throw new Error(data.message || 'Failed to update user status.');
    }

    u.active = nextStatus;
    render();
    toast(data.message || 'User status updated!','success');
  } catch (error) {
    console.error(error);
    toast(error.message,'error');
  }
},

providerAppFilter(d){providerAppFilter=d.s;render()},

 async providerAuthorization(d) {
  const status=d.s;
  if(!['Approved','Rejected'].includes(status))return;

  try{
    const response=await fetch(`/admin/users/${encodeURIComponent(d.id)}/provider-authorization`,{
      method:'PATCH',
      headers:{
        'Accept':'application/json',
        'Content-Type':'application/json',
        'X-CSRF-TOKEN':document.querySelector('meta[name="csrf-token"]').content
      },
      credentials:'same-origin',
      body:JSON.stringify({provider_authorization_status:status})
    });
    const data=await response.json().catch(()=>({}));
    if(!response.ok){
      const message=data.errors?Object.values(data.errors).flat()[0]:data.message||`Authorization update failed (${response.status}).`;
      throw new Error(message);
    }

    await loadAdminUsers();
    render();
    toast(data.message||'Provider authorization updated.','success');
  }catch(error){
    console.error(error);
    toast(error instanceof TypeError?'Unable to connect to the server. Please try again.':error.message||'Unable to update Provider authorization.','error');
  }
},

async deluser(d) {
  const u = mysqlUsers.find(u => String(u.id) === String(d.id));
  if (!u) return;

  if (!confirm(`Delete ${u.name}'s account from MySQL?`)) return;

  try {
    const response = await fetch(`/admin/users/${u.id}`, {
      method: 'DELETE',
      headers: {
        'Accept': 'application/json',
        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
      },
      credentials: 'same-origin'
    });

    const data = await response.json();

    if (!response.ok) {
      throw new Error(data.message || 'Failed to delete user.');
    }

    mysqlUsers = mysqlUsers.filter(user => String(user.id) !== String(u.id));

    render();
    toast(data.message || 'User deleted successfully!','success');
  } catch (error) {
    console.error(error);
    toast(error.message,'error');
  }
},
close:closeModal
};
function setStatus(r,s){ // API: PATCH /reservations/{id}
  if(['Declined','Cancelled'].includes(s)&&live(r)){const m=meal(r.mealId);if(m)m.stock+=r.qty}
  r.status=s;save();render()}
function planModal(mealId='',day=DAYS[0],slot=SLOTS[1]){
  const ms=db.meals.filter(isOpen);
  openModal('Add to meal plan',`<form data-form="plan"><label>Meal</label><select name="mealId">${ms.map(m=>`<option value="${m.id}" ${String(m.id)===String(mealId)?'selected':''}>${esc(m.name)} (${peso(m.price)})</option>`).join('')}</select>
  <div class="two"><div><label>Day</label><select name="day">${opts(DAYS,day)}</select></div><div><label>Meal time</label><select name="slot">${opts(SLOTS,slot)}</select></div></div>
  <div class="end">${btn('close','Cancel')}<button class="btn">Add</button></div></form>`)}

/* ---------- events ---------- */
document.addEventListener('click',e=>{
  if(e.target.id==='modal')return closeModal();
  const el=e.target.closest('[data-act]');if(el&&!el.disabled&&A[el.dataset.act])A[el.dataset.act](el.dataset)});
document.addEventListener('submit',e=>{
  const n=e.target.dataset.form;if(!n)return;e.preventDefault();forms[n](new FormData(e.target),e.target)});
document.addEventListener('input',e=>{
  if(e.target.id==='q'){filters.q=e.target.value;const p=e.target.selectionStart;render();const q=$('#q');q.focus();q.setSelectionRange(p,p)}else if(e.target.id==='provider-app-search'){providerAppSearch=e.target.value;const p=e.target.selectionStart;render();const q=$('#provider-app-search');q.focus();q.setSelectionRange(p,p)}});
document.addEventListener('change',e=>{if(e.target.id==='cat'){filters.cat=e.target.value;render()}});
document.addEventListener('keydown',e=>{if(e.key==='Escape')closeModal()});
restoreSession();

</script>
</body>
</html>

