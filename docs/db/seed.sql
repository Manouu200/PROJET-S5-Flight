-- Données de base pour les rôles, permissions et comptes de démonstration.
-- Les INSERT OR IGNORE permettent de relancer ce fichier sans doublons.

INSERT OR IGNORE INTO ROLE (name, description) VALUES
    ('utilisateur', 'Employé chargé de recevoir les appels, saisir les commandes et en assurer le suivi.'),
    ('gestionnaire', 'Responsable de l’activité commerciale, du catalogue et du suivi global de la pizzeria.'),
    ('administrateur', 'Responsable des comptes utilisateurs, des rôles et des permissions.');

INSERT OR IGNORE INTO PERMISSION (code, description) VALUES
    ('order.create', 'Créer une commande et y ajouter des produits.'),
    ('customer.read', 'Rechercher et consulter les clients.'),
    ('customer.create', 'Enregistrer un nouveau client.'),
    ('customer.update', 'Modifier les coordonnées d’un client.'),
    ('customer.delete', 'Supprimer un client.'),
    ('order.read_own', 'Consulter les commandes enregistrées par soi-même.'),
    ('order.update_own', 'Modifier et suivre les commandes enregistrées par soi-même.'),
    ('order.status.update', 'Mettre à jour le statut de livraison d’une commande.'),
    ('order.payment.update', 'Mettre à jour le statut de paiement d’une commande.'),
    ('order.history.read_own', 'Consulter son historique personnel de commandes et d’actions.'),
    ('dashboard.read', 'Consulter le tableau de bord opérationnel.'),
    ('catalog.read', 'Consulter les produits et catégories.'),
    ('catalog.manage', 'Créer, modifier, désactiver et gérer la disponibilité des produits et catégories.'),
    ('order.read_all', 'Consulter, rechercher et filtrer toutes les commandes.'),
    ('order.history.read_all', 'Consulter l’historique global des commandes et des actions.'),
    ('report.read', 'Consulter les ventes, paiements, dépenses et statistiques.'),
    ('expense.manage', 'Gérer les dépenses de la pizzeria.'),
    ('user.read', 'Consulter les comptes utilisateurs.'),
    ('user.manage', 'Créer, modifier, activer, désactiver et gérer les comptes utilisateurs.'),
    ('user.password.reset', 'Réinitialiser le mot de passe d’un utilisateur.'),
    ('role.manage', 'Attribuer et modifier les rôles des utilisateurs.'),
    ('permission.manage', 'Consulter et modifier les permissions associées aux rôles.'),
    ('audit.read', 'Consulter le journal global des activités.');

-- Employé : saisie et suivi de ses commandes, clients et tableau de bord opérationnel.
INSERT OR IGNORE INTO ROLE_PERMISSION (id_role, id_permission)
SELECT r.id_role, p.id_permission
FROM ROLE r CROSS JOIN PERMISSION p
WHERE r.name = 'utilisateur'
  AND p.code IN ('order.create', 'customer.read', 'customer.create', 'customer.update', 'customer.delete',
                 'order.read_own', 'order.update_own', 'order.status.update',
                 'order.payment.update', 'order.history.read_own', 'dashboard.read');

-- Gestionnaire : droits opérationnels, vue globale, catalogue, finances et historique.
INSERT OR IGNORE INTO ROLE_PERMISSION (id_role, id_permission)
SELECT r.id_role, p.id_permission
FROM ROLE r CROSS JOIN PERMISSION p
WHERE r.name = 'gestionnaire'
  AND p.code IN ('order.create', 'customer.read', 'customer.create', 'customer.update', 'customer.delete',
                 'order.read_own', 'order.update_own', 'order.status.update',
                 'order.payment.update', 'order.history.read_own', 'dashboard.read',
                 'catalog.read', 'catalog.manage', 'order.read_all',
                 'order.history.read_all', 'report.read', 'expense.manage', 'audit.read');

-- Administrateur : gestion des accès et consultation du journal d’activité.
INSERT OR IGNORE INTO ROLE_PERMISSION (id_role, id_permission)
SELECT r.id_role, p.id_permission
FROM ROLE r CROSS JOIN PERMISSION p
WHERE r.name = 'administrateur'
  AND p.code IN ('user.read', 'user.manage', 'user.password.reset',
                 'role.manage', 'permission.manage', 'audit.read');

-- Comptes de démonstration : mot de passe commun « Demo1234! ».
-- Remplacer ces comptes et mots de passe avant tout déploiement réel.
INSERT OR IGNORE INTO USERS (full_name, email, password_hash, id_role)
SELECT 'Employé de démonstration', 'employe@example.com',
       '$2y$12$PvN3PFohnoSwABq1XMUQne/Zqu4yMamtSoRV.W7adY4GDbzFR.QPe', id_role
FROM ROLE WHERE name = 'utilisateur';

INSERT OR IGNORE INTO USERS (full_name, email, password_hash, id_role)
SELECT 'Gestionnaire de démonstration', 'gestionnaire@example.com',
       '$2y$12$PvN3PFohnoSwABq1XMUQne/Zqu4yMamtSoRV.W7adY4GDbzFR.QPe', id_role
FROM ROLE WHERE name = 'gestionnaire';

INSERT OR IGNORE INTO USERS (full_name, email, password_hash, id_role)
SELECT 'Administrateur de démonstration', 'admin@example.com',
       '$2y$12$PvN3PFohnoSwABq1XMUQne/Zqu4yMamtSoRV.W7adY4GDbzFR.QPe', id_role
FROM ROLE WHERE name = 'administrateur';

-- Clients de démonstration (les téléphones évitent les doublons à la relance).
INSERT INTO CUSTOMER (full_name, phone, address)
SELECT 'Client de démonstration', '0600000000', '1 rue de la Pizzeria'
WHERE NOT EXISTS (SELECT 1 FROM CUSTOMER WHERE phone = '0600000000');

INSERT INTO CUSTOMER (full_name, phone, address)
SELECT 'Rakoto Andry', '0340000001', 'Analamahitsy, Antananarivo'
WHERE NOT EXISTS (SELECT 1 FROM CUSTOMER WHERE phone = '0340000001');

INSERT INTO CUSTOMER (full_name, phone, address)
SELECT 'Rabe Mialy', '0340000002', 'Ankadifotsy, Antananarivo'
WHERE NOT EXISTS (SELECT 1 FROM CUSTOMER WHERE phone = '0340000002');

INSERT INTO CUSTOMER (full_name, phone, address)
SELECT 'Randria Hery', '0340000003', 'Isoraka, Antananarivo'
WHERE NOT EXISTS (SELECT 1 FROM CUSTOMER WHERE phone = '0340000003');

INSERT INTO CUSTOMER (full_name, phone, address)
SELECT 'Rasoa Lalao', '0340000004', 'Ambohijatovo, Antananarivo'
WHERE NOT EXISTS (SELECT 1 FROM CUSTOMER WHERE phone = '0340000004');

INSERT INTO CUSTOMER (full_name, phone, address)
SELECT 'Rakotoarisoa Faly', '0340000005', 'Anosy, Antananarivo'
WHERE NOT EXISTS (SELECT 1 FROM CUSTOMER WHERE phone = '0340000005');

INSERT INTO CUSTOMER (full_name, phone, address)
SELECT 'Ramanantsoa Tiana', '0340000006', 'Ankorondrano, Antananarivo'
WHERE NOT EXISTS (SELECT 1 FROM CUSTOMER WHERE phone = '0340000006');

-- Catalogue and order workflow used by the role dashboards.
INSERT OR IGNORE INTO CATEGORY (name, description) VALUES
    ('Classiques', 'Les recettes traditionnelles'),
    ('Gourmandes', 'Les pizzas généreuses'),
    ('Végétariennes', 'Les recettes sans viande');

INSERT OR IGNORE INTO PRODUCT (name, description, price, is_available, id_category)
SELECT 'Margherita', 'Tomate, mozzarella et basilic', 18000, 1, id_category FROM CATEGORY WHERE name = 'Classiques'
AND NOT EXISTS (SELECT 1 FROM PRODUCT WHERE name = 'Margherita');
INSERT OR IGNORE INTO PRODUCT (name, description, price, is_available, id_category)
SELECT 'Regina', 'Tomate, mozzarella, jambon et champignons', 22000, 1, id_category FROM CATEGORY WHERE name = 'Classiques'
AND NOT EXISTS (SELECT 1 FROM PRODUCT WHERE name = 'Regina');
INSERT OR IGNORE INTO PRODUCT (name, description, price, is_available, id_category)
SELECT 'Diavola', 'Tomate, mozzarella et salami piquant', 26000, 1, id_category FROM CATEGORY WHERE name = 'Gourmandes'
AND NOT EXISTS (SELECT 1 FROM PRODUCT WHERE name = 'Diavola');
INSERT OR IGNORE INTO PRODUCT (name, description, price, is_available, id_category)
SELECT 'Quattro Formaggi', 'Mozzarella, gorgonzola, chèvre et parmesan', 28000, 1, id_category FROM CATEGORY WHERE name = 'Gourmandes'
AND NOT EXISTS (SELECT 1 FROM PRODUCT WHERE name = 'Quattro Formaggi');
INSERT OR IGNORE INTO PRODUCT (name, description, price, is_available, id_category)
SELECT 'Ortolana', 'Légumes grillés et mozzarella', 24000, 1, id_category FROM CATEGORY WHERE name = 'Végétariennes'
AND NOT EXISTS (SELECT 1 FROM PRODUCT WHERE name = 'Ortolana');
INSERT OR IGNORE INTO PRODUCT (name, description, price, is_available, id_category)
SELECT 'Funghi', 'Champignons, crème et mozzarella', 23000, 1, id_category FROM CATEGORY WHERE name = 'Végétariennes'
AND NOT EXISTS (SELECT 1 FROM PRODUCT WHERE name = 'Funghi');

INSERT OR IGNORE INTO ORDER_STATUS (label, sort_order) VALUES
    ('Reçue', 1), ('En préparation', 2), ('En livraison', 3), ('Livrée', 4);

INSERT OR IGNORE INTO EXPENSE_CATEGORY (name) VALUES
    ('Ingrédients'), ('Livraison'), ('Salaires');

-- Sample orders spanning the last week. They are inserted once per demo phone/date.
INSERT INTO ORDERS (ordered_at, delivery_address, phone, total_amount, payment_status, id_customer, id_user, id_status)
SELECT datetime('now', '-6 days'), c.address, c.phone, 18000, 'paid', c.id_customer, u.id_user, s.id_status
FROM CUSTOMER c, USERS u, ORDER_STATUS s
WHERE c.phone = '0340000001' AND u.email = 'employe@example.com' AND s.label = 'Livrée'
  AND NOT EXISTS (SELECT 1 FROM ORDERS o WHERE o.phone = c.phone AND date(o.ordered_at) = date('now', '-6 days'));
INSERT INTO ORDERS (ordered_at, delivery_address, phone, total_amount, payment_status, id_customer, id_user, id_status)
SELECT datetime('now', '-5 days'), c.address, c.phone, 40000, 'paid', c.id_customer, u.id_user, s.id_status
FROM CUSTOMER c, USERS u, ORDER_STATUS s
WHERE c.phone = '0340000002' AND u.email = 'employe@example.com' AND s.label = 'Livrée'
  AND NOT EXISTS (SELECT 1 FROM ORDERS o WHERE o.phone = c.phone AND date(o.ordered_at) = date('now', '-5 days'));
INSERT INTO ORDERS (ordered_at, delivery_address, phone, total_amount, payment_status, id_customer, id_user, id_status)
SELECT datetime('now', '-4 days'), c.address, c.phone, 56000, 'paid', c.id_customer, u.id_user, s.id_status
FROM CUSTOMER c, USERS u, ORDER_STATUS s
WHERE c.phone = '0340000003' AND u.email = 'employe@example.com' AND s.label = 'Livrée'
  AND NOT EXISTS (SELECT 1 FROM ORDERS o WHERE o.phone = c.phone AND date(o.ordered_at) = date('now', '-4 days'));
INSERT INTO ORDERS (ordered_at, delivery_address, phone, total_amount, payment_status, id_customer, id_user, id_status)
SELECT datetime('now', '-3 days'), c.address, c.phone, 44000, 'paid', c.id_customer, u.id_user, s.id_status
FROM CUSTOMER c, USERS u, ORDER_STATUS s
WHERE c.phone = '0340000004' AND u.email = 'employe@example.com' AND s.label = 'Livrée'
  AND NOT EXISTS (SELECT 1 FROM ORDERS o WHERE o.phone = c.phone AND date(o.ordered_at) = date('now', '-3 days'));
INSERT INTO ORDERS (ordered_at, delivery_address, phone, total_amount, payment_status, id_customer, id_user, id_status)
SELECT datetime('now', '-2 days'), c.address, c.phone, 72000, 'paid', c.id_customer, u.id_user, s.id_status
FROM CUSTOMER c, USERS u, ORDER_STATUS s
WHERE c.phone = '0340000005' AND u.email = 'employe@example.com' AND s.label = 'Livrée'
  AND NOT EXISTS (SELECT 1 FROM ORDERS o WHERE o.phone = c.phone AND date(o.ordered_at) = date('now', '-2 days'));
INSERT INTO ORDERS (ordered_at, delivery_address, phone, total_amount, payment_status, id_customer, id_user, id_status)
SELECT datetime('now', '-1 day'), c.address, c.phone, 26000, 'pending', c.id_customer, u.id_user, s.id_status
FROM CUSTOMER c, USERS u, ORDER_STATUS s
WHERE c.phone = '0340000006' AND u.email = 'employe@example.com' AND s.label = 'En préparation'
  AND NOT EXISTS (SELECT 1 FROM ORDERS o WHERE o.phone = c.phone AND date(o.ordered_at) = date('now', '-1 day'));
INSERT INTO ORDERS (ordered_at, delivery_address, phone, total_amount, payment_status, id_customer, id_user, id_status)
SELECT datetime('now'), c.address, c.phone, 76000, 'pending', c.id_customer, u.id_user, s.id_status
FROM CUSTOMER c, USERS u, ORDER_STATUS s
WHERE c.phone = '0340000001' AND u.email = 'employe@example.com' AND s.label = 'En livraison'
  AND NOT EXISTS (SELECT 1 FROM ORDERS o WHERE o.phone = c.phone AND date(o.ordered_at) = date('now'));

-- Attach line items to the sample orders.
INSERT OR IGNORE INTO ORDER_LINE (id_order, id_product, quantity, unit_price)
SELECT o.id_order, p.id_product, 1, p.price FROM ORDERS o JOIN PRODUCT p ON p.name = 'Margherita'
WHERE o.phone = '0340000001' AND date(o.ordered_at) = date('now', '-6 days');
INSERT OR IGNORE INTO ORDER_LINE (id_order, id_product, quantity, unit_price)
SELECT o.id_order, p.id_product, 1, p.price FROM ORDERS o JOIN PRODUCT p ON p.name = 'Margherita'
WHERE o.phone = '0340000002' AND date(o.ordered_at) = date('now', '-5 days');
INSERT OR IGNORE INTO ORDER_LINE (id_order, id_product, quantity, unit_price)
SELECT o.id_order, p.id_product, 1, p.price FROM ORDERS o JOIN PRODUCT p ON p.name = 'Regina'
WHERE o.phone = '0340000002' AND date(o.ordered_at) = date('now', '-5 days');
INSERT OR IGNORE INTO ORDER_LINE (id_order, id_product, quantity, unit_price)
SELECT o.id_order, p.id_product, 2, p.price FROM ORDERS o JOIN PRODUCT p ON p.name = 'Quattro Formaggi'
WHERE o.phone = '0340000003' AND date(o.ordered_at) = date('now', '-4 days');
INSERT OR IGNORE INTO ORDER_LINE (id_order, id_product, quantity, unit_price)
SELECT o.id_order, p.id_product, 2, p.price FROM ORDERS o JOIN PRODUCT p ON p.name = 'Regina'
WHERE o.phone = '0340000004' AND date(o.ordered_at) = date('now', '-3 days');
INSERT OR IGNORE INTO ORDER_LINE (id_order, id_product, quantity, unit_price)
SELECT o.id_order, p.id_product, 2, p.price FROM ORDERS o JOIN PRODUCT p ON p.name = 'Regina'
WHERE o.phone = '0340000005' AND date(o.ordered_at) = date('now', '-2 days');
INSERT OR IGNORE INTO ORDER_LINE (id_order, id_product, quantity, unit_price)
SELECT o.id_order, p.id_product, 1, p.price FROM ORDERS o JOIN PRODUCT p ON p.name = 'Quattro Formaggi'
WHERE o.phone = '0340000005' AND date(o.ordered_at) = date('now', '-2 days');
INSERT OR IGNORE INTO ORDER_LINE (id_order, id_product, quantity, unit_price)
SELECT o.id_order, p.id_product, 1, p.price FROM ORDERS o JOIN PRODUCT p ON p.name = 'Diavola'
WHERE o.phone = '0340000006' AND date(o.ordered_at) = date('now', '-1 day');
INSERT OR IGNORE INTO ORDER_LINE (id_order, id_product, quantity, unit_price)
SELECT o.id_order, p.id_product, 2, p.price FROM ORDERS o JOIN PRODUCT p ON p.name = 'Ortolana'
WHERE o.phone = '0340000001' AND date(o.ordered_at) = date('now');
INSERT OR IGNORE INTO ORDER_LINE (id_order, id_product, quantity, unit_price)
SELECT o.id_order, p.id_product, 1, p.price FROM ORDERS o JOIN PRODUCT p ON p.name = 'Quattro Formaggi'
WHERE o.phone = '0340000001' AND date(o.ordered_at) = date('now');

INSERT INTO PAYMENT (amount, method, id_order)
SELECT o.total_amount, 'Espèces', o.id_order FROM ORDERS o
WHERE o.payment_status = 'paid' AND NOT EXISTS (SELECT 1 FROM PAYMENT p WHERE p.id_order = o.id_order);

INSERT INTO EXPENSE (label, amount, expense_date, id_expense_category)
SELECT 'Farine et tomates', 180000, date('now', '-2 days'), ec.id_expense_category
FROM EXPENSE_CATEGORY ec WHERE ec.name = 'Ingrédients'
AND NOT EXISTS (SELECT 1 FROM EXPENSE e WHERE e.label = 'Farine et tomates' AND e.expense_date = date('now', '-2 days'));
INSERT INTO EXPENSE (label, amount, expense_date, id_expense_category)
SELECT 'Carburant livraison', 60000, date('now', '-1 day'), ec.id_expense_category
FROM EXPENSE_CATEGORY ec WHERE ec.name = 'Livraison'
AND NOT EXISTS (SELECT 1 FROM EXPENSE e WHERE e.label = 'Carburant livraison' AND e.expense_date = date('now', '-1 day'));
INSERT INTO EXPENSE (label, amount, expense_date, id_expense_category)
SELECT 'Salaires (acompte)', 250000, date('now'), ec.id_expense_category
FROM EXPENSE_CATEGORY ec WHERE ec.name = 'Salaires'
AND NOT EXISTS (SELECT 1 FROM EXPENSE e WHERE e.label = 'Salaires (acompte)' AND e.expense_date = date('now'));

INSERT INTO ORDER_STATUS_HISTORY (comment, id_order, id_status, id_user)
SELECT 'Commande de démonstration', o.id_order, o.id_status, o.id_user FROM ORDERS o
WHERE o.phone IN ('0340000001', '0340000002', '0340000003', '0340000004', '0340000005', '0340000006')
AND NOT EXISTS (SELECT 1 FROM ORDER_STATUS_HISTORY h WHERE h.id_order = o.id_order);

INSERT INTO AUDIT_LOG (action, entity_name, entity_id, details, id_user)
SELECT 'creation', 'ORDERS', CAST(o.id_order AS TEXT), 'Commande de démonstration créée', o.id_user
FROM ORDERS o WHERE o.phone IN ('0340000001', '0340000002', '0340000003', '0340000004', '0340000005', '0340000006')
AND NOT EXISTS (SELECT 1 FROM AUDIT_LOG a WHERE a.entity_name = 'ORDERS' AND a.entity_id = CAST(o.id_order AS TEXT) AND a.action = 'creation');

INSERT INTO AUDIT_LOG (action, entity_name, entity_id, details, id_user)
SELECT 'create', 'PRODUCT', CAST(p.id_product AS TEXT), p.name || ' : disponible', u.id_user
FROM PRODUCT p CROSS JOIN USERS u
WHERE u.email = 'gestionnaire@example.com'
AND p.name IN ('Margherita', 'Regina', 'Diavola', 'Quattro Formaggi', 'Ortolana', 'Funghi')
AND NOT EXISTS (SELECT 1 FROM AUDIT_LOG a WHERE a.entity_name = 'PRODUCT' AND a.entity_id = CAST(p.id_product AS TEXT) AND a.action = 'create');

INSERT INTO AUDIT_LOG (action, entity_name, entity_id, details, id_user)
SELECT 'create', 'EXPENSE', CAST(e.id_expense AS TEXT), 'Dépense enregistrée : ' || e.label, u.id_user
FROM EXPENSE e CROSS JOIN USERS u
WHERE u.email = 'gestionnaire@example.com'
AND e.label IN ('Farine et tomates', 'Carburant livraison', 'Salaires (acompte)')
AND NOT EXISTS (SELECT 1 FROM AUDIT_LOG a WHERE a.entity_name = 'EXPENSE' AND a.entity_id = CAST(e.id_expense AS TEXT) AND a.action = 'create');
