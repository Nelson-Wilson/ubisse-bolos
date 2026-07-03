/* ============================================================
   UBISSE BOLOS — Site JavaScript (Cliente)
   ============================================================ */

'use strict';

// ============================================================
// HEADER: scroll efeito + hamburger
// ============================================================
const header = document.getElementById('siteHeader');
const nav    = document.getElementById('siteNav');
const ham    = document.getElementById('hamburger');

window.addEventListener('scroll', () => {
  if (window.scrollY > 40) {
    header?.classList.add('scrolled');
  } else {
    header?.classList.remove('scrolled');
  }
}, { passive: true });

if (ham) {
  ham.addEventListener('click', () => {
    nav?.classList.toggle('open');
    ham.textContent = nav?.classList.contains('open') ? '✕' : '☰';
  });
}

// Fechar nav ao clicar em link
nav?.querySelectorAll('.nav-link').forEach(l => {
  l.addEventListener('click', () => {
    nav.classList.remove('open');
    if (ham) ham.textContent = '☰';
  });
});

// ============================================================
// BUSCA RÁPIDA
// ============================================================
const searchBtn    = document.getElementById('searchBtn');
const searchWrap   = document.getElementById('searchWrap');
const searchInput  = document.getElementById('searchInput');
const searchResults = document.getElementById('searchResults');

let searchTimer;

if (searchBtn) {
  searchBtn.addEventListener('click', () => {
    searchWrap.classList.toggle('open');
    if (searchWrap.classList.contains('open')) {
      searchInput?.focus();
    } else {
      if (searchResults) searchResults.classList.add('hidden');
    }
  });
}

if (searchInput) {
  searchInput.addEventListener('input', function() {
    clearTimeout(searchTimer);
    const q = this.value.trim();
    if (q.length < 2) {
      searchResults?.classList.add('hidden');
      return;
    }
    searchTimer = setTimeout(() => buscarProdutos(q), 320);
  });
}

async function buscarProdutos(q) {
  try {
    const r = await fetch(`/api/v1/produtos?busca=${encodeURIComponent(q)}&_limit=6`, {
      headers: { 'X-Requested-With': 'XMLHttpRequest' }
    });
    const data = await r.json();
    if (!data.success || !searchResults) return;

    const prods = data.data?.data || [];
    if (!prods.length) {
      searchResults.innerHTML = '<div class="search-empty">Nenhum produto encontrado.</div>';
      searchResults.classList.remove('hidden');
      return;
    }

    searchResults.innerHTML = prods.map(p => `
      <a href="/produto/${p.slug}" class="search-result-item">
        <img src="${p.imagem_principal || '/images/sem-foto.png'}" class="search-result-img" alt="">
        <div>
          <div class="search-result-nome">${escHtml(p.nome)}</div>
          <div class="search-result-preco">MT ${parseFloat(p.preco_promo || p.preco).toLocaleString('pt-MZ', {minimumFractionDigits:2})}</div>
        </div>
      </a>
    `).join('') + `<a href="/catalogo?busca=${encodeURIComponent(q)}" class="search-result-item" style="justify-content:center;color:var(--pink);font-weight:700;font-size:13px">Ver todos os resultados →</a>`;

    searchResults.classList.remove('hidden');
  } catch(e) {}
}

// Fechar busca ao clicar fora
document.addEventListener('click', e => {
  if (searchWrap && !searchWrap.contains(e.target) && e.target !== searchBtn) {
    searchWrap.classList.remove('open');
    searchResults?.classList.add('hidden');
  }
});

// ============================================================
// MENU DO USUÁRIO: abrir/fechar ao clicar
// ============================================================
const userMenuWrap = document.querySelector('.user-menu-wrap');
const userMenuBtn  = userMenuWrap?.querySelector('.user-menu-btn');

userMenuBtn?.addEventListener('click', (e) => {
  e.preventDefault();
  e.stopPropagation();
  userMenuWrap.classList.toggle('open');
});

document.addEventListener('click', e => {
  if (userMenuWrap && !userMenuWrap.contains(e.target)) {
    userMenuWrap.classList.remove('open');
  }
});

// ============================================================
// CARRINHO: contador e feedback visual
// ============================================================
function atualizarContadorCarrinho(qtd) {
  const badge = document.getElementById('cartCount');
  if (badge) {
    badge.textContent = qtd;
    badge.classList.add('bounce');
    setTimeout(() => badge.classList.remove('bounce'), 400);
  }
}

// Toast notification
function showToast(msg, tipo = 'success') {
  const toast = document.createElement('div');
  const cores = { success: '#10b981', error: '#ef4444', info: '#3b82f6', warning: '#f59e0b' };
  toast.style.cssText = `
    position:fixed;bottom:28px;left:50%;transform:translateX(-50%) translateY(80px);
    background:${cores[tipo]||cores.success};color:#fff;padding:12px 20px;
    border-radius:10px;font-size:14px;font-weight:600;z-index:9999;
    box-shadow:0 4px 16px rgba(0,0,0,.2);transition:transform 300ms ease;
    white-space:nowrap;max-width:90vw;text-align:center;
  `;
  toast.textContent = msg;
  document.body.appendChild(toast);
  requestAnimationFrame(() => {
    toast.style.transform = 'translateX(-50%) translateY(0)';
  });
  setTimeout(() => {
    toast.style.transform = 'translateX(-50%) translateY(80px)';
    setTimeout(() => toast.remove(), 320);
  }, 3000);
}

// ============================================================
// LAZY LOADING DE IMAGENS
// ============================================================
if ('IntersectionObserver' in window) {
  const imgObserver = new IntersectionObserver((entries, obs) => {
    entries.forEach(entry => {
      if (entry.isIntersecting) {
        const img = entry.target;
        if (img.dataset.src) { img.src = img.dataset.src; delete img.dataset.src; }
        img.classList.add('loaded');
        obs.unobserve(img);
      }
    });
  }, { rootMargin: '100px' });

  document.querySelectorAll('img[loading="lazy"]').forEach(img => imgObserver.observe(img));
}

// ============================================================
// ANIMAÇÕES AO ENTRAR NA VIEWPORT
// ============================================================
if ('IntersectionObserver' in window) {
  const animObserver = new IntersectionObserver((entries) => {
    entries.forEach(entry => {
      if (entry.isIntersecting) {
        entry.target.classList.add('visible');
        animObserver.unobserve(entry.target);
      }
    });
  }, { threshold: 0.1 });

  document.querySelectorAll('.prod-card, .cat-card, .step, .depo-card, .metric-card').forEach(el => {
    el.style.opacity = '0';
    el.style.transform = 'translateY(20px)';
    el.style.transition = 'opacity 400ms ease, transform 400ms ease';
    animObserver.observe(el);
  });

  document.addEventListener('animationframe', () => {
    document.querySelectorAll('.visible').forEach(el => {
      el.style.opacity = '1';
      el.style.transform = 'none';
    });
  });

  // Fallback direto
  setTimeout(() => {
    document.querySelectorAll('[style*="opacity: 0"]').forEach(el => {
      el.style.opacity = '1';
      el.style.transform = 'none';
    });
  }, 100);
}

// ============================================================
// SMOOTH SCROLL
// ============================================================
document.querySelectorAll('a[href^="#"]').forEach(a => {
  a.addEventListener('click', function(e) {
    const target = document.querySelector(this.getAttribute('href'));
    if (target) {
      e.preventDefault();
      const top = target.getBoundingClientRect().top + window.scrollY - 80;
      window.scrollTo({ top, behavior: 'smooth' });
    }
  });
});

// ============================================================
// FLASH AUTO-DISMISS
// ============================================================
document.querySelectorAll('.flash').forEach(f => {
  setTimeout(() => { f.style.opacity = '0'; f.style.transition = 'opacity 500ms ease'; }, 4500);
  setTimeout(() => f.remove(), 5000);
  f.querySelector('.flash-close')?.addEventListener('click', () => f.remove());
});

// ============================================================
// COUNTER ANIMATION (métricas)
// ============================================================
function animateCounter(el) {
  const target = parseInt(el.textContent.replace(/\D/g, '')) || 0;
  if (target === 0) return;
  let current  = 0;
  const step   = Math.ceil(target / 40);
  const timer  = setInterval(() => {
    current = Math.min(current + step, target);
    el.textContent = current.toLocaleString('pt-MZ');
    if (current >= target) clearInterval(timer);
  }, 25);
}

// ============================================================
// UTILITÁRIOS
// ============================================================
function escHtml(str) {
  return String(str).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}

function debounce(fn, delay) {
  let t;
  return (...args) => { clearTimeout(t); t = setTimeout(() => fn(...args), delay); };
}

// ============================================================
// FORMULÁRIOS: feedback de loading
// ============================================================
document.querySelectorAll('form:not([data-no-load])').forEach(form => {
  form.addEventListener('submit', function() {
    const btn = this.querySelector('[type=submit]');
    if (btn && !btn.classList.contains('no-load')) {
      btn.disabled = true;
      const original = btn.textContent;
      btn.textContent = 'A processar...';
      btn.dataset.original = original;
    }
  });
});

// ============================================================
// GALERIA: swipe mobile
// ============================================================
const galleryMain = document.querySelector('.gallery-main');
if (galleryMain) {
  let startX;
  galleryMain.addEventListener('touchstart', e => { startX = e.touches[0].clientX; }, { passive: true });
  galleryMain.addEventListener('touchend', e => {
    const diff = startX - e.changedTouches[0].clientX;
    if (Math.abs(diff) > 50) {
      const thumbs = document.querySelectorAll('.thumb');
      const active = Array.from(thumbs).findIndex(t => t.classList.contains('active'));
      const next   = diff > 0 ? Math.min(active + 1, thumbs.length - 1) : Math.max(active - 1, 0);
      thumbs[next]?.click();
    }
  });
}

// ============================================================
// INPUT MASCARAS (telefone)
// ============================================================
document.querySelectorAll('input[type="tel"]').forEach(input => {
  input.addEventListener('input', function() {
    let v = this.value.replace(/\D/g,'');
    if (v.length > 12) v = v.slice(0, 12);
    if (v.startsWith('258')) {
      v = v.replace(/^(258)(\d{2})(\d{3})(\d{4})$/, '+$1 $2 $3 $4');
    } else {
      v = v.replace(/^(\d{2})(\d{3})(\d{4})$/, '+258 $1 $2 $3');
    }
    this.value = v;
  });
});

// ============================================================
// BACK TO TOP
// ============================================================
const backBtn = document.createElement('button');
backBtn.innerHTML = '↑';
backBtn.style.cssText = 'position:fixed;bottom:90px;right:28px;width:40px;height:40px;border-radius:50%;background:var(--gray-800);color:#fff;border:none;font-size:18px;cursor:pointer;opacity:0;transition:opacity 300ms;z-index:89;display:flex;align-items:center;justify-content:center;';
backBtn.addEventListener('click', () => window.scrollTo({ top: 0, behavior: 'smooth' }));
document.body.appendChild(backBtn);

window.addEventListener('scroll', () => {
  backBtn.style.opacity = window.scrollY > 400 ? '1' : '0';
}, { passive: true });

// ============================================================
// CSS ANIMATION: bounce para badge carrinho
// ============================================================
const style = document.createElement('style');
style.textContent = `
  @keyframes bounce { 0%,100%{transform:scale(1)} 50%{transform:scale(1.4)} }
  .bounce { animation: bounce 400ms ease; }
  .site-header.scrolled { box-shadow: 0 2px 20px rgba(0,0,0,.1); }
  .visible { opacity: 1 !important; transform: none !important; }
  .search-empty { padding: 16px; text-align: center; color: var(--gray-400); font-size: 13px; }
`;
document.head.appendChild(style);

console.info('%c★ Ubisse Bolos', 'color:#E91E8C;font-size:16px;font-weight:800;');
