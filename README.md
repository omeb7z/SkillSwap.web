# SkillSwap Campus — site web d'echange de competace sans utiliser d'argant

SkillSwap Campus est une banque du temps pour les étudiants de l’EST Béni
Mellal : une heure de savoir donnée vaut une heure de savoir reçue, sans
paiement. Le site est une application PHP 8.2+ sans framework, avec SQLite via
PDO. Elle fonctionne sans Composer, sans SSH et sans compilation côté serveur.

Cette version est une évolution additive de l’application existante : le
schéma, les contrôleurs, les vues et les styles d’origine sont conservés, puis
étendus par une migration automatique en version 4.

## Fonctionnalités

- **Comptes et profils** : inscription, connexion, profil public, avatar,
  filière, niveau d’études, bio, compétences proposées et recherchées,
  préférences de notifications.
- **Vérification étudiante** : dépôt d’un justificatif, file d’attente
  administrative, approbation ou rejet motivé, notification et bonus de bienvenue
  versé une seule fois.
- **Offres et demandes** : propositions de séances avec créneaux, demandes
  d’apprentissage publiées, réponses à une demande, brouillons incomplets,
  publication, archivage et modération.
- **Réservations et planning** : demande, acceptation ou refus motivé,
  blocage des crédits, confirmations des deux participants, transfert ou
  restitution, litiges et décisions administratives.
- **Portefeuille** : livret de mouvements en ajout seul, cache maintenu par
  déclencheurs SQLite, impossibilité de solde négatif, historique et
  vérification de cohérence.
- **Messagerie** : conversations entre étudiants, messages non lus, blocage
  réciproque, pièces jointes contrôlées et signalements.
- **Découverte** : catalogue avec filtres, suggestions, mise en relation par
  compétences, favoris d’offres et de profils.
- **Confiance** : avis après séance réalisée, badges calculés depuis
  l’activité réelle, notifications et rappels idempotents.
- **Administration** : tableau de bord réel, comptes, vérifications,
  signalements, portefeuilles, catégories, offres et litiges.
- **Expérience** : interface française, thème clair/sombre, mobile-first,
  PWA avec page hors-ligne et téléchargement de l’APK Android.

Aucune statistique, aucun utilisateur et aucune activité ne sont fabriqués par
l’application. Une installation neuve affiche donc des zéros et des états
vides avec leurs appels à l’action.

## Prérequis

- PHP **8.2 ou supérieur** (8.4 recommandé) avec les extensions `pdo_sqlite`,
  `sqlite3`, `mbstring`, `fileinfo`, `openssl` et `session`.
- Un serveur web Apache ou le serveur intégré de PHP.
- Les dossiers `data/`, `data/logs/` et `data/uploads/` inscriptibles par
  l’utilisateur PHP.

## Installation locale

Depuis ce dossier :

```powershell
php -S 127.0.0.1:8080 index.php
```

Puis ouvrez <http://127.0.0.1:8080/>.

À la première requête, l’application :

1. crée `data/skillswap.db` si nécessaire ;
2. applique le schéma ou les migrations manquantes jusqu’à la version 4 ;
3. crée un compte administrateur avec un mot de passe aléatoire ;
4. écrit ces identifiants dans `data/PREMIER_ACCES.txt`.

Lisez ce fichier, conservez le mot de passe dans un gestionnaire de secrets,
puis protégez-le ou supprimez-le. Il ne doit jamais être publié.

Pour un premier accès administrateur, utilisez l’adresse indiquée dans ce
fichier, puis changez le mot de passe depuis `/admin/mot-de-passe`.

## Configuration

Toute la configuration d’exploitation passe par des variables
d’environnement. Le fichier [`.env.example`](.env.example) sert de modèle :
**l’application ne lit pas automatiquement un fichier `.env`**. Exportez les
variables dans le terminal, configurez-les dans le panel de l’hébergeur, dans
une unité systemd, dans Docker, ou via `SetEnv` Apache.

Exemple PowerShell :

```powershell
$env:SKILLSWAP_INSTITUTIONAL_DOMAINS = "etu.usms.ac.ma,usms.ac.ma"
$env:SKILLSWAP_MAIL_ENABLED = "1"
php -S 127.0.0.1:8080 index.php
```

Exemple Linux :

```bash
export SKILLSWAP_INSTITUTIONAL_DOMAINS="etu.usms.ac.ma,usms.ac.ma"
export SKILLSWAP_MAIL_ENABLED="1"
php -S 127.0.0.1:8080 index.php
```

| Variable | Défaut | Rôle |
|---|---|---|
| `SKILLSWAP_DB` | `data/skillswap.db` | Chemin absolu ou relatif de la base SQLite. |
| `SKILLSWAP_INSTITUTIONAL_DOMAINS` | vide | Domaines d’e-mail vérifiés automatiquement, séparés par des virgules. Sans valeur, la vérification reste manuelle. |
| `SKILLSWAP_AUTO_VERIFY_ALL` | `0` | Vérifie automatiquement tous les nouveaux comptes. Réservé aux démonstrations. |
| `SKILLSWAP_WELCOME_CREDITS` | `2` | Crédits de bienvenue, bornés entre 0 et 20. `0` désactive le bonus. |
| `SKILLSWAP_UPLOAD_DIR` | `data/uploads` | Dossier des pièces jointes, avatars et justificatifs. En production, préférez un dossier hors racine web. |
| `SKILLSWAP_UPLOAD_MAX_BYTES` | `5242880` | Taille maximale d’une pièce jointe ou d’un justificatif. |
| `SKILLSWAP_AVATAR_MAX_BYTES` | `2097152` | Taille maximale d’un avatar. |
| `SKILLSWAP_MAIL_ENABLED` | `0` | Active l’envoi des notifications par courriel. |
| `SKILLSWAP_MAIL_FROM` | `no-reply@skillswap.local` | Expéditeur des courriels. |
| `SKILLSWAP_MAIL_FROM_NAME` | `SkillSwap Campus` | Nom affiché de l’expéditeur. |
| `SKILLSWAP_MAIL_REPLY_TO` | vide | Adresse de réponse facultative. |
| `SKILLSWAP_STATS_CACHE_SECONDS` | `300` | Durée du cache des statistiques publiques. `0` le désactive. |
| `SKILLSWAP_REMINDERS_ENABLED` | `1` | Active les rappels de séance et de confirmation. |
| `SKILLSWAP_REMINDER_HOURS` | `24` | Fenêtre du rappel avant une séance, entre 1 et 168 heures. |

L’envoi de courriels utilise la fonction `mail()` du serveur. Si l’hébergeur
ne fournit pas de transport fonctionnel, laissez `SKILLSWAP_MAIL_ENABLED=0` :
les notifications restent disponibles dans l’application. Aucun identifiant
SMTP n’est stocké dans le code.

## Tests

La suite utilise une base temporaire et ne touche pas à la base de
démonstration. Les dossiers `tests/` et `scripts/` restent dans le dépôt source
et ne sont pas inclus dans l’archive de déploiement `skillswap_final/` :

```powershell
php tests/run.php
```

Pour cibler un groupe de tests :

```powershell
php tests/run.php v4_http
```

Les tests couvrent les règles métier RG01 à RG19, les migrations, les
concurrences, le portefeuille, les vérifications, la messagerie, les
favoris, le matching, les téléversements, les autorisations HTTP, le CSRF,
la PWA et le rendu responsive.

## Schéma et migrations

Le schéma de référence d’une installation neuve est
[`database/schema.sql`](database/schema.sql) (version 4). Les bases existantes
sont migrées automatiquement par `src/Migrateur.php`, sans suppression de
données. La migration est idempotente et refusée si une base ne correspond pas
au schéma attendu.

### Tables principales

| Domaine | Tables |
|---|---|
| Comptes | `utilisateur`, `portefeuille`, `etudiant_competence`, `parametre`, `tentative_connexion` |
| Catalogue | `categorie`, `competence`, `offre`, `creneau`, `reservation`, `confirmation` |
| Crédits | `mouvement` (livret en ajout seul), `portefeuille` (cache), `litige`, `element_litige` |
| Confiance | `evaluation`, `badge`, `utilisateur_badge`, `verification_demande` |
| Social | `conversation`, `message`, `message_piece_jointe`, `blocage`, `signalement`, `favori_offre`, `favori_profil` |
| Notifications | `notification` |

Relations importantes :

- `offre.type = PROPOSITION` pour une offre de séance ;
  `offre.type = RECHERCHE` pour une demande d’apprentissage.
- `offre.reponse_a` relie une proposition à une demande publiée.
- Une demande d’apprentissage n’a pas de créneau : elle reçoit des
  propositions de séances normales.
- `reservation` relie un bénéficiaire, un intervenant et un créneau ;
  les états finaux sont définitifs.
- `mouvement` est immuable. `portefeuille.disponible` et
  `portefeuille.bloque` sont recalculés depuis le livret, avec des
  déclencheurs qui empêchent toute désynchronisation ou solde négatif.
- Chaque participant confirme une seule fois ; le transfert ou la restitution
  est unique par réservation.
- Les fichiers sont stockés hors de la racine web et servis uniquement par
  `/fichiers/{id}`, `/fichiers/avatar/{id}` et `/fichiers/preuve/{id}` après
  contrôle des droits.

### Version 4

La version 4 ajoute ou étend, sans destruction :

- profils enrichis, préférences, vérification et justificatifs ;
- favoris, matching et annonces d’apprentissage ;
- messagerie, pièces jointes, blocages et signalements ;
- badges, rappels et métadonnées de notification ;
- index, contraintes de cohérence et 12 déclencheurs de protection.

### Correctifs v4.1

- le bonus de **2 heures** est réservé aux étudiants vérifiés et actifs ; il est
  désormais régularisé automatiquement à la connexion ou à l’ouverture du
  tableau de bord pour les comptes créés avant l’activation du bonus, sans
  jamais créer de second crédit ;
- le catalogue distingue correctement « aucun filtre actif » de « aucun
  résultat » et propose de compléter un brouillon existant lorsqu’il est vide ;
- l’écran de gestion d’une offre indique clairement les éléments manquants et
  n’affiche le bouton **Publier** que lorsque l’offre est complète ;
- le voile du menu mobile est presque opaque, avec un verrouillage du
  défilement arrière-plan, pour supprimer l’effet de texte gris sur fond sombre ;
- la barre latérale mobile masque sa barre de défilement native, qui chevauchait
  le bouton de fermeture et créait une bande claire sur la droite.

## Sécurité

- mots de passe hachés avec `password_hash()` et vérifiés avec
  `password_verify()` ;
- sessions avec cookie `HttpOnly`, `SameSite=Lax`, régénération après
  connexion et destruction à la déconnexion ;
- jeton CSRF vérifié sur toutes les écritures, y compris les téléversements ;
- limitation des tentatives de connexion par adresse e-mail et par IP ;
- validation serveur systématique, requêtes SQL préparées et échappement HTML
  des sorties ;
- contrôle d’autorisation sur chaque route sensible et chaque fichier ;
- types MIME réels, taille limitée, noms aléatoires et extension imposée pour
  les téléversements ;
- secrets et paramètres d’exploitation fournis par l’environnement, jamais
  dans le dépôt.

## Exploitation

- **Administrateur initial** : `data/PREMIER_ACCES.txt`, à protéger puis
  supprimer après la première connexion.
- **Rappels** : ils sont générés à la première visite après l’intervalle
  prévu ; aucun cron n’est nécessaire. Les e-mails en attente sont également
  tentés après la réponse HTTP.
- **Sauvegardes** : sauvegardez `data/skillswap.db` **et** le dossier
  `data/uploads/` (ou le dossier défini par `SKILLSWAP_UPLOAD_DIR`).
- **Démonstration locale (dépôt source uniquement)** : `scripts/seed.php`
  réinitialise la base et crée un campus de démonstration avec de faux comptes.
  **Cette commande est destructive et ne doit jamais être lancée en
  production.**
- **APK Android** : le bouton de la page d’accueil pointe vers
  `apk/SkillSwap-Campus.apk`. Les sources sont maintenues dans
  <https://github.com/omeb7z/Skillswap.app>.

## Déploiement

Le guide détaillé pour InfinityFree est disponible dans
[`GUIDE_DEPLOIEMENT_INFINITYFREE.md`](GUIDE_DEPLOIEMENT_INFINITYFREE.md).

Points importants :

- déposez le contenu du site dans `htdocs/` et conservez les fichiers
  `.htaccess` ;
- rendez `data/`, `data/logs/` et `data/uploads/` inscriptibles par PHP ;
- ne publiez jamais `data/skillswap.db`, `data/PREMIER_ACCES.txt` ni les
  fichiers téléversés ;
- si vous utilisez Nginx, interdisez explicitement l’accès HTTP à `data/` ;
- configurez les variables d’environnement de production, notamment
  `SKILLSWAP_INSTITUTIONAL_DOMAINS` et éventuellement
  `SKILLSWAP_MAIL_ENABLED`.

## Structure

Le site reste volontairement à la racine du dépôt pour pouvoir être envoyé
directement dans `htdocs/`. Les outils de développement sont isolés dans leurs
propres dossiers.

| Chemin | Rôle |
|---|---|
| `index.php` | contrôleur frontal et routes |
| `config.php` | configuration par variables d’environnement |
| `src/` | logique applicative : bootstrap, sécurité, contrôleurs, services, migrations |
| `vues/` | pages et gabarits PHP |
| `css/`, `js/`, `icons/` | interface, thème clair/sombre et PWA |
| `apk/` | application Android proposée au téléchargement |
| `database/` | schéma SQLite de référence |
| `data/` | base, journaux et fichiers téléversés, non versionnés |
| `tests/` | suite de tests PHP, hors archive de déploiement |
| `scripts/` | outil de démonstration local, hors archive de déploiement |
| `README.md` | installation, configuration, schéma et recette manuelle |
| `GUIDE_DEPLOIEMENT_INFINITYFREE.md` | déploiement pas à pas sur InfinityFree |
| `.env.example` | modèle des variables d’environnement, non chargé automatiquement |

## Checklist de recette manuelle

À exécuter sur une base neuve, puis sur une base migrée depuis la version
précédente.

### Initialisation

- [ ] La première requête crée la base, la version 4 et le compte admin.
- [ ] `data/PREMIER_ACCES.txt` contient un mot de passe aléatoire utilisable.
- [ ] La page d’accueil affiche des statistiques réelles à zéro, sans données
      de démonstration.
- [ ] Une base ancienne est migrée sans perte et sans doublon.

### Comptes et profils

- [ ] Un e-mail hors domaine institutionnel crée un compte non vérifié et le
      message d’inscription reflète les crédits réellement configurés.
- [ ] Un e-mail d’un domaine configuré crée un compte vérifié et attribue le
      bonus une seule fois.
- [ ] Le profil accepte nom, prénom, filière, niveau, bio, compétences
      proposées et recherchées.
- [ ] Le thème clair/sombre et la mise en page mobile restent utilisables.
- [ ] L’avatar accepte une image valide, refuse un fichier texte et n’est
      visible qu’après connexion via `/fichiers/avatar/{id}`.

### Vérification

- [ ] Un justificatif valide crée une demande « en attente ».
- [ ] Un second dépôt pendant l’attente est refusé proprement.
- [ ] L’admin approuve ou rejette avec un motif ; l’étudiant est notifié.
- [ ] L’approbation attribue le bonus une seule fois et ajoute le badge
      « Vérifié ».
- [ ] Un rejet permet de déposer un nouveau justificatif.
- [ ] Un étudiant ne peut pas consulter le justificatif d’un autre.

### Offres et demandes

- [ ] Un brouillon incomplet peut être enregistré mais pas publié.
- [ ] Une offre complète avec un créneau futur se publie.
- [ ] Une demande d’apprentissage se publie sans créneau et apparaît dans
      « Demandes d’apprentissage » et sur le profil public.
- [ ] Une demande ne peut pas être réservée directement.
- [ ] « Proposer une séance » préremplit le formulaire ; une demande
      inexistante, archivée, masquée ou personnelle renvoie 404.
- [ ] Le type d’une offre publiée ne peut plus être changé.
- [ ] Archiver ou masquer une offre annule les demandes en attente et ferme
      les nouvelles réservations.

### Séances et portefeuille

- [ ] Une demande bloque les crédits sans les transférer.
- [ ] Une séance acceptée empêche une seconde attribution du même créneau.
- [ ] Un refus motivé ou une annulation avant le début libère les crédits.
- [ ] Les deux confirmations sont nécessaires ; un double clic ne transfère
      qu’une fois.
- [ ] Une séance réalisée transfère exactement le coût prévu ; un litige
      permet une restitution intégrale sur décision admin.
- [ ] Le solde ne devient jamais négatif.
- [ ] L’admin ne trouve aucune incohérence dans les portefeuilles.
- [ ] Une écriture directe dans `mouvement` ou dans le cache est refusée.

### Messagerie et confiance

- [ ] Un premier message vide est refusé.
- [ ] Une conversation démarre et les messages non lus sont comptés.
- [ ] Un tiers reçoit 403 sur la conversation et sur l’envoi.
- [ ] Une pièce jointe n’est accessible qu’aux deux participants.
- [ ] Un blocage empêche les messages dans les deux sens ; « débloquer » ne
      supprime que le blocage de l’utilisateur courant.
- [ ] Un signalement de message valide est créé ; le même signalement en
      attente est refusé ; l’admin le traite et l’auteur est notifié.
- [ ] Un avis n’est possible qu’après une séance réalisée, une fois, avec une
      note de 1 à 5.

### Découverte et tableau de bord

- [ ] La recherche et les filtres ne montrent que les offres publiées, non
      masquées, dont l’auteur est actif.
- [ ] Les favoris d’offres et de profils se basculent et ramènent à la page
      d’origine.
- [ ] Une offre archivée disparaît des favoris.
- [ ] Le matching affiche une raison réelle et les offres compatibles.
- [ ] Le tableau de bord affiche des compteurs réels, les badges et les
      états vides avec leurs boutons d’action.
- [ ] Les notifications et rappels ne créent pas de doublon.

### Administration

- [ ] Les files vérifications, signalements, portefeuilles, catégories,
      offres et comptes sont accessibles uniquement à l’admin.
- [ ] La désactivation d’un compte annule ses demandes en attente et son
      profil public n’expose plus ni offres, ni demandes, ni contact.
- [ ] La réactivation du compte fonctionne.
- [ ] Le changement du mot de passe administrateur invalide l’ancien.
- [ ] Les pages `/admin` et `/fichiers/preuve/{id}` renvoient 403 à un
      étudiant.

### Sécurité et finition

- [ ] Tout formulaire POST sans jeton CSRF renvoie 400.
- [ ] Une URL externe dans un paramètre de retour est ignorée.
- [ ] Les caractères HTML des noms, messages et descriptions sont échappés.
- [ ] Les tentatives de connexion répétées sont limitées.
- [ ] La navigation clavier et les libellés accessibles fonctionnent.
- [ ] La PWA se charge hors-ligne et le thème est conservé.
