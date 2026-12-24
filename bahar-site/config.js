// Where the site reads its content from (no trailing slash).
//
// STATIC MODE (current — no database): content is read from data/bootstrap.json and
//   data/articles/<id>.json, images from images/. It is edited in the admin panel at admin/ (needs PHP).
window.BAHAR_STATIC = true;
window.BAHAR_API_BASE = './data';

// CONTACT FORM (static mode):
//   './contact.php' — default, for a host with PHP (e.g. cPanel): messages are e-mailed to the first address
//               in the contact page's Studio block and kept in the admin panel (admin/ → پیام‌ها).
//   'mailto'  — any host without PHP: opens the visitor's e-mail app with the message filled in,
//               addressed to BAHAR_CONTACT_EMAIL (or, if empty, the first e-mail in the contact block).
//   'netlify' — Netlify Forms (only when the site is hosted on Netlify).
//   'https://formspree.io/f/xxxxxxx' — a form service: messages arrive by e-mail without opening an app.
window.BAHAR_FORM = './contact.php';
window.BAHAR_CONTACT_EMAIL = '';

// BACKEND MODE (only if a PHP host with the bahar-backend is ever used):
//   window.BAHAR_STATIC = false;
//   window.BAHAR_API_BASE = '/backend/api/v1';                 // backend on the same domain
//   window.BAHAR_API_BASE = 'https://api.example.com/api/v1'; // backend elsewhere (https + cors_origins)

// React is served from this site (vendor/), not from unpkg.com, so the page never goes blank
// when an external CDN is slow or unreachable. support.js reads this map before using a CDN.
window.__resources = {
  'https://unpkg.com/react@18.3.1/umd/react.production.min.js': './vendor/react.production.min.js',
  'https://unpkg.com/react-dom@18.3.1/umd/react-dom.production.min.js': './vendor/react-dom.production.min.js'
};
