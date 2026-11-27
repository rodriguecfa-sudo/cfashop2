-- =====================================================================
-- CFA SHOP : migration de l'espace admin (à lancer APRÈS migration.sql de la partie utilisateur)
-- Sauvegardez la base avant. Base `cfashop` sélectionnée dans phpMyAdmin > onglet SQL.
-- =====================================================================

-- Blocage temporaire du compte admin après 5 mots de passe erronés
ALTER TABLE admin_users
  ADD COLUMN tentatives    TINYINT  NOT NULL DEFAULT 0,
  ADD COLUMN bloque_jusqua DATETIME NULL;

-- Vérification : les valeurs de catégorie et de statut doivent correspondre à celles du site
-- SELECT DISTINCT categorie FROM articles;   -- attendu : homme, femme, enfants, accessoires
-- SELECT DISTINCT statut    FROM commandes;  -- attendu : En attente, Confirmée, Livrée, Annulée
