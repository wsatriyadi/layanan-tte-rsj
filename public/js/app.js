// Layanan TTE RSJ Sambang Lihum — JS ringan tanpa build step.
(function () {
  // Menu laci di HP
  var tombolMenu = document.querySelector('.tombol-menu');
  var sidebar = document.querySelector('.sidebar');
  if (tombolMenu && sidebar) {
    tombolMenu.addEventListener('click', function () {
      sidebar.classList.toggle('buka');
    });
  }

  // Isian bersyarat: TTE dijalankan orang lain/bawahan
  var cekAdmin = document.getElementById('dijalankan_admin');
  var blokAdmin = document.getElementById('blok-admin');
  if (cekAdmin && blokAdmin) {
    var sesuaikan = function () {
      blokAdmin.style.display = cekAdmin.checked ? '' : 'none';
      blokAdmin.querySelectorAll('input').forEach(function (el) {
        el.required = cekAdmin.checked;
      });
    };
    cekAdmin.addEventListener('change', sesuaikan);
    sesuaikan();
  }

  // Kompres foto JPG/PNG > 2 MB di browser sebelum dikirim.
  var MAKS = 2 * 1024 * 1024;
  function kompresFoto(file) {
    return new Promise(function (selesai) {
      var img = new Image();
      var url = URL.createObjectURL(file);
      img.onload = function () {
        URL.revokeObjectURL(url);
        var skala = Math.min(1, 2000 / Math.max(img.width, img.height));
        var kanvas = document.createElement('canvas');
        kanvas.width = Math.round(img.width * skala);
        kanvas.height = Math.round(img.height * skala);
        kanvas.getContext('2d').drawImage(img, 0, 0, kanvas.width, kanvas.height);
        var kualitas = 0.85;
        var coba = function () {
          kanvas.toBlob(function (blob) {
            if (!blob) return selesai(file);
            if (blob.size <= MAKS || kualitas <= 0.4) {
              var nama = file.name.replace(/\.[^.]+$/, '') + '.jpg';
              return selesai(new File([blob], nama, { type: 'image/jpeg' }));
            }
            kualitas -= 0.15;
            coba();
          }, 'image/jpeg', kualitas);
        };
        coba();
      };
      img.onerror = function () { URL.revokeObjectURL(url); selesai(file); };
      img.src = url;
    });
  }

  document.querySelectorAll('form[data-kompres]').forEach(function (form) {
    form.addEventListener('submit', function (ev) {
      if (form.dataset.siap === '1') return;
      var perlu = [];
      form.querySelectorAll('input[type=file]').forEach(function (input) {
        if (input.files && input.files[0] && input.files[0].size > MAKS &&
            /^image\/(jpeg|png)$/.test(input.files[0].type)) {
          perlu.push({ input: input, file: input.files[0] });
        }
      });
      if (!perlu.length) return;
      ev.preventDefault();
      var tombol = form.querySelector('[type=submit]');
      if (tombol) { tombol.disabled = true; tombol.textContent = 'Mengompres foto…'; }
      Promise.all(perlu.map(function (p) {
        return kompresFoto(p.file).then(function (hasil) {
          var dt = new DataTransfer();
          dt.items.add(hasil);
          p.input.files = dt.files;
        });
      })).then(function () {
        form.dataset.siap = '1';
        form.requestSubmit();
      });
    });
  });
})();
