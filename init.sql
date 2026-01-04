CREATE TABLE IF NOT EXISTS clicks (
    id INTEGER PRIMARY KEY AUTOINCREMENT,

    slug TEXT NOT NULL,
    target TEXT NOT NULL,

    ts DATETIME NOT NULL,

    ip TEXT,
    user_agent TEXT,
    referer TEXT,

    method TEXT,
    host TEXT,
    request_uri TEXT
);

-- Таблица для хранения ссылок и шорткатов
CREATE TABLE IF NOT EXISTS links (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    slug TEXT NOT NULL UNIQUE,
    target TEXT NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    last_accessed DATETIME
);

-- Таблица для хранения пароля администратора
CREATE TABLE IF NOT EXISTS admin (
    id INTEGER PRIMARY KEY CHECK (id = 1),
    password TEXT NOT NULL
);
