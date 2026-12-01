<p align="center">
  <img src="public/logo.svg" alt="ElecNote" width="200" />
</p>

<p align="center">
  <strong>Suivez vos jours Tempo en un coup d'œil.</strong><br />
  Couleur du jour, couleur de demain et quotas bleu / blanc / rouge de la saison, directement depuis l'API officielle de RTE.
</p>

<p align="center">
  <img src="https://img.shields.io/badge/React-19-1c80c1?logo=react&logoColor=white" alt="React" />
  <img src="https://img.shields.io/badge/Vite-8-fab311?logo=vite&logoColor=white" alt="Vite" />
  <img src="https://img.shields.io/badge/PHP-8-1c80c1?logo=php&logoColor=white" alt="PHP" />
  <img src="https://img.shields.io/badge/API-RTE%20Tempo-fab311" alt="API RTE Tempo" />
</p>

---

## ✨ Fonctionnalités

- 🔵⚪🔴 **Couleur d'aujourd'hui et de demain** (publiée par RTE chaque jour vers 10h40)
- 📊 **Quotas de la saison** : jours déjà passés et jours restants pour chaque couleur
- 🗓️ **Saison automatique** du 1er septembre au 31 août, année bissextile comprise
- 🔒 **Secret protégé** : les identifiants RTE restent sur le serveur, jamais dans le navigateur
- ⚡ **Cache d'une heure** côté serveur pour ménager le quota d'appels de l'API
- 🌙 **Thème clair et sombre** selon les réglages de l'appareil

## 📐 Quotas Tempo

| Couleur | Jours par saison | Période |
| ------- | ---------------- | ------- |
| 🔵 Bleu  | 300 (301 les années bissextiles) | Toute l'année |
| ⚪ Blanc | 43 | Toute l'année, hors dimanches |
| 🔴 Rouge | 22 | Du 1er novembre au 31 mars, en semaine |

## 🧱 Fonctionnement

```
Navigateur (React)  ──►  /api/tempo.php  ──►  API RTE (OAuth2)
                         cache 1 h            Tempo Like Supply Contract
```

Pas de base de données : l'API renvoie tout l'historique de la saison en un seul appel, et les compteurs sont recalculés à chaque chargement.

## 🚀 Démarrage

**Prérequis :** Node.js 20+, PHP 8+ et un compte sur [data.rte-france.com](https://data.rte-france.com) avec une application abonnée à l'API [Tempo Like Supply Contract](https://data.rte-france.com/catalog/-/api/consumption/Tempo-Like-Supply-Contract/v1.1).

```bash
git clone git@github.com:LucasTernel/elecnote.git
cd elecnote
npm install
cp rte-config.example.php rte-config.php   # puis renseignez id et secret
npm run dev
```

L'app tourne sur http://localhost:5173 (Vite), et le proxy PHP sur le port 8000.

## 🌍 Mise en ligne (hébergement PHP)

```bash
npm run build
```

1. Envoyez le **contenu** du dossier `dist/` dans `public_html/`.
2. Placez `rte-config.php` **à côté** de `public_html/`, pas dedans, pour qu'il ne soit jamais accessible depuis le web :

```
domains/votre-domaine/
├── rte-config.php      ← identifiants RTE
└── public_html/
    ├── index.html
    ├── logo.svg
    ├── assets/
    └── api/tempo.php
```

## ✉️ Alerte e-mail

`public/api/notify.php` envoie un e-mail dès que RTE publie la couleur du lendemain (vers 10h40), avec les quotas restants. Un seul e-mail par jour. L'envoi passe par [Resend](https://resend.com) (gratuit jusqu'à 100 e-mails/jour). Renseignez `resend_key`, `mail_to` et `mail_from` dans `rte-config.php`, puis créez une tâche cron (hPanel → Avancé → Tâches Cron) :

```
*/15 10-12 * * * php /home/<utilisateur>/domains/<domaine>/public_html/api/notify.php
```

## 📁 Structure

```
├── public/
│   ├── api/tempo.php        Proxy RTE (OAuth2 + cache)
│   ├── logo.svg
│   └── favicon.svg
├── src/
│   ├── main.jsx             Interface et calcul des quotas
│   └── style.css
├── rte-config.example.php   Modèle des identifiants
└── vite.config.js
```

## 📄 Données

Données fournies par [RTE](https://data.rte-france.com) via l'API *Tempo Like Supply Contract*.
