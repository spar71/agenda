# JDKH & Co

Agenda partagé de JDKH & Co, pour deux personnes (et quelques proches, six au plus). Tout le monde voit les mêmes rendez-vous. Chacun a une couleur, un compte, et un lien privé pour abonner l’agenda sur iPhone. Le même dossier se sert sur `agenda.go-shop.be` et sur `agenda.jdkh-co.be` : les liens publics suivent le domaine de la requête.

L’interface est en français de Belgique, pensée pour Safari sur iPhone : gros boutons, mois, semaine, jour, liste « À venir ». Les heures sont celles de Bruxelles.

L’application est du PHP 8.2+ (OVH Perso : PHP 8.4) et du JavaScript sans framework. Rien à compiler, pas de Composer, pas de tâche de fond.

## Installer sur OVH Perso

1. Dans l’espace client OVH, créez une base MySQL ou MariaDB. Notez l’hôte (souvent `xxxxx.mysql.db`), le nom de la base, l’utilisateur, le mot de passe et le port (3306).
2. Créez le sous-domaine, `agenda.go-shop.be` ou `agenda.jdkh-co.be`, et pointez sa racine vers le dossier où vous allez envoyer les fichiers. Activez PHP 8.4 pour ce multisite, et le SSL (HTTPS).
3. Envoyez **tout** le dépôt à la racine du sous-domaine, fichiers cachés compris (`.htaccess`). FileZilla : menu Serveur, puis « Forcer l’affichage des fichiers cachés ». Un déploiement Git OVH convient aussi.
4. Le dossier `config/` doit être accessible en écriture par PHP, de même que `storage/`. Sur OVH c’est en général déjà le cas, puisque le FTP et PHP utilisent le même compte. Sinon : `chmod 750 config storage`.
5. Ouvrez `https://agenda.jdkh-co.be/installation.php` (ou `https://agenda.go-shop.be/installation.php`).
6. Choisissez MySQL, indiquez les identifiants de la base, puis pour Hamit et pour Jamila : le prénom (déjà proposé), la couleur et un code de 4 à 8 chiffres, deux fois. Le code n’est pas dans les fichiers : vous le choisissez sur cette page.
7. Quand la page confirme que c’est prêt, **supprimez `installation.php`** du serveur. L’installeur est aussi verrouillé par `storage/installed.lock` : le rouvrir ne refait pas l’installation.
8. Connectez-vous : touchez le prénom, puis le code sur le clavier. « Rester connecté » garde la session environ 90 jours. « Changer mon code » est dans Compte. « Ajouter une personne » sert si quelqu’un d’autre doit avoir un accès.
9. Vérifiez qu’une adresse comme `https://agenda.jdkh-co.be/config/config.php` répond 403. Le fichier de configuration (mot de passe de la base) n’est pas dans le dépôt ; ne l’effacez pas lors d’une mise à jour.

Le fichier `.ovhconfig` à la racine demande PHP 8.4. OVH le lit sur le disque ; il n’est pas servi au public.

Les dossiers `config/`, `lib/`, `storage/`, `tests/` et `tools/` sont refusés par `.htaccess`. Ne les servez pas comme racine web : la racine du site doit être la racine du projet, celle qui contient `index.php`.

## Sur l’iPhone

Dans Safari, touchez Partager, puis « Sur l’écran d’accueil ». L’agenda s’ouvre sans la barre du navigateur.

Pour l’abonnement, dans l’application : Compte, puis les étapes affichées. Le chemin iOS est Réglages, Calendrier, Comptes, Ajouter un calendrier avec abonnement. Collez le lien `webcal://`. Le flux contient les répétitions (RRULE), les rappels (VALARM) et le fuseau Europe/Brussels. Chaque personne a son propre lien. « Régénérer le lien » coupe l’ancien.

L’iPhone ne recharge pas un abonnement à la seconde. Un changement peut prendre un moment avant d’apparaître dans Calendrier.

## Rendez-vous

Titre, date, heure ou « toute la journée », lieu, note, répétition (aucune, chaque jour, chaque semaine, chaque mois, chaque année, avec une date de fin facultative) et rappel (aucun, 15 minutes, 1 heure, 1 jour). Un rendez-vous avec une heure dure deux heures dans l’abonnement iPhone, comme le blocage des demandes externes. L’agenda affiche seulement l’heure de début. Un rendez-vous uniquement pour soi est ajouté tout de suite. Un rendez-vous pour l’autre personne, ou pour les deux, part en demande : l’autre doit l’accepter avant qu’il n’entre dans l’agenda. « Pour qui » désigne une personne ou les deux. La pastille de couleur est celle de la personne qui a créé le rendez-vous. Tout le monde peut modifier ou supprimer un rendez-vous ; supprimer une série la retire en entier.

La semaine commence le lundi. On change de période avec les flèches, ou en glissant horizontalement.

## Rendez-vous externes

La page `index.php?page=demande` (aussi `/rdv`) est publique. Elle propose seulement les créneaux libres : un rendez-vous déjà pris n’apparaît pas, et son contenu non plus. Par défaut, lundi à samedi, 11 h–18 h, créneaux de 30 minutes, sur 30 jours, avec un préavis de 7 jours. Un rendez-vous ajouté dans l’agenda bloque deux heures pour les demandes externes ; une demande acceptée ne bloque que son créneau, et une journée entière bloque toute la journée. Un créneau plus tôt est refusé par le serveur. Ces réglages se changent dans Compte, puis Rendez-vous externes, ainsi que les personnes proposées et l’adresse d’expédition des e-mails. Le nom affiché est JDKH & Co. Si l’adresse laissée est agenda@go-shop.be ou agenda@jdkh-co.be, l’envoi part du domaine de la page ouverte.

À la première visite après une mise à jour, les tables manquantes sont ajoutées toutes seules. Rien n’est effacé : pas besoin de relancer `installation.php`.

Une demande arrive dans Demandes. L’accepter crée un rendez-vous « RDV : nom – motif ». Refuser ou proposer un autre créneau prévient le demandeur par e-mail si une adresse a été donnée. L’envoi passe par `mail()` et, s’il échoue, la demande reste enregistrée.

## Sécurité

Chaque personne a un code de 4 à 8 chiffres, stocké avec `password_hash`. Aucun code n’est écrit dans les fichiers. La session dure environ 90 jours si « Rester connecté » est coché. Cookies HttpOnly, SameSite=Lax, et Secure dès que la page est servie en HTTPS. Jeton CSRF sur chaque formulaire. Requêtes préparées. Cinq codes incorrects bloquent la personne et l’adresse IP pendant 15 minutes ; chaque nouveau blocage dure deux fois plus longtemps, jusqu’à 24 heures. Le message ne dit pas si c’est la personne ou l’adresse qui est bloquée. Textes échappés à l’affichage. Le lien iCal est un secret de 64 caractères hexadécimaux.

## Essai sur cet ordinateur

PHP 8.2 ou plus récent, extensions `pdo_sqlite` et `mbstring`.

```bash
php tools/make-icons.php
php tests/run.php
php -S 127.0.0.1:8765 router.php
php tests/e2e.php http://127.0.0.1:8765
```

L’installeur propose SQLite pour cet essai seulement (`storage/agenda.sqlite`). Ne l’utilisez pas sur OVH.

`tests/run.php` couvre les répétitions (y compris le 31 du mois, le 29 février et le changement d’heure), l’échappement, les comptes, la limite de connexion, et la validité RFC 5545 du flux iCal (repli à 75 octets, CRLF, RRULE, UNTIL, VALARM, VTIMEZONE Europe/Brussels). `tests/e2e.php` refait le parcours dans le navigateur du serveur PHP : installation, deuxième compte, rendez-vous hebdomadaire, vues, flux, régénération du jeton. Il refuse de viser un autre hôte que localhost et il efface l’installation locale. Ne le lancez pas contre le site OVH.

Si Python et le paquet `icalendar` sont là :

```bash
python3 tests/check_ical.py storage/sample-feed.ics
```

Pour exercer aussi MariaDB ou MySQL :

```bash
export AGENDA_MYSQL_HOST=127.0.0.1 AGENDA_MYSQL_PORT=3306 \
  AGENDA_MYSQL_NAME=agenda AGENDA_MYSQL_USER=agenda AGENDA_MYSQL_PASS=secret
php tests/run.php
```

Le test supprime alors les tables `users`, `events`, `event_people` et `login_attempts` de cette base.
