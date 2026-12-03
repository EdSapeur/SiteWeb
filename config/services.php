<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Resend, Postmark, AWS, and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    /*
     * SMS de validation du numéro de téléphone (compte client) — voir
     * App\Services\Sms\BrevoSmsSender. Exigé par Mondial Relay pour la
     * livraison à domicile : un numéro non validé ne doit plus suffire
     * (voir CheckoutController).
     */
    'brevo' => [
        'sms_api_key' => env('BREVO_SMS_API_KEY'),
        'sms_sender' => env('BREVO_SMS_SENDER', 'EdSapeur'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    /*
     * Widget Point Relais (WebService.asmx) et API Connect (REST, création
     * d'étiquette) — deux systèmes distincts chez Mondial Relay, voir
     * App\Services\MondialRelay\ShipmentClient pour la création
     * d'étiquette. Les valeurs par défaut ci-dessous sont les identifiants
     * de TEST fournis par Mondial Relay — à remplacer par les identifiants
     * de production (via les variables MONDIAL_RELAY_* dans .env) une fois
     * ceux-ci obtenus.
     */
    'mondial_relay' => [
        'brand' => env('MONDIAL_RELAY_BRAND', 'TTMRSDBX'),

        'connect' => [
            'url' => env('MONDIAL_RELAY_CONNECT_URL', 'https://connect-api-sandbox.mondialrelay.com/api/shipment'),
            'login' => env('MONDIAL_RELAY_CONNECT_LOGIN', 'TTMRSDBX@business-api.mondialrelay.com'),
            'password' => env('MONDIAL_RELAY_CONNECT_PASSWORD', '_iVfPcMexuOcOmF:6sq0'),
            'customer_id' => env('MONDIAL_RELAY_CONNECT_CUSTOMER_ID', 'TTMRSDBX'),
        ],

        /*
         * Adresse d'expéditeur utilisée sur chaque étiquette — l'adresse
         * de l'entreprise elle-même, pas celle d'un client. À mettre à
         * jour ici si l'adresse de l'entreprise change.
         */
        'sender' => [
            'company' => 'Les Éditions du Sapeur',
            'address' => '41 rue Jean Jaurès',
            'postal_code' => '70200',
            'city' => 'Lure',
            'country' => 'FR',
            'email' => 'contact@leseditionsdusapeur.fr',
        ],
    ],

    /*
     * Création d'étiquette Mondial Relay via SendCloud — voir
     * App\Services\SendCloud\SendCloudClient. Contrairement à
     * mondial_relay ci-dessus (qui a des identifiants de TEST par
     * défaut), aucune valeur par défaut ici : il n'y a pas d'identifiants
     * de test SendCloud, tout doit être configuré dans le .env une fois
     * le compte SendCloud mis en place (voir le LISEZ-MOI livré avec
     * cette fonctionnalité pour la liste des étapes).
     */
    'sendcloud' => [
        'oauth' => [
            'client_id' => env('SENDCLOUD_CLIENT_ID'),
            'client_secret' => env('SENDCLOUD_CLIENT_SECRET'),
        ],
        'integration_id' => env('SENDCLOUD_INTEGRATION_ID'),
        'sender_address_id' => env('SENDCLOUD_SENDER_ADDRESS_ID'),
        // Point relais "en boutique" (le cas par défaut).
        'shipping_option_code' => env('SENDCLOUD_SHIPPING_OPTION_CODE'),
        'contract_id' => env('SENDCLOUD_CONTRACT_ID'),
        // Les casiers automatiques ("Locker 24/7") sont un produit Mondial
        // Relay distinct chez SendCloud, avec son propre code — sinon
        // SendCloud retombe silencieusement sur une livraison à domicile
        // à l'adresse du casier (constaté en test réel). Facultatif : si
        // absent, on utilise toujours le code point relais ci-dessus,
        // quitte à ce qu'un client choisissant un casier tombe sur le même
        // souci tant que ce réglage n'est pas renseigné.
        'shipping_option_code_locker' => env('SENDCLOUD_SHIPPING_OPTION_CODE_LOCKER'),
        'contract_id_locker' => env('SENDCLOUD_CONTRACT_ID_LOCKER'),
        // Livraison à domicile ("Mondial Relay Home Domestic" dans la
        // section 3 de la page de diagnostic) — obligatoire pour ce mode
        // de livraison : contrairement au casier, on ne peut pas retomber
        // sur le code point relais par défaut (un produit point relais
        // attend un point relais, qu'une commande à domicile n'a pas).
        'shipping_option_code_home' => env('SENDCLOUD_SHIPPING_OPTION_CODE_HOME'),
        'contract_id_home' => env('SENDCLOUD_CONTRACT_ID_HOME'),
    ],

    /*
     * Paiement en ligne via PayPal (API REST Orders v2) — voir
     * App\Services\PayPal\PayPalClient. "mode" pilote à lui seul la
     * bascule Sandbox/Live (identifiants ET URL de l'API) : aucune valeur
     * par défaut, l'environnement de test PayPal nécessite malgré tout ses
     * propres identifiants (Sandbox), à créer sur developer.paypal.com —
     * voir le LISEZ-MOI livré avec cette fonctionnalité pour la liste des
     * étapes.
     */
    /**
     * Conservé pour les commandes déjà enregistrées avec ce moyen de
     * paiement (voir Order::ACTIONS et payment_method en base) — le
     * tunnel de commande ne propose plus PayPal, remplacé par PayPlug
     * ci-dessous.
     */
    'paypal' => [
        'client_id' => env('PAYPAL_CLIENT_ID'),
        'client_secret' => env('PAYPAL_CLIENT_SECRET'),
        // 'sandbox' (défaut, tests sans argent réel) ou 'live' (une fois
        // le compte PayPal Professionnel validé avec de vrais identifiants).
        'mode' => env('PAYPAL_MODE', 'sandbox'),
    ],

    /**
     * Paiement en ligne via PayPlug (API REST v1) — voir
     * App\Services\PayPlug\PayPlugClient. Une seule clé secrète : son
     * préfixe ("sk_test_..." en mode test, "sk_live_..." en production)
     * pilote lui-même la bascule, à la différence de PayPal qui avait
     * besoin d'un réglage "mode" séparé — voir le LISEZ-MOI livré avec
     * cette fonctionnalité pour la liste des étapes.
     */
    'payplug' => [
        'secret_key' => env('PAYPLUG_SECRET_KEY'),
    ],

];
