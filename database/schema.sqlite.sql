-- PetSmart schema for SQLite (local development). Used by database/install.php.

CREATE TABLE IF NOT EXISTS users (
    id            INTEGER PRIMARY KEY AUTOINCREMENT,
    name          TEXT NOT NULL,
    email         TEXT NOT NULL UNIQUE COLLATE NOCASE,
    password_hash TEXT NOT NULL,
    phone         TEXT NULL,
    address       TEXT NULL,
    city          TEXT NULL,
    created_at    TEXT NOT NULL,
    updated_at    TEXT NOT NULL
);

CREATE TABLE IF NOT EXISTS admins (
    id            INTEGER PRIMARY KEY AUTOINCREMENT,
    username      TEXT NOT NULL UNIQUE COLLATE NOCASE,
    name          TEXT NOT NULL,
    password_hash TEXT NOT NULL,
    last_login_at TEXT NULL,
    created_at    TEXT NOT NULL
);

CREATE TABLE IF NOT EXISTS categories (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    name       TEXT NOT NULL,
    slug       TEXT NOT NULL UNIQUE,
    tagline    TEXT NULL,
    image      TEXT NULL,
    sort_order INTEGER NOT NULL DEFAULT 0
);

CREATE TABLE IF NOT EXISTS products (
    id            INTEGER PRIMARY KEY AUTOINCREMENT,
    category_id   INTEGER NULL REFERENCES categories(id) ON DELETE SET NULL,
    name          TEXT NOT NULL,
    description   TEXT NULL,
    price         NUMERIC NOT NULL,
    compare_price NUMERIC NULL,
    stock         INTEGER NOT NULL DEFAULT 0,
    image         TEXT NULL,
    is_active     INTEGER NOT NULL DEFAULT 1,
    is_featured   INTEGER NOT NULL DEFAULT 0,
    created_at    TEXT NOT NULL,
    updated_at    TEXT NOT NULL
);
CREATE INDEX IF NOT EXISTS idx_products_category ON products(category_id);

CREATE TABLE IF NOT EXISTS pets (
    id           INTEGER PRIMARY KEY AUTOINCREMENT,
    name         TEXT NOT NULL,
    species      TEXT NOT NULL,
    breed        TEXT NULL,
    age_months   INTEGER NOT NULL DEFAULT 0,
    gender       TEXT NOT NULL DEFAULT 'unknown',
    size         TEXT NOT NULL DEFAULT 'medium',
    vaccinated   INTEGER NOT NULL DEFAULT 0,
    description  TEXT NULL,
    adoption_fee NUMERIC NOT NULL DEFAULT 0,
    image        TEXT NULL,
    status       TEXT NOT NULL DEFAULT 'available',
    created_at   TEXT NOT NULL,
    updated_at   TEXT NOT NULL
);
CREATE INDEX IF NOT EXISTS idx_pets_status ON pets(status);

CREATE TABLE IF NOT EXISTS adoption_requests (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    pet_id     INTEGER NOT NULL REFERENCES pets(id) ON DELETE CASCADE,
    user_id    INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    phone      TEXT NOT NULL,
    home_type  TEXT NOT NULL,
    other_pets INTEGER NOT NULL DEFAULT 0,
    message    TEXT NULL,
    status     TEXT NOT NULL DEFAULT 'pending',
    admin_note TEXT NULL,
    created_at TEXT NOT NULL,
    updated_at TEXT NOT NULL
);
CREATE INDEX IF NOT EXISTS idx_adoptions_status ON adoption_requests(status);

CREATE TABLE IF NOT EXISTS orders (
    id             INTEGER PRIMARY KEY AUTOINCREMENT,
    order_number   TEXT NOT NULL UNIQUE,
    user_id        INTEGER NULL REFERENCES users(id) ON DELETE SET NULL,
    status         TEXT NOT NULL DEFAULT 'pending',
    subtotal       NUMERIC NOT NULL,
    delivery_fee   NUMERIC NOT NULL DEFAULT 0,
    total          NUMERIC NOT NULL,
    payment_method TEXT NOT NULL DEFAULT 'cod',
    ship_name      TEXT NOT NULL,
    ship_phone     TEXT NOT NULL,
    ship_address   TEXT NOT NULL,
    ship_city      TEXT NOT NULL,
    notes          TEXT NULL,
    created_at     TEXT NOT NULL,
    updated_at     TEXT NOT NULL
);
CREATE INDEX IF NOT EXISTS idx_orders_user ON orders(user_id);
CREATE INDEX IF NOT EXISTS idx_orders_created ON orders(created_at);

CREATE TABLE IF NOT EXISTS order_items (
    id           INTEGER PRIMARY KEY AUTOINCREMENT,
    order_id     INTEGER NOT NULL REFERENCES orders(id) ON DELETE CASCADE,
    product_id   INTEGER NULL REFERENCES products(id) ON DELETE SET NULL,
    product_name TEXT NOT NULL,
    unit_price   NUMERIC NOT NULL,
    quantity     INTEGER NOT NULL,
    line_total   NUMERIC NOT NULL
);

CREATE TABLE IF NOT EXISTS reviews (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id     INTEGER NULL REFERENCES users(id) ON DELETE CASCADE,
    author_name TEXT NOT NULL,
    avatar      TEXT NULL,
    rating      INTEGER NOT NULL,
    body        TEXT NOT NULL,
    is_approved INTEGER NOT NULL DEFAULT 0,
    created_at  TEXT NOT NULL
);

CREATE TABLE IF NOT EXISTS contact_messages (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    name       TEXT NOT NULL,
    email      TEXT NOT NULL,
    subject    TEXT NOT NULL,
    message    TEXT NOT NULL,
    is_read    INTEGER NOT NULL DEFAULT 0,
    created_at TEXT NOT NULL
);

CREATE TABLE IF NOT EXISTS password_resets (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id    INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    token_hash TEXT NOT NULL UNIQUE,
    expires_at TEXT NOT NULL,
    used_at    TEXT NULL,
    created_at TEXT NOT NULL
);

CREATE TABLE IF NOT EXISTS login_attempts (
    id           INTEGER PRIMARY KEY AUTOINCREMENT,
    scope        TEXT NOT NULL,
    identifier   TEXT NOT NULL,
    ip           TEXT NOT NULL,
    attempted_at TEXT NOT NULL
);
CREATE INDEX IF NOT EXISTS idx_attempts_lookup ON login_attempts(scope, identifier, attempted_at);
CREATE INDEX IF NOT EXISTS idx_attempts_ip ON login_attempts(scope, ip, attempted_at);
