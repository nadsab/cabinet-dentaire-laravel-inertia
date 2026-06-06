<?php

return [
    'identite' => [
        'nom' => env('CABINET_NOM', 'Cabinet Dentaire'),
        'slogan' => env('CABINET_SLOGAN', 'Soins et suivi patient'),
        'logo' => env('CABINET_LOGO'),
        'adresse' => env('CABINET_ADRESSE', 'Adresse du cabinet'),
        'telephone' => env('CABINET_TELEPHONE'),
        'email' => env('CABINET_EMAIL'),
    ],
    'regles' => [
        'montant_acompte' => (float) env('CABINET_MONTANT_ACOMPTE', 0),
        'paiement_obligatoire' => (bool) env('CABINET_PAIEMENT_OBLIGATOIRE', true),
        'delai_annulation_heures' => (int) env('CABINET_DELAI_ANNULATION_HEURES', 24),
        'delai_reponse_reprogrammation_jours' => (int) env('CABINET_DELAI_REPONSE_REPROGRAMMATION_JOURS', 2),
        'seuil_absences_blocage' => (int) env('CABINET_SEUIL_ABSENCES_BLOCAGE', 2),
        'valeur_reduction_compensation' => (float) env('CABINET_VALEUR_REDUCTION_COMPENSATION', 0),
        'reduction_fidelite_activee' => (bool) env('CABINET_REDUCTION_FIDELITE_ACTIVEE', true),
        'seuil_visites_reduction_fidelite' => (int) env('CABINET_SEUIL_VISITES_REDUCTION_FIDELITE', 3),
        'valeur_reduction_fidelite' => (float) env('CABINET_VALEUR_REDUCTION_FIDELITE', 10),
    ],
    'planning' => [
        'duree_creneau_minutes' => (int) env('CABINET_DUREE_CRENEAU_MINUTES', env('CABINET_SLOT_DURATION_MINUTES', 30)),
        'echelle_reservation_jours' => (int) env('CABINET_ECHELLE_RESERVATION_JOURS', env('CABINET_DELAI_RESERVATION_JOURS', env('CABINET_BOOKING_WINDOW_DAYS', 30))),
        'delai_reservation_jours' => (int) env('CABINET_DELAI_RESERVATION_JOURS', env('CABINET_BOOKING_WINDOW_DAYS', 30)),
        'active_profile' => env('CABINET_SCHEDULE_PROFILE', 'standard'),
        'gestion_urgences_activee' => (bool) env('CABINET_GESTION_URGENCES_ACTIVEE', env('CABINET_EMERGENCY_REQUESTS_ENABLED', false)),
        'profiles' => [
            'standard' => [
                'label' => 'Standard',
                'description' => 'Matin 09:00-13:00, pause 13:00-15:00, apres-midi 15:00-18:30.',
                'pause_enabled' => true,
                'days' => [
                    1 => [['09:00', '13:00'], ['15:00', '18:30']],
                    2 => [['09:00', '13:00'], ['15:00', '18:30']],
                    3 => [['09:00', '13:00'], ['15:00', '18:30']],
                    4 => [['09:00', '13:00'], ['15:00', '18:30']],
                    5 => [['09:00', '13:00'], ['15:00', '18:30']],
                    6 => [['09:00', '13:00']],
                    0 => [],
                ],
            ],
            'continuous' => [
                'label' => 'Continu',
                'description' => 'Consultations en continu de 09:00 a 18:30 du lundi au vendredi.',
                'pause_enabled' => false,
                'days' => [
                    1 => [['09:00', '18:30']],
                    2 => [['09:00', '18:30']],
                    3 => [['09:00', '18:30']],
                    4 => [['09:00', '18:30']],
                    5 => [['09:00', '18:30']],
                    6 => [['09:00', '13:00']],
                    0 => [],
                ],
            ],
            'ramadan' => [
                'label' => 'Ramadan',
                'description' => 'Horaires reduits de 09:00 a 15:00 du lundi au vendredi.',
                'pause_enabled' => false,
                'days' => [
                    1 => [['09:00', '15:00']],
                    2 => [['09:00', '15:00']],
                    3 => [['09:00', '15:00']],
                    4 => [['09:00', '15:00']],
                    5 => [['09:00', '15:00']],
                    6 => [['09:00', '13:00']],
                    0 => [],
                ],
            ],
        ],
    ],
];
