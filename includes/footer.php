</main>
<footer class="footer">
  <div><strong>WMS</strong> — Warehouse Management System</div>
  <div>© <?php echo date('Y'); ?></div>
</footer>

<script>
(function(){
  const saved = localStorage.getItem('wmsTheme');
  if(saved === 'dark'){
    document.documentElement.classList.add('dark-mode');
  }

  document.addEventListener('DOMContentLoaded', function(){
    const btn = document.getElementById('themeToggle');

    function updateIcon(){
      if(btn){
        btn.textContent = document.documentElement.classList.contains('dark-mode') ? '☀️' : '🌙';
      }
    }

    updateIcon();

    btn?.addEventListener('click', function(){
      document.documentElement.classList.toggle('dark-mode');
      localStorage.setItem('wmsTheme', document.documentElement.classList.contains('dark-mode') ? 'dark' : 'light');
      updateIcon();
    });
  });
})();
</script>

<script>
document.addEventListener('DOMContentLoaded', function(){
  const btn = document.getElementById('hamburgerBtn');
  const nav = document.getElementById('mainNav');
  if(!btn || !nav) return;

  btn.addEventListener('click', function(){
    nav.classList.toggle('open');
    btn.classList.toggle('active');
    btn.setAttribute('aria-expanded', nav.classList.contains('open') ? 'true' : 'false');
  });

  nav.querySelectorAll('a').forEach(function(link){
    link.addEventListener('click', function(){
      nav.classList.remove('open');
      btn.classList.remove('active');
      btn.setAttribute('aria-expanded', 'false');
    });
  });
});
</script>

<script src="assets/js/wms-popups.js"></script>
</body>
</html>
