/* assets/app.js */
(() => {
  const apiBase = '/api.php'; // InfinityFree: use api.php
  const sseUrl = '/sse.php';

  // DOM
  const navBtns = document.querySelectorAll('.nav-btn');
  const content = document.getElementById('content');
  const pageTitle = document.getElementById('page-title');
  const pageSub = document.getElementById('page-sub');
  const searchInput = document.getElementById('search');

  function setActive(tab) {
    navBtns.forEach(b => b.classList.toggle('active', b.dataset.tab === tab));
    pageTitle.textContent = tab.charAt(0).toUpperCase() + tab.slice(1);
    pageSub.textContent = {
      dashboard: 'Overview of trusted accounts',
      accounts: 'Manage accounts (search, suspend, edit)',
      approvals: 'Approval queue and decisions',
      audit: 'Audit logs and activity',
      settings: 'Application settings and roles'
    }[tab] || '';
    // render section
    if (tab === 'dashboard') renderDashboard();
    if (tab === 'accounts') renderAccounts();
    if (tab === 'approvals') renderApprovals();
    if (tab === 'audit') renderAudit();
    if (tab === 'settings') renderSettings();
  }

  navBtns.forEach(b => b.addEventListener('click', e => setActive(b.dataset.tab)));
  document.getElementById('btn-search').addEventListener('click', doSearch);
  document.getElementById('new-account').addEventListener('click', newAccountPopup);

  // initial
  setActive('dashboard');

  // ---------- helpers ----------
  async function fetchJson(url, opts) {
    const res = await fetch(url, opts);
    if (!res.ok) {
      const text = await res.text();
      console.error('API error', res.status, text);
      throw new Error(text || res.status);
    }
    return res.json();
  }

  // ---------- dashboard ----------
  async function renderDashboard() {
    content.innerHTML = `
      <div class="grid">
        <div class="card"><div class="small-muted">Total Accounts</div><div id="total-accounts" class="h2">—</div></div>
        <div class="card"><div class="small-muted">Pending Approvals</div><div id="pending-approvals" class="h2">—</div></div>
        <div class="card"><div class="small-muted">Recent Logs</div><div id="recent-logs" class="h2">—</div></div>
      </div>
      <div class="card" id="live-metrics-area"><div class="section-title"><strong>Live Metrics</strong><div class="small-muted">Streaming</div></div><div id="metrics-list" style="max-height:240px;overflow:auto"></div></div>
      <div class="card" id="accounts-list-area" style="margin-top:12px"><div class="section-title"><strong>Recent Accounts</strong></div><div id="recent-accounts"></div></div>
    `;

    // fetch
    const accounts = await fetchJson(apiBase + '?route=accounts');
    const metrics = await fetchJson(apiBase + '?route=metrics');
    const logs = await fetchJson(apiBase + '?route=logs');

    document.getElementById('total-accounts').textContent = accounts.length;
    document.getElementById('recent-logs').textContent = logs.length;
    // pending approvals count:
    const approvals = await fetchJson(apiBase + '?route=approvals');
    const pendingCount = approvals.filter(a => (a.decision === null || a.decision === 'pending')).length;
    document.getElementById('pending-approvals').textContent = pendingCount;

    // recent accounts table
    const ra = document.getElementById('recent-accounts');
    ra.innerHTML = '<table class="table"><thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Status</th></tr></thead><tbody>' +
      accounts.slice(0,15).map(a => `<tr><td>${escapeHtml(a.name)}</td><td>${escapeHtml(a.email)}</td><td>${escapeHtml(a.role)}</td><td>${escapeHtml(a.status)}</td></tr>`).join('') +
      '</tbody></table>';

    // metrics list
    const ml = document.getElementById('metrics-list');
    ml.innerHTML = metrics.slice(0,50).map(m => `<div><strong>${escapeHtml(m.metric_name)}</strong>: ${m.value} <span class="small-muted">(${m.ts})</span></div>`).join('');

    // connect SSE
    connectSSE();
  }

  // ---------- accounts ----------
  async function renderAccounts() {
    content.innerHTML = `<div class="card"><div class="section-title"><strong>Accounts</strong><div><input id="acct-search" placeholder="Search"/></div></div><div id="accounts-table" style="max-height:500px;overflow:auto"></div></div>`;
    const table = document.getElementById('accounts-table');
    const accounts = await fetchJson(apiBase + '?route=accounts');
    table.innerHTML = renderAccountsTable(accounts);
    // attach row actions
    table.querySelectorAll('.suspend-btn').forEach(b => b.addEventListener('click', suspendAccount));
  }

  function renderAccountsTable(accounts) {
    return '<table class="table"><thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th>Actions</th></tr></thead><tbody>' +
      accounts.map(a => `<tr><td>${escapeHtml(a.name)}</td><td>${escapeHtml(a.email)}</td><td>${escapeHtml(a.role)}</td><td>${escapeHtml(a.status)}</td><td><button class="btn small suspend-btn" data-id="${a.id}">Suspend</button></td></tr>`).join('') +
      '</tbody></table>';
  }

  async function suspendAccount(e) {
    const id = e.target.dataset.id;
    // simple approach: log audit and set status via DB (not implemented in API for partial update); instead create an audit entry
    await fetchJson(apiBase + '?route=logs', { method: 'POST', headers: {'Content-Type':'application/json'}, body: JSON.stringify({ actor: 'admin', action: 'suspend_account:'+id, target_type:'account', severity:'warning' })}).catch(()=>{});
    alert('Suspend requested (audit recorded). Refresh list.');
    renderAccounts();
  }

  // ---------- approvals ----------
  async function renderApprovals() {
    content.innerHTML = '<div class="card"><div class="section-title"><strong>Approvals</strong></div><div id="approvals-list"></div></div>';
    const approvals = await fetchJson(apiBase + '?route=approvals');
    const html = approvals.map(a => `<div style="padding:8px;border-bottom:1px solid #f3f6f8"><div><strong>${escapeHtml(a.name)}</strong> — ${escapeHtml(a.email)} <span class="small-muted">(${a.requested_at || a.created_at})</span></div><div style="margin-top:6px"><button class="btn small approve-btn" data-id="${a.approval_id}" data-account="${a.id}">Approve</button> <button class="btn small" style="background:#ef4444" onclick="alert('Reject feature')">Reject</button></div></div>`).join('');
    document.getElementById('approvals-list').innerHTML = html;
    document.querySelectorAll('.approve-btn').forEach(b => b.addEventListener('click', async (ev) => {
      const approval_id = ev.target.dataset.id;
      await fetchJson(apiBase + '?route=approvals/decide', { method:'POST', headers:{'Content-Type':'application/json'}, body: JSON.stringify({ approval_id, decision:'approved' })});
      alert('Approved');
      renderApprovals();
    }));
  }

  // ---------- audit ----------
  async function renderAudit() {
    content.innerHTML = '<div class="card"><div class="section-title"><strong>Audit Logs</strong></div><div id="audit-list" style="max-height:600px;overflow:auto"></div></div>';
    const logs = await fetchJson(apiBase + '?route=logs');
    document.getElementById('audit-list').innerHTML = logs.map(l => `<div style="padding:8px;border-bottom:1px solid #f3f6f8"><div class="small-muted">${escapeHtml(l.created_at)} — ${escapeHtml(l.actor)}</div><div>${escapeHtml(l.action)}</div></div>`).join('');
  }

  // ---------- settings ----------
  async function renderSettings() {
    content.innerHTML = '<div class="card"><div class="section-title"><strong>Settings</strong></div><div id="settings-area"></div></div>';
    const s = await fetchJson(apiBase + '?route=settings');
    document.getElementById('settings-area').innerHTML = `<pre>${JSON.stringify(s,null,2)}</pre>`;
  }

  // ---------- SSE ----------
  let es;
  function connectSSE() {
    if (es) { try { es.close(); } catch(e){} }
    try {
      es = new EventSource(sseUrl);
      es.addEventListener('metric', e => {
        const data = JSON.parse(e.data);
        // prepend to metrics list
        const ml = document.getElementById('metrics-list');
        if (ml) ml.innerHTML = `<div><strong>${escapeHtml(data.metric_name)}</strong>: ${data.value} <span class="small-muted">(${data.ts})</span></div>` + ml.innerHTML;
      });
      es.onopen = () => console.log('SSE open');
      es.onerror = (err) => { console.warn('SSE error', err); es.close(); setTimeout(connectSSE,5000); };
    } catch(e) {
      console.warn('SSE not supported', e);
    }
  }

  // ---------- utilities ----------
  function escapeHtml(s){ if (!s && s!==0) return ''; return String(s).replace(/[&<>"']/g, function(m){return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]; }); }

  async function doSearch(){
    const q = document.getElementById('search').value.trim();
    if (!q) return alert('enter search term');
    const res = await fetchJson(apiBase + '?route=accounts&q=' + encodeURIComponent(q));
    content.innerHTML = '<div class="card"><div class="section-title"><strong>Search results</strong></div><div>' + renderAccountsTable(res) + '</div></div>';
  }

  async function newAccountPopup(){
    const name = prompt('Name'); if (!name) return;
    const email = prompt('Email'); if (!email) return;
    const role = prompt('Role (Admin/Moderator/Viewer)', 'Viewer');
    await fetchJson(apiBase + '?route=accounts', { method:'POST', headers:{'Content-Type':'application/json'}, body: JSON.stringify({ name, email, role, status:'active' }) });
    alert('Account created (may need refresh)');
  }

})();
