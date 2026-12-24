const express = require('express');
const crypto = require('node:crypto');
const fs = require('node:fs');
const db = require('./db');
const { sign, unsign, hashPassword, checkPassword, createSession, auth } = require('./security');

const app = express();
app.use(express.json({ limit: '10kb' }));
const fail = (res, status, error) => res.status(status).json({ error });

// Yönetici ve görevli hesapları .env dosyasından gelir
const { ADMIN_PASSWORD, STAFF_PASSWORD } = process.env;
if (!ADMIN_PASSWORD || !STAFF_PASSWORD) throw new Error('.env içinde ADMIN_PASSWORD ve STAFF_PASSWORD gerekli');
const upsert = db.prepare('INSERT INTO users VALUES(?,?,?,?,?) ON CONFLICT(id) DO UPDATE SET hash=excluded.hash');
for (const [u, name, role, pw] of [['busenur', 'Busenur (Yönetici)', 'admin', ADMIN_PASSWORD],
  ['hiranur', 'Hiranur (Yönetici)', 'admin', ADMIN_PASSWORD], ['gorevli', 'Kapı Görevlisi', 'staff', STAFF_PASSWORD]])
  upsert.run('priv-' + u, name, u + '@eventpass.local', role, hashPassword(pw));

/* ---- Kimlik doğrulama ---- */
const login = (res, u) => res.json({ user: { id: u.id, name: u.name, email: u.email, role: u.role }, token: createSession(u) });

app.post('/api/register', (req, res) => {
  const name = String(req.body.name || '').trim(), email = String(req.body.email || '').trim().toLowerCase();
  const password = String(req.body.password || '');
  if (!name || !/^\S+@\S+\.\S+$/.test(email) || email.endsWith('@eventpass.local') || password.length < 6)
    return fail(res, 400, 'Bilgiler geçersiz (şifre en az 6 karakter).');
  const u = { id: crypto.randomUUID(), name, email, role: 'customer' };
  try { db.prepare('INSERT INTO users VALUES(?,?,?,?,?)').run(u.id, name, email, u.role, hashPassword(password)); }
  catch { return fail(res, 409, 'Bu e-posta zaten kayıtlı.'); }
  login(res, u);
});

const attempts = new Map(); // kaba kuvvet koruması
app.post('/api/login', (req, res) => {
  let id = String(req.body.identifier || '').trim().toLowerCase();
  if (!id.includes('@')) id += '@eventpass.local';
  const a = attempts.get(req.ip);
  if (a?.count >= 5 && a.until > Date.now()) return fail(res, 429, 'Çok fazla deneme. 1 dakika bekleyin.');
  const u = db.prepare('SELECT * FROM users WHERE email=?').get(id);
  if (!u || !checkPassword(String(req.body.password || ''), u.hash)) {
    attempts.set(req.ip, { count: (a?.until > Date.now() ? a.count : 0) + 1, until: Date.now() + 60e3 });
    return fail(res, 401, 'E-posta veya şifre hatalı.');
  }
  attempts.delete(req.ip);
  login(res, u);
});

/* ---- Etkinlikler ---- */
app.get('/api/events', (req, res) => res.json(db.prepare('SELECT * FROM events ORDER BY date').all()));

app.post('/api/events', auth('admin'), (req, res) => {
  const { name, date, time, location } = req.body, capacity = Number(req.body.capacity);
  if (![name, date, time, location].every((v) => typeof v === 'string' && v.trim()) ||
      !Number.isInteger(capacity) || capacity < 1 || capacity > 10000) return fail(res, 400, 'Etkinlik bilgileri geçersiz.');
  db.prepare('INSERT INTO events VALUES(?,?,?,?,?,?,?)')
    .run(crypto.randomUUID(), name.trim(), date, time, location.trim(), capacity, capacity);
  res.status(201).json({ ok: true });
});

app.delete('/api/events/:id', auth('admin'), (req, res) => {
  db.prepare('DELETE FROM events WHERE id=?').run(req.params.id);
  res.json({ ok: true });
});

/* ---- Bilet alma: KONTENJAN + BENZERSİZ TOKEN ---- */
app.post('/api/tickets', auth('customer'), (req, res) => {
  db.exec('BEGIN IMMEDIATE'); // ya hepsi olur ya hiçbiri
  try {
    const ev = db.prepare('UPDATE events SET remaining = remaining - 1 WHERE id=? AND remaining > 0 RETURNING *')
      .get(String(req.body.eventId));
    if (!ev) { db.exec('ROLLBACK'); return fail(res, 409, 'Kontenjan dolu veya etkinlik yok.'); }
    const t = {
      id: sign(crypto.randomUUID()), // QR içine yazılan imzalı token
      code: 'EP-' + crypto.randomBytes(5).toString('hex').toUpperCase(),
      eventId: ev.id, userId: req.user.id, eventName: ev.name, eventDate: `${ev.date} ${ev.time}`,
      eventLocation: ev.location, attendeeName: req.user.name, attendeeEmail: req.user.email,
      status: 'ACTIVE', createdAt: new Date().toISOString(), usedAt: null,
    };
    const keys = Object.keys(t);
    db.prepare(`INSERT INTO tickets(${keys}) VALUES(${keys.map(() => '?')})`).run(...Object.values(t));
    db.exec('COMMIT');
    res.status(201).json(t);
  } catch {
    db.exec('ROLLBACK'); // kontenjan da geri alınır
    fail(res, 409, 'Bu etkinlik için zaten biletiniz var.');
  }
});

app.get('/api/tickets', auth('customer', 'admin'), (req, res) => {
  const all = req.user.role === 'admin';
  res.json(db.prepare(`SELECT * FROM tickets ${all ? '' : 'WHERE userId=?'} ORDER BY createdAt DESC`)
    .all(...(all ? [] : [req.user.id])));
});

/* ---- BİLET DOĞRULAMA API'si ---- */
app.post('/api/verify', auth('staff', 'admin'), (req, res) => {
  const input = String(req.body.token || '').trim();
  const isCode = input.toUpperCase().startsWith('EP-'); // elle giriş için kısa kod
  if (!isCode && !unsign(input)) return res.json({ result: 'INVALID' }); // sahte imza
  const column = isCode ? 'code' : 'id', value = isCode ? input.toUpperCase() : input;
  // Tek sorguda kontrol + işaretleme: aynı bilet iki kez geçemez
  const used = db.prepare(`UPDATE tickets SET status='USED', usedAt=? WHERE ${column}=? AND status='ACTIVE' RETURNING *`)
    .get(new Date().toISOString(), value);
  if (used) return res.json({ result: 'OK', ticket: used });
  const ticket = db.prepare(`SELECT * FROM tickets WHERE ${column}=?`).get(value);
  res.json(ticket ? { result: 'USED', ticket } : { result: 'INVALID' });
});

/* ---- Arayüz ---- */
app.get('/api.js', (req, res) => res.sendFile(require('node:path').join(__dirname, '../frontend/api.js')));
app.get('/', (req, res) => {
  const html = fs.readFileSync(require('node:path').join(__dirname, '../frontend/index.html'), 'utf8')
    .replace(/secret: '[^']*'/g, "secret: ''") // eski gömülü şifreler tarayıcıya gitmesin
    .replace(/<\/body>(?![\s\S]*<\/body>)/, '<script src="/api.js"></script></body>');
  res.send(html);
});

app.listen(3000, () => console.log('EventPass hazır: http://localhost:3000'));
