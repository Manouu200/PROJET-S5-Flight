INSERT INTO ORDER_STATUS (label, sort_order)
SELECT 'draft', 0 WHERE NOT EXISTS (SELECT 1 FROM ORDER_STATUS WHERE label = 'draft');
INSERT INTO ORDER_STATUS (label, sort_order)
SELECT 'validated', 1 WHERE NOT EXISTS (SELECT 1 FROM ORDER_STATUS WHERE label = 'validated');
INSERT INTO ORDER_STATUS (label, sort_order)
SELECT 'delivered', 2 WHERE NOT EXISTS (SELECT 1 FROM ORDER_STATUS WHERE label = 'delivered');
INSERT INTO ORDER_STATUS (label, sort_order)
SELECT 'cancelled', 3 WHERE NOT EXISTS (SELECT 1 FROM ORDER_STATUS WHERE label = 'cancelled');

UPDATE ORDERS SET id_status = (SELECT id_status FROM ORDER_STATUS WHERE label = 'draft')
WHERE id_status IN (SELECT id_status FROM ORDER_STATUS WHERE label = 'Reçue');
UPDATE ORDERS SET id_status = (SELECT id_status FROM ORDER_STATUS WHERE label = 'validated')
WHERE id_status IN (SELECT id_status FROM ORDER_STATUS WHERE label IN ('En préparation', 'En livraison'));
UPDATE ORDERS SET id_status = (SELECT id_status FROM ORDER_STATUS WHERE label = 'delivered')
WHERE id_status IN (SELECT id_status FROM ORDER_STATUS WHERE label = 'Livrée');

UPDATE ORDER_STATUS_HISTORY SET id_status = (SELECT id_status FROM ORDER_STATUS WHERE label = 'draft')
WHERE id_status IN (SELECT id_status FROM ORDER_STATUS WHERE label = 'Reçue');
UPDATE ORDER_STATUS_HISTORY SET id_status = (SELECT id_status FROM ORDER_STATUS WHERE label = 'validated')
WHERE id_status IN (SELECT id_status FROM ORDER_STATUS WHERE label IN ('En préparation', 'En livraison'));
UPDATE ORDER_STATUS_HISTORY SET id_status = (SELECT id_status FROM ORDER_STATUS WHERE label = 'delivered')
WHERE id_status IN (SELECT id_status FROM ORDER_STATUS WHERE label = 'Livrée');

DELETE FROM ORDER_STATUS WHERE label IN ('Reçue', 'En préparation', 'En livraison', 'Livrée');
