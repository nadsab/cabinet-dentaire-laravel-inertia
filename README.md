# Systeme de gestion d'un cabinet dentaire

Application web monolithique **Laravel + Inertia React** pour la gestion d'un cabinet dentaire.

## Architecture cible

- Toutes les actions passent par `routes/web.php`.
- Il n'y a plus de `routes/api.php` ni d'API REST JSON publique.
- Les pages React sont rendues par `Inertia::render(...)`.
- Le frontend utilise Inertia : `Link`, `router.post`, `router.put`, `router.delete` et `useForm`.
- L'authentification repose sur les sessions/cookies Laravel avec middleware `web` + `auth`.

## Roles

Le modele `User` represente uniquement les comptes internes :

- `MEDECIN`
- `SECRETAIRE`

Il n'y a pas de role `ADMIN` et pas de role `PATIENT`. Le patient est une entite metier independante, geree par le staff.

## Modules principaux

- gestion des patients ;
- prise, confirmation, paiement simule, annulation et reprogrammation des rendez-vous ;
- reprogrammation sans date imposee : le patient choisit le nouveau creneau avant une date limite ;
- suivi des presences, absences et blocage automatique patient ;
- deblocage manuel reserve au medecin ;
- suivi medical par dent : `Patient -> Dent -> HistoriqueSoin` ;
- ordonnances avec generation PDF ;
- avis avec moderation ;
- notifications SMS journalisees et emails envoyes ;
- rappels automatiques par tache planifiee, sans bouton de declenchement manuel.

## Parametres cabinet

Les regles configurables sont centralisees dans la table `configuration_cabinets`, colonne JSON `configuration`.
Le formulaire de planning met a jour cette configuration via `CabinetPlanningService`.

L'ancien fichier `storage/app/private/cabinet.json` reste uniquement une source de compatibilite importee automatiquement si la table est vide.

Exemples de parametres : horaires, profil actif, acompte, paiement obligatoire, delai d'annulation, delai de reponse a une reprogrammation, seuil d'absences, reductions et regles de rappel.

## Fichiers importants

- `routes/web.php`
- `app/Models/User.php`
- `app/Models/Patient.php`
- `app/Models/Dent.php`
- `app/Services/CabinetPlanningService.php`
- `app/Services/RendezvousService.php`
- `app/Services/MedicalService.php`
- `resources/js/Pages/Dashboard/Medecin.jsx`
- `resources/js/Pages/Dashboard/Secretaire.jsx`

## Flux backend a presenter

Ordre conseille pour expliquer un flux :

1. `routes/web.php`
2. `app/Http/Requests`
3. `app/Http/Controllers/Web`
4. `app/Services`
5. `app/Models`
6. `app/Http/Resources`
7. `resources/js/Pages`

## Commandes utiles

```bash
php artisan test
npm run build
php artisan serve
npm run dev
```

## Preparation production

Un modele d'environnement pret pour le deploiement est disponible dans :

```text
.env.production.example
```

Avant la mise en ligne :

```bash
cp .env.production.example .env
php artisan key:generate
php artisan migrate --force
php artisan storage:link
npm ci
npm run build
php artisan optimize
php artisan queue:restart
```

Points a verifier sur le serveur :

- `APP_ENV=production`
- `APP_DEBUG=false`
- `APP_URL` avec le vrai domaine HTTPS
- acces MySQL correct
- configuration SMTP reelle si les emails doivent partir
- worker de queue actif pour les notifications et rappels
- scheduler Laravel actif pour `rendezvous:sms-rappels`

## Phrase de soutenance

> L'application respecte une architecture monolithique moderne Laravel + Inertia : Laravel gere les routes web, la securite, les policies et la logique metier ; React affiche les pages via Inertia sans API REST separee.
