// Ikon Lucide
lucide.createIcons();

// Tombol tampilkan/sembunyikan password
const pw       = document.getElementById('password');
const btn      = document.getElementById('togglePassword');
const iconHide = document.getElementById('iconHide');
const iconShow = document.getElementById('iconShow');

btn.addEventListener('click', () => {
  const show = pw.type === 'password';
  pw.type = show ? 'text' : 'password';
  iconHide.classList.toggle('hidden', show);
  iconShow.classList.toggle('hidden', !show);
  btn.setAttribute('aria-label', show ? 'Sembunyikan password' : 'Tampilkan password');
});