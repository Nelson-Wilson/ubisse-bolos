/* ============================================================
   UBISSE BOLOS — Admin JavaScript
   ============================================================ */

'use strict';

// ---- Sidebar toggle ----
const sidebarToggle = document.getElementById('sidebarToggle');
const sidebar       = document.getElementById('sidebar');
const adminMain     = document.getElementById('adminMain');

if (sidebarToggle) {
  sidebarToggle.addEventListener('click', () => {
    sidebar.classList.toggle('open');
    // Desktop collapse
    if (window.innerWidth > 768) {
      document.body.classList.toggle('sidebar-collapsed');
      const collapsed = document.body.classList.contains('sidebar-collapsed');
      sidebar.style.width = collapsed ? '64px' : '260px';
      adminMain.style.marginLeft = collapsed ? '64px' : '260px';
      localStorage.setItem('sidebarCollapsed', collapsed);
    }
  });
  // Restore state
  if (localStorage.getItem('sidebarCollapsed') === 'true' && window.innerWidth > 768) {
    sidebar.style.width = '64px';
    adminMain.style.marginLeft = '64px';
  }
}

// ---- Sidebar: categorias de menu recolhíveis ----
(function initSidebarCategories() {
  const categorias = document.querySelectorAll('.nav-category');
  if (!categorias.length) return;

  function fechar(cat) {
    cat.classList.remove('open');
    cat.querySelector('.nav-category-body').style.maxHeight = null;
  }
  function abrir(cat) {
    cat.classList.add('open');
    const corpo = cat.querySelector('.nav-category-body');
    corpo.style.maxHeight = corpo.scrollHeight + 'px';
  }

  categorias.forEach(cat => {
    cat.querySelector('.nav-category-toggle').addEventListener('click', () => {
      const jaAberta = cat.classList.contains('open');
      categorias.forEach(fechar);
      if (jaAberta) {
        localStorage.removeItem('sidebarOpenCategory');
      } else {
        abrir(cat);
        localStorage.setItem('sidebarOpenCategory', cat.dataset.category);
      }
    });
  });

  // Abre a categoria guardada da última visita, ou a que contém a página atual
  const guardada = localStorage.getItem('sidebarOpenCategory');
  let alvo = guardada ? document.querySelector(`.nav-category[data-category="${guardada}"]`) : null;
  if (!alvo) {
    alvo = Array.from(categorias).find(c => c.querySelector('.nav-item.active'));
  }
  if (alvo) abrir(alvo);
})();

// ---- Flash auto-dismiss ----
document.querySelectorAll('.flash').forEach(f => {
  setTimeout(() => f.style.opacity = '0', 4000);
  setTimeout(() => f.remove(), 4500);
  f.style.transition = 'opacity 500ms ease';
});

// ---- Modais ----
function abrirModal(id) {
  const el = document.getElementById(id);
  if (el) { el.classList.remove('hidden'); document.body.style.overflow = 'hidden'; }
}
function fecharModal(id) {
  const el = document.getElementById(id);
  if (el) { el.classList.add('hidden'); document.body.style.overflow = ''; }
}
// Fechar ao clicar fora
document.addEventListener('click', e => {
  if (e.target.classList.contains('modal-overlay')) {
    e.target.classList.add('hidden');
    document.body.style.overflow = '';
  }
});
// ESC fecha modal
document.addEventListener('keydown', e => {
  if (e.key === 'Escape') {
    document.querySelectorAll('.modal-overlay:not(.hidden)').forEach(m => {
      m.classList.add('hidden');
      document.body.style.overflow = '';
    });
  }
});

// ---- Confirmações ----
document.querySelectorAll('[data-confirm]').forEach(el => {
  el.addEventListener('click', e => {
    if (!confirm(el.dataset.confirm)) e.preventDefault();
  });
});

// ---- Tooltips simples ----
document.querySelectorAll('[title]').forEach(el => {
  el.addEventListener('mouseenter', function() {
    const tip = document.createElement('div');
    tip.className = 'tooltip-tip';
    tip.textContent = this.title;
    tip.style.cssText = 'position:fixed;background:#1f2937;color:#fff;padding:4px 8px;border-radius:6px;font-size:11px;z-index:999;pointer-events:none;white-space:nowrap;';
    document.body.appendChild(tip);
    this._tip = tip;
    this.addEventListener('mousemove', ev => {
      tip.style.left = (ev.clientX + 10) + 'px';
      tip.style.top  = (ev.clientY - 28) + 'px';
    }, { once: true });
  });
  el.addEventListener('mouseleave', function() {
    if (this._tip) { this._tip.remove(); this._tip = null; }
  });
});

// ---- Mini Calendário (Agenda) ----
function initCalendario(eventos) {
  const cal   = document.getElementById('calendario');
  if (!cal) return;

  let atual   = new Date();
  let ano     = atual.getFullYear();
  let mes     = atual.getMonth();

  function renderMes() {
    const meses = ['Janeiro','Fevereiro','Março','Abril','Maio','Junho','Julho','Agosto','Setembro','Outubro','Novembro','Dezembro'];
    document.getElementById('calTitle').textContent = `${meses[mes]} ${ano}`;

    const primeiroDia = new Date(ano, mes, 1).getDay();
    const diasNoMes   = new Date(ano, mes + 1, 0).getDate();
    const hoje        = new Date();

    let html = '<table class="cal-table"><thead><tr>';
    ['Dom','Seg','Ter','Qua','Qui','Sex','Sáb'].forEach(d => html += `<th>${d}</th>`);
    html += '</tr></thead><tbody><tr>';

    for (let i = 0; i < primeiroDia; i++) html += '<td></td>';

    for (let dia = 1; dia <= diasNoMes; dia++) {
      if ((primeiroDia + dia - 1) % 7 === 0 && dia !== 1) html += '</tr><tr>';

      const dataStr  = `${ano}-${String(mes+1).padStart(2,'0')}-${String(dia).padStart(2,'0')}`;
      const evsHoje  = eventos.filter(ev => ev.data_inicio.startsWith(dataStr));
      const eHoje    = hoje.getDate()===dia && hoje.getMonth()===mes && hoje.getFullYear()===ano;

      html += `<td class="cal-dia ${eHoje?'cal-hoje':''} ${evsHoje.length?'cal-has-ev':''}">
        <span class="cal-num">${dia}</span>
        ${evsHoje.map(ev => `<div class="cal-ev-dot" style="background:${ev.cor}" title="${ev.titulo}"></div>`).join('')}
      </td>`;
    }

    html += '</tr></tbody></table>';
    cal.innerHTML = html;

    // Estilos do calendário
    if (!document.getElementById('calStyles')) {
      const s = document.createElement('style');
      s.id = 'calStyles';
      s.textContent = `
        .cal-table{width:100%;border-collapse:collapse;font-size:12px}
        .cal-table th{padding:6px;text-align:center;color:var(--gray-400);font-weight:600;font-size:10px;text-transform:uppercase}
        .cal-dia{padding:4px;text-align:center;border-radius:6px;cursor:default;position:relative;vertical-align:top;height:36px}
        .cal-num{display:block;font-size:12px;font-weight:500;color:var(--gray-700)}
        .cal-hoje .cal-num{background:var(--pink);color:#fff;border-radius:50%;width:22px;height:22px;display:flex;align-items:center;justify-content:center;margin:0 auto}
        .cal-has-ev{background:var(--gray-50)}
        .cal-ev-dot{width:6px;height:6px;border-radius:50%;margin:1px auto}
      `;
      document.head.appendChild(s);
    }
  }

  document.getElementById('calPrev').addEventListener('click', () => { mes--; if(mes<0){mes=11;ano--;} renderMes(); });
  document.getElementById('calNext').addEventListener('click', () => { mes++; if(mes>11){mes=0;ano++;} renderMes(); });
  renderMes();
}

// ---- Gráficos (Chart.js carregado via CDN nas views) ----
// Carregado inline nas views para flexibilidade

// ---- Tabela com sort ----
document.querySelectorAll('.table th[data-sort]').forEach(th => {
  th.style.cursor = 'pointer';
  th.addEventListener('click', function() {
    const table  = this.closest('table');
    const tbody  = table.querySelector('tbody');
    const col    = Array.from(this.parentElement.children).indexOf(this);
    const asc    = this.dataset.dir !== 'asc';
    this.dataset.dir = asc ? 'asc' : 'desc';

    const rows = Array.from(tbody.querySelectorAll('tr'));
    rows.sort((a, b) => {
      const va = a.cells[col]?.textContent.trim() || '';
      const vb = b.cells[col]?.textContent.trim() || '';
      return asc ? va.localeCompare(vb, 'pt') : vb.localeCompare(va, 'pt');
    });
    rows.forEach(r => tbody.appendChild(r));

    document.querySelectorAll('.table th').forEach(h => h.removeAttribute('data-dir'));
    this.dataset.dir = asc ? 'asc' : 'desc';
  });
});

// ---- Auto-submit filtros ----
const filtroSelects = document.querySelectorAll('.filter-form select');
filtroSelects.forEach(sel => sel.addEventListener('change', () => sel.closest('form').submit()));

// ---- Print style ----
window.addEventListener('beforeprint', () => {
  document.querySelector('.sidebar')?.classList.add('hidden');
  document.querySelector('.topbar')?.classList.add('hidden');
});
window.addEventListener('afterprint', () => {
  document.querySelector('.sidebar')?.classList.remove('hidden');
  document.querySelector('.topbar')?.classList.remove('hidden');
});

// ---- Busca rápida (admin) ----
const buscaRapida = document.getElementById('buscaRapida');
if (buscaRapida) {
  let timer;
  buscaRapida.addEventListener('input', function() {
    clearTimeout(timer);
    const q = this.value.trim();
    if (q.length < 2) return;
    timer = setTimeout(async () => {
      const r = await fetch(`/admin/pedidos?busca=${encodeURIComponent(q)}&_json=1`);
    }, 300);
  });
}

// ---- Notificações badge auto-refresh ----
function refreshNotifBadge() {
  fetch('/admin/notificacoes/count')
    .then(r => r.json())
    .then(d => {
      const badge = document.getElementById('notifBadge');
      if (badge) badge.textContent = d.count || '';
    })
    .catch(() => {});
}
setInterval(refreshNotifBadge, 60000);

console.info('%c★ Ubisse Bolos Admin', 'color:#E91E8C;font-size:18px;font-weight:800;');
console.info('%cSistema de Gestão v1.0.0', 'color:#7c3aed;font-size:12px;');
