// ── TAB SWITCHER ──
function showTab(id, e) {
  document.querySelectorAll('.code-panel').forEach(p => p.classList.remove('active'));
  document.querySelectorAll('.code-tab').forEach(t => t.classList.remove('active'));
  document.getElementById('tab-' + id).classList.add('active');
  if (e && e.target) e.target.classList.add('active');
}

// ── COPY INSTALL COMMAND ──
function copyInstall() {
  navigator.clipboard.writeText('npx create-kobar nama-project').then(() => {
    const t = document.getElementById('toast');
    t.classList.add('show');
    setTimeout(() => t.classList.remove('show'), 2000);
  });
}

// ── MOBILE NAV DRAWER ──
function openDrawer() {
  document.getElementById('nav-drawer').classList.add('open');
  document.body.style.overflow = 'hidden';
}

function closeDrawer() {
  document.getElementById('nav-drawer').classList.remove('open');
  document.body.style.overflow = '';
}

// ── SCROLL ANIMATE ──
const observer = new IntersectionObserver((entries) => {
  entries.forEach(e => {
    if (e.isIntersecting) {
      e.target.style.opacity = '1';
      e.target.style.transform = 'translateY(0)';
    }
  });
}, { threshold: 0.1 });

document.querySelectorAll('.fitur-card, .dsl-item, .step').forEach(el => {
  el.style.opacity = '0';
  el.style.transform = 'translateY(20px)';
  el.style.transition = 'opacity 0.4s ease, transform 0.4s ease';
  observer.observe(el);
});
