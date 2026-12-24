const fs = require('fs');
const path = require('path');
const out = path.join(__dirname, 'dist');
fs.rmSync(out, { recursive: true, force: true });
fs.mkdirSync(out, { recursive: true });
fs.copyFileSync(path.join(__dirname, 'index.html'), path.join(out, 'index.html'));
const apiUrl = (process.env.EVENTPASS_API_URL || 'http://localhost:8080/api').replace(/\/$/, '');
fs.writeFileSync(path.join(out, 'config.js'), `window.EVENTPASS_CONFIG = { API_URL: ${JSON.stringify(apiUrl)} };\n`);
console.log('EventPass frontend build completed. API:', apiUrl);
