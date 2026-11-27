<?php
/**
 * CFA SHOP - Informations de la boutique et réglages d'e-mail.
 * MODIFIEZ les valeurs ci-dessous : elles apparaissent dans les e-mails et les pages légales.
 * Ce fichier contient des secrets (mot de passe SMTP) : ne le publiez jamais (GitHub, partage...).
 */

// ---------- Identité de la boutique ----------
const BOUTIQUE_NOM      = 'CFA SHOP';
const BOUTIQUE_ADRESSE  = '[Place des fêtes, Bafoussam, Cameroun ]';
const BOUTIQUE_IDENTITE = '[À COMPLÉTER : numéro RCCM / NIU si vous en avez un]';
const BOUTIQUE_TEL      = '+237 695 509 631';       // numéro WhatsApp / téléphone affiché aux clients
const BOUTIQUE_EMAIL    = 'contact@cfashop.com';    // e-mail public (affiché aux clients)
const RETOUR_JOURS      = 7;                        // délai de retour / échange, en jours
const DATE_MAJ_LEGAL    = '23/11/2026';             // date de dernière mise à jour des CGV et de la politique de confidentialité
const SITE_URL          = '';                       // ex. 'https://www.cfashop.com' (laissez vide : détecté automatiquement)

// Textes modifiables (français / anglais)
const BOUTIQUE_TEXTES = [
    'fr' => [
        'horaires'     => 'du lundi au samedi, de 8 h à 19 h',
        'zones'        => 'Bafoussam, Douala, Yaoundé et autres villes du Cameroun (nous consulter)',
        'delai'        => '24 à 72 h dans les grandes villes, 3 à 7 jours ouvrés pour les autres villes',
        'frais'        => '[livraison à partir de 500 FCFA dans la ville de Bafoussam et expedition dans les autres villes aux frais du client ]',
        'paiement'     => 'Le paiement s\'effectue à la livraison, en espèces ou par Mobile Money (Orange Money / MTN MoMo) selon ce qui a été convenu avec vous sur WhatsApp.',
        'conservation' => 'trois (3) ans après votre dernière commande ou connexion',
    ],
    'en' => [
        'horaires'     => 'Monday to Saturday, 8 am to 7 pm',
        'zones'        => 'Bafoussam, Douala, Yaoundé and other cities in Cameroon (please ask us)',
        'delai'        => '24 to 72 hours in major cities, 3 to 7 working days for other cities',
        'frais'        => '[delivering starting from 500 FCFA in the city of Bafoussam and shipping to other cities at the customer\'s expense]',
        'paiement'     => 'Payment is made on delivery, in cash or by Mobile Money (Orange Money / MTN MoMo) as agreed with you on WhatsApp.',
        'conservation' => 'three (3) years after your last order or login',
    ],
];

// ---------- E-mails ----------
const ADMIN_EMAIL    = 'tatsinkounderodrigue@gmail.com';         // reçoit les notifications de nouvelles commandes et les messages du formulaire de contact
const MAIL_FROM      = 'no-reply@cfashop.com';      // expéditeur : doit être une adresse de VOTRE nom de domaine
const MAIL_FROM_NAME = 'CFA SHOP';

// Envoi par SMTP (recommandé en ligne : beaucoup d'hébergeurs bloquent la fonction mail()).
// Laissez SMTP_HOST vide pour utiliser la fonction mail() de PHP. Les valeurs sont données par votre hébergeur
// (cPanel > Comptes de messagerie > « Configurer le client de messagerie ») ou par un service comme Brevo, Mailjet...
const SMTP_HOST   = '';          // ex. 'mail.cfashop.com'
const SMTP_PORT   = 587;         // 587 (TLS) ou 465 (SSL)
const SMTP_SECURE = 'tls';       // 'tls' (port 587), 'ssl' (port 465) ou '' (aucun chiffrement : déconseillé)
const SMTP_USER   = '';          // ex. 'no-reply@cfashop.com'
const SMTP_PASS   = '';
