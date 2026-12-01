/**
 * SmartSale AI — main.js
 */

// ── CSRF из мета-тега ─────────────────────────────────────
function getCsrf() {
  return document.querySelector('meta[name="csrf-token"]')?.content || '';
}

// ── Форматирование суммы ──────────────────────────────────
function fmtPrice(num) {
  return num.toLocaleString('ru-RU') + ' ₸';
}

// ── Добавить в корзину ────────────────────────────────────
document.addEventListener('click', function(e) {
  const btn = e.target.closest('[data-action="add-to-cart"]');
  if (!btn) return;
  e.preventDefault();

  const pid = parseInt(btn.dataset.id);
  // Если на странице товара — берём qty из input
  let qty = 1;
  if (btn.dataset.qtySorce || btn.dataset.qtySource) {
    const qtyEl = document.getElementById('qty');
    if (qtyEl) qty = Math.max(1, parseInt(qtyEl.value) || 1);
  }

  const original = btn.textContent;
  btn.disabled = true;
  btn.textContent = '...';

  fetch('/smartsale/api/cart.php', {
    method:  'POST',
    headers: {'Content-Type': 'application/json'},
    body: JSON.stringify({ action: 'add', product_id: pid, quantity: qty, csrf_token: getCsrf() })
  })
  .then(r => r.json())
  .then(data => {
    if (data.success) {
      btn.textContent = 'Себетте ✓';
      btn.classList.add('in-cart');
      // Обновляем badge в шапке
      updateCartBadge(data.cart_count);
      setTimeout(() => {
        btn.disabled = false;
        btn.textContent = original;
        btn.classList.remove('in-cart');
      }, 2000);
    } else if (data.redirect) {
      window.location.href = data.redirect;
    } else {
      btn.disabled = false;
      btn.textContent = original;
    }
  })
  .catch(() => {
    btn.disabled = false;
    btn.textContent = original;
  });
});

// ── Избранное ─────────────────────────────────────────────
document.addEventListener('click', function(e) {
  const btn = e.target.closest('[data-action="toggle-fav"]');
  if (!btn) return;
  e.preventDefault();

  const pid = parseInt(btn.dataset.id);

  fetch('/smartsale/api/favorites.php', {
    method:  'POST',
    headers: {'Content-Type': 'application/json'},
    body: JSON.stringify({ product_id: pid, csrf_token: getCsrf() })
  })
  .then(r => r.json())
  .then(data => {
    if (data.success) {
      btn.classList.toggle('active', data.is_favorite);
      // Если это кнопка на странице товара (product-fav-btn)
      if (btn.classList.contains('product-fav-btn')) {
        btn.textContent = data.is_favorite ? '♥ Таңдаулыда' : '♡ Таңдаулыға';
        btn.classList.toggle('btn-danger',  data.is_favorite);
        btn.classList.toggle('btn-outline', !data.is_favorite);
      }
    } else if (data.redirect) {
      window.location.href = data.redirect;
    }
  })
  .catch(() => {});
});

// ── +/− количество на странице товара ────────────────────
document.addEventListener('click', function(e) {
  const btn = e.target.closest('.qty-btn');
  if (!btn) return;
  const wrap  = btn.closest('.qty-wrap');
  if (!wrap) return;
  const input = wrap.querySelector('.qty-input') || wrap.querySelector('#qty');
  if (!input) return;
  const dir = parseInt(btn.dataset.dir || (btn.textContent === '+' ? 1 : -1));
  const max = parseInt(input.max) || 999;
  input.value = Math.max(1, Math.min(max, parseInt(input.value || 1) + dir));
});

// ── Обновить badge корзины в шапке ────────────────────────
function updateCartBadge(count) {
  const cartBtn = document.querySelector('.hbtn[href*="cart"]');
  if (!cartBtn) return;
  let badge = cartBtn.querySelector('.hbtn-badge');
  if (count > 0) {
    if (!badge) {
      badge = document.createElement('span');
      badge.className = 'hbtn-badge';
      cartBtn.appendChild(badge);
    }
    badge.textContent = count;
  } else if (badge) {
    badge.remove();
  }
}

// ── Автоскрытие flash-сообщений ───────────────────────────
document.querySelectorAll('.alert').forEach(el => {
  setTimeout(() => {
    el.style.transition = 'opacity .4s';
    el.style.opacity = '0';
    setTimeout(() => el.remove(), 400);
  }, 5000);
});
