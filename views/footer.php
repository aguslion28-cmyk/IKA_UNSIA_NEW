</main></div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.datatables.net/2.1.8/js/dataTables.min.js"></script>
<script src="https://cdn.datatables.net/2.1.8/js/dataTables.bootstrap5.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.all.min.js"></script>
<script src="<?=url('assets/js/app.js')?>"></script>
<script>
(function(){
  var deferredPrompt = null;
  var installBtn = document.getElementById('installAppBtn');
  if ('serviceWorker' in navigator) {
    window.addEventListener('load', function(){
      navigator.serviceWorker.register('<?=e(url('sw.js'))?>', {scope: '<?=e(url('/'))?>'}).catch(function(){});
    });
  }
  window.addEventListener('beforeinstallprompt', function(event){
    event.preventDefault(); deferredPrompt = event;
    if (installBtn) installBtn.classList.remove('d-none');
  });
  if (installBtn) installBtn.addEventListener('click', function(){
    if (!deferredPrompt) return;
    deferredPrompt.prompt();
    deferredPrompt.userChoice.then(function(){
      deferredPrompt = null; installBtn.classList.add('d-none');
    });
  });
  window.addEventListener('appinstalled', function(){
    if (installBtn) installBtn.classList.add('d-none');
    deferredPrompt = null;
  });
  var logoutLink = document.querySelector('.logout-link');
  if (logoutLink) {
    logoutLink.addEventListener('click', function(e){
      e.preventDefault();
      var href = this.getAttribute('href');
      if (typeof Swal !== 'undefined') {
        Swal.fire({
          title: 'Keluar dari SIBAPER?',
          text: 'Sesi Anda akan diakhiri dan Anda harus masuk kembali.',
          icon: 'question',
          showCancelButton: true,
          confirmButtonColor: '#d33',
          cancelButtonColor: '#6c757d',
          confirmButtonText: 'Ya, Keluar',
          cancelButtonText: 'Batal',
          reverseButtons: true
        }).then(function(result){
          if (result.isConfirmed) {
            window.location.href = href;
          }
        });
      } else if (confirm('Yakin ingin keluar dari SIBAPER?')) {
        window.location.href = href;
      }
    });
  }
})();
</script>
</body></html>
