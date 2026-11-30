
(() => {
  const $ = (s) => document.querySelector(s);
  const date = (n = 0) => {
    const d = new Date();
    d.setDate(d.getDate() + n);
    return d.toISOString().slice(0, 10);
  };
  const money = n => 'Bs ' + Number(n).toLocaleString('es-BO', {minimumFractionDigits: 2});
  const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({
    '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'
  })[c]);

  const initial = {
    rooms: [
      {number:'101',type:'Matrimonial',capacity:2,price:280,status:'ocupada'},
      {number:'102',type:'Doble',capacity:2,price:220,status:'disponible'},
      {number:'103',type:'Simple',capacity:1,price:150,status:'disponible'},
      {number:'104',type:'Doble',capacity:2,price:220,status:'limpieza'},
      {number:'105',type:'Suite',capacity:3,price:350,status:'disponible'},
      {number:'201',type:'Matrimonial',capacity:2,price:280,status:'ocupada'},
      {number:'202',type:'Simple',capacity:1,price:150,status:'mantenimiento'},
      {number:'203',type:'Doble',capacity:2,price:220,status:'disponible'}
    ],
    guests: [
      {id:1,name:'María Fernanda López',doc:'1234567',phone:'72451234'},
      {id:2,name:'Carlos Mendoza',doc:'7654321',phone:'71234567'},
      {id:3,name:'Ana Patricia Flores',doc:'4567890',phone:'73456789'},
      {id:4,name:'Roberto Vargas',doc:'9876543',phone:'70123456'},
      {id:5,name:'Lucía Fernández',doc:'6543210',phone:'76543210'}
    ],
    reservations: [
      {code:'HG-001',guest:1,room:'101',start:date(-1),end:date(2),status:'en_curso',total:840,paid:280},
      {code:'HG-002',guest:2,room:'102',start:date(),end:date(2),status:'confirmada',total:440,paid:220},
      {code:'HG-003',guest:3,room:'105',start:date(1),end:date(3),status:'confirmada',total:700,paid:0},
      {code:'HG-004',guest:4,room:'201',start:date(-5),end:date(-2),status:'finalizada',total:840,paid:840}
    ],
    payments: [
      {code:'HG-001',date:date(),amount:280,method:'Efectivo'},
      {code:'HG-002',date:date(),amount:220,method:'Transferencia'},
      {code:'HG-004',date:date(-2),amount:840,method:'Efectivo'}
    ],
    users: [
      {name:'Administrador',role:'Administrador',email:'admin@hotelgema.demo'},
      {name:'Recepción',role:'Recepcionista',email:'recepcion@hotelgema.demo'},
      {name:'Caja',role:'Cajero',email:'caja@hotelgema.demo'}
    ]
  };

  let data;
  try {
    data = JSON.parse(localStorage.getItem('hotel-gema-demo')) || structuredClone(initial);
  } catch {
    data = structuredClone(initial);
  }

  const navItems = [
    ['dashboard','▦','Dashboard'],
    ['rooms','▤','Habitaciones'],
    ['guests','♙','Huéspedes'],
    ['reservations','▣','Reservas'],
    ['stays','⇄','Check-in / Check-out'],
    ['payments','Bs','Pagos'],
    ['reports','▥','Reportes'],
    ['users','♧','Usuarios']
  ];

  const guestName = id => data.guests.find(g => g.id === Number(id))?.name || 'Huésped';
  const statusBadge = status => `<span class="badge ${esc(status)}">${esc(status.replace('_',' '))}</span>`;
  const save = () => localStorage.setItem('hotel-gema-demo', JSON.stringify(data));
  const totalPaid = code => data.payments.filter(p => p.code === code).reduce((s,p) => s + p.amount, 0);
  const nights = (a,b) => Math.max(1, Math.round((new Date(b)-new Date(a))/86400000));

  function nav() {
    $('#navigation').innerHTML = navItems.map(([id,icon,label]) =>
      `<a href="#${id}" class="nav-link ${location.hash === '#'+id || (!location.hash && id==='dashboard')?'active':''}" data-page="${id}">
        <span>${icon}</span>${label}
      </a>`).join('');
  }

  function heading(title,desc,button='') {
    return `<div class="page-heading">
      <div><div class="eyebrow">HOTEL GEMA · ADMINISTRACIÓN</div>
      <h1>${title}</h1><p>${desc}</p></div>
      <div class="heading-actions">${button}</div>
    </div>`;
  }

  function table(headers, rows) {
    return `<div class="panel"><div class="table-wrap"><table class="data-table">
      <thead><tr>${headers.map(h=>`<th>${h}</th>`).join('')}</tr></thead>
      <tbody>${rows.length ? rows.join('') : `<tr><td colspan="${headers.length}" class="empty">No hay registros.</td></tr>`}</tbody>
    </table></div></div>`;
  }

  function stat(label,value,icon,sub,color='') {
    return `<div class="stat"><div class="stat-top">${label}<span class="stat-icon ${color}">${icon}</span></div>
      <div class="stat-value">${value}</div><div class="stat-bottom">${sub}</div></div>`;
  }

  function dashboard() {
    const occupied = data.rooms.filter(r=>r.status==='ocupada').length;
    const available = data.rooms.filter(r=>r.status==='disponible').length;
    const income = data.payments.filter(p=>p.date===date()).reduce((s,p)=>s+p.amount,0);
    const active = data.reservations.filter(r=>r.status==='en_curso').length;
    const recent = data.reservations.slice(-5).reverse();

    return heading('Dashboard','Resumen general de la administración del Hotel Gema.',
      `<span class="date-control">📅 ${new Date().toLocaleDateString('es-BO')}</span>`) +
      `<div class="demo-strip"><span class="demo-label">DEMOSTRACIÓN</span> Datos ficticios almacenados únicamente en este navegador.</div>
      <div class="welcome"><div><div class="eyebrow">BIENVENIDO AL HOTEL GEMA</div>
      <h2>Hospitalidad en cada detalle.</h2><p>Panel de control de administración hotelera · Llallagua, Bolivia.</p></div>
      <div class="welcome-note"><div>◇</div><div><strong>${data.rooms.length}</strong><small>Habitaciones registradas</small></div></div></div>
      <div class="stats">
        ${stat('Habitaciones',data.rooms.length,'▤','Total registrado')}
        ${stat('Disponibles',available,'✓','Listas para hospedaje','green')}
        ${stat('Ocupadas',occupied,'⌂','Actualmente ocupadas','gold')}
        ${stat('Ingresos de hoy',money(income),'Bs','Pagos registrados','violet')}
      </div>
      <div class="panels">
        <section class="panel"><div class="panel-head"><div><h2>Actividad de ingresos</h2><p>Resumen ilustrativo de los últimos meses</p></div></div>
        <div class="panel-body"><div class="chart-summary"><strong>${money(data.payments.reduce((s,p)=>s+p.amount,0))}</strong><span>Ingresos de demostración</span></div>
        <div class="chart"><div class="chart-axis"><span>4k</span><span>3k</span><span>2k</span><span>1k</span><span>0</span></div>
        <div class="chart-plot">${[45,65,52,75,60,90].map((v,i)=>`<div class="chart-column"><span class="chart-tip">${v*40} Bs</span><div class="chart-bar" style="height:${v}%"></div><span class="chart-month">${['Jun','Jul','Ago','Sep','Oct','Nov'][i]}</span></div>`).join('')}</div></div></div></section>
        <section class="panel"><div class="panel-head"><div><h2>Estado de habitaciones</h2><p>Distribución actual</p></div></div>
        <div class="panel-body"><div class="occupancy-content"><div class="occupancy-wrap"><div class="donut" style="--occupied:${occupied/data.rooms.length*100}%;--available:${(occupied+available)/data.rooms.length*100}%;--cleaning:${(occupied+available+data.rooms.filter(r=>r.status==='limpieza').length)/data.rooms.length*100}%"><div class="donut-center"><strong>${Math.round(occupied/data.rooms.length*100)}%</strong><small>Ocupación</small></div></div></div>
        <div class="legend-grid"><div class="legend-item"><i class="swatch" style="--swatch:#335f90"></i>Ocupadas <strong>${occupied}</strong></div><div class="legend-item"><i class="swatch" style="--swatch:#7faaa0"></i>Disponibles <strong>${available}</strong></div><div class="legend-item"><i class="swatch" style="--swatch:#d7bf8f"></i>Limpieza <strong>${data.rooms.filter(r=>r.status==='limpieza').length}</strong></div><div class="legend-item"><i class="swatch" style="--swatch:#e5eaf0"></i>Mantenimiento <strong>${data.rooms.filter(r=>r.status==='mantenimiento').length}</strong></div></div></div></div></section>
      </div>
      <section class="panel"><div class="panel-head"><div><h2>Reservas recientes</h2><p>Últimos movimientos registrados</p></div><button class="text-button" data-page="reservations">Ver todas →</button></div>
      ${table(['Código','Huésped','Habitación','Ingreso','Salida','Estado'],recent.map(r=>`<tr><td><strong>${r.code}</strong></td><td>${esc(guestName(r.guest))}</td><td>${r.room}</td><td>${r.start}</td><td>${r.end}</td><td>${statusBadge(r.status)}</td></tr>`))}</section>`;
  }

  function rooms() {
    return heading('Habitaciones','Administra las habitaciones y sus estados.',
      '<button class="btn primary" data-action="add-room">＋ Nueva habitación</button>') +
      `<div class="room-grid">${data.rooms.map(r=>`<div class="panel room-card">
        <div class="room-card-top"><span class="room-illustration">▤</span>${statusBadge(r.status)}</div>
        <h2>Habitación ${esc(r.number)}</h2><p>${esc(r.type)} · Capacidad ${r.capacity} personas</p>
        <div class="room-features"><span>♙ ${r.capacity} personas</span><span>◇ Hotel Gema</span></div>
        <div class="room-card-bottom"><strong>${money(r.price)} <small>/ noche</small></strong>
        <button class="btn small" data-action="room-status" data-room="${esc(r.number)}">Cambiar estado</button></div>
      </div>`).join('')}</div>`;
  }

  function guests() {
    return heading('Huéspedes','Registro y consulta de huéspedes.',
      '<button class="btn primary" data-action="add-guest">＋ Registrar huésped</button>') +
      `<div class="table-toolbar"><div class="search-box"><input id="search-guest" placeholder="Buscar huésped o documento..."></div><span>${data.guests.length} huéspedes registrados</span></div>` +
      table(['Huésped','Documento','Teléfono','Reservas'],data.guests.map(g=>`<tr>
        <td><div class="guest-cell"><span class="guest-avatar">${esc(g.name.split(' ').map(x=>x[0]).slice(0,2).join(''))}</span><span class="guest-name">${esc(g.name)}</span></div></td>
        <td>${esc(g.doc)}</td><td>${esc(g.phone)}</td><td>${data.reservations.filter(r=>r.guest===g.id).length}</td></tr>`));
  }

  function reservations() {
    return heading('Reservas','Control de reservas y disponibilidad.',
      '<button class="btn primary" data-action="add-reservation">＋ Nueva reserva</button>') +
      table(['Código','Huésped','Habitación','Ingreso','Salida','Total','Estado'],data.reservations.map(r=>`<tr>
        <td><strong>${r.code}</strong></td><td>${esc(guestName(r.guest))}</td><td>${r.room}</td>
        <td>${r.start}</td><td>${r.end}</td><td>${money(r.total)}</td><td>${statusBadge(r.status)}</td></tr>`));
  }

  function stays() {
    const list=data.reservations.filter(r=>['confirmada','en_curso'].includes(r.status));
    return heading('Check-in / Check-out','Control de llegadas y salidas de huéspedes.') +
      table(['Reserva','Huésped','Habitación','Ingreso','Salida','Estado','Acción'],list.map(r=>`<tr>
      <td>${r.code}</td><td>${esc(guestName(r.guest))}</td><td>${r.room}</td><td>${r.start}</td><td>${r.end}</td><td>${statusBadge(r.status)}</td>
      <td>${r.status==='confirmada'?`<button class="btn small primary" data-action="checkin" data-code="${r.code}">Check-in</button>`:`<button class="btn small" data-action="checkout" data-code="${r.code}">Check-out</button>`}</td></tr>`));
  }

  function payments() {
    return heading('Pagos','Registro de cobros y saldos pendientes.',
      '<button class="btn primary" data-action="add-payment">＋ Registrar pago</button>') +
      table(['Reserva','Fecha','Método','Monto'],data.payments.map(p=>`<tr><td>${p.code}</td><td>${p.date}</td><td>${esc(p.method)}</td><td><strong>${money(p.amount)}</strong></td></tr>`)) +
      `<div class="report-caption">Total cobrado: <strong>${money(data.payments.reduce((s,p)=>s+p.amount,0))}</strong></div>`;
  }

  function reports() {
    const total=data.payments.reduce((s,p)=>s+p.amount,0);
    const pending=data.reservations.reduce((s,r)=>s+Math.max(0,r.total-totalPaid(r.code)),0);
    return heading('Reportes','Indicadores administrativos de demostración.') +
      `<div class="report-summary"><div class="panel report-card"><p>Ingresos registrados</p><strong>${money(total)}</strong></div>
      <div class="panel report-card"><p>Reservas registradas</p><strong>${data.reservations.length}</strong></div>
      <div class="panel report-card"><p>Saldos pendientes</p><strong>${money(pending)}</strong></div></div>` +
      table(['Código','Huésped','Total','Pagado','Pendiente','Estado'],data.reservations.map(r=>`<tr>
      <td>${r.code}</td><td>${esc(guestName(r.guest))}</td><td>${money(r.total)}</td><td>${money(totalPaid(r.code))}</td>
      <td>${money(Math.max(0,r.total-totalPaid(r.code)))}</td><td>${statusBadge(r.status)}</td></tr>`)) +
      `<p class="report-caption">Estos datos son ficticios y sirven exclusivamente para mostrar el funcionamiento de la demostración.</p>`;
  }

  function users() {
    return heading('Usuarios','Vista de demostración de los perfiles del sistema.') +
      table(['Usuario','Correo','Rol','Estado'],data.users.map(u=>`<tr><td>${esc(u.name)}</td><td>${esc(u.email)}</td><td>${esc(u.role)}</td><td>${statusBadge('disponible')}</td></tr>`));
  }

  const pages={dashboard,rooms,guests,reservations,stays,payments,reports,users};

  function render(page='dashboard') {
    if(!pages[page]) page='dashboard';
    $('#content').innerHTML=pages[page]();
    $('#breadcrumb').textContent=navItems.find(x=>x[0]===page)?.[2]||'Dashboard';
    document.querySelectorAll('.nav-link').forEach(a=>a.classList.toggle('active',a.dataset.page===page));
    nav();
    document.querySelectorAll('.nav-link').forEach(a=>a.classList.toggle('active',a.dataset.page===page));
  }

  function toast(message,error=false) {
    const el=$('#toast');
    el.textContent=message;
    el.classList.toggle('error',error);
    el.hidden=false;
    setTimeout(()=>el.hidden=true,2800);
  }

  function modal(title,html) {
    $('#dialog-title').textContent=title;
    $('#dialog-body').innerHTML=html;
    $('#dialog').showModal();
  }

  function guestOptions() {
    return data.guests.map(g=>`<option value="${g.id}">${esc(g.name)}</option>`).join('');
  }

  function roomOptions() {
    return data.rooms.filter(r=>r.status==='disponible').map(r=>`<option value="${esc(r.number)}">${esc(r.number)} · ${esc(r.type)} · ${money(r.price)}</option>`).join('');
  }

  function field(label,name,type='text',required=true) {
    return `<div class="field"><label>${label}</label><input name="${name}" type="${type}" ${required?'required':''}></div>`;
  }

  function openForm(type) {
    if(type==='add-guest') modal('Registrar huésped',`<form id="guest-form" class="form-grid">
      ${field('Nombre completo','name')}${field('Documento de identidad','doc')}${field('Teléfono','phone')}
      <div class="field full">${field('Correo electrónico','email','email',false)}</div>
      <div class="form-actions field full"><button type="button" class="btn" data-action="close">Cancelar</button><button class="btn primary">Guardar huésped</button></div></form>`);

    if(type==='add-room') modal('Nueva habitación',`<form id="room-form">
      ${field('Número','number')}${field('Tipo','type')}${field('Capacidad','capacity','number')}${field('Precio por noche (Bs)','price','number')}
      <div class="form-actions"><button type="button" class="btn" data-action="close">Cancelar</button><button class="btn primary">Guardar habitación</button></div></form>`);

    if(type==='add-reservation') modal('Nueva reserva',`<form id="reservation-form">
      <div class="field"><label>Huésped</label><select name="guest" required>${guestOptions()}</select></div>
      <div class="field"><label>Habitación disponible</label><select name="room" required>${roomOptions()}</select></div>
      ${field('Fecha de ingreso','start','date')}${field('Fecha de salida','end','date')}
      <div class="form-actions"><button type="button" class="btn" data-action="close">Cancelar</button><button class="btn primary">Crear reserva</button></div></form>`);

    if(type==='add-payment') modal('Registrar pago',`<form id="payment-form">
      <div class="field"><label>Reserva</label><select name="code">${data.reservations.filter(r=>r.status!=='cancelada').map(r=>`<option value="${r.code}">${r.code} · ${esc(guestName(r.guest))}</option>`).join('')}</select></div>
      ${field('Monto (Bs)','amount','number')}
      <div class="field"><label>Método</label><select name="method"><option>Efectivo</option><option>Transferencia</option><option>Otro</option></select></div>
      <div class="form-actions"><button type="button" class="btn" data-action="close">Cancelar</button><button class="btn primary">Guardar pago</button></div></form>`);
  }

  document.addEventListener('click',e=>{
    const page=e.target.closest('[data-page]');
    if(page){e.preventDefault();const id=page.dataset.page;location.hash=id;render(id);$('#sidebar').classList.remove('open');return;}

    const btn=e.target.closest('[data-action]');
    if(!btn)return;
    const action=btn.dataset.action;

    if(action.startsWith('add-')) openForm(action);
    if(action==='close') $('#dialog').close();

    if(action==='checkin'||action==='checkout'){
      const r=data.reservations.find(x=>x.code===btn.dataset.code);
      if(r){r.status=action==='checkin'?'en_curso':'finalizada';
        const room=data.rooms.find(x=>x.number===r.room);
        if(room)room.status=action==='checkin'?'ocupada':'limpieza';
        save();render('stays');toast(action==='checkin'?'Check-in registrado':'Check-out registrado');}
    }

    if(action==='room-status'){
      const r=data.rooms.find(x=>x.number===btn.dataset.room);
      if(r){const states=['disponible','limpieza','mantenimiento'];r.status=states[(states.indexOf(r.status)+1)%states.length];save();render('rooms');toast('Estado actualizado');}
    }
  });

  $('#dialog').addEventListener('submit',e=>{
    e.preventDefault();
    const f=new FormData(e.target);
    if(e.target.id==='guest-form'){
      data.guests.push({id:Date.now(),name:f.get('name'),doc:f.get('doc'),phone:f.get('phone')});
      save();$('#dialog').close();render('guests');toast('Huésped registrado');
    }
    if(e.target.id==='room-form'){
      if(data.rooms.some(r=>r.number===f.get('number'))){toast('Ese número ya existe',true);return;}
      data.rooms.push({number:f.get('number'),type:f.get('type'),capacity:Number(f.get('capacity')),price:Number(f.get('price')),status:'disponible'});
      save();$('#dialog').close();render('rooms');toast('Habitación registrada');
    }
    if(e.target.id==='reservation-form'){
      const start=f.get('start'),end=f.get('end'),room=f.get('room');
      if(end<=start){toast('La salida debe ser posterior al ingreso',true);return;}
      const conflict=data.reservations.some(r=>r.room===room&&['pendiente','confirmada','en_curso'].includes(r.status)&&r.start<end&&r.end>start);
      if(conflict){toast('La habitación ya tiene una reserva en esas fechas',true);return;}
      const price=data.rooms.find(r=>r.number===room).price;
      data.reservations.push({code:'HG-'+String(Date.now()).slice(-6),guest:Number(f.get('guest')),room,start,end,status:'confirmada',total:nights(start,end)*price,paid:0});
      save();$('#dialog').close();render('reservations');toast('Reserva creada');
    }
    if(e.target.id==='payment-form'){
      const code=f.get('code'),amount=Number(f.get('amount'));
      const r=data.reservations.find(x=>x.code===code);
      if(!r||amount<=0||amount>r.total-totalPaid(code)){toast('Verifica el monto del pago',true);return;}
      data.payments.push({code,date:date(),amount,method:f.get('method')});
      save();$('#dialog').close();render('payments');toast('Pago registrado');
    }
  });

  $('#reset-demo').addEventListener('click',()=>{
    if(confirm('¿Restablecer los datos ficticios de la demostración?')){
      data=structuredClone(initial);save();render('dashboard');toast('Demostración restablecida');
    }
  });

  $('#menu-toggle').addEventListener('click',()=>$('#sidebar').classList.add('open'));
  $('#menu-close').addEventListener('click',()=>$('#sidebar').classList.remove('open'));
  $('#backdrop').addEventListener('click',()=>$('#sidebar').classList.remove('open'));
  $('#dialog-close').addEventListener('click',()=>$('#dialog').close());
  $('#help-button').addEventListener('click',()=>modal('Acerca de Hotel Gema','<p>Demostración visual del Sistema de Administración Hotel Gema. Todos los datos son ficticios y se guardan únicamente en este navegador. No está conectada a Laravel ni MySQL.</p>'));

  nav();
  render(location.hash.replace('#','')||'dashboard');
})();
