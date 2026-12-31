/* Runs before first paint so the gallery is laid out once; undone if the main script never starts. */
document.documentElement.classList.add('js');
window.addEventListener('load', function () {
  if (document.querySelector('[data-gallery]:not(.is-live)')) document.documentElement.classList.remove('js');
});
