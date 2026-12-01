/* ==========================================================================
   UDVP — Universal Data Visualization Platform
   M1: Client Router, Authentication, RBAC Navigation & Application Shell
   ========================================================================== */

(() => {
  'use strict';

  const SECTION_META = {
    overview: {
      group: 'Analytics',
      label: 'Overview',
      title: 'Industrial Analytics Overview',
      desc: 'Plant-wide production KPIs, machine status, performance trends, and operational insights.',
      icon: '<svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke-width="2"><rect x="3" y="3" width="7" height="9" rx="1"/><rect x="14" y="3" width="7" height="5" rx="1"/><rect x="14" y="12" width="7" height="9" rx="1"/><rect x="3" y="16" width="7" height="5" rx="1"/></svg>'
    },
    operations: {
      group: 'Analytics',
      label: 'Operations',
      title: 'Operations & Shift Performance',
      desc: 'Production timeline, throughput cadence, and operational alerts.',
      icon: '<svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke-width="2"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>'
    },
    machines: {
      group: 'Analytics',
      label: 'Machines',
      title: 'Assets & Machines',
      desc: 'Machine-level output, utilization, cycle time, and health availability.',
      icon: '<svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke-width="2"><rect x="2" y="6" width="20" height="12" rx="2"/><path d="M6 12h4m4 0h4"/></svg>'
    },
    'data-management': {
      group: 'Data Platform',
      label: 'Data Management',
      title: 'Data Upload & Ingestion',
      desc: 'Upload XML, CSV, or XLSX files, map fields, validate records, and review import history.',
      icon: '<svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>'
    },
    'data-explorer': {
      group: 'Data Platform',
      label: 'Data Explorer',
      title: 'Data Explorer',
      desc: 'Inspect ingested production records, detected schemas, and field distributions.',
      icon: '<svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke-width="2"><ellipse cx="12" cy="5" rx="9" ry="3"/><path d="M21 12c0 1.66-4 3-9 3s-9-1.34-9-3"/><path d="M3 5v14c0 1.66 4 3 9 3s9-1.34 9-3V5"/></svg>'
    },
    'data-quality': {
      group: 'Data Platform',
      label: 'Data Quality',
      title: 'Data Quality & Validation',
      desc: 'Review missing values, duplicate records, and row-level validation errors.',
      icon: '<svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke-width="2"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>'
    },
    'kpi-discovery': {
      group: 'Intelligence',
      label: 'KPI Discovery',
      title: 'KPI Discovery Engine',
      desc: 'Automatically identify calculable KPIs, formulas, and required fields from uploaded data.',
      icon: '<svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>'
    },
    'kpi-management': {
      group: 'Intelligence',
      label: 'KPI Management',
      title: 'KPI Management',
      desc: 'Enable, configure, and review active KPI definitions for this workspace.',
      icon: '<svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke-width="2"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>'
    },
    dashboards: {
      group: 'Intelligence',
      label: 'Dashboards',
      title: 'Custom Dashboards',
      desc: 'Build, preview, publish, and view role-safe analytical dashboards.',
      icon: '<svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2"/><line x1="3" y1="9" x2="21" y2="9"/><line x1="9" y1="21" x2="9" y2="9"/></svg>'
    },
    reports: {
      group: 'Intelligence',
      label: 'Reports',
      title: 'Operational Reports',
      desc: 'Generate and export structured production and quality reports.',
      icon: '<svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>'
    },
    administration: {
      group: 'System',
      label: 'Administration',
      title: 'System Administration',
      desc: 'Manage users, roles, workspaces, and security audit logs.',
      icon: '<svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>'
    },
    settings: {
      group: 'System',
      label: 'Settings',
      title: 'Platform Settings',
      desc: 'Account preferences, workspace context, and system diagnostics.',
      icon: '<svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke-width="2"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>'
    }
  };

  const state = {
    bootstrap: null,
    activeSection: 'overview',
    dateRange: '7d',
    sidebarOpen: false,
    notifOpen: false,
    sectionMetrics: null,
    uploadSession: null,
    processResult: null,
    charts: [],
    explorerFilters: { page: 1, sourceId: 0, machine: '', valid: 'all' },
    builderDraft: null
  };

  function destroyCharts() {
    while (state.charts.length) {
      const ch = state.charts.pop();
      try { ch.destroy(); } catch {}
    }
  }

  function makeChart(canvasId, config) {
    const el = document.getElementById(canvasId);
    if (!el || typeof window.Chart !== 'function') return null;
    const ch = new window.Chart(el.getContext('2d'), config);
    state.charts.push(ch);
    return ch;
  }

  function esc(str) {
    return String(str ?? '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  function toast(message, type = 'info') {
    const container = document.getElementById('udvp-toast-container');
    if (!container) return;
    const el = document.createElement('div');
    el.className = `toast toast-${type}`;
    el.textContent = message;
    container.appendChild(el);
    setTimeout(() => el.remove(), 3800);
  }

  async function apiFetch(action, options = {}) {
    const method = (options.method || 'GET').toUpperCase();
    const headers = { ...(options.headers || {}) };
    if (method === 'POST' && state.bootstrap?.csrfToken) {
      headers['X-CSRF-Token'] = state.bootstrap.csrfToken;
    }
    if (options.json !== undefined) {
      headers['Content-Type'] = 'application/json';
      options.body = JSON.stringify(options.json);
      delete options.json;
    }
    const qs = new URLSearchParams({ action, ...(options.params || {}) });
    delete options.params;
    const res = await fetch(`index.php?${qs.toString()}`, {
      ...options,
      method,
      headers,
      credentials: 'same-origin'
    });
    const payload = await res.json().catch(() => ({ ok: false, error: 'Invalid server response.' }));
    if (!res.ok || !payload.ok) {
      const err = new Error(payload.error || `Request failed (${res.status})`);
      err.status = res.status;
      throw err;
    }
    return payload.data;
  }

  function resolveInitialSection() {
    const allowed = state.bootstrap?.allowedSections || [];
    const hash = window.location.hash.replace(/^#/, '').trim();
    if (hash && allowed.includes(hash)) {
      return hash;
    }
    return allowed[0] || 'overview';
  }

  function navigate(section) {
    const allowed = state.bootstrap?.allowedSections || [];
    if (!allowed.includes(section)) {
      toast('You do not have permission to view that section.', 'error');
      return;
    }
    state.activeSection = section;
    state.sidebarOpen = false;
    if (window.location.hash !== `#${section}`) {
      window.location.hash = section;
    }
    renderApp();
    loadSectionData(section);
  }

  async function loadSectionData(section) {
    const bodyEl = document.getElementById('udvp-section-body');
    if (!bodyEl) return;
    destroyCharts();
    bodyEl.innerHTML = `<div class="card"><p class="stat-sub">Loading ${esc(SECTION_META[section]?.label || section)}...</p></div>`;
    try {
      switch (section) {
        case 'data-management':
          await renderDataManagementSection();
          break;
        case 'overview':
          await renderOverviewSection();
          break;
        case 'operations':
          await renderOperationsSection();
          break;
        case 'machines':
          await renderMachinesSection();
          break;
        case 'data-explorer':
          await renderDataExplorerSection();
          break;
        case 'data-quality':
          await renderDataQualitySection();
          break;
        case 'kpi-discovery':
          await renderKpiDiscoverySection();
          break;
        case 'kpi-management':
          await renderKpiManagementSection();
          break;
        case 'dashboards':
          await renderDashboardsSection();
          break;
        case 'reports':
          await renderReportsSection();
          break;
        case 'administration':
          await renderAdministrationSection();
          break;
        case 'settings':
          await renderSettingsSection();
          break;
        default: {
          const data = await apiFetch('section_status', { params: { section } });
          state.sectionMetrics = data.metrics;
          renderSectionBody(section, data.metrics);
        }
      }
    } catch (err) {
      bodyEl.innerHTML = `<div class="alert alert-error">${esc(err.message)}</div>`;
    }
  }

  function renderDbError(msg) {
    const root = document.getElementById('udvp-root');
    root.innerHTML = `
      <div class="auth-page">
        <div class="auth-card">
          <div class="auth-brand">
            <div class="brand-mark">UD</div>
            <div>
              <div class="auth-brand-title">UDVP</div>
              <div class="auth-brand-sub">Industrial Analytics Platform</div>
            </div>
          </div>
          <h1 class="auth-title">Database Connection Required</h1>
          <p class="auth-desc">${esc(msg)}</p>
          <div class="alert alert-info">Ensure MariaDB / MySQL is running in XAMPP, then reload this page.</div>
          <button class="btn btn-primary btn-block" id="btn-retry-db">Retry Connection</button>
        </div>
      </div>
    `;
    document.getElementById('btn-retry-db')?.addEventListener('click', () => window.location.reload());
  }

  function renderFirstRunSetup() {
    const root = document.getElementById('udvp-root');
    root.innerHTML = `
      <div class="auth-page">
        <div class="auth-card">
          <div class="auth-brand">
            <div class="brand-mark">UD</div>
            <div>
              <div class="auth-brand-title">UDVP</div>
              <div class="auth-brand-sub">Universal Data Visualization Platform</div>
            </div>
          </div>
          <h1 class="auth-title">First-Run Administrator Setup</h1>
          <p class="auth-desc">Create the initial administrator account to secure your UDVP installation. No default credentials are used.</p>
          <div id="setup-error" class="alert alert-error" style="display:none"></div>
          <form id="setup-form">
            <div class="form-group">
              <label class="form-label" for="setup-fullname">Full Name</label>
              <input class="form-control" id="setup-fullname" type="text" placeholder="e.g. Plant Administrator" required>
            </div>
            <div class="form-group">
              <label class="form-label" for="setup-username">Username</label>
              <input class="form-control" id="setup-username" type="text" placeholder="admin" autocomplete="username" required>
            </div>
            <div class="form-group">
              <label class="form-label" for="setup-email">Email Address</label>
              <input class="form-control" id="setup-email" type="email" placeholder="admin@company.com" autocomplete="email" required>
            </div>
            <div class="form-group">
              <label class="form-label" for="setup-password">Password</label>
              <input class="form-control" id="setup-password" type="password" autocomplete="new-password" minlength="8" required>
              <div class="form-hint">Minimum 8 characters. Stored using strong cryptographic hashing.</div>
            </div>
            <button class="btn btn-primary btn-block" type="submit" id="setup-submit">Create Administrator Account</button>
          </form>
        </div>
      </div>
    `;

    document.getElementById('setup-form')?.addEventListener('submit', async (e) => {
      e.preventDefault();
      const errBox = document.getElementById('setup-error');
      const btn = document.getElementById('setup-submit');
      errBox.style.display = 'none';
      btn.disabled = true;
      btn.textContent = 'Creating account...';
      try {
        const data = await apiFetch('setup_admin', {
          method: 'POST',
          json: {
            fullName: document.getElementById('setup-fullname').value.trim(),
            username: document.getElementById('setup-username').value.trim(),
            email: document.getElementById('setup-email').value.trim(),
            password: document.getElementById('setup-password').value
          }
        });
        state.bootstrap = data;
        state.activeSection = resolveInitialSection();
        toast('Administrator account created.', 'success');
        renderApp();
        loadSectionData(state.activeSection);
      } catch (err) {
        errBox.textContent = err.message;
        errBox.style.display = 'block';
        btn.disabled = false;
        btn.textContent = 'Create Administrator Account';
      }
    });
  }

  function renderLogin() {
    const root = document.getElementById('udvp-root');
    root.innerHTML = `
      <div class="auth-page">
        <div class="auth-card">
          <div class="auth-brand">
            <div class="brand-mark">UD</div>
            <div>
              <div class="auth-brand-title">UDVP</div>
              <div class="auth-brand-sub">Enterprise Industrial Analytics</div>
            </div>
          </div>
          <h1 class="auth-title">Sign in to your workspace</h1>
          <p class="auth-desc">Enter your credentials to access industrial operations, data ingestion, and KPI analytics.</p>
          <div id="login-error" class="alert alert-error" style="display:none"></div>
          <form id="login-form">
            <div class="form-group">
              <label class="form-label" for="login-username">Username or Email</label>
              <input class="form-control" id="login-username" type="text" autocomplete="username" required>
            </div>
            <div class="form-group">
              <label class="form-label" for="login-password">Password</label>
              <input class="form-control" id="login-password" type="password" autocomplete="current-password" required>
            </div>
            <button class="btn btn-primary btn-block" type="submit" id="login-submit">Sign In</button>
          </form>
        </div>
      </div>
    `;

    document.getElementById('login-form')?.addEventListener('submit', async (e) => {
      e.preventDefault();
      const errBox = document.getElementById('login-error');
      const btn = document.getElementById('login-submit');
      errBox.style.display = 'none';
      btn.disabled = true;
      btn.textContent = 'Signing in...';
      try {
        const data = await apiFetch('login', {
          method: 'POST',
          json: {
            username: document.getElementById('login-username').value.trim(),
            password: document.getElementById('login-password').value
          }
        });
        state.bootstrap = data;
        state.activeSection = resolveInitialSection();
        toast(`Signed in as ${data.user.fullName}`, 'success');
        renderApp();
        loadSectionData(state.activeSection);
      } catch (err) {
        errBox.textContent = err.message;
        errBox.style.display = 'block';
        btn.disabled = false;
        btn.textContent = 'Sign In';
      }
    });
  }

  function renderSidebarNav() {
    const allowed = state.bootstrap.allowedSections || [];
    const groups = ['Analytics', 'Data Platform', 'Intelligence', 'System'];
    return groups.map((group) => {
      const items = Object.entries(SECTION_META)
        .filter(([key, meta]) => meta.group === group && allowed.includes(key));
      if (items.length === 0) return '';
      return `
        <div class="nav-group-label">${esc(group)}</div>
        ${items.map(([key, meta]) => `
          <button class="nav-item ${state.activeSection === key ? 'active' : ''}" data-section="${esc(key)}">
            ${meta.icon}
            <span>${esc(meta.label)}</span>
          </button>
        `).join('')}
      `;
    }).join('');
  }

  function renderSectionBody(section, metrics) {
    const bodyEl = document.getElementById('udvp-section-body');
    if (!bodyEl) return;
    const m = metrics || { dataSources: 0, validRecords: 0, machines: 0, enabledKpis: 0, dashboards: 0 };
    const meta = SECTION_META[section] || SECTION_META.overview;
    const canUpload = (state.bootstrap.allowedSections || []).includes('data-management');

    bodyEl.innerHTML = `
      <div class="grid-4">
        <div class="card">
          <div class="stat-label">Data Sources</div>
          <div class="stat-value">${m.dataSources}</div>
          <div class="stat-sub">Uploaded CSV / XML / XLSX files</div>
        </div>
        <div class="card">
          <div class="stat-label">Validated Records</div>
          <div class="stat-value">${m.validRecords}</div>
          <div class="stat-sub">Rows verified in active workspace</div>
        </div>
        <div class="card">
          <div class="stat-label">Detected Machines</div>
          <div class="stat-value">${m.machines}</div>
          <div class="stat-sub">Distinct machine identifiers</div>
        </div>
        <div class="card">
          <div class="stat-label">Active KPIs</div>
          <div class="stat-value">${m.enabledKpis}</div>
          <div class="stat-sub">${m.dashboards} saved dashboard(s)</div>
        </div>
      </div>

      <div class="card">
        <div class="card-header">
          <h2 class="card-title">${esc(meta.label)} — Workspace Readiness</h2>
          <span class="badge ${m.validRecords > 0 ? 'badge-success' : 'badge-blue'}">
            ${m.validRecords > 0 ? 'Data Connected' : 'Awaiting Data Import'}
          </span>
        </div>
        <div class="empty-state">
          <h3>${m.validRecords > 0 ? `${meta.label} Ready` : `No operational data imported for ${meta.label} yet`}</h3>
          <p>
            UDVP displays only verified metrics derived from uploaded plant data—no synthetic or placeholder KPIs are generated.
            ${m.validRecords === 0 ? 'Upload a CSV, XML, or XLSX production file to populate this workspace.' : ''}
          </p>
          ${canUpload ? `<button class="btn btn-primary" id="btn-go-upload">Go to Data Management</button>` : ''}
        </div>
      </div>
    `;

    document.getElementById('btn-go-upload')?.addEventListener('click', () => navigate('data-management'));
  }

  function formatBytes(bytes) {
    const n = Number(bytes || 0);
    if (n < 1024) return `${n} B`;
    if (n < 1048576) return `${(n / 1024).toFixed(1)} KB`;
    return `${(n / 1048576).toFixed(2)} MB`;
  }

  function uploadFileWithProgress(file, sourceName, onProgress) {
    return new Promise((resolve, reject) => {
      const xhr = new XMLHttpRequest();
      xhr.open('POST', 'index.php?action=upload_source', true);
      xhr.withCredentials = true;
      if (state.bootstrap?.csrfToken) {
        xhr.setRequestHeader('X-CSRF-Token', state.bootstrap.csrfToken);
      }
      xhr.upload.onprogress = (e) => {
        if (e.lengthComputable && onProgress) {
          onProgress(Math.round((e.loaded / e.total) * 100));
        }
      };
      xhr.onload = () => {
        try {
          const payload = JSON.parse(xhr.responseText || '{}');
          if (xhr.status >= 200 && xhr.status < 300 && payload.ok) {
            resolve(payload.data);
          } else {
            reject(new Error(payload.error || `Upload failed (${xhr.status})`));
          }
        } catch {
          reject(new Error('Invalid server response during upload.'));
        }
      };
      xhr.onerror = () => reject(new Error('Network error during file upload.'));
      const fd = new FormData();
      fd.append('file', file);
      if (sourceName) fd.append('sourceName', sourceName);
      xhr.send(fd);
    });
  }

  async function renderDataManagementSection() {
    const bodyEl = document.getElementById('udvp-section-body');
    if (!bodyEl) return;

    const historyData = await apiFetch('list_sources', { params: { page: 1 } });
    const up = state.uploadSession;
    const res = state.processResult;

    const step1State = up ? 'done' : 'active';
    const step2State = res ? 'done' : (up ? 'active' : '');
    const step3State = res ? 'done' : (up ? 'active' : '');
    const step4State = res ? 'done' : '';

    bodyEl.innerHTML = `
      <div class="wizard-steps">
        <div class="wizard-step ${step1State}"><span class="step-num">1</span> Upload File (CSV / XML / XLSX)</div>
        <div class="wizard-step ${step2State}"><span class="step-num">2</span> Preview &amp; Schema Detection</div>
        <div class="wizard-step ${step3State}"><span class="step-num">3</span> Field Mapping</div>
        <div class="wizard-step ${step4State}"><span class="step-num">4</span> Validate &amp; Process</div>
      </div>

      <div class="card" style="margin-bottom:18px;">
        <div class="card-header">
          <h2 class="card-title">${up ? `Active Upload: ${esc(up.fileName)} (${formatBytes(up.fileSize)})` : 'Step 1 & 2 — Select or Drop Data File'}</h2>
          ${up ? `<button class="btn btn-secondary btn-sm" id="btn-reset-upload">Upload Another File</button>` : ''}
        </div>

        ${!up ? `
          <div class="form-group" style="max-width:420px;">
            <label class="form-label" for="dm-source-name">Data Source Label (Optional)</label>
            <input class="form-control" id="dm-source-name" type="text" placeholder="e.g. Shift A Production Log">
          </div>
          <div class="dropzone" id="dm-dropzone">
            <svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="#0d9488" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
            <div class="dropzone-title">Drag and drop CSV, XML, or XLSX file here</div>
            <p class="dropzone-sub">Maximum 50 MB. Streaming validation, SHA-256 deduplication, and macro/XXE protection enforced.</p>
            <input type="file" id="dm-file-input" accept=".csv,.xml,.xlsx" style="display:none;">
            <button type="button" class="btn btn-primary" id="dm-browse-btn">Choose File</button>
          </div>
          <div class="progress-wrap" id="dm-progress-wrap" style="display:none;">
            <div style="display:flex;justify-content:space-between;font-size:12px;margin-bottom:4px;">
              <span id="dm-progress-label">Uploading &amp; profiling...</span>
              <span id="dm-progress-pct">0%</span>
            </div>
            <div class="progress-bar-bg"><div class="progress-bar-fill" id="dm-progress-fill"></div></div>
          </div>
          <div id="dm-upload-error" class="alert alert-error" style="display:none;margin-top:14px;"></div>
        ` : `
          <div class="grid-2" style="margin-bottom:16px;">
            <div>
              <h3 class="card-title" style="margin-bottom:8px;">Detected Fields (${up.profile.fields.length})</h3>
              <div class="table-wrap" style="max-height:260px;">
                <table class="data-table">
                  <thead><tr><th>Column</th><th>Detected Type</th><th>Missing (Sample)</th><th>Sample Values</th></tr></thead>
                  <tbody>
                    ${up.profile.fields.map((f) => `
                      <tr>
                        <td><strong>${esc(f.name)}</strong></td>
                        <td><span class="badge badge-blue">${esc(f.type)}</span></td>
                        <td>${f.missingInSample}</td>
                        <td style="color:var(--text-muted);">${esc(f.sampleValues.join(', '))}</td>
                      </tr>
                    `).join('')}
                  </tbody>
                </table>
              </div>
            </div>
            <div>
              <h3 class="card-title" style="margin-bottom:8px;">Recommended &amp; Custom Field Mapping</h3>
              <div class="mapping-grid" id="dm-mapping-grid">
                ${Object.entries(up.canonicalFields).map(([canon, label]) => {
                  const current = up.profile.recommendedMapping[canon] || '';
                  return `
                    <div class="mapping-row">
                      <label for="map-${esc(canon)}"><span>${esc(label)}</span><span style="color:var(--text-muted);">${esc(canon)}</span></label>
                      <select class="form-select" data-canon="${esc(canon)}" id="map-${esc(canon)}" style="height:32px;font-size:12px;">
                        <option value="">-- Not Mapped --</option>
                        ${up.profile.headers.map((h) => `<option value="${esc(h)}" ${h === current ? 'selected' : ''}>${esc(h)}</option>`).join('')}
                      </select>
                    </div>
                  `;
                }).join('')}
              </div>
            </div>
          </div>

          <h3 class="card-title" style="margin-bottom:8px;">Data Preview (First ${up.profile.preview.length} Rows)</h3>
          <div class="table-wrap" style="max-height:240px;margin-bottom:16px;">
            <table class="data-table">
              <thead><tr>${up.profile.headers.map((h) => `<th>${esc(h)}</th>`).join('')}</tr></thead>
              <tbody>
                ${up.profile.preview.map((row) => `
                  <tr>${up.profile.headers.map((h) => `<td>${esc(row[h] ?? '')}</td>`).join('')}</tr>
                `).join('')}
              </tbody>
            </table>
          </div>

          <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;">
            <div style="font-size:12px;color:var(--text-secondary);">
              Verify the field mappings above, then run streaming validation and transactional import.
            </div>
            <button class="btn btn-primary" id="btn-process-source" ${res ? '' : ''}>
              ${res ? 'Re-Validate & Re-Process Import' : 'Validate & Process Import'}
            </button>
          </div>

          ${res ? `
            <div class="alert alert-info" style="margin-top:14px;margin-bottom:0;">
              <strong>Import Complete:</strong> Processed <strong>${res.rowCount}</strong> rows —
              <strong>${res.validCount}</strong> valid, <strong>${res.errorCount}</strong> with validation issues.
              ${res.errorCount > 0 ? 'Click "Details" in Import History below to inspect row-level errors.' : ''}
            </div>
          ` : ''}
        `}
      </div>

      <div class="card">
        <div class="card-header">
          <h2 class="card-title">Import History (${historyData.total})</h2>
        </div>
        ${historyData.items.length === 0 ? `
          <div class="empty-state">
            <h3>No imports in this workspace yet</h3>
            <p>Uploaded CSV, XML, and XLSX files will appear here with row counts, validation status, and error reports.</p>
          </div>
        ` : `
          <div class="table-wrap">
            <table class="data-table">
              <thead>
                <tr>
                  <th>ID</th>
                  <th>Source Name / File</th>
                  <th>Type</th>
                  <th>Size</th>
                  <th>Status</th>
                  <th>Rows (Valid / Errors)</th>
                  <th>Uploaded By</th>
                  <th>Created</th>
                  <th>Actions</th>
                </tr>
              </thead>
              <tbody>
                ${historyData.items.map((item) => `
                  <tr>
                    <td>#${item.id}</td>
                    <td><strong>${esc(item.name)}</strong><br><span style="font-size:11px;color:var(--text-muted);">${esc(item.original_filename)}</span></td>
                    <td><span class="badge badge-muted">${esc(item.source_type.toUpperCase())}</span></td>
                    <td>${formatBytes(item.file_size)}</td>
                    <td><span class="badge ${item.status === 'processed' ? (Number(item.error_count) > 0 ? 'badge-warning' : 'badge-success') : (item.status === 'failed' ? 'badge-danger' : 'badge-blue')}">${esc(item.status)}</span></td>
                    <td>${item.row_count} (${item.valid_count} / ${item.error_count})</td>
                    <td>${esc(item.uploaded_by_name || 'system')}</td>
                    <td style="font-size:11px;color:var(--text-muted);">${esc(item.created_at)}</td>
                    <td><button class="btn btn-secondary btn-sm btn-source-details" data-id="${item.id}">Details</button></td>
                  </tr>
                `).join('')}
              </tbody>
            </table>
          </div>
        `}
      </div>
    `;

    bindDataManagementEvents();
  }

  function bindDataManagementEvents() {
    const dropzone = document.getElementById('dm-dropzone');
    const fileInput = document.getElementById('dm-file-input');
    const browseBtn = document.getElementById('dm-browse-btn');

    const handleFile = async (file) => {
      if (!file) return;
      const errEl = document.getElementById('dm-upload-error');
      const progWrap = document.getElementById('dm-progress-wrap');
      const progFill = document.getElementById('dm-progress-fill');
      const progPct = document.getElementById('dm-progress-pct');
      const sourceName = document.getElementById('dm-source-name')?.value.trim() || '';

      errEl.style.display = 'none';
      progWrap.style.display = 'block';
      try {
        const data = await uploadFileWithProgress(file, sourceName, (pct) => {
          progFill.style.width = `${pct}%`;
          progPct.textContent = `${pct}%`;
        });
        state.uploadSession = data;
        state.processResult = null;
        toast('File uploaded and profiled successfully.', 'success');
        await renderDataManagementSection();
      } catch (err) {
        progWrap.style.display = 'none';
        errEl.textContent = err.message;
        errEl.style.display = 'block';
      }
    };

    browseBtn?.addEventListener('click', (e) => { e.stopPropagation(); fileInput?.click(); });
    dropzone?.addEventListener('click', () => fileInput?.click());
    fileInput?.addEventListener('change', () => handleFile(fileInput.files?.[0]));
    dropzone?.addEventListener('dragover', (e) => { e.preventDefault(); dropzone.classList.add('dragover'); });
    dropzone?.addEventListener('dragleave', () => dropzone.classList.remove('dragover'));
    dropzone?.addEventListener('drop', (e) => {
      e.preventDefault();
      dropzone.classList.remove('dragover');
      handleFile(e.dataTransfer?.files?.[0]);
    });

    document.getElementById('btn-reset-upload')?.addEventListener('click', () => {
      state.uploadSession = null;
      state.processResult = null;
      renderDataManagementSection();
    });

    document.getElementById('btn-process-source')?.addEventListener('click', async (e) => {
      const btn = e.currentTarget;
      btn.disabled = true;
      btn.textContent = 'Processing...';
      const mapping = {};
      document.querySelectorAll('#dm-mapping-grid select[data-canon]').forEach((sel) => {
        mapping[sel.dataset.canon] = sel.value;
      });
      try {
        const res = await apiFetch('process_source', {
          method: 'POST',
          json: { sourceId: state.uploadSession.sourceId, mapping }
        });
        state.processResult = res;
        toast(`Processed ${res.validCount} valid rows (${res.errorCount} errors).`, res.errorCount > 0 ? 'info' : 'success');
        await renderDataManagementSection();
      } catch (err) {
        toast(err.message, 'error');
        btn.disabled = false;
        btn.textContent = 'Validate & Process Import';
      }
    });

    document.querySelectorAll('.btn-source-details').forEach((btn) => {
      btn.addEventListener('click', () => openSourceDetailsModal(Number(btn.dataset.id)));
    });
  }

  async function openSourceDetailsModal(sourceId) {
    try {
      const data = await apiFetch('source_details', { params: { id: sourceId } });
      const s = data.source;
      const modal = document.createElement('div');
      modal.className = 'modal-backdrop';
      modal.innerHTML = `
        <div class="modal-card">
          <div class="modal-header">
            <h3 class="card-title">Import Details — #${s.id} ${esc(s.original_filename)}</h3>
            <button class="btn btn-secondary btn-sm" id="modal-close-btn">Close</button>
          </div>
          <div class="modal-body">
            <p style="margin-top:0;font-size:13px;color:var(--text-secondary);">
              Status: <strong>${esc(s.status)}</strong> &middot;
              Total Rows: <strong>${s.row_count}</strong> &middot;
              Valid: <strong>${s.valid_count}</strong> &middot;
              Errors: <strong>${s.error_count}</strong>
            </p>
            <h4 class="card-title" style="margin:12px 0 8px;">Validation &amp; Rejection Details (Top 100)</h4>
            ${data.errors.length === 0 ? '<div class="alert alert-info">No validation errors recorded for this import.</div>' : `
              <div class="table-wrap">
                <table class="data-table">
                  <thead><tr><th>Row</th><th>Field</th><th>Code</th><th>Message</th><th>Raw Value</th></tr></thead>
                  <tbody>
                    ${data.errors.map((e) => `
                      <tr>
                        <td>${e.row_index}</td>
                        <td><code>${esc(e.field_name)}</code></td>
                        <td><span class="badge badge-danger">${esc(e.error_code)}</span></td>
                        <td>${esc(e.error_message)}</td>
                        <td style="color:var(--text-muted);">${esc(e.raw_value ?? '')}</td>
                      </tr>
                    `).join('')}
                  </tbody>
                </table>
              </div>
            `}
          </div>
        </div>
      `;
      document.body.appendChild(modal);
      modal.querySelector('#modal-close-btn')?.addEventListener('click', () => modal.remove());
      modal.addEventListener('click', (e) => { if (e.target === modal) modal.remove(); });
    } catch (err) {
      toast(err.message, 'error');
    }
  }

  // ========================================================================
  // M5: Overview, Operations & Machines
  // ========================================================================

  function emptyAnalyticsCard(title, msg) {
    const canUpload = (state.bootstrap.allowedSections || []).includes('data-management');
    return `
      <div class="card">
        <div class="card-header"><h2 class="card-title">${esc(title)}</h2><span class="badge badge-blue">No Data</span></div>
        <div class="empty-state">
          <h3>No validated production records in this window</h3>
          <p>${esc(msg)}</p>
          ${canUpload ? '<button class="btn btn-primary" data-nav="data-management">Upload Data in Data Management</button>' : ''}
        </div>
      </div>
    `;
  }

  async function renderOverviewSection() {
    const bodyEl = document.getElementById('udvp-section-body');
    const data = await apiFetch('dashboard_analytics', { params: { range: state.dateRange } });
    if (data.recordCount === 0) {
      bodyEl.innerHTML = emptyAnalyticsCard('Overview', 'Upload and process a CSV, XML, or XLSX file (or switch Date Range to "All Available Data") to view real KPIs and trends.');
      bodyEl.querySelector('[data-nav]')?.addEventListener('click', () => navigate('data-management'));
      return;
    }

    const canUpload = (state.bootstrap.allowedSections || []).includes('data-management');
    const mapActionBtn = canUpload
      ? '<button class="btn btn-secondary btn-sm btn-ov-map">Map Fields in Data Management</button>'
      : '';
    const intel = data.intelligence || { datasetClass: { type: 'unknown', label: 'Unknown', confidence: 0, reasons: [] }, fields: [] };
    const dsClass = intel.datasetClass;

    const accentClasses = ['', 'accent-blue', 'accent-amber', 'accent-slate'];
    const hasTrends = data.trends.length > 0;
    const hasMachines = data.machines.length > 0;
    const hasUniversal = !!data.universalBreakdown;
    const hasSecNum = !!data.secondaryNumericChart;
    const allowed = state.bootstrap.allowedSections || [];

    const primaryTitle = hasTrends
      ? 'Time-Series Trend'
      : (hasUniversal ? `Category Distribution — ${esc(data.universalBreakdown.field)}` : 'Primary Trend Analysis');
    const secondaryTitle = hasMachines
      ? 'Machine Output Comparison'
      : (hasSecNum ? esc(data.secondaryNumericChart.title) : 'Dataset Structure & Readiness');

    bodyEl.innerHTML = `
      <div class="intel-banner">
        <div>
          <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
            <span class="status-dot ${dsClass.type === 'unknown' ? 'amber' : 'green'}"></span>
            <span class="badge badge-teal">${esc(dsClass.label)}</span>
            <span style="font-size:12px;color:var(--text-muted);">
              ${dsClass.isOverridden ? 'User-confirmed classification' : `Auto-detected (${dsClass.confidence}% confidence)`}
            </span>
          </div>
          <div style="font-size:12px;color:var(--text-secondary);margin-top:4px;">
            ${esc((dsClass.reasons || []).join(' '))}
          </div>
        </div>
        <div style="display:flex;align-items:center;gap:8px;">
          <label for="ov-class-select" style="font-size:12px;color:var(--text-muted);font-weight:600;">Dataset Type:</label>
          <select class="form-select" id="ov-class-select" style="width:auto;height:32px;font-size:12px;">
            <option value="auto" ${!dsClass.isOverridden ? 'selected' : ''}>Auto-detect</option>
            <option value="master_reference" ${dsClass.isOverridden && dsClass.type === 'master_reference' ? 'selected' : ''}>Master / Reference Data</option>
            <option value="production_transaction" ${dsClass.isOverridden && dsClass.type === 'production_transaction' ? 'selected' : ''}>Production / Manufacturing Data</option>
            <option value="machine_telemetry" ${dsClass.isOverridden && dsClass.type === 'machine_telemetry' ? 'selected' : ''}>Machine Telemetry Data</option>
            <option value="quality_inspection" ${dsClass.isOverridden && dsClass.type === 'quality_inspection' ? 'selected' : ''}>Quality &amp; Inspection Data</option>
            <option value="financial_transactional" ${dsClass.isOverridden && dsClass.type === 'financial_transactional' ? 'selected' : ''}>Financial &amp; Transactional Data</option>
            <option value="general_tabular" ${dsClass.isOverridden && dsClass.type === 'general_tabular' ? 'selected' : ''}>General Tabular Dataset</option>
            <option value="mixed" ${dsClass.isOverridden && dsClass.type === 'mixed' ? 'selected' : ''}>Mixed Dataset</option>
          </select>
        </div>
      </div>

      <div class="grid-4">
        ${data.cards.length ? data.cards.slice(0, 4).map((c, idx) => `
          <div class="card kpi-card ${accentClasses[idx % 4]}" data-kpi="${esc(c.key)}" title="${esc(c.tooltip)}">
            <div class="stat-label">${esc(c.label)}</div>
            <div class="stat-value">${c.value}<span class="kpi-unit">${esc(c.unit)}</span></div>
            <div class="stat-sub">${esc(c.tooltip)}</div>
          </div>
        `).join('') : `
          <div class="card kpi-card">
            <div class="stat-label">Validated Records</div>
            <div class="stat-value">${data.recordCount}</div>
            <div class="stat-sub">Configure KPIs in KPI Management or map columns in Data Management</div>
          </div>
        `}
      </div>

      <div class="command-grid">
        <div class="card">
          <div class="card-header">
            <h2 class="card-title">${primaryTitle}</h2>
            <span class="badge badge-teal">${hasTrends ? `${data.trends.length} intervals` : (hasUniversal ? `${data.universalBreakdown.groupsCount} categories` : 'Not applicable')}</span>
          </div>
          ${hasTrends
            ? `<div class="chart-box"><canvas id="chart-overview-trend"></canvas></div>
               <div class="chart-meta"><span>Measured: Output Qty</span><span>Aggregation: SUM</span><span>Dimension: Time Bucket</span><span>Buckets: ${data.trends.length}</span><span class="badge badge-success">Meaningful</span></div>`
            : (hasUniversal
                ? `<div class="chart-box"><canvas id="chart-overview-universal"></canvas></div>
                   <div class="chart-meta"><span>Measured: ${esc(data.universalBreakdown.measured)}</span><span>Aggregation: ${esc(data.universalBreakdown.aggregation)}</span><span>Dimension: ${esc(data.universalBreakdown.dimension)}</span><span>Groups: ${data.universalBreakdown.groupsCount} (${data.universalBreakdown.recordsCount} rows)</span><span class="badge badge-success">Meaningful</span></div>`
                : `<div class="compact-notice"><span>No timestamp or low-cardinality category column detected for a frequency chart. Inspect the attribute table below instead.</span>${mapActionBtn}</div>`)}
        </div>

        <div class="card">
          <div class="card-header">
            <h2 class="card-title">${secondaryTitle}</h2>
            <span class="badge badge-blue">${hasMachines ? `${data.machineCount} machines` : (hasSecNum ? `${data.secondaryNumericChart.items.length} groups` : `${data.recordCount} rows`)}</span>
          </div>
          ${hasMachines
            ? `<div class="chart-box"><canvas id="chart-overview-machines"></canvas></div>
               <div class="chart-meta"><span>Measured: Total Output</span><span>Aggregation: SUM</span><span>Dimension: machine_id</span><span>Machines: ${data.machineCount}</span></div>`
            : (hasSecNum
                ? `<div class="chart-box"><canvas id="chart-overview-secnum"></canvas></div>
                   <div class="chart-meta"><span>Measured: ${esc(data.secondaryNumericChart.metric)}</span><span>Aggregation: ${esc(data.secondaryNumericChart.aggregation)}</span><span>Dimension: ${esc(data.secondaryNumericChart.dimension)}</span><span class="badge badge-success">Meaningful</span></div>`
                : `
                  <div class="insight-list">
                    <div class="insight-item">
                      <div class="insight-title">Dataset Coverage</div>
                      <div class="insight-detail">${data.universalFields?.length || 0} columns detected across ${data.recordCount} validated records.</div>
                    </div>
                    ${mapActionBtn ? `<div>${mapActionBtn}</div>` : ''}
                  </div>
                `)}
        </div>
      </div>

      <div class="split-feed">
        ${data.masterSummary ? `
          <div class="card">
            <div class="card-header">
              <h2 class="card-title">Dataset Quality &amp; Field Intelligence (${data.masterSummary.totalAttributes} columns)</h2>
              <span class="badge badge-teal">${data.masterSummary.completenessPct}% complete</span>
            </div>
            <div class="table-wrap">
              <table class="data-table">
                <thead><tr><th>Column</th><th>Role</th><th>Distinct</th><th>Missing</th><th>Min / Max / Avg</th></tr></thead>
                <tbody>
                  ${data.masterSummary.attributes.map((a) => `
                    <tr>
                      <td><strong>${esc(a.name)}</strong><br><span style="font-size:11px;color:var(--text-muted);">${esc(a.dataType)}</span></td>
                      <td><span class="badge badge-blue">${esc(a.role)}</span></td>
                      <td>${a.distinctCount}</td>
                      <td>${a.missingCount > 0 ? `<span style="color:var(--warning);font-weight:600;">${a.missingCount}</span>` : '0'}</td>
                      <td style="font-size:12px;">${a.min !== null ? `${a.min} / ${a.max} / ${a.avg}` : '-'}</td>
                    </tr>
                  `).join('')}
                </tbody>
              </table>
            </div>
          </div>
        ` : (hasTrends ? `
          <div class="card">
            <div class="card-header"><h2 class="card-title">Recent Time Intervals</h2></div>
            <div class="table-wrap">
              <table class="data-table">
                <thead><tr><th>Interval</th><th>Records</th><th>Output</th><th>Avg Cycle (s)</th><th>Downtime (s)</th></tr></thead>
                <tbody>
                  ${data.trends.slice(-8).reverse().map((t) => `
                    <tr>
                      <td>${esc(t.bucket)}</td>
                      <td>${t.records}</td>
                      <td>${t.output_qty ?? '-'}</td>
                      <td>${t.avg_cycle !== null ? Number(t.avg_cycle).toFixed(1) : '-'}</td>
                      <td>${t.downtime_sec ?? '-'}</td>
                    </tr>
                  `).join('')}
                </tbody>
              </table>
            </div>
          </div>
        ` : `
          <div class="card">
            <div class="card-header"><h2 class="card-title">Dataset Completeness</h2><span class="badge badge-muted">Summary</span></div>
            <p class="stat-sub">${data.recordCount} validated record(s) ready for exploration in Data Explorer and KPI Management.</p>
          </div>
        `)}

        <div class="card">
          <div class="card-header"><h2 class="card-title">Data-Driven Insights &amp; Next Actions</h2></div>
          <div class="insight-list" style="margin-bottom:14px;">
            ${data.insights.map((ins) => `
              <div class="insight-item ${ins.type === 'warning' ? 'warning' : ''}">
                <div class="insight-title">${esc(ins.title)}</div>
                <div class="insight-detail">${esc(ins.detail)}</div>
              </div>
            `).join('')}
            ${data.alerts.slice(0, 2).map((a) => `
              <div class="insight-item">
                <div class="insight-title">${esc(a.title)}</div>
                <div class="insight-detail">${esc(a.message)}</div>
              </div>
            `).join('')}
            ${!data.insights.length && !data.alerts.length ? '<p class="stat-sub">No anomalies or alerts recorded for this window.</p>' : ''}
          </div>
          <div style="display:flex;flex-wrap:wrap;gap:8px;">
            ${allowed.includes('data-explorer') ? '<button class="btn btn-secondary btn-sm" data-ov-nav="data-explorer">Explore Records</button>' : ''}
            ${allowed.includes('data-quality') ? '<button class="btn btn-secondary btn-sm" data-ov-nav="data-quality">Data Quality</button>' : ''}
            ${allowed.includes('kpi-management') ? '<button class="btn btn-primary btn-sm" data-ov-nav="kpi-management">Configure KPIs</button>' : ''}
            ${allowed.includes('dashboards') ? '<button class="btn btn-secondary btn-sm" data-ov-nav="dashboards">Custom Dashboards</button>' : ''}
          </div>
        </div>
      </div>
    `;

    bodyEl.querySelectorAll('.btn-ov-map').forEach((btn) => {
      btn.addEventListener('click', () => navigate('data-management'));
    });

    bodyEl.querySelectorAll('[data-ov-nav]').forEach((btn) => {
      btn.addEventListener('click', () => navigate(btn.dataset.ovNav));
    });

    if (data.secondaryNumericChart) {
      makeChart('chart-overview-secnum', {
        type: 'bar',
        data: {
          labels: data.secondaryNumericChart.items.map((x) => x.label),
          datasets: [{
            label: `Avg ${data.secondaryNumericChart.metric}`,
            data: data.secondaryNumericChart.items.map((x) => Number(x.avg_val)),
            backgroundColor: '#2563eb',
            borderRadius: 5
          }]
        },
        options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } } }
      });
    }

    document.getElementById('ov-class-select')?.addEventListener('change', async (e) => {
      try {
        await apiFetch('set_dataset_class', { method: 'POST', json: { datasetClass: e.target.value } });
        toast('Dataset classification updated.', 'success');
        renderOverviewSection();
      } catch (err) {
        toast(err.message, 'error');
      }
    });

    if (data.trends.length) {
      const datasets = [{
        label: 'Output Qty',
        data: data.trends.map((t) => Number(t.output_qty || 0)),
        borderColor: '#0d9488',
        backgroundColor: 'rgba(13,148,136,0.12)',
        fill: true,
        tension: 0.25
      }];
      if (data.availableFields.includes('good_qty')) {
        datasets.push({
          label: 'Good Qty',
          data: data.trends.map((t) => Number(t.good_qty || 0)),
          borderColor: '#2563eb',
          backgroundColor: 'transparent',
          tension: 0.25
        });
      }
      makeChart('chart-overview-trend', {
        type: 'line',
        data: { labels: data.trends.map((t) => t.bucket), datasets },
        options: { responsive: true, maintainAspectRatio: false }
      });
    }

    if (data.machines.length) {
      makeChart('chart-overview-machines', {
        type: 'bar',
        data: {
          labels: data.machines.slice(0, 10).map((m) => m.machine_id),
          datasets: [{
            label: 'Total Output',
            data: data.machines.slice(0, 10).map((m) => Number(m.total_output || 0)),
            backgroundColor: '#2563eb',
            borderRadius: 5
          }]
        },
        options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } } }
      });
    } else if (data.universalBreakdown) {
      makeChart('chart-overview-universal', {
        type: 'bar',
        data: {
          labels: data.universalBreakdown.items.map((x) => x.label),
          datasets: [{
            label: `Records by ${data.universalBreakdown.field}`,
            data: data.universalBreakdown.items.map((x) => Number(x.cnt)),
            backgroundColor: '#0d9488',
            borderRadius: 5
          }]
        },
        options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } } }
      });
    }
  }

  async function renderOperationsSection() {
    const bodyEl = document.getElementById('udvp-section-body');
    const data = await apiFetch('dashboard_analytics', { params: { range: state.dateRange } });
    if (data.recordCount === 0 || data.trends.length === 0) {
      const canUpload = (state.bootstrap.allowedSections || []).includes('data-management');
      bodyEl.innerHTML = `
        <div class="card">
          <div class="card-header"><h2 class="card-title">Operations &amp; Production Timeline</h2><span class="badge badge-muted">No Time-Series</span></div>
          <div class="compact-notice">
            <span>Operations requires timestamped records (<code>recorded_at</code> mapped). Currently ${data.recordCount} non-timestamped record(s) exist in this window.</span>
            ${canUpload ? '<button class="btn btn-primary btn-sm" id="ops-go-upload">Map Timestamp in Data Management</button>' : ''}
          </div>
        </div>
      `;
      document.getElementById('ops-go-upload')?.addEventListener('click', () => navigate('data-management'));
      return;
    }

    let opsChartMode = 'cycle';
    bodyEl.innerHTML = `
      <div class="status-strip">
        <div><span class="status-dot green"></span><strong>${data.trends.length}</strong> time intervals observed</div>
        <div><strong>${data.machineCount}</strong> active machine(s)</div>
        <div>Window: <span class="badge badge-blue">${esc(state.dateRange)}</span></div>
      </div>

      <div class="card" style="margin-bottom:18px;">
        <div class="card-header">
          <h2 class="card-title">Operational Cadence</h2>
          <div class="segmented" id="ops-seg">
            <button type="button" class="active" data-ops-mode="cycle">Cycle &amp; Downtime</button>
            <button type="button" data-ops-mode="output">Output Volume</button>
          </div>
        </div>
        <div class="chart-box"><canvas id="chart-ops-main"></canvas></div>
      </div>

      <div class="card">
        <div class="card-header">
          <h2 class="card-title">Chronological Production Timeline</h2>
          <span class="badge badge-teal">Latest ${Math.min(15, data.trends.length)} intervals</span>
        </div>
        <div class="timeline-list">
          ${data.trends.slice(-15).reverse().map((t) => `
            <div class="timeline-item">
              <div class="timeline-time">${esc(t.bucket)}</div>
              <div>
                <span class="status-dot ${Number(t.downtime_sec || 0) > 0 ? 'amber' : 'green'}"></span>
                <strong>${t.output_qty ?? 0} units</strong> across ${t.records} event(s)
              </div>
              <div style="display:flex;gap:6px;flex-wrap:wrap;">
                <span class="badge badge-blue">Cycle: ${t.avg_cycle !== null ? Number(t.avg_cycle).toFixed(1) + 's' : '-'}</span>
                <span class="badge ${Number(t.downtime_sec || 0) > 0 ? 'badge-warning' : 'badge-muted'}">Downtime: ${t.downtime_sec ?? 0}s</span>
              </div>
            </div>
          `).join('')}
        </div>
      </div>
    `;

    let opsChart = null;
    const drawOpsChart = (mode) => {
      if (opsChart) { try { opsChart.destroy(); } catch {} }
      const el = document.getElementById('chart-ops-main');
      if (!el || typeof window.Chart !== 'function') return;
      opsChart = new window.Chart(el.getContext('2d'), {
        type: mode === 'output' ? 'line' : 'bar',
        data: {
          labels: data.trends.map((t) => t.bucket),
          datasets: mode === 'output'
            ? [{ label: 'Output Qty', data: data.trends.map((t) => Number(t.output_qty || 0)), borderColor: '#0d9488', backgroundColor: 'rgba(13,148,136,0.12)', fill: true, tension: 0.25 }]
            : [
                { label: 'Avg Cycle (s)', data: data.trends.map((t) => Number(t.avg_cycle || 0)), backgroundColor: '#0d9488' },
                { label: 'Downtime (s)', data: data.trends.map((t) => Number(t.downtime_sec || 0)), backgroundColor: '#d97706' }
              ]
        },
        options: { responsive: true, maintainAspectRatio: false }
      });
      state.charts.push(opsChart);
    };

    drawOpsChart(opsChartMode);
    document.querySelectorAll('[data-ops-mode]').forEach((btn) => {
      btn.addEventListener('click', () => {
        document.querySelectorAll('[data-ops-mode]').forEach((b) => b.classList.remove('active'));
        btn.classList.add('active');
        drawOpsChart(btn.dataset.opsMode);
      });
    });
  }

  async function renderMachinesSection() {
    const bodyEl = document.getElementById('udvp-section-body');
    const data = await apiFetch('dashboard_analytics', { params: { range: state.dateRange } });
    if (data.machines.length === 0) {
      const canUpload = (state.bootstrap.allowedSections || []).includes('data-management');
      const canExplore = (state.bootstrap.allowedSections || []).includes('data-explorer');
      bodyEl.innerHTML = `
        <div class="card">
          <div class="card-header"><h2 class="card-title">Machine Inventory</h2><span class="badge badge-muted">0 Machines</span></div>
          <div class="empty-state">
            <h3>No machines detected</h3>
            <p>Upload a dataset containing machine identifiers (or map the <code>machine_id</code> column) to populate the machine inventory.</p>
            <div style="display:flex;justify-content:center;gap:10px;flex-wrap:wrap;">
              ${canUpload ? '<button class="btn btn-primary" id="m-go-upload">Upload Dataset</button>' : ''}
              ${canExplore ? '<button class="btn btn-secondary" id="m-go-explore">Inspect Records in Data Explorer</button>' : ''}
            </div>
          </div>
        </div>
      `;
      document.getElementById('m-go-upload')?.addEventListener('click', () => navigate('data-management'));
      document.getElementById('m-go-explore')?.addEventListener('click', () => navigate('data-explorer'));
      return;
    }

    let selectedMachine = state.selectedMachineId && data.machines.some((m) => m.machine_id === state.selectedMachineId)
      ? state.selectedMachineId
      : data.machines[0].machine_id;
    state.selectedMachineId = selectedMachine;

    bodyEl.innerHTML = `
      <div class="card" style="margin-bottom:16px;">
        <div class="card-header">
          <h2 class="card-title">Machine Inventory (${data.machines.length})</h2>
          <div class="filter-bar" style="margin-bottom:0;">
            <input class="form-control" id="machine-search" type="search" placeholder="Filter machine ID..." style="width:200px;height:32px;">
            <select class="form-select" id="machine-sort" style="width:auto;height:32px;">
              <option value="output">Sort: Production Output</option>
              <option value="utilization">Sort: Utilization %</option>
              <option value="cycle">Sort: Avg Cycle Time</option>
              <option value="records">Sort: Record Count</option>
            </select>
          </div>
        </div>
        <div class="table-wrap" style="max-height:300px;">
          <table class="data-table">
            <thead>
              <tr>
                <th>Machine ID</th>
                <th>Production Qty</th>
                <th>Avg Cycle Time</th>
                <th>Utilization</th>
                <th>Downtime</th>
                <th>Status</th>
                <th>Action</th>
              </tr>
            </thead>
            <tbody id="machine-inventory-tbody"></tbody>
          </table>
        </div>
      </div>

      <div class="grid-2">
        <div class="card">
          <div class="card-header">
            <h2 class="card-title">Machine Comparison (Production Output)</h2>
            <span class="badge badge-blue">Top ${Math.min(10, data.machines.length)}</span>
          </div>
          <div class="chart-box"><canvas id="chart-machines-compare"></canvas></div>
        </div>

        <div class="card" id="machine-detail-card">
          <div class="card-header">
            <h2 class="card-title" id="machine-detail-title">Machine Details — ${esc(selectedMachine)}</h2>
            <span class="badge badge-teal" id="machine-detail-badge">Historical Trend</span>
          </div>
          <div class="chart-box"><canvas id="chart-machine-history"></canvas></div>
        </div>
      </div>

      <div class="card" id="machine-records-card">
        <div class="card-header">
          <h2 class="card-title" id="machine-records-title">Recent Activity — ${esc(selectedMachine)}</h2>
          <span class="badge badge-muted">Sensor telemetry unavailable unless mapped</span>
        </div>
        <div id="machine-records-body"><p class="stat-sub">Loading machine records...</p></div>
      </div>
    `;

    const renderInventoryRows = () => {
      const q = (document.getElementById('machine-search')?.value || '').trim().toLowerCase();
      const sortBy = document.getElementById('machine-sort')?.value || 'output';
      const rows = data.machines
        .filter((m) => !q || m.machine_id.toLowerCase().includes(q))
        .slice()
        .sort((a, b) => {
          if (sortBy === 'utilization') return (b.utilization_pct ?? -1) - (a.utilization_pct ?? -1);
          if (sortBy === 'cycle') return (b.avg_cycle ?? -1) - (a.avg_cycle ?? -1);
          if (sortBy === 'records') return Number(b.records) - Number(a.records);
          return Number(b.total_output ?? 0) - Number(a.total_output ?? 0);
        });

      const tbody = document.getElementById('machine-inventory-tbody');
      tbody.innerHTML = rows.map((m) => `
        <tr class="${m.machine_id === state.selectedMachineId ? 'row-selected' : ''}">
          <td><strong>${esc(m.machine_id)}</strong><br><span style="font-size:11px;color:var(--text-muted);">${m.records} records</span></td>
          <td>${m.total_output !== null ? Number(m.total_output).toFixed(2) : '-'}</td>
          <td>${m.avg_cycle !== null ? Number(m.avg_cycle).toFixed(1) + ' s' : '-'}</td>
          <td>${m.utilization_pct !== null ? `<span class="util-bar"><span class="util-bar-fill" style="width:${Math.min(100, m.utilization_pct)}%"></span></span>${m.utilization_pct}%` : '<span style="color:var(--text-muted);">N/A</span>'}</td>
          <td>${m.total_downtime !== null ? (Number(m.total_downtime) / 60).toFixed(1) + ' min' : '-'}</td>
          <td><span class="badge badge-teal">${esc(m.last_status || 'Observed')}</span></td>
          <td><button class="btn btn-secondary btn-sm btn-inspect-machine" data-machine="${esc(m.machine_id)}">Inspect</button></td>
        </tr>
      `).join('');

      tbody.querySelectorAll('.btn-inspect-machine').forEach((btn) => {
        btn.addEventListener('click', () => {
          state.selectedMachineId = btn.dataset.machine;
          renderInventoryRows();
          loadMachineDetail(state.selectedMachineId);
        });
      });
    };

    const loadMachineDetail = async (machineId) => {
      document.getElementById('machine-detail-title').textContent = `Machine Details — ${machineId}`;
      document.getElementById('machine-records-title').textContent = `Recent Activity — ${machineId}`;
      const detail = await apiFetch('machine_detail', { params: { machineId, range: state.dateRange } });

      // Destroy previous history chart if any
      if (state.machineHistoryChart) {
        try { state.machineHistoryChart.destroy(); } catch {}
      }
      const histEl = document.getElementById('chart-machine-history');
      if (histEl && typeof window.Chart === 'function') {
        state.machineHistoryChart = new window.Chart(histEl.getContext('2d'), {
          type: 'line',
          data: {
            labels: detail.trends.map((t) => t.bucket),
            datasets: [{
              label: `${machineId} Output`,
              data: detail.trends.map((t) => Number(t.output_qty || 0)),
              borderColor: '#0d9488',
              backgroundColor: 'rgba(13,148,136,0.12)',
              fill: true,
              tension: 0.25
            }]
          },
          options: { responsive: true, maintainAspectRatio: false }
        });
        state.charts.push(state.machineHistoryChart);
      }

      const recBody = document.getElementById('machine-records-body');
      recBody.innerHTML = detail.recentRecords.length === 0
        ? '<p class="stat-sub">No recent records in this date window.</p>'
        : `
          <div class="table-wrap">
            <table class="data-table">
              <thead><tr><th>Row</th><th>Timestamp</th><th>Output</th><th>Good / Reject</th><th>Cycle (s)</th><th>Downtime (s)</th><th>Status</th></tr></thead>
              <tbody>
                ${detail.recentRecords.map((r) => `
                  <tr>
                    <td>${r.row_index}</td>
                    <td style="font-size:11px;">${esc(r.recorded_at || '-')}</td>
                    <td>${r.output_qty ?? '-'}</td>
                    <td>${r.good_qty ?? '-'} / ${r.reject_qty ?? '-'}</td>
                    <td>${r.cycle_time_sec ?? '-'}</td>
                    <td>${r.downtime_sec ?? '-'}</td>
                    <td>${esc(r.status_text || '-')}</td>
                  </tr>
                `).join('')}
              </tbody>
            </table>
          </div>
        `;
    };

    makeChart('chart-machines-compare', {
      type: 'bar',
      data: {
        labels: data.machines.slice(0, 10).map((m) => m.machine_id),
        datasets: [{
          label: 'Production Output',
          data: data.machines.slice(0, 10).map((m) => Number(m.total_output || 0)),
          backgroundColor: '#2563eb',
          borderRadius: 5
        }]
      },
      options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } } }
    });

    document.getElementById('machine-search')?.addEventListener('input', renderInventoryRows);
    document.getElementById('machine-sort')?.addEventListener('change', renderInventoryRows);

    renderInventoryRows();
    await loadMachineDetail(selectedMachine);
  }

  // ========================================================================
  // M3: Data Explorer & Data Quality
  // ========================================================================

  async function renderDataExplorerSection() {
    const bodyEl = document.getElementById('udvp-section-body');
    const f = state.explorerFilters;
    const data = await apiFetch('explorer_data', { params: f });

    bodyEl.innerHTML = `
      <div class="card" style="margin-bottom:16px;">
        <div class="card-header"><h2 class="card-title">Detected Field Coverage (${data.fieldInfo.totalValid} Valid Rows)</h2></div>
        <div style="display:flex;flex-wrap:wrap;gap:8px;">
          ${Object.entries(data.fieldInfo.counts).map(([k, cnt]) => `
            <span class="badge ${cnt > 0 ? 'badge-teal' : 'badge-muted'}">${esc(k)}: ${cnt}</span>
          `).join('')}
        </div>
      </div>

      <div class="card">
        <div class="card-header"><h2 class="card-title">Ingested Records (${data.total})</h2></div>
        <div class="filter-bar">
          <select class="form-select" id="exp-source" style="width:auto;height:34px;">
            <option value="0">All Data Sources</option>
            ${data.sources.map((s) => `<option value="${s.id}" ${Number(f.sourceId) === Number(s.id) ? 'selected' : ''}>${esc(s.original_filename)}</option>`).join('')}
          </select>
          <select class="form-select" id="exp-machine" style="width:auto;height:34px;">
            <option value="">All Machines</option>
            ${data.machines.map((m) => `<option value="${esc(m)}" ${f.machine === m ? 'selected' : ''}>${esc(m)}</option>`).join('')}
          </select>
          <select class="form-select" id="exp-valid" style="width:auto;height:34px;">
            <option value="all" ${f.valid === 'all' ? 'selected' : ''}>All Rows</option>
            <option value="valid" ${f.valid === 'valid' ? 'selected' : ''}>Valid Only</option>
            <option value="invalid" ${f.valid === 'invalid' ? 'selected' : ''}>Invalid Only</option>
          </select>
        </div>

        ${data.items.length === 0 ? '<div class="empty-state"><h3>No matching records</h3><p>Adjust filters or upload a file in Data Management.</p></div>' : `
          <div class="table-wrap">
            <table class="data-table">
              <thead><tr><th>ID</th><th>Source</th><th>Row</th><th>Machine</th><th>Timestamp</th><th>Output</th><th>Good/Reject</th><th>Cycle (s)</th><th>Valid</th></tr></thead>
              <tbody>
                ${data.items.map((r) => `
                  <tr>
                    <td>${r.id}</td>
                    <td style="font-size:11px;">${esc(r.original_filename || '')}</td>
                    <td>${r.row_index}</td>
                    <td>${esc(r.machine_id || '-')}</td>
                    <td style="font-size:11px;">${esc(r.recorded_at || '-')}</td>
                    <td>${r.output_qty ?? '-'}</td>
                    <td>${r.good_qty ?? '-'} / ${r.reject_qty ?? '-'}</td>
                    <td>${r.cycle_time_sec ?? '-'}</td>
                    <td><span class="badge ${Number(r.is_valid) === 1 ? 'badge-success' : 'badge-danger'}">${Number(r.is_valid) === 1 ? 'Valid' : 'Error'}</span></td>
                  </tr>
                `).join('')}
              </tbody>
            </table>
          </div>
          <div style="display:flex;justify-content:space-between;align-items:center;margin-top:12px;">
            <span style="font-size:12px;color:var(--text-muted);">Page ${data.page} of ${data.pages}</span>
            <div style="display:flex;gap:8px;">
              <button class="btn btn-secondary btn-sm" id="exp-prev" ${data.page <= 1 ? 'disabled' : ''}>Previous</button>
              <button class="btn btn-secondary btn-sm" id="exp-next" ${data.page >= data.pages ? 'disabled' : ''}>Next</button>
            </div>
          </div>
        `}
      </div>
    `;

    document.getElementById('exp-source')?.addEventListener('change', (e) => { state.explorerFilters.sourceId = Number(e.target.value); state.explorerFilters.page = 1; renderDataExplorerSection(); });
    document.getElementById('exp-machine')?.addEventListener('change', (e) => { state.explorerFilters.machine = e.target.value; state.explorerFilters.page = 1; renderDataExplorerSection(); });
    document.getElementById('exp-valid')?.addEventListener('change', (e) => { state.explorerFilters.valid = e.target.value; state.explorerFilters.page = 1; renderDataExplorerSection(); });
    document.getElementById('exp-prev')?.addEventListener('click', () => { state.explorerFilters.page--; renderDataExplorerSection(); });
    document.getElementById('exp-next')?.addEventListener('click', () => { state.explorerFilters.page++; renderDataExplorerSection(); });
  }

  async function renderDataQualitySection() {
    const bodyEl = document.getElementById('udvp-section-body');
    const data = await apiFetch('quality_summary');
    const t = data.totals;
    const passRate = Number(t.total_rows) > 0 ? ((Number(t.valid_rows) / Number(t.total_rows)) * 100).toFixed(1) : '0.0';

    bodyEl.innerHTML = `
      <div class="grid-4">
        <div class="card"><div class="stat-label">Total Processed Rows</div><div class="stat-value">${t.total_rows}</div></div>
        <div class="card"><div class="stat-label">Valid Rows</div><div class="stat-value" style="color:var(--success);">${t.valid_rows}</div></div>
        <div class="card"><div class="stat-label">Rejected / Error Rows</div><div class="stat-value" style="color:var(--danger);">${t.error_rows}</div></div>
        <div class="card"><div class="stat-label">Validation Pass Rate</div><div class="stat-value">${passRate}%</div></div>
      </div>

      <div class="card">
        <div class="card-header"><h2 class="card-title">Row-Level Validation Errors (Recent 100)</h2></div>
        ${data.recentErrors.length === 0 ? '<div class="alert alert-info">Zero validation errors recorded in this workspace.</div>' : `
          <div class="table-wrap">
            <table class="data-table">
              <thead><tr><th>File</th><th>Row</th><th>Field</th><th>Code</th><th>Message</th><th>Raw Value</th></tr></thead>
              <tbody>
                ${data.recentErrors.map((e) => `
                  <tr>
                    <td>${esc(e.original_filename)}</td>
                    <td>${e.row_index}</td>
                    <td><code>${esc(e.field_name)}</code></td>
                    <td><span class="badge badge-danger">${esc(e.error_code)}</span></td>
                    <td>${esc(e.error_message)}</td>
                    <td style="color:var(--text-muted);">${esc(e.raw_value ?? '')}</td>
                  </tr>
                `).join('')}
              </tbody>
            </table>
          </div>
        `}
      </div>
    `;
  }

  // ========================================================================
  // M4: KPI Discovery & KPI Management
  // ========================================================================

  async function renderKpiDiscoverySection() {
    const bodyEl = document.getElementById('udvp-section-body');
    const data = await apiFetch('kpi_discovery');
    const allItems = [...(data.masterKpis || []), ...(data.kpis || [])];
    const groups = ['Product / Master-Data Analytics', 'Operational KPIs', 'Quality KPIs', 'Machine Health & Reliability'];
    const dsClass = data.intelligence?.datasetClass;

    bodyEl.innerHTML = `
      <div class="intel-banner">
        <div>
          <span class="badge badge-teal">${esc(dsClass?.label || 'Unknown')}</span>
          <span style="font-size:12px;color:var(--text-secondary);margin-left:8px;">
            ${esc((dsClass?.reasons || []).join(' '))}
          </span>
        </div>
        <span class="badge badge-blue">${data.fieldInfo.available.length} canonical fields mapped</span>
      </div>

      ${groups.map((grp) => {
        const list = allItems.filter((k) => k.group === grp);
        if (!list.length) return '';
        return `
          <div class="card" style="margin-bottom:16px;">
            <div class="card-header"><h2 class="card-title">${esc(grp)} (${list.length})</h2></div>
            <div class="table-wrap">
              <table class="data-table">
                <thead><tr><th>KPI &amp; Business Meaning</th><th>Availability</th><th>Formula</th><th>Required / Missing</th><th>Recommended Chart</th><th>Action</th></tr></thead>
                <tbody>
                  ${list.map((k) => {
                    const badge = k.classification === 'available'
                      ? '<span class="badge badge-success">Available</span>'
                      : (k.classification === 'requires_config' ? '<span class="badge badge-warning">Requires Config</span>' : '<span class="badge badge-muted">Not Available</span>');
                    const isMaster = k.category === 'master_data';
                    return `
                      <tr>
                        <td style="min-width:210px;">
                          <strong>${esc(k.name)}</strong><br>
                          <span style="font-size:11.5px;color:var(--text-secondary);">${esc(k.businessMeaning || k.description)}</span><br>
                          <span style="font-size:11px;color:var(--text-muted);">Why useful: ${esc(k.whyUseful || '')}</span>
                        </td>
                        <td>${badge}</td>
                        <td><span class="formula-code">${esc(k.formula)}</span></td>
                        <td style="font-size:12px;">
                          <div>Req: ${esc(k.required.join(', '))}</div>
                          ${k.missing.length ? `<div style="color:var(--danger);">Missing: ${esc(k.missing.join(', '))}</div>` : ''}
                        </td>
                        <td style="font-size:11px;">${esc((k.charts || []).join(', '))}</td>
                        <td>
                          ${isMaster ? '<span class="badge badge-teal">Built-in</span>' : `
                            <button class="btn ${k.isEnabled ? 'btn-secondary' : 'btn-primary'} btn-sm btn-toggle-kpi"
                                    data-key="${esc(k.key)}" data-enable="${k.isEnabled ? '0' : '1'}"
                                    ${k.classification !== 'available' ? 'disabled title="Required fields missing"' : ''}>
                              ${k.isEnabled ? 'Disable' : 'Enable KPI'}
                            </button>
                          `}
                        </td>
                      </tr>
                    `;
                  }).join('')}
                </tbody>
              </table>
            </div>
          </div>
        `;
      }).join('')}
    `;

    document.querySelectorAll('.btn-toggle-kpi').forEach((btn) => {
      btn.addEventListener('click', async () => {
        try {
          await apiFetch('toggle_kpi', { method: 'POST', json: { kpiKey: btn.dataset.key, enable: btn.dataset.enable === '1' } });
          toast('KPI configuration updated.', 'success');
          renderKpiDiscoverySection();
        } catch (err) {
          toast(err.message, 'error');
        }
      });
    });
  }

  async function renderKpiManagementSection() {
    const bodyEl = document.getElementById('udvp-section-body');
    const data = await apiFetch('kpi_management_data');
    const enabledCount = data.kpis.filter((k) => k.isEnabled).length;
    const availSet = new Set(data.availableFields || []);
    const universalList = data.universalFields || [];
    const universalSet = new Set(universalList.map((u) => 'raw:' + u.name));
    const fieldChoices = [
      'output_qty', 'target_qty', 'good_qty', 'reject_qty',
      'cycle_time_sec', 'downtime_sec', 'machine_id', 'recorded_at'
    ];
    const isFieldAvailable = (val) => availSet.has(val) || universalSet.has(val);

    bodyEl.innerHTML = `
      <div class="kpi-mgmt-grid">
        <div class="card">
          <div class="card-header">
            <h2 class="card-title">KPI Definitions (${data.kpis.length} total, ${enabledCount} active)</h2>
            <button class="btn btn-secondary btn-sm" id="btn-go-discover">Open KPI Discovery</button>
          </div>
          <div class="filter-bar">
            <input class="form-control" id="km-search" type="search" placeholder="Search KPI or formula..." style="width:190px;height:32px;">
            <select class="form-select" id="km-filter-cat" style="width:auto;height:32px;">
              <option value="all">All Categories</option>
              <option value="production">Production</option>
              <option value="efficiency">Efficiency</option>
              <option value="quality">Quality</option>
              <option value="machines">Machines</option>
              <option value="reliability">Reliability</option>
            </select>
            <select class="form-select" id="km-filter-avail" style="width:auto;height:32px;">
              <option value="all">All Availability</option>
              <option value="available">Available Only</option>
              <option value="active">Active Only</option>
              <option value="unavailable">Unavailable Only</option>
            </select>
          </div>
          <div class="table-wrap">
            <table class="data-table">
              <thead>
                <tr>
                  <th>KPI &amp; Formula</th>
                  <th>Unit / Agg</th>
                  <th>Availability</th>
                  <th>Status</th>
                  <th style="text-align:right;">Actions</th>
                </tr>
              </thead>
              <tbody id="km-table-body"></tbody>
            </table>
          </div>
        </div>

        <div class="card">
          <div class="card-header">
            <h2 class="card-title" id="km-form-title">Guided KPI Configuration</h2>
            <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
              <div class="mode-tabs" role="tablist" aria-label="KPI Editor Mode">
                <button type="button" class="mode-tab active" data-km-mode="visual">Visual</button>
                <button type="button" class="mode-tab" data-km-mode="json">JSON</button>
                <button type="button" class="mode-tab" data-km-mode="xml">XML</button>
              </div>
              <button class="btn btn-ghost btn-sm" id="btn-km-reset">New KPI</button>
            </div>
          </div>
          <div id="km-val-msg" class="alert alert-error" style="display:none;"></div>
          <form id="km-form">
            <input type="hidden" id="km-key" value="">
            <div id="km-pane-visual">
              <div class="km-section-label">A. KPI Identity</div>
              <div style="display:grid;grid-template-columns:1.3fr 1fr;gap:10px;">
                <div class="form-group">
                  <label class="form-label" for="km-name">KPI Name</label>
                  <input class="form-control" id="km-name" placeholder="e.g. Unique Part Count">
                </div>
                <div class="form-group">
                  <label class="form-label" for="km-category">Category</label>
                  <select class="form-select" id="km-category">
                    <option value="production">Production</option>
                    <option value="efficiency">Efficiency</option>
                    <option value="quality">Quality</option>
                    <option value="machines">Machines</option>
                    <option value="reliability">Reliability</option>
                  </select>
                </div>
              </div>

              <div class="km-section-label">B. Data Field &amp; C. Aggregation</div>
              <div style="display:grid;grid-template-columns:1.25fr 1fr;gap:10px;">
                <div class="form-group">
                  <label class="form-label" for="km-field">Data Field</label>
                  <select class="form-select" id="km-field">
                    <optgroup label="Uploaded Dataset Fields (Universal)">
                      ${universalList.length ? universalList.map((u) => `
                        <option value="raw:${esc(u.name)}" data-ftype="${esc(u.type)}">${esc(u.name)} (${esc(u.type)} — Available)</option>
                      `).join('') : '<option value="" disabled>No uploaded columns yet</option>'}
                    </optgroup>
                    <optgroup label="Canonical Industrial Fields">
                      ${fieldChoices.map((f) => `
                        <option value="${esc(f)}" data-ftype="${(f === 'machine_id' || f === 'recorded_at') ? 'string' : 'decimal'}">${esc(f)} ${availSet.has(f) ? '(Available)' : '(No data)'}</option>
                      `).join('')}
                    </optgroup>
                  </select>
                </div>
                <div class="form-group">
                  <label class="form-label" for="km-agg">Aggregation</label>
                  <select class="form-select" id="km-agg">
                    <option value="COUNT">COUNT</option>
                    <option value="COUNT_DISTINCT">COUNT DISTINCT</option>
                    <option value="SUM">SUM</option>
                    <option value="AVG">AVG</option>
                    <option value="MIN">MIN</option>
                    <option value="MAX">MAX</option>
                  </select>
                </div>
              </div>

              <div class="km-section-label">D. Unit &amp; Target</div>
              <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
                <div class="form-group">
                  <label class="form-label" for="km-unit">Output Unit</label>
                  <select class="form-select" id="km-unit">
                    <option value="units">units</option>
                    <option value="items">items</option>
                    <option value="records">records</option>
                    <option value="units/hr">units/hr</option>
                    <option value="%">%</option>
                    <option value="sec">sec</option>
                    <option value="min">min</option>
                  </select>
                </div>
                <div class="form-group">
                  <label class="form-label" for="km-target">Target Threshold</label>
                  <input class="form-control" id="km-target" type="number" step="any" placeholder="Optional">
                </div>
              </div>

              <div class="km-section-label">E. Formula Preview &amp; Live Sample</div>
              <div class="km-preview-card" style="margin-bottom:14px;">
                <div class="km-preview-row">
                  <span>Formula: <code id="km-formula-preview" style="font-family:var(--font-mono);font-weight:700;">COUNT(Part_code)</code></span>
                  <span>Unit: <strong id="km-prev-unit">units</strong></span>
                </div>
                <div class="km-preview-row">
                  <span>Required Field: <strong id="km-prev-req">Part_code</strong></span>
                  <span id="km-prev-status" class="badge badge-success">Valid</span>
                </div>
                <div style="color:var(--text-secondary);" id="km-prev-meaning">Counts non-empty values of Part_code.</div>
                <div style="font-weight:600;color:var(--teal-hover);" id="km-prev-sample">Sample calculation: loading...</div>
                <input type="hidden" id="km-formula" value="COUNT(Part_code)">
              </div>

              <div class="km-section-label">F. Description &amp; G. Activation</div>
              <div class="form-group">
                <label class="form-label" for="km-desc">Business Meaning / Tooltip Note</label>
                <input class="form-control" id="km-desc" placeholder="Short explanation shown on KPI cards">
              </div>
              <div class="form-group" style="display:flex;align-items:center;gap:8px;">
                <input type="checkbox" id="km-enabled">
                <label for="km-enabled" style="font-size:13px;font-weight:600;margin:0;">Enable KPI for active workspace</label>
              </div>
            </div>

            <div id="km-pane-json" style="display:none;">
              <div class="form-group">
                <label class="form-label" for="km-json-editor">KPI Definition (JSON)</label>
                <textarea class="code-editor" id="km-json-editor" spellcheck="false"></textarea>
                <div class="form-hint">Switching tabs preserves edits automatically. Click Save to persist.</div>
              </div>
              <div style="display:flex;gap:8px;margin-bottom:12px;">
                <button type="button" class="btn btn-secondary btn-sm" id="btn-apply-json">Sync JSON to Visual</button>
              </div>
            </div>

            <div id="km-pane-xml" style="display:none;">
              <div class="form-group">
                <label class="form-label" for="km-xml-editor">KPI Definition (XML)</label>
                <textarea class="code-editor" id="km-xml-editor" spellcheck="false"></textarea>
                <div class="form-hint">Switching tabs preserves edits automatically (DTD/ENTITY blocked).</div>
              </div>
              <div style="display:flex;gap:8px;margin-bottom:12px;">
                <button type="button" class="btn btn-secondary btn-sm" id="btn-apply-xml">Sync XML to Visual</button>
              </div>
            </div>

            <button class="btn btn-primary btn-block" type="submit" id="km-save-btn">Save KPI Configuration</button>
          </form>
        </div>
      </div>

      <div class="card">
        <div class="card-header"><h2 class="card-title">KPI Configuration &amp; Version History</h2></div>
        ${data.history.length === 0 ? '<p class="stat-sub">No KPI configuration changes recorded yet.</p>' : `
          <div class="table-wrap">
            <table class="data-table">
              <thead><tr><th>Timestamp</th><th>User</th><th>Action</th><th>KPI Key</th><th>Details</th></tr></thead>
              <tbody>
                ${data.history.map((h) => `
                  <tr>
                    <td style="font-size:11px;">${esc(h.created_at)}</td>
                    <td>${esc(h.username || 'system')}</td>
                    <td><code>${esc(h.action)}</code></td>
                    <td><code>${esc(h.entity_id || '')}</code></td>
                    <td style="font-size:11px;color:var(--text-muted);">${esc(h.details_json || '')}</td>
                  </tr>
                `).join('')}
              </tbody>
            </table>
          </div>
        `}
      </div>
    `;

    const renderKpiRows = () => {
      const q = (document.getElementById('km-search')?.value || '').trim().toLowerCase();
      const cat = document.getElementById('km-filter-cat')?.value || 'all';
      const availFilter = document.getElementById('km-filter-avail')?.value || 'all';

      const rows = data.kpis.filter((k) => {
        if (q && !k.name.toLowerCase().includes(q) && !k.formula.toLowerCase().includes(q)) return false;
        if (cat !== 'all' && k.category !== cat) return false;
        const canEnable = (k.missing || []).length === 0;
        if (availFilter === 'available' && !canEnable) return false;
        if (availFilter === 'active' && !k.isEnabled) return false;
        if (availFilter === 'unavailable' && canEnable) return false;
        return true;
      });

      const tbody = document.getElementById('km-table-body');
      tbody.innerHTML = rows.length ? rows.map((k) => {
        const missingList = k.missing || [];
        const canEnable = missingList.length === 0;
        const isLong = (k.formula || '').length > 38;
        const formulaHtml = isLong
          ? `<details class="formula-details"><summary>View formula</summary><span class="formula-code">${esc(k.formula)}</span></details>`
          : `<span class="formula-code">${esc(k.formula)}</span>`;
        return `
          <tr class="${!canEnable ? 'kpi-row-unavailable' : ''}">
            <td>
              <strong>${esc(k.name)}</strong><br>
              ${formulaHtml}
            </td>
            <td>
              ${esc(k.unit || '-')} &middot; <strong>${esc(k.aggregation)}</strong>
              ${k.target !== null ? `<br><span style="font-size:11px;color:var(--text-muted);">Target: ${k.target}</span>` : ''}
            </td>
            <td>
              <span class="badge ${canEnable ? 'badge-success' : (k.classification === 'requires_config' ? 'badge-warning' : 'badge-muted')}">
                ${canEnable ? 'Available' : (k.classification === 'requires_config' ? 'Requires Config' : 'Unavailable')}
              </span>
              ${missingList.length ? `<div style="font-size:11px;color:var(--danger);margin-top:4px;">Missing: ${esc(missingList.join(', '))}</div>` : ''}
            </td>
            <td><span class="badge ${k.isEnabled ? 'badge-teal' : 'badge-muted'}">${k.isEnabled ? 'Active' : 'Disabled'}</span></td>
            <td style="white-space:nowrap;text-align:right;">
              <button class="btn btn-secondary btn-sm btn-edit-kpi" data-key="${esc(k.key)}">Edit</button>
              ${canEnable || k.isEnabled
                ? `<button class="btn ${k.isEnabled ? 'btn-secondary' : 'btn-primary'} btn-sm btn-toggle-km" data-key="${esc(k.key)}" data-enable="${k.isEnabled ? '0' : '1'}">${k.isEnabled ? 'Disable' : 'Enable'}</button>`
                : `<button class="btn btn-secondary btn-sm" disabled title="Cannot activate: missing ${esc(missingList.join(', '))}">Unavailable</button>`}
            </td>
          </tr>
        `;
      }).join('') : '<tr><td colspan="5" style="text-align:center;color:var(--text-muted);padding:20px;">No KPIs match the selected filters.</td></tr>';

      tbody.querySelectorAll('.btn-edit-kpi').forEach((btn) => {
        btn.addEventListener('click', () => {
          const k = data.kpis.find((item) => item.key === btn.dataset.key);
          if (!k) return;
          document.getElementById('km-form-title').textContent = `Edit KPI — ${k.name}`;
          applyObjToVisual({
            kpiKey: k.key,
            name: k.name,
            field: k.field,
            category: k.category || 'production',
            aggregation: k.aggregation || 'SUM',
            unit: k.unit || 'units',
            target: k.target ?? '',
            description: k.description || '',
            isEnabled: !!k.isEnabled
          });
          syncCodeEditorsFromVisual();
        });
      });

      tbody.querySelectorAll('.btn-toggle-km').forEach((btn) => {
        btn.addEventListener('click', async () => {
          try {
            await apiFetch('toggle_kpi', { method: 'POST', json: { kpiKey: btn.dataset.key, enable: btn.dataset.enable === '1' } });
            toast('KPI status updated.', 'success');
            renderKpiManagementSection();
          } catch (err) {
            toast(err.message, 'error');
          }
        });
      });
    };

    const syncFormulaPreview = async () => {
      const fldSel = document.getElementById('km-field');
      const aggSel = document.getElementById('km-agg');
      const unitSel = document.getElementById('km-unit');
      const descInp = document.getElementById('km-desc');
      const fld = fldSel.value;
      const ftype = fldSel.selectedOptions[0]?.dataset?.ftype || 'string';
      const isNumeric = ftype === 'integer' || ftype === 'decimal';

      Array.from(aggSel.options).forEach((opt) => {
        if (opt.value !== 'COUNT' && opt.value !== 'COUNT_DISTINCT') {
          opt.disabled = !isNumeric;
        }
      });
      if (!isNumeric && aggSel.value !== 'COUNT' && aggSel.value !== 'COUNT_DISTINCT') {
        aggSel.value = 'COUNT';
      }

      const agg = aggSel.value;
      const displayFld = fld.startsWith('raw:') ? fld.slice(4) : fld;
      const expr = agg === 'COUNT_DISTINCT' ? `COUNT(DISTINCT ${displayFld})` : `${agg}(${displayFld})`;
      document.getElementById('km-formula-preview').textContent = expr;
      document.getElementById('km-formula').value = expr;
      document.getElementById('km-prev-unit').textContent = unitSel.value;
      document.getElementById('km-prev-req').textContent = displayFld || 'None';
      document.getElementById('km-prev-meaning').textContent = descInp.value.trim()
        || (agg === 'COUNT_DISTINCT'
            ? `Counts unique non-empty values of ${displayFld}.`
            : `Computes ${agg} across non-empty values of ${displayFld}.`);

      const enBox = document.getElementById('km-enabled');
      const valBox = document.getElementById('km-val-msg');
      const statusPill = document.getElementById('km-prev-status');
      const sampleEl = document.getElementById('km-prev-sample');

      if (!isFieldAvailable(fld)) {
        enBox.checked = false;
        enBox.disabled = true;
        statusPill.className = 'badge badge-danger';
        statusPill.textContent = 'Missing Data';
        sampleEl.textContent = `Sample calculation unavailable — "${displayFld}" has no mapped data.`;
        valBox.textContent = `Field "${displayFld}" has no mapped data in this workspace. Save as disabled draft or map "${displayFld}" in Data Management.`;
        valBox.style.display = 'block';
      } else {
        enBox.disabled = false;
        statusPill.className = 'badge badge-success';
        statusPill.textContent = 'Valid & Ready';
        valBox.style.display = 'none';
        sampleEl.textContent = 'Calculating sample...';
        try {
          const prev = await apiFetch('preview_kpi', { params: { field: fld, agg } });
          sampleEl.textContent = prev.valid
            ? `Live Sample: ${prev.sampleValue} ${unitSel.value} (from ${prev.rowCount} validated rows)`
            : `Sample unavailable: ${prev.reason}`;
        } catch {
          sampleEl.textContent = 'Sample preview unavailable.';
        }
      }
    };

    let activeKmMode = 'visual';

    const readVisualObj = () => ({
      kpiKey: document.getElementById('km-key').value,
      name: document.getElementById('km-name').value.trim() || 'Untitled KPI',
      field: document.getElementById('km-field').value,
      aggregation: document.getElementById('km-agg').value,
      formula: document.getElementById('km-formula').value,
      unit: document.getElementById('km-unit').value,
      category: document.getElementById('km-category').value,
      target: document.getElementById('km-target').value,
      description: document.getElementById('km-desc').value.trim(),
      isEnabled: document.getElementById('km-enabled').checked
    });

    const escXml = (s) => String(s ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');

    const syncCodeEditorsFromVisual = () => {
      const obj = readVisualObj();
      document.getElementById('km-json-editor').value = JSON.stringify(obj, null, 2);
      document.getElementById('km-xml-editor').value =
`<kpi>
  <key>${escXml(obj.kpiKey)}</key>
  <name>${escXml(obj.name)}</name>
  <field>${escXml(obj.field)}</field>
  <aggregation>${escXml(obj.aggregation)}</aggregation>
  <formula>${escXml(obj.formula)}</formula>
  <unit>${escXml(obj.unit)}</unit>
  <category>${escXml(obj.category)}</category>
  <target>${escXml(obj.target)}</target>
  <description>${escXml(obj.description)}</description>
  <enabled>${obj.isEnabled ? 'true' : 'false'}</enabled>
</kpi>`;
    };

    const applyObjToVisual = (obj) => {
      if (obj.kpiKey !== undefined) document.getElementById('km-key').value = obj.kpiKey;
      if (obj.name !== undefined) document.getElementById('km-name').value = obj.name;
      if (obj.field) document.getElementById('km-field').value = obj.field;
      if (obj.aggregation) document.getElementById('km-agg').value = obj.aggregation;
      if (obj.unit) document.getElementById('km-unit').value = obj.unit;
      if (obj.category) document.getElementById('km-category').value = obj.category;
      if (obj.target !== undefined) document.getElementById('km-target').value = obj.target;
      if (obj.description !== undefined) document.getElementById('km-desc').value = obj.description;
      syncFormulaPreview();
      if (!document.getElementById('km-enabled').disabled && obj.isEnabled !== undefined) {
        document.getElementById('km-enabled').checked = !!obj.isEnabled;
      }
    };

    const setKmMode = (mode) => {
      if (activeKmMode === 'visual' && mode !== 'visual') {
        syncCodeEditorsFromVisual();
      } else if (activeKmMode === 'json' && mode !== 'json') {
        try {
          applyObjToVisual(JSON.parse(document.getElementById('km-json-editor').value));
          if (mode === 'xml') syncCodeEditorsFromVisual();
        } catch {}
      } else if (activeKmMode === 'xml' && mode !== 'xml') {
        try {
          const doc = new DOMParser().parseFromString(document.getElementById('km-xml-editor').value, 'application/xml');
          if (!doc.querySelector('parsererror')) {
            const tag = (n) => doc.querySelector(n)?.textContent ?? '';
            applyObjToVisual({
              kpiKey: tag('key'), name: tag('name'), field: tag('field'),
              aggregation: tag('aggregation'), unit: tag('unit'), category: tag('category'),
              target: tag('target'), description: tag('description'),
              isEnabled: tag('enabled').toLowerCase() === 'true'
            });
            if (mode === 'json') syncCodeEditorsFromVisual();
          }
        } catch {}
      }
      activeKmMode = mode;
      document.querySelectorAll('[data-km-mode]').forEach((b) => b.classList.toggle('active', b.dataset.kmMode === mode));
      document.getElementById('km-pane-visual').style.display = mode === 'visual' ? 'block' : 'none';
      document.getElementById('km-pane-json').style.display = mode === 'json' ? 'block' : 'none';
      document.getElementById('km-pane-xml').style.display = mode === 'xml' ? 'block' : 'none';
    };

    document.querySelectorAll('[data-km-mode]').forEach((btn) => {
      btn.addEventListener('click', () => setKmMode(btn.dataset.kmMode));
    });

    document.getElementById('btn-apply-json')?.addEventListener('click', () => {
      try {
        const obj = JSON.parse(document.getElementById('km-json-editor').value);
        applyObjToVisual(obj);
        setKmMode('visual');
        toast('JSON applied to Visual editor.', 'success');
      } catch {
        toast('Invalid JSON syntax.', 'error');
      }
    });

    document.getElementById('btn-apply-xml')?.addEventListener('click', () => {
      try {
        const doc = new DOMParser().parseFromString(document.getElementById('km-xml-editor').value, 'application/xml');
        if (doc.querySelector('parsererror')) {
          toast('Invalid XML syntax.', 'error');
          return;
        }
        const tag = (n) => doc.querySelector(n)?.textContent ?? '';
        applyObjToVisual({
          kpiKey: tag('key'),
          name: tag('name'),
          field: tag('field'),
          aggregation: tag('aggregation'),
          unit: tag('unit'),
          category: tag('category'),
          target: tag('target'),
          description: tag('description'),
          isEnabled: tag('enabled').toLowerCase() === 'true'
        });
        setKmMode('visual');
        toast('XML applied to Visual editor.', 'success');
      } catch {
        toast('Failed to parse XML.', 'error');
      }
    });

    document.getElementById('km-field')?.addEventListener('change', syncFormulaPreview);
    document.getElementById('km-agg')?.addEventListener('change', syncFormulaPreview);
    document.getElementById('km-unit')?.addEventListener('change', syncFormulaPreview);
    document.getElementById('km-desc')?.addEventListener('input', syncFormulaPreview);
    document.getElementById('km-search')?.addEventListener('input', renderKpiRows);
    document.getElementById('km-filter-cat')?.addEventListener('change', renderKpiRows);
    document.getElementById('km-filter-avail')?.addEventListener('change', renderKpiRows);
    renderKpiRows();
    syncFormulaPreview();
    syncCodeEditorsFromVisual();

    document.getElementById('btn-go-discover')?.addEventListener('click', () => navigate('kpi-discovery'));

    document.getElementById('btn-km-reset')?.addEventListener('click', () => {
      document.getElementById('km-form-title').textContent = 'Guided KPI Configuration';
      document.getElementById('km-key').value = '';
      document.getElementById('km-form').reset();
      syncFormulaPreview();
      syncCodeEditorsFromVisual();
    });

    document.getElementById('km-form')?.addEventListener('submit', async (e) => {
      e.preventDefault();
      try {
        let payload;
        if (activeKmMode === 'xml') {
          payload = { mode: 'xml', xmlPayload: document.getElementById('km-xml-editor').value };
        } else if (activeKmMode === 'json') {
          payload = { mode: 'json', jsonPayload: document.getElementById('km-json-editor').value };
        } else {
          const nameVal = document.getElementById('km-name').value.trim();
          if (!nameVal) {
            toast('KPI Name is required.', 'error');
            return;
          }
          payload = { mode: 'visual', ...readVisualObj(), name: nameVal };
        }
        await apiFetch('save_kpi', { method: 'POST', json: payload });
        toast(`KPI saved (${activeKmMode.toUpperCase()} mode).`, 'success');
        renderKpiManagementSection();
      } catch (err) {
        toast(err.message, 'error');
      }
    });
  }

  // ========================================================================
  // M6: Dashboard Builder & Reports
  // ========================================================================

  async function renderDashboardsSection() {
    const bodyEl = document.getElementById('udvp-section-body');
    const [listData, analytics] = await Promise.all([
      apiFetch('dashboards_list'),
      apiFetch('dashboard_analytics', { params: { range: state.dateRange } })
    ]);

    if (!state.builderDraft) {
      state.builderDraft = {
        id: 0,
        title: 'Plant Shift Dashboard',
        description: 'Custom operational view',
        widgets: [
          { id: 'w1', title: 'Production Trend', type: 'line', metric: 'total_production' },
          { id: 'w2', title: 'Machine Output', type: 'bar', metric: 'machine_comparison' }
        ]
      };
    }

    const d = state.builderDraft;
    const isWidgetCompatible = (w) => {
      if (w.metric === 'category_breakdown') return !!analytics.universalBreakdown;
      if (w.metric === 'machine_comparison') return analytics.machines.length > 0;
      return analytics.trends.length > 0;
    };
    const incompatibleCount = d.widgets.filter((w) => !isWidgetCompatible(w)).length;
    const dsLabel = analytics.intelligence?.datasetClass?.label || 'Unknown Dataset';

    bodyEl.innerHTML = `
      <div class="intel-banner">
        <div>
          <span class="badge badge-teal">${esc(dsLabel)}</span>
          <span style="font-size:12px;color:var(--text-secondary);margin-left:8px;">
            ${incompatibleCount === 0
              ? 'All widgets in this draft are compatible with the active dataset.'
              : `${incompatibleCount} widget(s) require fields not present in the active dataset. Publish is blocked until resolved (you can still Save Draft).`}
          </span>
        </div>
        ${analytics.universalBreakdown ? `<span class="badge badge-blue">Recommended: Category Breakdown (${esc(analytics.universalBreakdown.field)})</span>` : ''}
      </div>

      <div class="grid-2">
        <div class="card">
          <div class="card-header"><h2 class="card-title">Saved Dashboards (${listData.items.length})</h2></div>
          ${listData.items.length === 0 ? '<p class="stat-sub">No saved dashboards yet.</p>' : `
            <div class="table-wrap">
              <table class="data-table">
                <thead><tr><th>Title</th><th>Status</th><th>Author</th><th>Action</th></tr></thead>
                <tbody>
                  ${listData.items.map((item) => `
                    <tr>
                      <td><strong>${esc(item.title)}</strong><br><span style="font-size:11px;color:var(--text-muted);">${esc(item.description)}</span></td>
                      <td><span class="badge ${item.status === 'published' ? 'badge-success' : 'badge-warning'}">${esc(item.status)}</span></td>
                      <td>${esc(item.author || 'system')}</td>
                      <td><button class="btn btn-secondary btn-sm btn-load-dash" data-id="${item.id}">Load</button></td>
                    </tr>
                  `).join('')}
                </tbody>
              </table>
            </div>
          `}
        </div>

        ${listData.canEdit ? `
          <div class="card">
            <div class="card-header">
              <h2 class="card-title">Dashboard Builder</h2>
              <button class="btn btn-ghost btn-sm" id="btn-new-dash">New Blank</button>
            </div>
            <div class="form-group">
              <label class="form-label">Dashboard Title</label>
              <input class="form-control" id="db-title" value="${esc(d.title)}">
            </div>
            <div id="db-widgets">
              ${d.widgets.map((w, idx) => `
                <div class="builder-widget">
                  <div class="builder-widget-head">
                    <input class="form-control db-w-title" data-idx="${idx}" value="${esc(w.title)}" style="height:30px;font-size:12px;font-weight:600;max-width:220px;">
                    <div style="display:flex;gap:6px;">
                      <button class="btn btn-secondary btn-sm btn-w-up" data-idx="${idx}" ${idx === 0 ? 'disabled' : ''}>Up</button>
                      <button class="btn btn-secondary btn-sm btn-w-del" data-idx="${idx}">Remove</button>
                    </div>
                  </div>
                  <div style="display:flex;gap:8px;flex-wrap:wrap;">
                    <select class="form-select db-w-type" data-idx="${idx}" style="width:auto;height:30px;font-size:12px;">
                      <option value="line" ${w.type === 'line' ? 'selected' : ''}>Line Chart</option>
                      <option value="bar" ${w.type === 'bar' ? 'selected' : ''}>Bar Chart</option>
                      <option value="doughnut" ${w.type === 'doughnut' ? 'selected' : ''}>Doughnut Chart</option>
                    </select>
                    <select class="form-select db-w-metric" data-idx="${idx}" style="width:auto;height:30px;font-size:12px;">
                      <option value="total_production" ${w.metric === 'total_production' ? 'selected' : ''}>Production Output (requires timestamp)</option>
                      <option value="machine_comparison" ${w.metric === 'machine_comparison' ? 'selected' : ''}>Machine Comparison (requires machine_id)</option>
                      <option value="avg_cycle_time" ${w.metric === 'avg_cycle_time' ? 'selected' : ''}>Average Cycle Time (requires timestamp)</option>
                      <option value="downtime_total" ${w.metric === 'downtime_total' ? 'selected' : ''}>Downtime (requires timestamp)</option>
                      <option value="category_breakdown" ${w.metric === 'category_breakdown' ? 'selected' : ''}>Category Breakdown (Universal)</option>
                    </select>
                  </div>
                </div>
              `).join('')}
            </div>
            <div style="display:flex;flex-wrap:wrap;gap:8px;margin-top:12px;">
              <button class="btn btn-secondary btn-sm" id="btn-add-widget">+ Add Widget</button>
              <button class="btn btn-secondary btn-sm" id="btn-save-draft">Save Draft</button>
              <button class="btn btn-primary btn-sm" id="btn-publish-dash" ${incompatibleCount > 0 ? 'disabled title="Resolve incompatible widgets before publishing"' : ''}>Publish Dashboard</button>
            </div>
          </div>
        ` : ''}
      </div>

      <div class="card">
        <div class="card-header"><h2 class="card-title">Live Dashboard Preview — ${esc(d.title)}</h2></div>
        ${analytics.recordCount === 0 ? '<p class="stat-sub">Upload data in Data Management to preview live charts.</p>' : `
          <div class="grid-2">
            ${d.widgets.map((w, i) => {
              const isMachine = w.metric === 'machine_comparison';
              const isUniversal = w.metric === 'category_breakdown';
              const hasSeries = isUniversal
                ? !!analytics.universalBreakdown
                : (isMachine ? analytics.machines.length > 0 : analytics.trends.length > 0);
              return `
                <div class="card">
                  <div class="card-header"><h3 class="card-title">${esc(w.title)}</h3><span class="badge ${hasSeries ? 'badge-success' : 'badge-warning'}">${hasSeries ? esc(w.type) : 'Incompatible'}</span></div>
                  ${hasSeries
                    ? `<div class="chart-box"><canvas id="builder-chart-${i}"></canvas></div>`
                    : `<div class="compact-notice"><span>Missing required field (${isUniversal ? 'low-cardinality category' : (isMachine ? 'machine_id' : 'recorded_at')}) in active dataset.</span></div>`}
                </div>
              `;
            }).join('')}
          </div>
        `}
      </div>
    `;

    if (analytics.recordCount > 0) {
      d.widgets.forEach((w, i) => {
        const isMachine = w.metric === 'machine_comparison';
        const isUniversal = w.metric === 'category_breakdown';
        const hasSeries = isUniversal
          ? !!analytics.universalBreakdown
          : (isMachine ? analytics.machines.length > 0 : analytics.trends.length > 0);
        if (!hasSeries) return;
        const labels = isUniversal
          ? analytics.universalBreakdown.items.map((x) => x.label)
          : (isMachine ? analytics.machines.map((m) => m.machine_id) : analytics.trends.map((t) => t.bucket));
        const values = isUniversal
          ? analytics.universalBreakdown.items.map((x) => Number(x.cnt))
          : (isMachine
              ? analytics.machines.map((m) => Number(m.total_output || 0))
              : analytics.trends.map((t) => {
                  if (w.metric === 'avg_cycle_time') return Number(t.avg_cycle || 0);
                  if (w.metric === 'downtime_total') return Number(t.downtime_sec || 0);
                  return Number(t.output_qty || 0);
                }));
        makeChart(`builder-chart-${i}`, {
          type: w.type === 'kpi' ? 'bar' : w.type,
          data: {
            labels,
            datasets: [{
              label: w.title,
              data: values,
              borderColor: '#0d9488',
              backgroundColor: w.type === 'line'
                ? 'rgba(13,148,136,0.12)'
                : (w.type === 'doughnut' ? ['#0d9488', '#2563eb', '#0284c7', '#16a34a', '#d97706'] : '#2563eb')
            }]
          },
          options: { responsive: true, maintainAspectRatio: false }
        });
      });
    }

    document.getElementById('btn-new-dash')?.addEventListener('click', () => {
      state.builderDraft = { id: 0, title: 'New Custom Dashboard', description: 'Custom operational view', widgets: [] };
      renderDashboardsSection();
    });

    document.querySelectorAll('.db-w-title').forEach((inp) => {
      inp.addEventListener('change', (e) => {
        state.builderDraft.widgets[Number(e.target.dataset.idx)].title = e.target.value;
        renderDashboardsSection();
      });
    });
    document.querySelectorAll('.db-w-type').forEach((sel) => {
      sel.addEventListener('change', (e) => {
        state.builderDraft.widgets[Number(e.target.dataset.idx)].type = e.target.value;
        renderDashboardsSection();
      });
    });
    document.querySelectorAll('.db-w-metric').forEach((sel) => {
      sel.addEventListener('change', (e) => {
        state.builderDraft.widgets[Number(e.target.dataset.idx)].metric = e.target.value;
        renderDashboardsSection();
      });
    });

    document.querySelectorAll('.btn-load-dash').forEach((btn) => {
      btn.addEventListener('click', () => {
        const found = listData.items.find((x) => Number(x.id) === Number(btn.dataset.id));
        if (found) {
          const parsed = JSON.parse(found.layout_json || '{"widgets":[]}');
          state.builderDraft = { id: Number(found.id), title: found.title, description: found.description, widgets: parsed.widgets || [] };
          renderDashboardsSection();
        }
      });
    });

    document.getElementById('btn-add-widget')?.addEventListener('click', () => {
      state.builderDraft.title = document.getElementById('db-title')?.value || state.builderDraft.title;
      state.builderDraft.widgets.push({ id: `w_${Date.now()}`, title: 'Machine Output Bar', type: 'bar', metric: 'machine_comparison' });
      renderDashboardsSection();
    });

    document.querySelectorAll('.btn-w-up').forEach((btn) => {
      btn.addEventListener('click', () => {
        const i = Number(btn.dataset.idx);
        const arr = state.builderDraft.widgets;
        [arr[i - 1], arr[i]] = [arr[i], arr[i - 1]];
        renderDashboardsSection();
      });
    });

    document.querySelectorAll('.btn-w-del').forEach((btn) => {
      btn.addEventListener('click', () => {
        state.builderDraft.widgets.splice(Number(btn.dataset.idx), 1);
        renderDashboardsSection();
      });
    });

    const saveDash = async (status) => {
      const title = document.getElementById('db-title')?.value.trim() || 'Untitled Dashboard';
      const res = await apiFetch('save_dashboard', {
        method: 'POST',
        json: { id: state.builderDraft.id, title, description: state.builderDraft.description, status, widgets: state.builderDraft.widgets }
      });
      state.builderDraft.id = res.id;
      toast(`Dashboard ${status === 'published' ? 'published' : 'saved as draft'}.`, 'success');
      renderDashboardsSection();
    };
    document.getElementById('btn-save-draft')?.addEventListener('click', () => saveDash('draft'));
    document.getElementById('btn-publish-dash')?.addEventListener('click', () => saveDash('published'));
  }

  async function renderReportsSection() {
    const bodyEl = document.getElementById('udvp-section-body');
    const data = await apiFetch('dashboard_analytics', { params: { range: state.dateRange } });
    bodyEl.innerHTML = `
      <div class="card">
        <div class="card-header">
          <h2 class="card-title">Operational Production Report (${esc(state.dateRange)})</h2>
          <a class="btn btn-primary btn-sm" href="index.php?action=report_export&range=${encodeURIComponent(state.dateRange)}">Export CSV</a>
        </div>
        ${data.machines.length === 0 && data.recordCount === 0 ? '<div class="empty-state"><h3>No report data available</h3><p>Upload production data to generate and export reports.</p></div>' : `
          <div class="table-wrap">
            <table class="data-table">
              <thead><tr><th>Machine</th><th>Records</th><th>Total Output</th><th>Good Qty</th><th>Reject Qty</th><th>Avg Cycle (s)</th><th>Downtime (min)</th></tr></thead>
              <tbody>
                ${data.machines.map((m) => `
                  <tr>
                    <td><strong>${esc(m.machine_id)}</strong></td>
                    <td>${m.records}</td>
                    <td>${m.total_output ?? '-'}</td>
                    <td>${m.total_good ?? '-'}</td>
                    <td>${m.total_reject ?? '-'}</td>
                    <td>${m.avg_cycle !== null ? Number(m.avg_cycle).toFixed(1) : '-'}</td>
                    <td>${m.total_downtime !== null ? (Number(m.total_downtime) / 60).toFixed(1) : '-'}</td>
                  </tr>
                `).join('')}
              </tbody>
            </table>
          </div>
        `}
      </div>
    `;
  }

  // ========================================================================
  // M7: Administration & Settings
  // ========================================================================

  async function renderAdministrationSection() {
    const bodyEl = document.getElementById('udvp-section-body');
    const data = await apiFetch('admin_data');

    bodyEl.innerHTML = `
      <div class="grid-2">
        <div class="card">
          <div class="card-header"><h2 class="card-title">Users (${data.users.length})</h2></div>
          <div class="table-wrap" style="margin-bottom:14px;">
            <table class="data-table">
              <thead><tr><th>User</th><th>Role</th><th>Status</th><th>Action</th></tr></thead>
              <tbody>
                ${data.users.map((u) => `
                  <tr>
                    <td><strong>${esc(u.username)}</strong><br><span style="font-size:11px;color:var(--text-muted);">${esc(u.email)}</span></td>
                    <td><span class="badge badge-blue">${esc(u.role)}</span></td>
                    <td><span class="badge ${Number(u.is_active) === 1 ? 'badge-success' : 'badge-danger'}">${Number(u.is_active) === 1 ? 'Active' : 'Disabled'}</span></td>
                    <td><button class="btn btn-secondary btn-sm btn-toggle-user" data-id="${u.id}">Toggle</button></td>
                  </tr>
                `).join('')}
              </tbody>
            </table>
          </div>
          <form id="admin-create-user-form" style="display:grid;grid-template-columns:1fr 1fr;gap:8px;">
            <input class="form-control" id="nu-username" placeholder="Username" required>
            <input class="form-control" id="nu-email" type="email" placeholder="Email" required>
            <select class="form-select" id="nu-role">
              <option value="analyst">Analyst</option>
              <option value="operator">Operator</option>
              <option value="viewer">Viewer</option>
              <option value="admin">Admin</option>
            </select>
            <input class="form-control" id="nu-pass" type="password" placeholder="Password (8+ chars)" minlength="8" required>
            <button class="btn btn-primary btn-sm" type="submit" style="grid-column:span 2;">Create User</button>
          </form>
        </div>

        <div class="card">
          <div class="card-header"><h2 class="card-title">Plants / Workspaces (${data.workspaces.length})</h2></div>
          <div class="table-wrap" style="margin-bottom:14px;">
            <table class="data-table">
              <thead><tr><th>Code</th><th>Name</th></tr></thead>
              <tbody>
                ${data.workspaces.map((w) => `<tr><td><code>${esc(w.code)}</code></td><td>${esc(w.name)}</td></tr>`).join('')}
              </tbody>
            </table>
          </div>
          <form id="admin-create-ws-form" style="display:flex;gap:8px;">
            <input class="form-control" id="nw-code" placeholder="Code (PLANT-B)" required>
            <input class="form-control" id="nw-name" placeholder="Plant Name" required>
            <button class="btn btn-primary btn-sm" type="submit">Add Plant</button>
          </form>
        </div>
      </div>

      <div class="card">
        <div class="card-header"><h2 class="card-title">Security Audit Log (Recent 50)</h2></div>
        <div class="table-wrap" style="max-height:280px;">
          <table class="data-table">
            <thead><tr><th>Time</th><th>User</th><th>Action</th><th>Entity</th><th>IP</th></tr></thead>
            <tbody>
              ${data.auditLogs.map((l) => `
                <tr>
                  <td style="font-size:11px;">${esc(l.created_at)}</td>
                  <td>${esc(l.username || 'system')}</td>
                  <td><code>${esc(l.action)}</code></td>
                  <td>${esc(l.entity_type || '')} ${esc(l.entity_id || '')}</td>
                  <td style="font-size:11px;">${esc(l.ip_address)}</td>
                </tr>
              `).join('')}
            </tbody>
          </table>
        </div>
      </div>
    `;

    document.querySelectorAll('.btn-toggle-user').forEach((btn) => {
      btn.addEventListener('click', async () => {
        try {
          await apiFetch('admin_toggle_user', { method: 'POST', json: { userId: Number(btn.dataset.id) } });
          toast('User status updated.', 'success');
          renderAdministrationSection();
        } catch (err) { toast(err.message, 'error'); }
      });
    });

    document.getElementById('admin-create-user-form')?.addEventListener('submit', async (e) => {
      e.preventDefault();
      try {
        await apiFetch('admin_create_user', {
          method: 'POST',
          json: {
            username: document.getElementById('nu-username').value.trim(),
            email: document.getElementById('nu-email').value.trim(),
            role: document.getElementById('nu-role').value,
            password: document.getElementById('nu-pass').value
          }
        });
        toast('User created.', 'success');
        renderAdministrationSection();
      } catch (err) { toast(err.message, 'error'); }
    });

    document.getElementById('admin-create-ws-form')?.addEventListener('submit', async (e) => {
      e.preventDefault();
      try {
        await apiFetch('admin_create_workspace', {
          method: 'POST',
          json: { code: document.getElementById('nw-code').value.trim(), name: document.getElementById('nw-name').value.trim() }
        });
        toast('Workspace created. Refresh page to see it in the top selector.', 'success');
        renderAdministrationSection();
      } catch (err) { toast(err.message, 'error'); }
    });
  }

  async function renderSettingsSection() {
    const bodyEl = document.getElementById('udvp-section-body');
    const u = state.bootstrap.user;
    bodyEl.innerHTML = `
      <div class="grid-2">
        <div class="card">
          <div class="card-header"><h2 class="card-title">My Account Profile</h2></div>
          <p><strong>Name:</strong> ${esc(u.fullName)}</p>
          <p><strong>Username:</strong> ${esc(u.username)}</p>
          <p><strong>Email:</strong> ${esc(u.email)}</p>
          <p><strong>Role:</strong> <span class="badge badge-blue">${esc(u.role)}</span></p>
        </div>
        <div class="card">
          <div class="card-header"><h2 class="card-title">Change Password</h2></div>
          <form id="settings-pass-form">
            <div class="form-group">
              <label class="form-label">Current Password</label>
              <input class="form-control" id="sp-curr" type="password" required>
            </div>
            <div class="form-group">
              <label class="form-label">New Password (min 8 chars)</label>
              <input class="form-control" id="sp-next" type="password" minlength="8" required>
            </div>
            <button class="btn btn-primary" type="submit">Update Password</button>
          </form>
        </div>
      </div>
    `;

    document.getElementById('settings-pass-form')?.addEventListener('submit', async (e) => {
      e.preventDefault();
      try {
        await apiFetch('change_password', {
          method: 'POST',
          json: { currentPassword: document.getElementById('sp-curr').value, newPassword: document.getElementById('sp-next').value }
        });
        toast('Password updated successfully.', 'success');
        e.target.reset();
      } catch (err) { toast(err.message, 'error'); }
    });
  }

  function renderAppShell() {
    const { user, workspaces, activeWorkspaceId, unreadNotifications, app } = state.bootstrap;
    const meta = SECTION_META[state.activeSection] || SECTION_META.overview;
    const initials = (user.fullName || user.username || 'U').slice(0, 2).toUpperCase();

    const root = document.getElementById('udvp-root');
    root.innerHTML = `
      <div class="app-shell">
        <div class="sidebar-backdrop ${state.sidebarOpen ? 'open' : ''}" id="sidebar-backdrop"></div>
        <aside class="sidebar ${state.sidebarOpen ? 'open' : ''}" id="udvp-sidebar">
          <div class="sidebar-header">
            <div class="sidebar-brand">
              <div class="brand-mark">UD</div>
              <div>
                <span class="sidebar-brand-name">${esc(app.name)}</span>
                <span class="sidebar-brand-tag">Industrial Analytics</span>
              </div>
            </div>
          </div>
          <nav class="sidebar-nav" aria-label="Primary Navigation">
            ${renderSidebarNav()}
          </nav>
          <div class="sidebar-footer">
            <span>Role: <strong>${esc(user.role)}</strong></span>
            <span>v${esc(app.version)}</span>
          </div>
        </aside>

        <div class="main-wrapper">
          <header class="topbar">
            <div class="topbar-left">
              <button class="mobile-menu-btn" id="btn-mobile-menu" aria-label="Toggle menu">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
              </button>
              <div class="workspace-select-wrap">
                <span class="workspace-badge-label">Plant</span>
                <select class="workspace-select" id="workspace-select" aria-label="Workspace selector">
                  ${workspaces.map((w) => `
                    <option value="${w.id}" ${Number(w.id) === Number(activeWorkspaceId) ? 'selected' : ''}>
                      ${esc(w.name)} (${esc(w.code)})
                    </option>
                  `).join('')}
                </select>
              </div>
              <div class="topbar-search">
                <svg class="topbar-search-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                <input id="global-search" type="search" placeholder="Jump to section..." autocomplete="off">
                <div class="search-results-popover" id="search-results"></div>
              </div>
            </div>

            <div class="topbar-right">
              <div class="notif-wrap">
                <button class="icon-btn" id="btn-notifications" aria-label="Notifications">
                  <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
                  ${unreadNotifications > 0 ? `<span class="notif-badge">${unreadNotifications}</span>` : ''}
                </button>
                <div class="notif-popover ${state.notifOpen ? 'open' : ''}" id="notif-popover">
                  <div class="notif-header">
                    <span>Notifications</span>
                    <button class="btn btn-ghost btn-sm" id="btn-mark-read">Mark all read</button>
                  </div>
                  <div class="notif-list" id="notif-list">
                    <div class="notif-item">Loading notifications...</div>
                  </div>
                </div>
              </div>

              <div class="user-pill">
                <div class="user-avatar">${esc(initials)}</div>
                <div class="user-meta">
                  <div class="user-name">${esc(user.fullName)}</div>
                  <div class="user-role">${esc(user.role)}</div>
                </div>
              </div>

              <button class="btn btn-secondary btn-sm" id="btn-logout">Logout</button>
            </div>
          </header>

          <main class="main-content">
            <div class="page-header">
              <div>
                <div class="breadcrumb">UDVP / ${esc(meta.group)} / ${esc(meta.label)}</div>
                <h1 class="page-title">${esc(meta.title)}</h1>
                <p class="page-desc">${esc(meta.desc)}</p>
              </div>
              <div class="page-actions">
                <select class="form-select" id="date-range-select" style="width:auto;height:36px" aria-label="Date range">
                  <option value="24h" ${state.dateRange === '24h' ? 'selected' : ''}>Last 24 Hours</option>
                  <option value="7d" ${state.dateRange === '7d' ? 'selected' : ''}>Last 7 Days</option>
                  <option value="30d" ${state.dateRange === '30d' ? 'selected' : ''}>Last 30 Days</option>
                  <option value="all" ${state.dateRange === 'all' ? 'selected' : ''}>All Available Data</option>
                </select>
                <button class="btn btn-secondary" id="btn-refresh-section">Refresh</button>
              </div>
            </div>

            <div id="udvp-section-body">
              <div class="card"><p class="stat-sub">Loading ${esc(meta.label)}...</p></div>
            </div>
          </main>
        </div>
      </div>
    `;

    bindShellEvents();
  }

  function bindShellEvents() {
    document.querySelectorAll('.nav-item[data-section]').forEach((btn) => {
      btn.addEventListener('click', () => navigate(btn.dataset.section));
    });

    document.getElementById('btn-mobile-menu')?.addEventListener('click', () => {
      state.sidebarOpen = !state.sidebarOpen;
      document.getElementById('udvp-sidebar')?.classList.toggle('open', state.sidebarOpen);
      document.getElementById('sidebar-backdrop')?.classList.toggle('open', state.sidebarOpen);
    });

    document.getElementById('sidebar-backdrop')?.addEventListener('click', () => {
      state.sidebarOpen = false;
      document.getElementById('udvp-sidebar')?.classList.remove('open');
      document.getElementById('sidebar-backdrop')?.classList.remove('open');
    });

    document.getElementById('workspace-select')?.addEventListener('change', async (e) => {
      try {
        const res = await apiFetch('switch_workspace', {
          method: 'POST',
          json: { workspaceId: Number(e.target.value) }
        });
        state.bootstrap.activeWorkspaceId = res.activeWorkspaceId;
        toast(`Switched to ${res.workspace.name}`, 'success');
        loadSectionData(state.activeSection);
      } catch (err) {
        toast(err.message, 'error');
      }
    });

    document.getElementById('date-range-select')?.addEventListener('change', (e) => {
      state.dateRange = e.target.value;
      loadSectionData(state.activeSection);
    });

    document.getElementById('btn-refresh-section')?.addEventListener('click', () => {
      loadSectionData(state.activeSection);
      toast('Section refreshed.', 'info');
    });

    document.getElementById('btn-logout')?.addEventListener('click', async () => {
      try {
        const res = await apiFetch('logout', { method: 'POST' });
        state.bootstrap.user = null;
        state.bootstrap.csrfToken = res.csrfToken;
        toast('Signed out.', 'info');
        renderApp();
      } catch (err) {
        toast(err.message, 'error');
      }
    });

    // Global section quick-jump search
    const searchInput = document.getElementById('global-search');
    const searchResults = document.getElementById('search-results');
    searchInput?.addEventListener('input', () => {
      const q = searchInput.value.trim().toLowerCase();
      if (!q) {
        searchResults.classList.remove('open');
        searchResults.innerHTML = '';
        return;
      }
      const allowed = state.bootstrap.allowedSections || [];
      const matches = allowed
        .map((key) => ({ key, ...SECTION_META[key] }))
        .filter((item) => item.label.toLowerCase().includes(q) || item.desc.toLowerCase().includes(q));
      searchResults.innerHTML = matches.length
        ? matches.map((m) => `
            <button class="search-result-item" data-jump="${esc(m.key)}">
              <span>${esc(m.label)}</span>
              <span class="badge badge-muted">${esc(m.group)}</span>
            </button>
          `).join('')
        : '<div class="notif-item">No matching sections</div>';
      searchResults.classList.add('open');
      searchResults.querySelectorAll('[data-jump]').forEach((el) => {
        el.addEventListener('click', () => {
          searchInput.value = '';
          searchResults.classList.remove('open');
          navigate(el.dataset.jump);
        });
      });
    });

    // Notifications popover
    document.getElementById('btn-notifications')?.addEventListener('click', async (e) => {
      e.stopPropagation();
      state.notifOpen = !state.notifOpen;
      const pop = document.getElementById('notif-popover');
      pop?.classList.toggle('open', state.notifOpen);
      if (state.notifOpen) {
        try {
          const data = await apiFetch('notifications');
          const list = document.getElementById('notif-list');
          if (!data.items.length) {
            list.innerHTML = '<div class="notif-item">No notifications yet.</div>';
          } else {
            list.innerHTML = data.items.map((n) => `
              <div class="notif-item ${Number(n.is_read) === 0 ? 'unread' : ''}">
                <div class="notif-item-title">${esc(n.title)}</div>
                <div>${esc(n.message)}</div>
              </div>
            `).join('');
          }
        } catch (err) {
          toast(err.message, 'error');
        }
      }
    });

    document.getElementById('btn-mark-read')?.addEventListener('click', async () => {
      try {
        await apiFetch('mark_notifications_read', { method: 'POST' });
        state.bootstrap.unreadNotifications = 0;
        state.notifOpen = false;
        renderAppShell();
        renderSectionBody(state.activeSection, state.sectionMetrics);
      } catch (err) {
        toast(err.message, 'error');
      }
    });
  }

  function renderApp() {
    const b = state.bootstrap;
    if (!b) return;
    if (b.dbError) {
      renderDbError(b.dbError);
      return;
    }
    if (b.needsSetup) {
      renderFirstRunSetup();
      return;
    }
    if (!b.user) {
      renderLogin();
      return;
    }
    renderAppShell();
  }

  function init() {
    const raw = document.getElementById('udvp-bootstrap')?.textContent || '{}';
    try {
      state.bootstrap = JSON.parse(raw);
    } catch {
      state.bootstrap = { dbError: 'Failed to parse application bootstrap state.' };
    }
    if (state.bootstrap.user) {
      state.activeSection = resolveInitialSection();
    }
    renderApp();
    if (state.bootstrap.user) {
      loadSectionData(state.activeSection);
    }

    window.addEventListener('hashchange', () => {
      if (!state.bootstrap?.user) return;
      const target = resolveInitialSection();
      if (target !== state.activeSection) {
        state.activeSection = target;
        renderApp();
        loadSectionData(target);
      }
    });
  }

  document.addEventListener('DOMContentLoaded', init);
})();
