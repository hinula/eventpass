// Köprü: arayüzdeki localStorage işlemlerini backend API'sine yönlendirir
async function api(url, body, method = body ? 'POST' : 'GET') {
  const res = await fetch('/api/' + url, {
    method, body: body && JSON.stringify(body),
    headers: { 'Content-Type': 'application/json', Authorization: 'Bearer ' + (currentSession?.token || '') },
  });
  const data = await res.json();
  if (!res.ok) { showToast(data.error, 'error'); throw new Error(data.error); }
  return data;
}

saveEvents = saveUsers = saveTickets = () => {};
loadData = async () => {
  events = await api('events');
  tickets = ['admin', 'customer'].includes(currentSession?.role) ? await api('tickets').catch(() => []) : [];
  renderHeaderAndViews();
};

purchaseTicket = async (eventId) => {
  if (currentSession?.role !== 'customer') return openAuthModal('login');
  const t = await api('tickets', { eventId });
  await loadData();
  openTicketPreviewModal(t.id);
};

const showResult = verifyTicketToken; // arkadaşının sonuç kartı aynen kullanılır
let last = { token: '', at: 0 };
verifyTicketToken = async (token) => {
  if (token === last.token && Date.now() - last.at < 4000) return; // kameranın tekrar okuması
  last = { token, at: Date.now() };
  const { result, ticket } = await api('verify', { token });
  tickets = ticket ? [{ ...ticket, status: result === 'OK' ? 'ACTIVE' : 'USED' }] : [];
  showResult(token);
};

deleteEvent = async (id) => { await api('events/' + encodeURIComponent(id), null, 'DELETE'); await loadData(); };
resetDemoData = () => showToast('Veriler artık sunucuda tutuluyor.', 'info');

// Formları asıl dinleyicilerden önce yakala
document.addEventListener('submit', async (e) => {
  e.preventDefault();
  e.stopPropagation();
  const val = (id) => document.getElementById(id).value;
  const form = e.target.id;
  if (form === 'admin-create-event-form') {
    await api('events', { name: val('ev-name'), date: val('ev-date'), time: val('ev-time'),
      location: val('ev-location'), capacity: val('ev-capacity') });
  } else if (form === 'login-form' || form === 'register-form') {
    const { user, token } = form === 'login-form'
      ? await api('login', { identifier: val('login-identifier'), password: val('login-password') })
      : await api('register', { name: val('reg-name'), email: val('reg-email'), password: val('reg-password') });
    startSession(user);
    currentSession.token = token;
    sessionStorage.setItem(SESSION_KEY, JSON.stringify(currentSession));
    closeAuthModal();
  } else return showToast('Şifre sıfırlama bu sürümde desteklenmiyor.', 'info');
  e.target.reset();
  await loadData();
}, true);
