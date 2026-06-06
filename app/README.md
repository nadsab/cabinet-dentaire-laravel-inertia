# Notes architecture applicative

Cette application est une monolithe Laravel + Inertia React.

Points valides dans le code actuel :

- `User` ne contient que les roles `MEDECIN` et `SECRETAIRE`.
- `Patient` est un dossier metier independant, sans compte applicatif.
- Aucune route API REST n'est exposee.
- Les actions passent par les routes web et les formulaires Inertia.
- Le bouton de declenchement manuel des rappels a ete supprime.
- Les rappels RDV sont envoyes par la commande planifiee `rendezvous:sms-rappels`.
- Les parametres cabinet sont stockes dans la colonne JSON `configuration_cabinets.configuration`.
- L'ancien fichier `storage/app/private/cabinet.json` est importe automatiquement une seule fois pour compatibilite.
- Le suivi medical est rattache aux dents via `Dent` et `HistoriqueSoin`.
- Le blocage patient est automatique selon le seuil d'absences ; seul le medecin peut lever le blocage.
- La reprogrammation informe le patient sans imposer de date ; le staff saisit ensuite le creneau choisi avant le delai configure dans le JSON.

Les services principaux sont :

- `CabinetPlanningService`
- `RendezvousService`
- `PatientService`
- `MedicalService`
- `ReviewService`
- `RendezvousNotificationService`
- `OrdonnancePdfService`
