# Dictionnaire de Données

Ce document présente la structure des entités, leurs attributs, leurs types de données ainsi que les contraintes associées pour le système de gestion (pizzeria / restauration).

---

## 1. Gestion des Utilisateurs et des Droits

### `ROLE`

Définit les différents profils d'accès au système.

| Attribut      | Type      | Contrainte / Description                           |
| :------------ | :-------- | :------------------------------------------------- |
| `id_role`     | `INTEGER` | Clé primaire                                       |
| `name`        | `TEXT`    | Unique : utilisateur, gestionnaire, administrateur |
| `description` | `TEXT`    | Description du rôle                                |

### `PERMISSION`

Liste les actions spécifiques autorisées dans l'application.

| Attribut        | Type      | Contrainte / Description     |
| :-------------- | :-------- | :--------------------------- |
| `id_permission` | `INTEGER` | Clé primaire                 |
| `code`          | `TEXT`    | Unique (ex : `order.create`) |
| `description`   | `TEXT`    | Action autorisée             |

### `USERS`

Représente les employés ou utilisateurs ayant accès au système.

| Attribut        | Type            | Contrainte / Description                          |
| :-------------- | :-------------- | :------------------------------------------------ |
| `id_user`       | `INTEGER`       | Clé primaire                                      |
| `full_name`     | `TEXT`          | Nom de l'employé                                  |
| `email`         | `TEXT`          | Unique, identifiant de connexion                  |
| `password_hash` | `TEXT`          | Haché (jamais en clair)                           |
| `is_active`     | `INTEGER (0/1)` | Défaut `1` ; compte désactivé = connexion refusée |
| `registration_status` | `TEXT` | `pending`, `accepted` ou `rejected` ; défaut `accepted` pour les comptes existants |
| `created_at`    | `DATETIME`      | Défaut : maintenant                               |

### `AUDIT_LOG`

Journalise les actions effectuées par les utilisateurs à des fins de traçabilité.

| Attribut      | Type       | Contrainte / Description                 |
| :------------ | :--------- | :--------------------------------------- |
| `id_log`      | `INTEGER`  | Clé primaire                             |
| `action`      | `TEXT`     | `create`, `update`, `delete`, `login`... |
| `entity_name` | `TEXT`     | Table concernée                          |
| `entity_id`   | `INTEGER`  | Ligne concernée                          |
| `details`     | `TEXT`     | Anciennes / nouvelles valeurs            |
| `created_at`  | `DATETIME` | Date et heure                            |

---

## 2. Clients et Catalogue Produits

### `CUSTOMER`

Contient les informations des clients.

| Attribut      | Type       | Contrainte / Description                |
| :------------ | :--------- | :-------------------------------------- |
| `id_customer` | `INTEGER`  | Clé primaire                            |
| `full_name`   | `TEXT`     | Nom du client                           |
| `phone`       | `TEXT`     | Téléphone (prise de commande par appel) |
| `address`     | `TEXT`     | Adresse habituelle (peut être nulle)    |
| `created_at`  | `DATETIME` | Défaut : maintenant                     |

### `CATEGORY`

Catégories permettant de classer les produits du catalogue.

| Attribut      | Type      | Contrainte / Description |
| :------------ | :-------- | :----------------------- |
| `id_category` | `INTEGER` | Clé primaire             |
| `name`        | `TEXT`    | Unique                   |
| `description` | `TEXT`    | Peut être nulle          |

### `PRODUCT`

Représente les articles proposés à la vente (ex : pizzas).

| Attribut       | Type            | Contrainte / Description                     |
| :------------- | :-------------- | :------------------------------------------- |
| `id_product`   | `INTEGER`       | Clé primaire                                 |
| `name`         | `TEXT`          | Nom de la pizza                              |
| `description`  | `TEXT`          | Description                                  |
| `price`        | `REAL`          | $\ge 0$ (prix actuel)                        |
| `image`        | `TEXT`          | Chemin de l'image                            |
| `is_available` | `INTEGER (0/1)` | Défaut `1` ; désactiver au lieu de supprimer |

---

## 3. Commandes et Suivi

### `ORDERS`

En-tête des commandes passées par les clients.

| Attribut           | Type       | Contrainte / Description                   |
| :----------------- | :--------- | :----------------------------------------- |
| `id_order`         | `INTEGER`  | Clé primaire                               |
| `ordered_at`       | `DATETIME` | Date de la commande                        |
| `delivery_address` | `TEXT`     | Adresse de livraison                       |
| `phone`            | `TEXT`     | Téléphone de contact                       |
| `instructions`     | `TEXT`     | Instructions particulières (peut être nul) |
| `total_amount`     | `REAL`     | Calculé à partir des lignes                |
| `payment_status`   | `TEXT`     | `pending` ou `paid` (défaut `pending`)     |

### `ORDER_LINE`

Détail des produits inclus dans une commande.

| Attribut     | Type      | Contrainte / Description           |
| :----------- | :-------- | :--------------------------------- |
| `quantity`   | `INTEGER` | $> 0$                              |
| `unit_price` | `REAL`    | Prix figé au moment de la commande |

### `ORDER_STATUS`

Référentiel des différents états d'avancement d'une commande.

| Attribut     | Type      | Contrainte / Description                             |
| :----------- | :-------- | :--------------------------------------------------- |
| `id_status`  | `INTEGER` | Clé primaire                                         |
| `label`      | `TEXT`    | Unique : `draft`, `validated`, `delivered`, `cancelled` |
| `sort_order` | `INTEGER` | Ordre du processus                                   |

Les statuts initiaux sont insérés par `seed.sql` : brouillon, validée, livrée et annulée.

### `ORDER_STATUS_HISTORY`

Historique des changements de statut d'une commande.

| Attribut     | Type       | Contrainte / Description    |
| :----------- | :--------- | :-------------------------- |
| `id_history` | `INTEGER`  | Clé primaire                |
| `changed_at` | `DATETIME` | Date et heure du changement |
| `comment`    | `TEXT`     | Peut être nul               |

---

## 4. Finance : Paiements et Dépenses

### `PAYMENT`

Enregistre les règlements associés aux commandes.

| Attribut     | Type       | Contrainte / Description |
| :----------- | :--------- | :----------------------- |
| `id_payment` | `INTEGER`  | Clé primaire             |
| `amount`     | `REAL`     | $> 0$                    |
| `paid_at`    | `DATETIME` | Date du paiement         |
| `method`     | `TEXT`     | Mode de paiement         |

### `EXPENSE_CATEGORY`

Catégories de dépenses opérationnelles.

| Attribut              | Type      | Contrainte / Description                     |
| :-------------------- | :-------- | :------------------------------------------- |
| `id_expense_category` | `INTEGER` | Clé primaire                                 |
| `name`                | `TEXT`    | Unique : ingrédients, salaires, livraison... |

### `EXPENSE`

Suivi des dépenses de l'établissement.

| Attribut       | Type      | Contrainte / Description |
| :------------- | :-------- | :----------------------- |
| `id_expense`   | `INTEGER` | Clé primaire             |
| `label`        | `TEXT`    | Libellé de la dépense    |
| `amount`       | `REAL`    | $> 0$                    |
| `expense_date` | `DATE`    | Date de la dépense       |
