'use strict';
const tg = window.Telegram?.WebApp;
const el = id => document.getElementById(id);
const form = el('editor'), board = el('board'), filter = el('filter');
let tasks = [], target, busy = false;
function report(text) { el('message').textContent = text; }
function draw() {
  const list = el('list');
  list.replaceChildren();
  for (const task of tasks) {
    if (filter.value === 'active' ? !['open','waiting'].includes(task.state) : filter.value !== task.state) continue;
    const row = document.createElement('button');
    row.textContent = (task.priority ? '★ ' : '') + task.title;
    const meta = document.createElement('small');
    meta.textContent = [task.project, task.state, task.due].filter(Boolean).join(' · ');
    row.append(meta);
    row.onclick = () => edit(task);
    list.append(row);
  }
  if (!list.childElementCount) list.textContent = 'No tasks in this view.';
}
function edit(task) {
  if (busy) return;
  target = task ? {op:'save', id:task.id, version:task.version} : {op:'add', request:crypto.randomUUID()};
  form.reset();
  if (task) {
    for (const key of ['title','project','due','state']) form.elements.namedItem(key).value = task[key];
    form.elements.priority.checked = Boolean(task.priority);
  }
  el('heading').textContent = task ? 'Edit task' : 'New task';
  board.hidden = true;
  form.hidden = false;
  report('');
  form.elements.namedItem('title').focus();
}
async function send(data) {
  if (busy) return;
  busy = true;
  const controls = document.querySelectorAll('form button, form input, form select, nav button, #filter');
  controls.forEach(c => c.disabled = true);
  report('Syncing…');
  try {
    const response = await fetch('api.php', {method:'POST', headers:{'Content-Type':'application/json'},
      body:JSON.stringify({auth:tg.initData,data}), credentials:'omit', redirect:'error', signal:AbortSignal.timeout(15000)});
    if (!response.ok) throw response.status;
    tasks = await response.json();
    form.hidden = true;
    board.hidden = false;
    if (data.state) filter.value = ['done','archive'].includes(data.state) ? data.state : 'active';
    draw();
    report(data.op === 'list' ? 'Select a task to edit it.' : 'Saved.');
  } catch (error) {
    report(({403:'Reopen the app from the owner’s Telegram account.',409:'Conflict. Copy your edits. Cancel and refresh before you edit again.',422:'Check the task title and date.'})[error] || 'No confirmation. Reopen or refresh before retrying.');
    window.scrollTo(0,0);
  } finally {
    controls.forEach(c => c.disabled = false);
    busy = false;
  }
}
el('close').onclick = () => tg?.initData ? tg.close() : history.back();
el('refresh').onclick = () => send({op:'list'});
el('add').onclick = () => edit();
el('cancel').onclick = () => { form.hidden = true; board.hidden = false; report('Refresh to see the latest changes.'); };
filter.onchange = draw;
form.onsubmit = event => {
  event.preventDefault();
  send({...target,...Object.fromEntries(new FormData(form)),priority:Number(form.elements.priority.checked)});
};
if (tg?.initData) {
  tg.ready();
  tg.expand();
  send({op:'list'});
}
