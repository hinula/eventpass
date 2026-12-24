const crypto = require('node:crypto');
const SECRET = process.env.TOKEN_SECRET || crypto.randomBytes(32).toString('hex');
const hmac = (v) => crypto.createHmac('sha256', SECRET).update(v).digest('base64url');
const same = (a, b) => a.length === b.length && crypto.timingSafeEqual(Buffer.from(a), Buffer.from(b));

// İmzalı token: veri.imza  (imza, gizli anahtar olmadan üretilemez)
const sign = (data) => `${data}.${hmac(data)}`;
function unsign(token) {
  const [data, sig, extra] = String(token).split('.');
  return data && sig && !extra && same(Buffer.from(sig), Buffer.from(hmac(data))) ? data : null;
}

// Şifreler düz metin saklanmaz: tuz + scrypt
function hashPassword(pw, salt = crypto.randomBytes(16).toString('hex')) {
  return `${salt}:${crypto.scryptSync(pw, salt, 32).toString('hex')}`;
}
const checkPassword = (pw, stored) => same(Buffer.from(hashPassword(pw, stored.split(':')[0])), Buffer.from(stored));

const createSession = (u) => sign(Buffer.from(JSON.stringify(
  { id: u.id, name: u.name, email: u.email, role: u.role, exp: Date.now() + 2 * 3600e3 })).toString('base64url'));

// Yetkilendirme: sadece izin verilen roller geçebilir
const auth = (...roles) => (req, res, next) => {
  const data = unsign((req.headers.authorization || '').replace('Bearer ', ''));
  const user = data && JSON.parse(Buffer.from(data, 'base64url'));
  if (!user?.role || user.exp < Date.now()) return res.status(401).json({ error: 'Oturum açmanız gerekiyor.' });
  if (roles.length && !roles.includes(user.role)) return res.status(403).json({ error: 'Yetkiniz yok.' });
  req.user = user;
  next();
};
module.exports = { sign, unsign, hashPassword, checkPassword, createSession, auth };
