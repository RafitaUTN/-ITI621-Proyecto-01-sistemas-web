const {spawn, execFileSync} = require('node:child_process');
const path = require('node:path');
const assert = require('node:assert/strict');
const helper = path.join(__dirname, 'mysql-f4-db.php');
const php = process.env.REVIEW_PHP;
const name = process.env.REVIEW_MYSQL_CONTAINER;
const sleep = ms => new Promise(resolve => setTimeout(resolve, ms));
let token;
async function request(port, path, method='GET', body) {
  const response = await fetch(`http://127.0.0.1:${port}/api${path}`, {method, headers:{Accept:'application/json', ...(token ? {Authorization:`Bearer ${token}`} : {}), ...(body ? {'Content-Type':'application/json'} : {})}, ...(body ? {body:JSON.stringify(body)} : {})});
  const text = await response.text();
  return {status:response.status, body:text ? JSON.parse(text) : null};
}
function waits() {
  const out = execFileSync('docker',['exec',name,'sh','-c','MYSQL_PWD="$MYSQL_ROOT_PASSWORD" mysql -uroot -N -e "SELECT COUNT(DISTINCT REQUESTING_ENGINE_TRANSACTION_ID) FROM performance_schema.data_lock_waits"'],{encoding:'utf8'});
  return Number(out.trim());
}
async function parallelHeld(fincaId, requests) {
  const lock = spawn(php,[helper,'hold',String(fincaId)],{stdio:['pipe','pipe','pipe']});
  await new Promise((resolve,reject) => { lock.stdout.once('data',data => String(data).includes('LOCKED') ? resolve() : reject(Error('No se obtuvo bloqueo de finca'))); lock.once('error',reject); lock.once('exit',code => {if (code) reject(Error(`Bloqueo PHP terminó ${code}`))}); });
  try {
    const results = Promise.all(requests.map(r => request(...r)));
    let count=0;
    for (let i=0;i<30;i++) { count=waits(); if (count>=2) break; await sleep(150); }
    console.log(`Transacciones MySQL distintas esperando bloqueo: ${count}`);
    lock.stdin.end('\n');
    const responses = await results;
    if (count < 2) console.log('Respuestas sin contención observada:', JSON.stringify(responses.map(x=>({status:x.status,message:x.body?.message,errors:x.body?.errors}))));
    assert.ok(count>=2,'No se observó contención simultánea de ambas conexiones');
    return responses;
  } finally { if (!lock.killed) lock.stdin.end(); }
}
async function main() {
  assert.ok(php && name && process.env.REVIEW_LOGIN_PASSWORD, 'Faltan variables REVIEW_PHP, REVIEW_MYSQL_CONTAINER o REVIEW_LOGIN_PASSWORD');
  assert.equal(process.env.DB_CONNECTION, 'mysql');
  assert.equal(process.env.DB_DATABASE, 'iti621_api_review');
  for (const port of [8142, 8143]) {
    const probe = await fetch(`http://127.0.0.1:${port}/review-connection-7429.php`);
    const info = await probe.json();
    console.log(`Verificación previa puerto ${port}: driver=${info.driver}, base=${info.database}, conexión=${info.connection_id}`);
    assert.equal(info.driver, 'mysql');
    assert.equal(info.database, 'iti621_api_review');
  }
  const password=process.env.REVIEW_LOGIN_PASSWORD;
  const login=await request(8142,'/login','POST',{email:'administrador@example.test',password});
  assert.equal(login.status,200); token=login.body.token;
  try {
    const code='CONCUR-'+Date.now();
    const finca=await request(8142,'/fincas','POST',{codigo:code,nombre:'Prueba concurrencia',ubicacion:'Local',area_total:'10.0000',estado:'activa'}); assert.equal(finca.status,201);
    const fid=finca.body.data.id;
    const lote=await request(8142,`/fincas/${fid}/lotes`,'POST',{codigo:'L',nombre:'Lote prueba',area_total:'10.0000',estado:'activo'}); assert.equal(lote.status,201);
    const seccion=await request(8142,'/secciones','POST',{lote_id:lote.body.data.id,codigo:'S',nombre:'Seccion prueba',area_total:'10.0000',estado:'activa'}); assert.equal(seccion.status,201);
    const sid=seccion.body.data.id;
    const areas=await request(8142,`/secciones/${sid}/areas`,'PATCH',{area_sin_preparar:'0.0000',area_preparada:'0.0000',area_sembrada:'10.0000'}); assert.equal(areas.status,200);
    const unit = code => ({seccion_id:sid,codigo:code,nombre:'Unidad prueba',superficie_sembrada:'6.0000',fecha_siembra:'2026-01-01',estado:'activa'});
    const created=await parallelHeld(fid,[[8142,'/unidades-productivas','POST',unit('A')],[8143,'/unidades-productivas','POST',unit('B')]]);
    console.log('Creación concurrente:',JSON.stringify(created.map(x=>({status:x.status,id:x.body?.data?.id,message:x.body?.message,errors:x.body?.errors}))));
    assert.deepEqual(created.map(x=>x.status).sort(), [201, 422]);
    const uid=created.find(x=>x.status===201).body.data.id;
    const catalog=await request(8142,'/etapas-productivas'); assert.equal(catalog.status,200);
    const primera=catalog.body.data.find(x=>x.codigo==='SIEMBRA');
    const siguiente=catalog.body.data.find(x=>x.codigo==='DESARROLLO_VEGETATIVO');
    assert.ok(primera && siguiente);
    const inicial=await request(8142,`/unidades-productivas/${uid}/etapa`,'PATCH',{etapa_productiva_id:primera.id,fecha_inicio:'2026-01-01'}); assert.equal(inicial.status,200);
    const cambio={etapa_productiva_id:siguiente.id,fecha_inicio:'2026-02-01'};
    const changed=await parallelHeld(fid,[[8142,`/unidades-productivas/${uid}/etapa`,'PATCH',cambio],[8143,`/unidades-productivas/${uid}/etapa`,'PATCH',cambio]]);
    console.log('Cambios concurrentes:',JSON.stringify(changed.map(x=>({status:x.status,id:x.body?.data?.id,message:x.body?.message,errors:x.body?.errors}))));
    assert.deepEqual(changed.map(x=>x.status).sort(), [200, 422]);
    const final=JSON.parse(execFileSync(php,[helper,'inspect',String(sid),String(uid)],{encoding:'utf8'}));
    console.log('Estado final MySQL:',JSON.stringify(final));
    assert.equal(final.database,'iti621_api_review');
    const exceeds=Number(final.areas.asignada)>Number(final.areas.area_sembrada);
    const hist=final.historial;
    const overlap=hist.some((a,i)=>hist.some((b,j)=>i<j && a.fecha_inicio < (b.fecha_fin ?? '9999-12-31') && b.fecha_inicio < (a.fecha_fin ?? '9999-12-31') && (a.fecha_fin === null || a.fecha_inicio < a.fecha_fin) && (b.fecha_fin === null || b.fecha_inicio < b.fecha_fin)));
    console.log(`Invariantes: exceso_superficie=${exceeds}, intervalos_superpuestos=${overlap}, historiales_abiertos=${hist.filter(x=>x.fecha_fin===null).length}`);
    assert.equal(final.areas.area_sembrada, '10.0000');
    assert.equal(final.areas.asignada, '6.0000');
    assert.equal(Number(final.areas.unidades), 1);
    assert.equal(exceeds, false);
    assert.equal(overlap, false);
    assert.equal(hist.filter(x=>x.fecha_fin===null).length, 1);
  } finally {
    const logout=await request(8142,'/logout','POST'); console.log(`Logout HTTP ${logout.status}`); assert.equal(logout.status,204);
  }
}
main().catch(error=>{ console.error('ERROR:',error.message); process.exitCode=1; });
