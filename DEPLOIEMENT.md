# Mise en ligne — mashaallahbusinesssarlu.com

Hébergement cPanel (Namecheap, serveur `premium289`). Le site entier (Laravel) vit dans
`~/public_html` ; le `.htaccess` racine envoie toutes les requêtes vers `public/`.

## 1. Préparer (une seule fois, dans cPanel)

1. **Select PHP Version** → choisir **PHP 8.3** (ou 8.2 minimum) et cocher les extensions
   `intl`, `gd`, `zip`, `pdo_mysql`, `mbstring`, `fileinfo`, `exif`.
   Dans l'onglet **Options** : `upload_max_filesize = 20M`, `post_max_size = 25M`, `memory_limit = 256M`
   (photos et PDF de facture DGI).
2. **MySQL Databases** → créer la base `mashaallah` et l'utilisateur `mashaallah`
   (cPanel les nomme `ourwquyj_mashaallah`), donner **ALL PRIVILEGES** à l'utilisateur sur la base.
3. **SSH Access / Terminal** activé.

## 2. Premier déploiement (dans le terminal SSH)

```bash
ssh ourwquyj@162.254.39.143 -p21098
```

Sauvegarder l'ancien site puis récupérer le projet :

```bash
mv ~/public_html ~/public_html_backup_$(date +%Y%m%d)
```

```bash
git clone https://github.com/Domiynsbelhanda/mashaallah.git ~/public_html
```

```bash
cd ~/public_html && cp .env.production.example .env && nano .env
```

Dans `.env`, compléter : `DB_PASSWORD`, `MAIL_PASSWORD`, `ADMIN_PASSWORD`, `MANAGER_PASSWORD`
(enregistrer : Ctrl+O, Entrée, Ctrl+X). Puis :

```bash
bash deploy.sh
```

Le script : installe les dépendances, génère la clé, crée les tables, crée les rôles et les
deux comptes, le catalogue de départ et l'entreprise de test, publie les fichiers et met en cache.

## 3. Mises à jour suivantes

```bash
cd ~/public_html && bash deploy.sh
```

## Accès

- Site : https://mashaallahbusinesssarlu.com
- Gestion : https://mashaallahbusinesssarlu.com/admin
- Super admin : `ADMIN_EMAIL` / `ADMIN_PASSWORD` du `.env`
- Gestionnaire : `MANAGER_EMAIL` / `MANAGER_PASSWORD` du `.env`
  (permissions modifiables dans Administration › Rôles)

## Dépannage

- **Erreur 500** : `tail -50 ~/public_html/storage/logs/laravel-$(date +%F).log`
- **Mauvaise version de PHP en SSH** : `PHP=/opt/alt/php83/usr/bin/php bash deploy.sh`
- **Tester l'envoi d'e-mails** : Administration › Paramètres › « Envoyer un e-mail de test ».
