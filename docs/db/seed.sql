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
    ('order.cancel', 'Annuler une commande en tant que gestionnaire.'),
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

INSERT OR IGNORE INTO ORDER_STATUS (id_status, label, sort_order) VALUES
    (1, 'draft', 0),
    (2, 'validated', 1),
    (3, 'delivered', 2),
    (4, 'cancelled', 3);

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
                 'order.history.read_all', 'order.cancel', 'report.read', 'expense.manage', 'audit.read');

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


-- Catégories et pizzas de démonstration pour la gestion du menu.
INSERT OR IGNORE INTO CATEGORY (name, description) VALUES
    ('Classiques', 'Les recettes traditionnelles'),
    ('Gourmandes', 'Les pizzas généreuses'),
    ('Végétariennes', 'Les recettes sans viande');

INSERT INTO PRODUCT (name, description, price, image, is_available, id_category)
SELECT 'Margherita', 'Tomate San Marzano, mozzarella fior di latte et basilic frais.', 18000,
       'img/Margherita.jpeg', 1, id_category
FROM CATEGORY WHERE name = 'Classiques'
AND NOT EXISTS (SELECT 1 FROM PRODUCT WHERE name = 'Margherita');

INSERT INTO PRODUCT (name, description, price, image, is_available, id_category)
SELECT 'Regina', 'Jambon blanc, champignons, mozzarella et origan.', 22000,
       'img/Regina.jpeg', 1, id_category
FROM CATEGORY WHERE name = 'Classiques'
AND NOT EXISTS (SELECT 1 FROM PRODUCT WHERE name = 'Regina');

INSERT INTO PRODUCT (name, description, price, image, is_available, id_category)
SELECT 'Diavola', 'Salami piquant, piment, mozzarella et huile pimentée.', 26000,
       'img/Diavola.jpeg', 1, id_category
FROM CATEGORY WHERE name = 'Gourmandes'
AND NOT EXISTS (SELECT 1 FROM PRODUCT WHERE name = 'Diavola');
