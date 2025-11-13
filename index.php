<?php
// index.php - Admin dashboard (frontend)
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <title>TrustedAccounts — Admin</title>
  <link rel="stylesheet" href="/assets/style.css">
</head>
<body>
  <div class="app">
    <aside class="sidebar">
      <div class="brand">TrustedAccounts</div>
      <nav>
        <button class="nav-btn active" data-tab="dashboard">Dashboard</button>
        <button class="nav-btn" data-tab="accounts">Accounts</button>
        <button class="nav-btn" data-tab="approvals">Approvals</button>
        <button class="nav-btn" data-tab="audit">Audit Logs</button>
        <button class="nav-btn" data-tab="settings">Settings</button>
      </nav>
      <div class="quick">
        <button id="new-account" class="btn">Create account</button>
        <button id="export-csv" class="btn">Export CSV</button>
      </div>
    </aside>

    <main class="main">
      <header class="topbar">
        <div>
          <h1 id="page-title">Dashboard</h1>
          <div class="subtitle" id="page-sub">Overview of trusted accounts</div>
        </div>
        <div class="right-actions">
          <input id="search" placeholder="Search users or emails" />
          <button id="btn-search" class="btn small">Search</button>
        </div>
      </header>

      <section id="content" class="content">
        <!-- Sections injected by JS -->
      </section>
    </main>
  </div>

  <script src="/assets/app.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
// --- RECENT ACCOUNTS TAB ---
async function loadAccounts() {
  try {
    const res = await fetch('api/accounts.php?action=list');
    const data = await res.json();
    const container = document.getElementById('recent-tab');
    container.innerHTML = `
      <table border="1" width="100%">
        <tr><th>Name</th><th>Role</th><th>Status</th><th>Action</th></tr>
        ${data.map(acc => `
          <tr>
            <td>${acc.name}</td>
            <td>${acc.role}</td>
            <td id="status-${acc.name}">${acc.status}</td>
            <td><button onclick="suspendUser('${acc.name}')">Suspend</button></td>
          </tr>`).join('')}
      </table>`;
  } catch (e) {
    console.error('Error loading accounts:', e);
  }
}

function suspendUser(name){
  fetch('api/accounts.php', {
    method:'POST',
    headers:{'Content-Type':'application/json'},
    body:JSON.stringify({action:'suspend', id:name})
  }).then(r=>r.json()).then(d=>{
    if(d.success) alert('Suspended!');
    loadAccounts();
  });
}

// --- LOGS TAB (LIVE) ---
const evtSource = new EventSource('api/logs.php');
evtSource.onmessage = function(e) {
  const log = JSON.parse(e.data);
  const div = document.getElementById('logs-tab');
  div.insertAdjacentHTML('afterbegin', `<div>[${log.created_at}] ${log.actor}: ${log.action}</div>`);
};

// --- METRICS TAB ---
const ctx = document.getElementById('metricsCanvas');
const chart = new Chart(ctx, {
  type: 'bar',
  data: {
    labels: ['Active', 'Suspended'],
    datasets: [{ label: 'Accounts', data: [0,0] }]
  }
});

async function updateMetrics(){
  const r = await fetch('api/metrics.php');
  const m = await r.json();
  chart.data.datasets[0].data = [m.active, m.suspended];
  chart.update();
}
setInterval(updateMetrics, 3000);

// --- INIT ---
loadAccounts();
updateMetrics();
</script>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
  const navButtons = document.querySelectorAll('.nav-btn');
  const content = document.getElementById('content');
  const pageTitle = document.getElementById('page-title');
  const pageSub = document.getElementById('page-sub');

  navButtons.forEach(btn => {
    btn.addEventListener('click', () => {
      navButtons.forEach(b => b.classList.remove('active'));
      btn.classList.add('active');
      const tab = btn.dataset.tab;
      pageTitle.textContent = btn.textContent;
      pageSub.textContent = tab === 'dashboard' 
        ? 'Overview of trusted accounts' 
        : `Viewing ${btn.textContent.toLowerCase()}`;
      loadTab(tab);
    });
  });

  // Initial load
  loadTab('dashboard');

  // --- Load Tab Content ---
  async function loadTab(tab) {
    if(tab==='dashboard') {
      content.innerHTML = `
        <div class="cards">
          <div class="card" id="metric-active">Active Accounts: ...</div>
          <div class="card" id="metric-suspended">Suspended Accounts: ...</div>
        </div>
        <canvas id="metricsCanvas" height="150"></canvas>
      `;
      updateMetrics();
    }

    if(tab==='accounts') {
      const res = await fetch('api/accounts.php?action=list');
      const accounts = await res.json();
      content.innerHTML = `
        <h3>Accounts</h3>
        <table class="table">
          <tr><th>Name</th><th>Role</th><th>Status</th><th>Action</th></tr>
          ${accounts.map(a => `
            <tr>
              <td>${a.name}</td>
              <td>${a.role}</td>
              <td id="status-${a.id}">${a.status}</td>
              <td><button onclick="suspendUser(${a.id})">${a.status==='active'?'Suspend':'Activate'}</button></td>
            </tr>`).join('')}
        </table>
      `;
    }

    if(tab==='audit') {
      content.innerHTML = `<h3>Audit Logs (Live)</h3><div id="logFeed" class="log-feed"></div>`;
      startLogStream();
    }
  }

  // --- Suspend / Activate ---
  window.suspendUser = async (id) => {
    await fetch('api/accounts.php', {
      method:'POST',
      headers:{'Content-Type':'application/json'},
      body: JSON.stringify({action:'toggle', id})
    });
    loadTab('accounts');
  };

  // --- Live Audit Logs (SSE) ---
  function startLogStream() {
    const feed = document.getElementById('logFeed');
    if (!feed) return;
    const sse = new EventSource('api/logs.php');
    sse.onmessage = e => {
      const log = JSON.parse(e.data);
      const div = document.createElement('div');
      div.innerHTML = `[${log.created_at}] <b>${log.actor}</b>: ${log.action}`;
      feed.prepend(div);
    };
  }

  // --- Metrics ---
  const ctx = document.getElementById('metricsCanvas');
  const chart = ctx ? new Chart(ctx, {
    type: 'bar',
    data: { labels:['Active','Suspended'], datasets:[{label:'Accounts',data:[0,0]}] },
  }) : null;

  async function updateMetrics() {
    const r = await fetch('api/metrics.php');
    const m = await r.json();
    if(chart){
      chart.data.datasets[0].data = [m.active,m.suspended];
      chart.update();
    }
    const activeEl = document.getElementById('metric-active');
    const suspendedEl = document.getElementById('metric-suspended');
    if(activeEl) activeEl.textContent = `Active Accounts: ${m.active}`;
    if(suspendedEl) suspendedEl.textContent = `Suspended Accounts: ${m.suspended}`;
  }
  setInterval(updateMetrics,5000);

});
</script>

</body>
</html>
