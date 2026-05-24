// ============================================================
//  AI Image Generator — Frontend Logic
// ============================================================

const App = (() => {

  // ── State ─────────────────────────────────────────────────
  let state = {
    provider:    'openai',
    prompt:      '',
    subjects:    [],
    skinColor:   null,
    humanAge:    '',
    humanGender: '',
    location:    '',
    aspectRatio: '1:1',
    lighting:    null,
    cameraAngle: null,
    style:       'photo',
    generating:  false,
    lastResult:  null,
  };

  // ── DOM refs ──────────────────────────────────────────────
  const $ = id => document.getElementById(id);
  const $$ = sel => document.querySelectorAll(sel);

  // ── Init ──────────────────────────────────────────────────
  function init() {
    setupProviderTabs();
    setupSections();
    setupSubjectChecks();
    setupSkinSwatches();
    setupPillGroups();
    setupPrompt();
    setupGenerate();
    loadHistory();
    updateApiStatuses();
  }

  // ── Provider tabs ─────────────────────────────────────────
  function setupProviderTabs() {
    $$('.provider-tab').forEach(tab => {
      tab.addEventListener('click', () => {
        $$('.provider-tab').forEach(t => t.classList.remove('active'));
        tab.classList.add('active');
        state.provider = tab.dataset.provider;
        updateApiStatuses();

        // Claude note
        const note = $('claude-note');
        if (note) note.style.display = state.provider === 'claude' ? 'flex' : 'none';
      });
    });
  }

  // ── Collapsible sections ──────────────────────────────────
  function setupSections() {
    $$('.section-header').forEach(header => {
      header.addEventListener('click', () => {
        const section = header.closest('.section');
        section.classList.toggle('open');
      });
    });
    // Open first sections by default
    $$('.section.default-open').forEach(s => s.classList.add('open'));
  }

  // ── Subject checkboxes ────────────────────────────────────
  function setupSubjectChecks() {
    $$('.check-item').forEach(item => {
      item.addEventListener('click', () => {
        const val = item.dataset.value;
        item.classList.toggle('checked');
        const box = item.querySelector('.check-box');

        if (item.classList.contains('checked')) {
          if (!state.subjects.includes(val)) state.subjects.push(val);
          if (box) box.textContent = '✓';
        } else {
          state.subjects = state.subjects.filter(s => s !== val);
          if (box) box.textContent = '';
        }

        // Show/hide human options
        const humanOpts = $('human-options');
        if (humanOpts) {
          humanOpts.classList.toggle('visible', state.subjects.includes('humans'));
        }
      });
    });
  }

  // ── Skin swatches ─────────────────────────────────────────
  function setupSkinSwatches() {
    $$('.skin-swatch').forEach(swatch => {
      swatch.addEventListener('click', () => {
        $$('.skin-swatch').forEach(s => s.classList.remove('active'));
        swatch.classList.add('active');
        state.skinColor = swatch.dataset.tone;
      });
    });
  }

  // ── Pill groups (lighting, angle, style, format) ──────────
  function setupPillGroups() {
    $$('[data-group]').forEach(pill => {
      pill.addEventListener('click', () => {
        const group = pill.dataset.group;
        const val   = pill.dataset.value;

        // Toggle off if already active
        if (pill.classList.contains('active') && group !== 'format') {
          pill.classList.remove('active');
          state[groupToStateKey(group)] = null;
          return;
        }

        // Deselect siblings
        $$(`[data-group="${group}"]`).forEach(p => p.classList.remove('active'));
        pill.classList.add('active');

        switch (group) {
          case 'lighting':    state.lighting    = val; break;
          case 'angle':       state.cameraAngle = val; break;
          case 'style':       state.style       = val; break;
          case 'format':      state.aspectRatio = val; break;
        }
      });
    });

    // Age & gender selects
    const ageEl = $('human-age');
    const genEl = $('human-gender');
    if (ageEl) ageEl.addEventListener('change', e => state.humanAge    = e.target.value);
    if (genEl) genEl.addEventListener('change', e => state.humanGender = e.target.value);

    // Location
    const locEl = $('location-select');
    if (locEl) locEl.addEventListener('change', e => state.location = e.target.value);
    const locCustom = $('location-custom');
    if (locCustom) locCustom.addEventListener('input', e => state.location = e.target.value.trim());
  }

  function groupToStateKey(group) {
    return { lighting:'lighting', angle:'cameraAngle', style:'style', format:'aspectRatio' }[group] || group;
  }

  // ── Prompt ────────────────────────────────────────────────
  function setupPrompt() {
    const ta      = $('prompt-input');
    const counter = $('prompt-counter');
    const MAX     = 800;

    if (!ta) return;
    ta.addEventListener('input', () => {
      state.prompt = ta.value;
      if (counter) {
        counter.textContent = `${ta.value.length} / ${MAX}`;
        counter.style.color = ta.value.length > MAX * .9 ? 'var(--amber)' : 'var(--text-3)';
      }
    });
  }

  // ── Generate ──────────────────────────────────────────────
  function setupGenerate() {
    const btn = $('btn-generate');
    if (btn) btn.addEventListener('click', generate);
  }

  async function generate() {
    if (state.generating) return;

    const prompt = state.prompt.trim();
    if (!prompt && state.subjects.length === 0) {
      showToast('Entrez un prompt ou sélectionnez des sujets.', 'error');
      return;
    }

    state.generating = true;
    setLoadingState(true);

    // Build payload
    const payload = {
      provider:    state.provider,
      prompt:      state.prompt,
      subjects:    state.subjects,
      skinColor:   state.skinColor,
      humanAge:    state.humanAge,
      humanGender: state.humanGender,
      location:    state.location,
      aspectRatio: state.aspectRatio,
      lighting:    state.lighting,
      cameraAngle: state.cameraAngle,
      style:       state.style,
    };

    try {
      const res  = await fetch('api.php', {
        method:  'POST',
        headers: { 'Content-Type': 'application/json' },
        body:    JSON.stringify(payload),
      });

      const data = await res.json();

      if (!res.ok || data.error) {
        throw new Error(data.error || `Erreur HTTP ${res.status}`);
      }

      displayResult(data);
      saveToHistory(data, payload);
      showToast('Image générée avec succès !', 'success');

    } catch (err) {
      showError(err.message || 'Une erreur est survenue.');
      showToast(err.message || 'Erreur lors de la génération.', 'error');
    } finally {
      state.generating = false;
      setLoadingState(false);
    }
  }

  // ── UI states ─────────────────────────────────────────────
  function setLoadingState(loading) {
    const btn     = $('btn-generate');
    const overlay = $('loading-overlay');
    const errBox  = $('error-box');
    const stage   = $('image-stage');

    if (btn) {
      btn.disabled = loading;
      btn.classList.toggle('loading', loading);
    }
    if (overlay) overlay.classList.toggle('visible', loading);
    if (errBox)  errBox.classList.remove('visible');
    if (loading && stage) stage.classList.remove('has-image');
  }

  function displayResult(data) {
    const img    = $('result-image');
    const stage  = $('image-stage');
    const meta   = $('result-meta');

    if (!img || !stage) return;

    img.onload = () => {
      stage.classList.add('has-image', 'fade-in');
      $('loading-overlay').classList.remove('visible');
    };
    img.onerror = () => showError('Impossible de charger l\'image.');
    img.src = data.imageUrl;

    state.lastResult = data;

    // Store URL for download
    $('btn-download').dataset.url  = data.imageUrl;
    $('btn-download').dataset.b64  = data.isBase64 ? '1' : '0';

    // Meta info
    if (meta) {
      meta.classList.add('visible');
      const fill = (id, val) => { const el = $(id); if (el && val) el.textContent = val; };
      fill('meta-provider', data.provider);
      fill('meta-prompt', data.revisedPrompt || data.originalPrompt || '');
      if (data.enhancedPrompt) {
        const ep = $('meta-enhanced');
        if (ep) { ep.closest('.meta-row').style.display = 'flex'; ep.textContent = data.enhancedPrompt; }
      }
      fill('meta-ratio', state.aspectRatio);
      fill('meta-time', new Date(data.generatedAt || Date.now()).toLocaleString('fr-FR'));
    }
  }

  function showError(msg) {
    const box   = $('error-box');
    const msgEl = $('error-msg');
    const overlay = $('loading-overlay');

    if (overlay) overlay.classList.remove('visible');
    if (msgEl) msgEl.textContent = msg;
    if (box)   box.classList.add('visible');
  }

  // ── Download ──────────────────────────────────────────────
  window.downloadImage = function() {
    const btn = $('btn-download');
    if (!btn) return;

    const url   = btn.dataset.url;
    const isB64 = btn.dataset.b64 === '1';
    const ts    = Date.now();
    const name  = `ai-image-${ts}.png`;

    if (isB64) {
      // Base64 → Blob download
      const a = document.createElement('a');
      a.href = url;
      a.download = name;
      a.click();
    } else {
      // Proxy download via PHP
      const a = document.createElement('a');
      a.href = `download.php?url=${encodeURIComponent(url)}&name=${name}`;
      a.download = name;
      a.click();
    }
    showToast('Téléchargement démarré.', 'info');
  };

  // ── Copy prompt ───────────────────────────────────────────
  window.copyPrompt = function() {
    if (!state.lastResult) return;
    const text = state.lastResult.enhancedPrompt || state.lastResult.revisedPrompt || state.lastResult.originalPrompt || '';
    navigator.clipboard.writeText(text).then(() => {
      showToast('Prompt copié dans le presse-papiers.', 'success');
    });
  };

  // ── History ───────────────────────────────────────────────
  const HISTORY_KEY = 'ai_img_gen_history';
  const MAX_HISTORY = 12;

  function saveToHistory(data, payload) {
    let history = loadHistoryData();
    history.unshift({
      imageUrl:  data.imageUrl,
      isBase64:  data.isBase64,
      provider:  data.provider,
      prompt:    payload.prompt,
      ratio:     payload.aspectRatio,
      ts:        Date.now(),
    });
    history = history.slice(0, MAX_HISTORY);

    // Don't store large base64 strings
    const toStore = history.map(item => {
      if (item.isBase64) {
        return { ...item, imageUrl: item.imageUrl.substring(0, 200) + '..._truncated' };
      }
      return item;
    });

    try {
      localStorage.setItem(HISTORY_KEY, JSON.stringify(toStore));
    } catch(e) {
      // Storage full
    }
    renderHistory(history);
  }

  function loadHistoryData() {
    try {
      return JSON.parse(localStorage.getItem(HISTORY_KEY) || '[]');
    } catch { return []; }
  }

  function loadHistory() {
    renderHistory(loadHistoryData());
  }

  function renderHistory(items) {
    const grid    = $('history-grid');
    const section = $('history-section');
    if (!grid || !section) return;

    const valid = items.filter(it => it.imageUrl && !it.imageUrl.endsWith('_truncated'));
    if (valid.length === 0) { section.classList.remove('visible'); return; }

    section.classList.add('visible');
    grid.innerHTML = valid.map(item => `
      <div class="history-item" onclick="App.restoreFromHistory(${JSON.stringify(item).replace(/"/g, '&quot;')})">
        <img src="${item.imageUrl}" alt="${item.prompt || 'image'}" loading="lazy">
        <div class="hist-provider">${item.provider || ''}</div>
      </div>
    `).join('');
  }

  function restoreFromHistory(item) {
    const img   = $('result-image');
    const stage = $('image-stage');
    const meta  = $('result-meta');
    if (!img || !stage) return;

    img.src = item.imageUrl;
    stage.classList.add('has-image');
    if (meta) {
      meta.classList.add('visible');
      const fill = (id, val) => { const el = $(id); if (el) el.textContent = val || ''; };
      fill('meta-provider', item.provider);
      fill('meta-prompt', item.prompt);
      fill('meta-ratio', item.ratio);
      fill('meta-time', new Date(item.ts).toLocaleString('fr-FR'));
    }

    $('btn-download').dataset.url = item.imageUrl;
    $('btn-download').dataset.b64 = item.isBase64 ? '1' : '0';

    // Scroll to top on mobile
    if (window.innerWidth < 768) {
      document.querySelector('.result-area')?.scrollIntoView({ behavior:'smooth' });
    }
  }

  window.clearHistory = function() {
    localStorage.removeItem(HISTORY_KEY);
    const section = $('history-section');
    if (section) section.classList.remove('visible');
    showToast('Historique effacé.', 'info');
  };

  // ── API Status ────────────────────────────────────────────
  function updateApiStatuses() {
    // Just visual — actual check would require server ping
    $$('.api-badge').forEach(b => {
      b.classList.toggle('online', b.dataset.provider === state.provider);
    });
  }

  // ── Toast ─────────────────────────────────────────────────
  function showToast(msg, type = 'info') {
    const icons = { success:'✅', error:'❌', info:'ℹ️' };
    const container = $('toast-container');
    if (!container) return;

    const toast = document.createElement('div');
    toast.className = `toast ${type}`;
    toast.innerHTML = `<span class="toast-icon">${icons[type]}</span><span>${msg}</span>`;
    container.appendChild(toast);

    setTimeout(() => {
      toast.classList.add('toast-exit');
      toast.addEventListener('animationend', () => toast.remove());
    }, 4000);
  }

  // ── Retry button ──────────────────────────────────────────
  window.retryGenerate = function() {
    const errBox = $('error-box');
    if (errBox) errBox.classList.remove('visible');
    generate();
  };

  // Public
  return { init, restoreFromHistory };

})();

document.addEventListener('DOMContentLoaded', App.init);
