PRAGMA foreign_keys = ON;

-- 1. Rôles et permissions
CREATE TABLE ROLE (
    id_role INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL UNIQUE,
    description TEXT
);

CREATE TABLE PERMISSION (
    id_permission INTEGER PRIMARY KEY AUTOINCREMENT,
    code TEXT NOT NULL UNIQUE,
    description TEXT
);

CREATE TABLE ROLE_PERMISSION (
    id_role INTEGER NOT NULL,
    id_permission INTEGER NOT NULL,
    PRIMARY KEY (id_role, id_permission),
    FOREIGN KEY (id_role) REFERENCES ROLE(id_role) ON DELETE CASCADE,
    FOREIGN KEY (id_permission) REFERENCES PERMISSION(id_permission) ON DELETE CASCADE
);

-- 2. Utilisateurs et journal d'audit
CREATE TABLE USERS (
    id_user INTEGER PRIMARY KEY AUTOINCREMENT,
    full_name TEXT NOT NULL,
    email TEXT NOT NULL UNIQUE,
    password_hash TEXT NOT NULL,
    is_active INTEGER NOT NULL DEFAULT 1 CHECK (is_active IN (0, 1)),
    registration_status TEXT NOT NULL DEFAULT 'accepted' CHECK (registration_status IN ('pending', 'accepted', 'rejected')),
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    id_role INTEGER NOT NULL,
    FOREIGN KEY (id_role) REFERENCES ROLE(id_role)
);

CREATE TABLE AUDIT_LOG (
    id_log INTEGER PRIMARY KEY AUTOINCREMENT,
    action TEXT NOT NULL,
    entity_name TEXT NOT NULL,
    entity_id TEXT,
    details TEXT,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    id_user INTEGER,
    FOREIGN KEY (id_user) REFERENCES USERS(id_user) ON DELETE SET NULL
);

-- 3. Clients, catalogue et commandes
CREATE TABLE CUSTOMER (
    id_customer INTEGER PRIMARY KEY AUTOINCREMENT,
    full_name TEXT NOT NULL,
    phone TEXT,
    address TEXT,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE CATEGORY (
    id_category INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL UNIQUE,
    description TEXT
);

CREATE TABLE PRODUCT (
    id_product INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL,
    description TEXT,
    price REAL NOT NULL DEFAULT 0.0 CHECK (price >= 0),
    image TEXT,
    is_available INTEGER NOT NULL DEFAULT 1 CHECK (is_available IN (0, 1)),
    id_category INTEGER,
    FOREIGN KEY (id_category) REFERENCES CATEGORY(id_category) ON DELETE SET NULL
);

CREATE TABLE ORDER_STATUS (
    id_status INTEGER PRIMARY KEY AUTOINCREMENT,
    label TEXT NOT NULL UNIQUE,
    sort_order INTEGER NOT NULL DEFAULT 0
);

CREATE TABLE ORDERS (
    id_order INTEGER PRIMARY KEY AUTOINCREMENT,
    ordered_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    delivery_address TEXT,
    phone TEXT,
    instructions TEXT,
    total_amount REAL NOT NULL DEFAULT 0.0 CHECK (total_amount >= 0),
    payment_status TEXT NOT NULL DEFAULT 'pending',
    id_customer INTEGER,
    id_user INTEGER,
    id_status INTEGER NOT NULL,
    FOREIGN KEY (id_customer) REFERENCES CUSTOMER(id_customer) ON DELETE SET NULL,
    FOREIGN KEY (id_user) REFERENCES USERS(id_user) ON DELETE SET NULL,
    FOREIGN KEY (id_status) REFERENCES ORDER_STATUS(id_status)
);

CREATE TABLE ORDER_LINE (
    id_order INTEGER NOT NULL,
    id_product INTEGER NOT NULL,
    quantity INTEGER NOT NULL CHECK (quantity > 0),
    unit_price REAL NOT NULL CHECK (unit_price >= 0),
    PRIMARY KEY (id_order, id_product),
    FOREIGN KEY (id_order) REFERENCES ORDERS(id_order) ON DELETE CASCADE,
    FOREIGN KEY (id_product) REFERENCES PRODUCT(id_product)
);

CREATE TABLE PAYMENT (
    id_payment INTEGER PRIMARY KEY AUTOINCREMENT,
    amount REAL NOT NULL CHECK (amount >= 0),
    paid_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    method TEXT NOT NULL,
    id_order INTEGER NOT NULL,
    FOREIGN KEY (id_order) REFERENCES ORDERS(id_order) ON DELETE CASCADE
);

CREATE TABLE ORDER_STATUS_HISTORY (
    id_history INTEGER PRIMARY KEY AUTOINCREMENT,
    changed_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    comment TEXT,
    id_order INTEGER NOT NULL,
    id_status INTEGER NOT NULL,
    id_user INTEGER,
    FOREIGN KEY (id_order) REFERENCES ORDERS(id_order) ON DELETE CASCADE,
    FOREIGN KEY (id_status) REFERENCES ORDER_STATUS(id_status),
    FOREIGN KEY (id_user) REFERENCES USERS(id_user) ON DELETE SET NULL
);

-- 4. Dépenses
CREATE TABLE EXPENSE_CATEGORY (
    id_expense_category INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL UNIQUE
);

CREATE TABLE EXPENSE (
    id_expense INTEGER PRIMARY KEY AUTOINCREMENT,
    label TEXT NOT NULL,
    amount REAL NOT NULL CHECK (amount >= 0),
    expense_date TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    id_expense_category INTEGER,
    FOREIGN KEY (id_expense_category) REFERENCES EXPENSE_CATEGORY(id_expense_category) ON DELETE SET NULL
);

-- Index utiles sur les clés étrangères
CREATE INDEX idx_users_role ON USERS(id_role);
CREATE INDEX idx_audit_log_user ON AUDIT_LOG(id_user);
CREATE INDEX idx_product_category ON PRODUCT(id_category);
CREATE INDEX idx_orders_customer ON ORDERS(id_customer);
CREATE INDEX idx_orders_user ON ORDERS(id_user);
CREATE INDEX idx_orders_status ON ORDERS(id_status);
CREATE INDEX idx_order_line_product ON ORDER_LINE(id_product);
CREATE INDEX idx_payment_order ON PAYMENT(id_order);
CREATE INDEX idx_order_status_history_order ON ORDER_STATUS_HISTORY(id_order);
CREATE INDEX idx_order_status_history_status ON ORDER_STATUS_HISTORY(id_status);
CREATE INDEX idx_order_status_history_user ON ORDER_STATUS_HISTORY(id_user);
CREATE INDEX idx_expense_category ON EXPENSE(id_expense_category);
