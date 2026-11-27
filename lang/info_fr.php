<?php
return [
'livraison' => [
    'titre' => 'Livraison, paiement et retours',
    'sections' => [
        ['h' => 'Zones et délais de livraison', 'p' => [
            '{nom} livre dans les zones suivantes : {zones}.',
            'Délai indicatif : {delai}. Le délai court à partir de la confirmation de votre commande par WhatsApp.']],
        ['h' => 'Frais de livraison', 'p' => ['{frais}']],
        ['h' => 'Paiement', 'p' => ['{paiement}', "Aucun paiement n'est demandé en ligne : vous réglez votre commande au livreur, à la réception de vos articles."]],
        ['h' => 'Comment se déroule une commande ?', 'ul' => [
            'Vous passez commande sur le site (un compte client est nécessaire).',
            'Vous confirmez votre commande par WhatsApp au {tel}.',
            'Nous préparons et livrons votre colis ; vous payez à la livraison.',
            "Vous suivez l'état de votre commande dans « Mes commandes »."]],
        ['h' => 'Annuler une commande', 'p' => ["Vous pouvez annuler une commande tant qu'elle n'est pas livrée : depuis « Mes commandes » (statut « En attente »), ou en nous écrivant sur WhatsApp au {tel}."]],
        ['h' => 'Retours et échanges', 'p' => ['Vous disposez de {retour_jours} jours après la réception pour demander un retour ou un échange (taille, couleur...), sous réserve de stock.'], 'ul' => [
            "Article non porté, non lavé, non retouché, avec ses étiquettes et dans son emballage d'origine.",
            'Un article défectueux ou ne correspondant pas à votre commande est échangé ou remboursé, frais de retour à notre charge.',
            'Hors défaut ou erreur de notre part, les frais de retour sont à la charge du client.',
            "Ne peuvent pas être repris : les sous-vêtements, les articles d'hygiène et les articles personnalisés."]],
        ['h' => 'Comment demander un retour ?', 'p' => ['Contactez-nous par WhatsApp au {tel} ou par e-mail à {email}, en indiquant votre numéro de commande et le motif. Nous vous indiquons la marche à suivre. Horaires : {horaires}.']],
    ],
],
'tailles' => [
    'titre' => 'Guide des tailles',
    'intro' => 'Prenez vos mesures avec un mètre ruban souple, sur des sous-vêtements ou des vêtements fins, puis comparez-les aux tableaux ci-dessous.',
    'sections' => [
        ['h' => 'Comment mesurer ?', 'ul' => [
            'Tour de poitrine : à l\'endroit le plus fort, mètre bien horizontal.',
            'Tour de taille : à l\'endroit le plus étroit, au-dessus du nombril.',
            'Tour de hanches : à l\'endroit le plus fort.',
            'Hauteur (enfants) : debout, sans chaussures, de la tête aux pieds.']],
        ['h' => 'Femme (en cm)', 'table' => ['head' => ['Taille', 'Poitrine', 'Taille (tour)', 'Hanches'], 'rows' => [
            ['XS', '80 – 84', '62 – 66', '88 – 92'], ['S', '84 – 88', '66 – 70', '92 – 96'], ['M', '88 – 92', '70 – 74', '96 – 100'],
            ['L', '92 – 96', '74 – 78', '100 – 104'], ['XL', '96 – 100', '78 – 82', '104 – 108']]]],
        ['h' => 'Homme (en cm)', 'table' => ['head' => ['Taille', 'Poitrine', 'Taille (tour)'], 'rows' => [
            ['S', '88 – 92', '76 – 80'], ['M', '92 – 98', '80 – 86'], ['L', '98 – 104', '86 – 92'],
            ['XL', '104 – 110', '92 – 98'], ['XXL', '110 – 116', '98 – 104']]]],
        ['h' => 'Enfants', 'table' => ['head' => ['Âge', 'Hauteur (cm)'], 'rows' => [
            ['2 ans', '86 – 92'], ['4 ans', '98 – 104'], ['6 ans', '110 – 116'], ['8 ans', '122 – 128'], ['10 ans', '134 – 140'], ['12 ans', '146 – 152']]]],
        ['h' => 'Un conseil', 'p' => ['Ces tableaux sont indicatifs et peuvent varier légèrement selon les modèles. Entre deux tailles, choisissez la plus grande. En cas de doute, écrivez-nous sur WhatsApp au {tel} avant de commander.']],
    ],
],
'cgv' => [
    'titre' => 'Conditions générales de vente',
    'sections' => [
        ['h' => '1. Vendeur', 'p' => ['Le site est exploité par {nom}, {adresse}. Identification : {identite}. Contact : {email} - {tel}.']],
        ['h' => '2. Objet', 'p' => ["Les présentes conditions régissent toute commande de vêtements et d'accessoires passée sur ce site. Passer commande implique leur acceptation."]],
        ['h' => '3. Produits', 'p' => ["Les articles sont décrits et photographiés avec le plus grand soin ; de légères différences de couleur peuvent exister selon votre écran. Les tailles sont indiquées dans le guide des tailles. Les articles sont proposés dans la limite des stocks disponibles."]],
        ['h' => '4. Prix', 'p' => ['Les prix sont indiqués en francs CFA (FCFA). Le prix applicable est celui affiché au moment de la commande. Les frais de livraison éventuels sont précisés dans la page « Livraison & retours » et confirmés avec vous avant la livraison.']],
        ['h' => '5. Commande', 'ul' => [
            "La commande nécessite la création d'un compte client avec des informations exactes (nom, numéro WhatsApp joignable, ville).",
            'Après votre commande, nous vous demandons de la confirmer par WhatsApp. La commande devient ferme après cette confirmation.',
            "Nous pouvons refuser ou annuler une commande en cas d'indisponibilité d'un article, d'adresse ou de numéro injoignable, ou de demande manifestement abusive ; vous en êtes alors informé."]],
        ['h' => '6. Paiement', 'p' => ['{paiement}']],
        ['h' => '7. Livraison', 'p' => ['Les zones, délais et frais de livraison sont décrits dans la page « Livraison & retours ». Le client doit être joignable et vérifier son colis à la réception.']],
        ['h' => '8. Retours, échanges et annulation', 'p' => ["Vous disposez de {retour_jours} jours après réception pour demander un retour ou un échange, dans les conditions décrites dans la page « Livraison & retours ». Une commande peut être annulée tant qu'elle n'a pas été livrée."]],
        ['h' => '9. Responsabilité', 'p' => ["{nom} ne peut être tenu responsable des retards ou impossibilités de livraison dus à un cas de force majeure, ni d'une mauvaise utilisation des articles. Le site peut être temporairement indisponible pour maintenance."]],
        ['h' => '10. Données personnelles', 'p' => ["Vos données sont traitées conformément à notre politique de confidentialité, disponible sur ce site."]],
        ['h' => '11. Droit applicable et litiges', 'p' => ["Les présentes conditions sont soumises au droit camerounais. En cas de difficulté, contactez-nous d'abord pour trouver une solution amiable ; à défaut, les tribunaux compétents du Cameroun seront seuls compétents."]],
        ['h' => '12. Modification des conditions', 'p' => ["{nom} peut modifier les présentes conditions à tout moment ; les conditions applicables sont celles en vigueur à la date de la commande."]],
    ],
],
'confidentialite' => [
    'titre' => 'Politique de confidentialité',
    'sections' => [
        ['h' => '1. Qui est responsable de vos données ?', 'p' => ['{nom}, {adresse}. Contact : {email} - {tel}.']],
        ['h' => '2. Quelles données collectons-nous ?', 'ul' => [
            'Identité et contact : nom, adresse e-mail, numéro de téléphone / WhatsApp, ville.',
            'Compte : mot de passe (conservé uniquement sous forme chiffrée, illisible), langue choisie.',
            'Commandes : articles, montants, adresse de livraison, statut, date.',
            "Préférence de communication : inscription ou non aux offres de {nom}.",
            'Messages que vous nous envoyez (formulaire de contact, WhatsApp).']],
        ['h' => '3. Pourquoi ?', 'ul' => [
            'Créer et gérer votre compte, traiter, livrer et suivre vos commandes (exécution du contrat).',
            'Vous contacter par WhatsApp, téléphone ou e-mail au sujet de vos commandes.',
            'Répondre à vos questions et assurer la sécurité du site.',
            'Vous envoyer nos offres, uniquement si vous avez coché la case correspondante (consentement, retirable à tout moment).']],
        ['h' => '4. Qui reçoit vos données ?', 'p' => ["Les personnes de {nom} qui traitent les commandes, les livreurs (nom, téléphone et adresse nécessaires à la livraison), ainsi que nos prestataires techniques (hébergeur, service d'e-mail). Nous ne vendons pas vos données."]],
        ['h' => '5. Combien de temps ?', 'p' => ['Vos données de compte et de commande sont conservées pendant {conservation}, puis supprimées ou anonymisées, sauf obligation légale de conservation plus longue.']],
        ['h' => '6. Vos droits', 'p' => ["Vous pouvez demander l'accès à vos données, leur correction, leur suppression, ou vous opposer à leur utilisation, et retirer votre consentement aux offres à tout moment. Écrivez-nous à {email} ou par WhatsApp au {tel} ; nous répondons dans un délai raisonnable."]],
        ['h' => '7. Sécurité', 'p' => ['Les mots de passe sont chiffrés, les échanges avec le site doivent se faire en HTTPS, et l\'accès à l\'espace d\'administration est protégé. Aucun système n\'étant infaillible, choisissez un mot de passe unique et fort.']],
        ['h' => '8. Cookies et services tiers', 'p' => ["Le site utilise uniquement un cookie technique de session, indispensable à la connexion, au panier et au choix de la langue. Certains éléments d'affichage (polices, icônes, styles) sont chargés depuis des services tiers (réseaux de diffusion de contenu), qui peuvent recevoir votre adresse IP."]],
        ['h' => '9. Mineurs', 'p' => ["Le site s'adresse aux personnes majeures ou aux mineurs agissant avec l'accord de leur représentant légal."]],
        ['h' => '10. Modifications', 'p' => ['Cette politique peut évoluer ; la version en vigueur est celle publiée sur cette page.']],
    ],
],
];
