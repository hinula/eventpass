// Veritabanı: SQLite (Node.js içinde hazır gelir)
const { DatabaseSync } = require('node:sqlite');
require('node:fs').mkdirSync('data', { recursive: true });
const db = new DatabaseSync('data/eventpass.db');
db.exec(`
PRAGMA foreign_keys = ON;
CREATE TABLE IF NOT EXISTS users(id TEXT PRIMARY KEY, name TEXT, email TEXT UNIQUE, role TEXT, hash TEXT);
CREATE TABLE IF NOT EXISTS events(id TEXT PRIMARY KEY, name TEXT, date TEXT, time TEXT, location TEXT,
  capacity INTEGER CHECK(capacity > 0), remaining INTEGER CHECK(remaining >= 0));
CREATE TABLE IF NOT EXISTS tickets(id TEXT PRIMARY KEY, code TEXT UNIQUE,
  eventId TEXT REFERENCES events(id) ON DELETE CASCADE, userId TEXT REFERENCES users(id),
  eventName TEXT, eventDate TEXT, eventLocation TEXT, attendeeName TEXT, attendeeEmail TEXT,
  status TEXT, createdAt TEXT, usedAt TEXT, UNIQUE(eventId, userId));
`);
module.exports = db;
