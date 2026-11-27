<?php
return [
'livraison' => [
    'titre' => 'Delivery, payment and returns',
    'sections' => [
        ['h' => 'Delivery areas and times', 'p' => [
            '{nom} delivers to: {zones}.',
            'Estimated time: {delai}. The time starts once you have confirmed your order on WhatsApp.']],
        ['h' => 'Delivery fees', 'p' => ['{frais}']],
        ['h' => 'Payment', 'p' => ['{paiement}', 'No online payment is requested: you pay the delivery person when you receive your items.']],
        ['h' => 'How does an order work?', 'ul' => [
            'You place your order on the website (a customer account is required).',
            'You confirm your order on WhatsApp at {tel}.',
            'We prepare and deliver your parcel; you pay on delivery.',
            'You follow your order status in "My orders".']],
        ['h' => 'Cancelling an order', 'p' => ['You can cancel an order as long as it has not been delivered: from "My orders" (status "Pending"), or by writing to us on WhatsApp at {tel}.']],
        ['h' => 'Returns and exchanges', 'p' => ['You have {retour_jours} days after receipt to request a return or an exchange (size, color...), subject to stock.'], 'ul' => [
            'Item unworn, unwashed, unaltered, with its tags and in its original packaging.',
            'A defective item, or one that does not match your order, is exchanged or refunded, with return costs at our expense.',
            'Apart from defects or errors on our part, return costs are paid by the customer.',
            'Underwear, hygiene items and personalized items cannot be returned.']],
        ['h' => 'How to request a return?', 'p' => ['Contact us on WhatsApp at {tel} or by e-mail at {email}, with your order number and the reason. We will tell you what to do. Opening hours: {horaires}.']],
    ],
],
'tailles' => [
    'titre' => 'Size guide',
    'intro' => 'Take your measurements with a flexible tape measure, over underwear or thin clothes, then compare them with the tables below.',
    'sections' => [
        ['h' => 'How to measure?', 'ul' => [
            'Chest: at the fullest point, tape perfectly horizontal.',
            'Waist: at the narrowest point, above the navel.',
            'Hips: at the fullest point.',
            'Height (kids): standing, without shoes, from head to toe.']],
        ['h' => 'Women (in cm)', 'table' => ['head' => ['Size', 'Chest', 'Waist', 'Hips'], 'rows' => [
            ['XS', '80 – 84', '62 – 66', '88 – 92'], ['S', '84 – 88', '66 – 70', '92 – 96'], ['M', '88 – 92', '70 – 74', '96 – 100'],
            ['L', '92 – 96', '74 – 78', '100 – 104'], ['XL', '96 – 100', '78 – 82', '104 – 108']]]],
        ['h' => 'Men (in cm)', 'table' => ['head' => ['Size', 'Chest', 'Waist'], 'rows' => [
            ['S', '88 – 92', '76 – 80'], ['M', '92 – 98', '80 – 86'], ['L', '98 – 104', '86 – 92'],
            ['XL', '104 – 110', '92 – 98'], ['XXL', '110 – 116', '98 – 104']]]],
        ['h' => 'Kids', 'table' => ['head' => ['Age', 'Height (cm)'], 'rows' => [
            ['2 years', '86 – 92'], ['4 years', '98 – 104'], ['6 years', '110 – 116'], ['8 years', '122 – 128'], ['10 years', '134 – 140'], ['12 years', '146 – 152']]]],
        ['h' => 'A tip', 'p' => ['These tables are indicative and may vary slightly depending on the model. Between two sizes, choose the larger one. If in doubt, write to us on WhatsApp at {tel} before ordering.']],
    ],
],
'cgv' => [
    'titre' => 'Terms and conditions of sale',
    'sections' => [
        ['h' => '1. Seller', 'p' => ['This website is operated by {nom}, {adresse}. Registration: {identite}. Contact: {email} - {tel}.']],
        ['h' => '2. Purpose', 'p' => ['These terms govern every order of clothing and accessories placed on this website. Placing an order means accepting them.']],
        ['h' => '3. Products', 'p' => ['Items are described and photographed with great care; slight color differences may exist depending on your screen. Sizes are given in the size guide. Items are offered while stocks last.']],
        ['h' => '4. Prices', 'p' => ['Prices are shown in CFA francs (FCFA). The price that applies is the one displayed when you place the order. Any delivery fees are given on the "Delivery & returns" page and confirmed with you before delivery.']],
        ['h' => '5. Orders', 'ul' => [
            'Ordering requires a customer account with accurate information (name, reachable WhatsApp number, city).',
            'After ordering, we ask you to confirm the order on WhatsApp. The order becomes firm after this confirmation.',
            'We may refuse or cancel an order if an item is unavailable, if the address or phone number is unreachable, or in case of clearly abusive requests; you are then informed.']],
        ['h' => '6. Payment', 'p' => ['{paiement}']],
        ['h' => '7. Delivery', 'p' => ['Delivery areas, times and fees are described on the "Delivery & returns" page. The customer must be reachable and check the parcel upon receipt.']],
        ['h' => '8. Returns, exchanges and cancellation', 'p' => ['You have {retour_jours} days after receipt to request a return or an exchange, under the conditions described on the "Delivery & returns" page. An order can be cancelled as long as it has not been delivered.']],
        ['h' => '9. Liability', 'p' => ['{nom} cannot be held liable for delivery delays or impossibility caused by force majeure, nor for misuse of the items. The website may be temporarily unavailable for maintenance.']],
        ['h' => '10. Personal data', 'p' => ['Your data is processed in accordance with our privacy policy, available on this website.']],
        ['h' => '11. Governing law and disputes', 'p' => ['These terms are governed by Cameroonian law. In case of difficulty, please contact us first to find an amicable solution; failing that, the competent courts of Cameroon will have sole jurisdiction.']],
        ['h' => '12. Changes to these terms', 'p' => ['{nom} may change these terms at any time; the terms that apply are those in force on the date of the order.']],
    ],
],
'confidentialite' => [
    'titre' => 'Privacy policy',
    'sections' => [
        ['h' => '1. Who is responsible for your data?', 'p' => ['{nom}, {adresse}. Contact: {email} - {tel}.']],
        ['h' => '2. What data do we collect?', 'ul' => [
            'Identity and contact: name, e-mail address, phone / WhatsApp number, city.',
            'Account: password (stored only in encrypted, unreadable form), chosen language.',
            'Orders: items, amounts, delivery address, status, date.',
            'Communication preference: whether you subscribed to {nom} offers.',
            'Messages you send us (contact form, WhatsApp).']],
        ['h' => '3. Why?', 'ul' => [
            'To create and manage your account, process, deliver and track your orders (performance of the contract).',
            'To contact you by WhatsApp, phone or e-mail about your orders.',
            'To answer your questions and keep the website secure.',
            'To send you our offers, only if you ticked the corresponding box (consent, which you can withdraw at any time).']],
        ['h' => '4. Who receives your data?', 'p' => ['The {nom} staff who process orders, delivery people (name, phone and address needed for delivery), and our technical providers (hosting, e-mail service). We do not sell your data.']],
        ['h' => '5. For how long?', 'p' => ['Your account and order data is kept for {conservation}, then deleted or anonymized, unless a longer legal retention is required.']],
        ['h' => '6. Your rights', 'p' => ['You can ask for access to your data, its correction or deletion, object to its use, and withdraw your consent to offers at any time. Write to us at {email} or on WhatsApp at {tel}; we reply within a reasonable time.']],
        ['h' => '7. Security', 'p' => ['Passwords are encrypted, exchanges with the website should use HTTPS, and access to the administration area is protected. As no system is infallible, choose a strong, unique password.']],
        ['h' => '8. Cookies and third-party services', 'p' => ['The website only uses a technical session cookie, necessary for login, the cart and the language choice. Some display elements (fonts, icons, styles) are loaded from third-party services (content delivery networks), which may receive your IP address.']],
        ['h' => '9. Minors', 'p' => ['The website is intended for adults, or for minors acting with the consent of their legal guardian.']],
        ['h' => '10. Changes', 'p' => ['This policy may change; the version in force is the one published on this page.']],
    ],
],
];
