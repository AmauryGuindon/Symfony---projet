# 🚀 PROJET SYMFONY AVANCÉ : Plateforme de Gestion d'Événements

## 📋 Contexte

Vous devez créer une plateforme complète de gestion d'événements où les utilisateurs peuvent créer, organiser et participer à des événements.

---

## 🎯 Objectifs Pédagogiques

Ce projet vous permettra de maîtriser :
- Relations Doctrine complexes (OneToMany, ManyToMany, OneToOne)
- Services personnalisés et injection de dépendances
- Events et Listeners Symfony
- API REST avec serialization
- Commandes console personnalisées
- Emails avec Mailer
- Gestion avancée des autorisations (Voters)
- QueryBuilder complexe avec agrégations

---

## 📊 Modèle de Données

### Entités à créer

**Event** (Événement)
- title (string, 255)
- description (text)
- location (string, 255)
- startDate (datetime)
- endDate (datetime)
- maxParticipants (integer, nullable)
- price (decimal, nullable)
- status (string: draft, published, cancelled, completed)
- createdAt (datetime_immutable)
- organizer (relation ManyToOne → User)
- category (relation ManyToOne → Category)
- participants (relation ManyToMany → User)
- image (string, nullable)

**Category** (Catégorie)
- name (string, 100)
- slug (string, 100, unique)
- color (string, 7) // Code couleur hex
- icon (string, 50, nullable)

**Participation** (Table de liaison personnalisée)
- user (ManyToOne → User)
- event (ManyToOne → Event)
- status (string: pending, confirmed, cancelled)
- registeredAt (datetime_immutable)
- paymentStatus (string: pending, paid, refunded)

**Review** (Avis)
- event (ManyToOne → Event)
- author (ManyToOne → User)
- rating (integer, 1-5)
- comment (text, nullable)
- createdAt (datetime_immutable)

**User** (Utilisateur - étendre l'entité existante)
- firstName (string, 100)
- lastName (string, 100)
- bio (text, nullable)
- avatar (string, nullable)
- roles (json)

---

## 🔧 Fonctionnalités à Implémenter

### Niveau 1 : Fonctionnalités de Base (Obligatoire)

#### 1. Authentification et Profil
- [x] Inscription avec firstName, lastName
- [x] Connexion / Déconnexion
- [x] Page de profil utilisateur
- [x] Modification du profil (bio, avatar)
- [x] Liste des événements créés par l'utilisateur
- [x] Liste des événements auxquels l'utilisateur participe

#### 2. CRUD Événements
- [x] Créer un événement (avec upload d'image)
- [x] Lister tous les événements (avec filtres : catégorie, date, statut)
- [x] Afficher un événement (détails complets)
- [x] Modifier un événement (uniquement l'organisateur)
- [x] Supprimer un événement (uniquement l'organisateur)
- [x] Changer le statut d'un événement (draft → published → completed)

#### 3. Gestion des Catégories
- [x] CRUD catégories (admin uniquement)
- [x] Afficher les événements par catégorie
- [x] Badge coloré pour chaque catégorie

#### 4. Système d'Inscription aux Événements
- [x] S'inscrire à un événement
- [x] Se désinscrire d'un événement
- [x] Vérifier le nombre maximum de participants
- [x] Afficher la liste des participants (pour l'organisateur)
- [x] Statut de participation (pending, confirmed, cancelled)

---

### Niveau 2 : Fonctionnalités Intermédiaires (Recommandé)

#### 5. Système d'Avis
- [x] Laisser un avis après un événement terminé
- [x] Note de 1 à 5 étoiles
- [x] Commentaire optionnel
- [x] Afficher la note moyenne d'un événement
- [x] Un utilisateur ne peut laisser qu'un seul avis par événement

#### 6. Notifications Email
- [x] Email de confirmation d'inscription
- [x] Email de rappel 24h avant l'événement
- [x] Email d'annulation d'événement
- [x] Email de demande d'avis après l'événement

#### 7. Recherche et Filtres Avancés
- [x] Recherche par titre/description
- [x] Filtrer par catégorie
- [x] Filtrer par date (aujourd'hui, cette semaine, ce mois)
- [x] Filtrer par prix (gratuit, payant)
- [x] Filtrer par disponibilité (places disponibles)
- [x] Trier par date, popularité, note

#### 8. Dashboard Organisateur
- [x] Statistiques : nombre d'événements créés, participants totaux
- [x] Liste des événements avec nombre d'inscrits
- [x] Graphique des inscriptions par événement
- [x] Revenus générés (si événements payants)

---

### Niveau 3 : Fonctionnalités Avancées (Bonus)

#### 9. API REST
- [x] GET /api/events (liste des événements)
- [x] GET /api/events/{id} (détails d'un événement)
- [x] POST /api/events (créer un événement - authentifié)
- [x] POST /api/events/{id}/register (s'inscrire - authentifié)
- [x] Serialization avec groupes (public, detail, admin)
- [x] Documentation API avec NelmioApiDocBundle

#### 10. Commandes Console
- [x] `app:event:complete` : Marquer automatiquement les événements passés comme "completed"
- [x] `app:event:remind` : Envoyer les emails de rappel pour les événements de demain
- [x] `app:event:cleanup` : Supprimer les événements en draft de plus de 30 jours
- [x] Planifier ces commandes avec Cron

#### 11. Events et Listeners Symfony
- [x] EventSubscriber pour envoyer un email lors de l'inscription
- [x] EventSubscriber pour logger les actions importantes
- [x] Event personnalisé `EventPublishedEvent`
- [x] Listener qui notifie les abonnés d'une catégorie

#### 12. Fonctionnalités Avancées
- [x] Export CSV des participants (pour l'organisateur)
- [x] Export PDF du billet de participation
- [x] QR Code sur le billet pour check-in
- [x] Système de favoris (événements sauvegardés)
- [x] Partage sur réseaux sociaux
- [x] Carte interactive avec Leaflet.js pour la localisation

---

## 🛠️ Services à Créer

### 1. EventManager
```php
class EventManager
{
    public function canRegister(Event $event, User $user): bool
    public function register(Event $event, User $user): Participation
    public function unregister(Event $event, User $user): void
    public function getAvailableSpots(Event $event): int
    public function isEventFull(Event $event): bool
}
```

### 2. NotificationService
```php
class NotificationService
{
    public function sendRegistrationConfirmation(Participation $participation): void
    public function sendEventReminder(Event $event): void
    public function sendEventCancellation(Event $event): void
    public function sendReviewRequest(Participation $participation): void
}
```

### 3. StatisticsService
```php
class StatisticsService
{
    public function getOrganizerStats(User $organizer): array
    public function getEventStats(Event $event): array
    public function getPopularEvents(int $limit = 10): array
    public function getUpcomingEvents(int $limit = 10): array
}
```

---

## 🎨 Interface Utilisateur

### Pages Requises

1. **Page d'accueil**
   - Liste des événements à venir
   - Filtres et recherche
   - Événements populaires (sidebar)

2. **Détail d'un événement**
   - Toutes les informations
   - Bouton d'inscription
   - Liste des participants (si organisateur)
   - Avis et notes
   - Carte de localisation

3. **Profil utilisateur**
   - Informations personnelles
   - Événements créés
   - Événements auxquels je participe
   - Mes avis

4. **Dashboard organisateur**
   - Statistiques
   - Gestion des événements
   - Liste des participants

5. **Formulaires**
   - Créer/Modifier un événement
   - Modifier le profil
   - Laisser un avis

---

## 🔐 Autorisations (Voters)

### EventVoter
- `EVENT_EDIT` : Seul l'organisateur peut modifier
- `EVENT_DELETE` : Seul l'organisateur peut supprimer
- `EVENT_PUBLISH` : Seul l'organisateur peut publier
- `EVENT_VIEW_PARTICIPANTS` : Seul l'organisateur peut voir les participants

### ReviewVoter
- `REVIEW_CREATE` : Uniquement si l'événement est terminé et l'utilisateur a participé
- `REVIEW_EDIT` : Seul l'auteur peut modifier
- `REVIEW_DELETE` : Auteur ou admin

---

## 📦 Bundles à Utiliser

```bash
# Pagination
composer require knplabs/knp-paginator-bundle

# API
composer require api

# Mailer
composer require symfony/mailer

# Serializer
composer require symfony/serializer

# PDF
composer require dompdf/dompdf

# QR Code
composer require endroid/qr-code

# Fixtures
composer require --dev orm-fixtures
composer require --dev fakerphp/faker
```

---

## 📝 Fixtures à Créer

Générer des données de test réalistes :
- 3 catégories (Conférences, Ateliers, Networking)
- 1 admin
- 10 utilisateurs normaux
- 20 événements (mix de statuts : draft, published, completed)
- 50 participations
- 30 avis

---

## 🧪 Tests à Réaliser

### Tests Fonctionnels
1. Un utilisateur peut s'inscrire à un événement
2. Un utilisateur ne peut pas s'inscrire deux fois au même événement
3. Un événement complet refuse les nouvelles inscriptions
4. Seul l'organisateur peut modifier son événement
5. Un utilisateur peut laisser un avis uniquement après participation

---

## 📊 Critères d'Évaluation

### Code (40%)
- Architecture propre (services, repositories)
- Respect des conventions Symfony
- Injection de dépendances
- Gestion des erreurs

### Fonctionnalités (40%)
- Toutes les fonctionnalités de base implémentées
- Fonctionnalités intermédiaires (au moins 3/4)
- Fonctionnalités avancées (bonus)

### Interface (10%)
- Design cohérent (Bootstrap ou Tailwind)
- UX intuitive
- Responsive

### Documentation (10%)
- README complet
- Commentaires dans le code
- Instructions d'installation

---

## 🚀 Livrables

1. **Code source** sur GitHub ou zip
2. **README.md** avec :
   - Instructions d'installation
   - Commandes à exécuter
   - Identifiants de test
   - Fonctionnalités implémentées
3. **Dump SQL** de la base de données avec fixtures

---

## 💡 Conseils

1. **Commencez par le modèle de données** : Créez toutes les entités et relations d'abord
2. **Testez au fur et à mesure** : Ne codez pas tout d'un coup
3. **Utilisez les commandes make:** : Gagnez du temps
4. **Lisez la documentation** : Symfony a une excellente doc
5. **Commitez régulièrement** : Petits commits fréquents
6. **Demandez de l'aide** : N'hésitez pas si vous êtes bloqué

---

## 🎓 Ressources

- [Documentation Symfony](https://symfony.com/doc)
- [Doctrine Relations](https://www.doctrine-project.org/projects/doctrine-orm/en/latest/reference/association-mapping.html)
- [Symfony Mailer](https://symfony.com/doc/current/mailer.html)
- [API Platform](https://api-platform.com/docs/)
- [KnpPaginatorBundle](https://github.com/KnpLabs/KnpPaginatorBundle)

---

## ✅ Checklist de Démarrage

- [ ] Créer le projet Symfony avec `--webapp`
- [ ] Configurer la base de données
- [ ] Installer les bundles nécessaires
- [ ] Créer toutes les entités
- [ ] Générer les migrations
- [ ] Créer les fixtures
- [ ] Implémenter l'authentification
- [ ] Créer le CRUD événements
- [ ] Implémenter les services
- [ ] Créer les Voters
- [ ] Développer l'interface
- [ ] Tester toutes les fonctionnalités
- [ ] Rédiger le README
- [ ] Préparer la démo

---

**Bon courage ! 🚀**
