# 🚀 Améliorations Apportées

## 🌐 Site Déployé
L'application est accessible à l'adresse suivante : https://webinfo.iutmontp.univ-montp2.fr/~dupinn/very-bad-split/web/

## 📊 Restructuration de la Base de Données
- **Migration complète** vers le nouveau schéma de base de données issu de la phase d'analyse
- **Adaptation** de l'application pour fonctionner avec la nouvelle architecture de données

## ⚡ Optimisation des Algorithmes
- **Implémentation** d'un nouvel algorithme optimisé pour le calcul des dettes
- **Minimisation** du nombre de transactions nécessaires pour régler toutes les dettes
- **Développement** en JavaScript pour une meilleure dynamisation du site

## 🏗️ Amélioration de la Qualité du Code et de l'Architecture

### ✅ Système de Routage Amélioré
- Mise en place d'un **système de routage**

### ✅ Moteur de Templates Twig
- Migration des vues vers le **moteur de template Twig**

### ✅ Architecture en Couches
- Introduction d'une **couche service** pour une meilleure organisation du code
- Séparation claire des responsabilités entre les différentes couches

### ✅ Tests Unitaires
- Implémentation de **tests unitaires** avec **PHPUnit**
- Couverture de test de **98%** pour la partie métier (services)
- Tests indépendants de l'état de production de l'application

### ✅ API REST avec Authentification JWT
- Développement d'une **API REST** sécurisée
- Authentification par **tokens JWT**
- Support des opérations AJAX et de la dynamisation

## ⚙️ Dynamisation JavaScript et AJAX

### Formulaires Dynamiques
- ✅ **Inscription** : Vérification en temps réel de la disponibilité du login et de l'email
- ✅ **Édition de compte** : Validation dynamique de l'adresse email
- ✅ **Ajout de membres** : Système d'auto-complétion intelligent

### Page Événement Dynamique
- ✅ Ajout/retrait de membres
- ✅ Édition du nom de l'événement
- ✅ Gestion des dépenses (ajout/modification/suppression)
- ❌ Quitter l'événement utilise l'API mais nécessite un rechargement de la page
- ❌ Suppression de l'événement utilise l'API mais nécessite un rechargement de la page

### Page Liste Événement Dynamique
- ✅ Suppression de l'événement
- ✅ Quitter l'événement

### ✅ Éléments Réactifs
Utilisation de la bibliothèque réactive développée en cours :
- **Mise à jour automatique** des listes de membres et dépenses
- **Recalcul automatique** des coûts totaux et des dettes

### ✅ Calcul Optimisé des Dettes
- Algorithme d'optimisation implémenté côté **JavaScript**
- Intégration avec le système réactif pour des mises à jour automatiques

## 🌐 Intégration d'API Externe

### ✅ Conversion de Devises
- Intégration d'une **API externe de conversion de devises** : exchangerate.host
- Saisie de montants dans différentes devises avec conversion automatique en euros



## 🐳 Lancement rapide du projet

Pour exécuter l’application **VeryBadSplit** dans l'environnement Dockerisé :


```bash
docker compose down -v
docker compose up --build -d
```

Cela démarre deux conteneurs : un serveur web **Apache+PHP** et une base de données **MariaDB**.  
Le script SQL `init.sql` est automatiquement exécuté au premier démarrage pour créer et remplir la base `SAE4A_Q1B`.

🔎 À noter : le fichier `init.sql` correspond au contenu du fichier `VeryBadSplit.sql`, mais pour **la création de la base de données**

L’application est ensuite accessible à l’adresse suivante :
http://localhost:8082

Il y a un compte pour vous qui a pour identifiants (en local et sur la base de données de l'IUT) :
- login : lebretonr
- mot de passe : Lebreton1234!

## 👥 Répartition du Travail

### Ayman Benazzouz (30%)
- Restructuration de la base de données
- Intégration de l'API externe de conversion de devises
- Correction des failles de sécurité
- Mise en place de la virtualisation sous Docker

### Antoni Marzewski (25%)
- Implémentation de l'algorithme d'optimisation des dettes
- Développement du système d'autocomplétion dynamique
- Migration vers le moteur de templates Twig
- Implémentation du système réactif

### Nathan Dupin (30%)
- Développement de l'API REST et authentification JWT
- Développement des fonctionnalités JavaScript/AJAX
- Développement de la couche service

### Quentin Joly (15%)
- Restructuration des repositories
- Ajout de la documentation des méthodes
- Refactor du code
- Implémentation des tests unitaires (PHPUnit)