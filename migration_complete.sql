-- =====================================================================
-- CFA SHOP : migration COMPLÈTE et RELANÇABLE (partie utilisateur + admin)
-- Chaque étape vérifie d'abord si elle est déjà faite : on peut donc relancer ce script
-- autant de fois que nécessaire, même après une exécution partielle.
-- À utiliser À LA PLACE de migration.sql et migration_admin.sql.
-- Sauvegardez la base avant. phpMyAdmin > base `cfashop` > onglet SQL > coller tout le script > Exécuter.
-- =====================================================================

-- 1. InnoDB + utf8mb4 (sans danger si déjà fait)
ALTER TABLE articles    ENGINE=InnoDB;
ALTER TABLE commandes   ENGINE=InnoDB;
ALTER TABLE admin_users ENGINE=InnoDB;
ALTER TABLE articles    CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE commandes   CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE admin_users CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE clients     CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- 2. Téléphones : 9 chiffres sans le 0 initial (ne touche que les numéros encore au vieux format)
UPDATE clients   SET telephone = SUBSTRING(telephone, 2) WHERE telephone REGEXP '^0[26][0-9]{8}$';
UPDATE commandes SET telephone = SUBSTRING(telephone, 2) WHERE telephone REGEXP '^0[26][0-9]{8}$';

SET @q = IF((SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'clients' AND INDEX_NAME = 'uniq_telephone') = 0,
            'ALTER TABLE clients ADD UNIQUE KEY uniq_telephone (telephone)', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;

-- 3. Commandes liées à un client
SET @q = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'commandes' AND COLUMN_NAME = 'client_id') = 0,
            'ALTER TABLE commandes ADD COLUMN client_id INT NULL AFTER id', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;

SET @q = IF((SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'commandes' AND INDEX_NAME = 'idx_commandes_client') = 0,
            'ALTER TABLE commandes ADD INDEX idx_commandes_client (client_id)', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;

-- Rattachement des anciennes commandes (uniquement si le nom correspond à UN SEUL client)
UPDATE commandes c
JOIN clients cl ON LOWER(cl.nom_complet) = LOWER(c.nom_client)
SET c.client_id = cl.id
WHERE c.client_id IS NULL
  AND (SELECT COUNT(*) FROM clients x WHERE LOWER(x.nom_complet) = LOWER(c.nom_client)) = 1;

SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'commandes' AND CONSTRAINT_NAME = 'fk_commandes_client' AND CONSTRAINT_TYPE = 'FOREIGN KEY') = 0,
            'ALTER TABLE commandes ADD CONSTRAINT fk_commandes_client FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE SET NULL', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;

-- 4. Statuts contrôlés
--    (si cette ligne échoue, voyez les valeurs : SELECT DISTINCT statut FROM commandes; puis corrigez-les)
ALTER TABLE commandes
  MODIFY statut ENUM('En attente','Confirmée','Livrée','Annulée') NOT NULL DEFAULT 'En attente';

-- 5. Détail des articles de chaque commande
CREATE TABLE IF NOT EXISTS commande_articles (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  commande_id   INT NOT NULL,
  article_id    INT NULL,
  nom           VARCHAR(255) NOT NULL,
  prix_unitaire INT NOT NULL,
  quantite      INT NOT NULL,
  INDEX idx_ca_commande (commande_id),
  CONSTRAINT fk_ca_commande FOREIGN KEY (commande_id) REFERENCES commandes(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Réinitialisation du mot de passe client (code à 6 chiffres)
SET @q = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'clients' AND COLUMN_NAME = 'reset_token') = 0,
            'ALTER TABLE clients ADD COLUMN reset_token VARCHAR(255) NULL', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;

SET @q = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'clients' AND COLUMN_NAME = 'reset_expires_at') = 0,
            'ALTER TABLE clients ADD COLUMN reset_expires_at DATETIME NULL', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;

SET @q = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'clients' AND COLUMN_NAME = 'reset_tentatives') = 0,
            'ALTER TABLE clients ADD COLUMN reset_tentatives TINYINT NOT NULL DEFAULT 0', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;

-- 7. Espace admin : blocage temporaire après 5 échecs de connexion
SET @q = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'admin_users' AND COLUMN_NAME = 'tentatives') = 0,
            'ALTER TABLE admin_users ADD COLUMN tentatives TINYINT NOT NULL DEFAULT 0', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;

SET @q = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'admin_users' AND COLUMN_NAME = 'bloque_jusqua') = 0,
            'ALTER TABLE admin_users ADD COLUMN bloque_jusqua DATETIME NULL', 'DO 0');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;

-- 8. Contrôle final : doit afficher 6 colonnes/objets (tous les « ok » à 1)
SELECT
  (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'commandes'   AND COLUMN_NAME = 'client_id')        AS commandes_client_id,
  (SELECT COUNT(*) FROM information_schema.TABLES  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'commande_articles')                                AS table_commande_articles,
  (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'clients'     AND COLUMN_NAME = 'reset_token')      AS clients_reset_token,
  (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'clients'     AND COLUMN_NAME = 'reset_tentatives') AS clients_reset_tentatives,
  (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'admin_users' AND COLUMN_NAME = 'tentatives')       AS admin_tentatives,
  (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'admin_users' AND COLUMN_NAME = 'bloque_jusqua')    AS admin_bloque_jusqua;
