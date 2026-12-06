// Ikon Lucide
lucide.createIcons();

// Menu samping di HP
const sidebar = document.getElementById('sidebar');
const overlay = document.getElementById('overlay');

function bukaMenu() {
  sidebar.classList.remove('-translate-x-full');
  overlay.classList.remove('hidden');
}
function tutupMenu() {
  sidebar.classList.add('-translate-x-full');
  overlay.classList.add('hidden');
}
document.getElementById('openSidebar').addEventListener('click', bukaMenu);
document.getElementById('closeSidebar').addEventListener('click', tutupMenu);
overlay.addEventListener('click', tutupMenu);

// Menu pengguna (pojok kanan atas)
const userButton = document.getElementById('userButton');
const userMenu   = document.getElementById('userMenu');

userButton.addEventListener('click', (e) => {
  e.stopPropagation();
  const buka = userMenu.classList.toggle('hidden') === false;
  userButton.setAttribute('aria-expanded', buka);
});
document.addEventListener('click', (e) => {
  if (!userMenu.contains(e.target)) {
    userMenu.classList.add('hidden');
    userButton.setAttribute('aria-expanded', 'false');
  }
});
document.addEventListener('keydown', (e) => {
  if (e.key === 'Escape') {
    userMenu.classList.add('hidden');
    tutupMenu();
  }
});
