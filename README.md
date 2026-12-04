# MashaAllah Business SARLU

Site vitrine de la quincaillerie + plateforme de gestion (Laravel 12, Filament 5).

## Fonctionnalités de la plateforme (`/admin`)

- **Stock** : produits (référence, catégorie, unité, image, emplacement), quantité, seuil d'alerte,
  prix d'achat et **plage de prix de vente** (min – max) ; entrées, sorties, inventaires avec historique complet.
- **Entreprises clientes** : raison sociale, logo, forme juridique, RCCM, ID NAT, NIF, TVA, adresse,
  contacts, délai de paiement. La fiche regroupe profil, factures, proformas, paiements et envois e-mail,
  avec création rapide d'une facture ou d'une proforma liée.
- **Proformas** : création, envoi, acceptation/refus, conversion en facture.
- **Factures** : basées sur le stock (prix contrôlé par la plage, stock déduit à la validation,
  remis en stock à l'annulation), paiements partiels/complets, onglets payées / non payées / en retard,
  **facture normalisée DGI** jointe en photo ou PDF.
- **PDF** des factures et proformas, **envoi par e-mail** (PDF + facture DGI) avec **historique des envois**.
- **Tableau de bord** : facturé / encaissé, reste à encaisser, valeur du stock, alertes.
- **Rôles et permissions** (Filament Shield) : `super_admin` (tout) et `gestionnaire` (configurable).
- **Paramètres** : identité de l'entreprise, TVA, devise (USD/CDF), conditions, signature, e-mail de test.

## Développement local

```bash
composer install
cp .env.example .env   # compléter DB_* et MAIL_*
php artisan key:generate
php artisan migrate --seed
php artisan storage:link
php artisan serve
```

Mise en ligne : voir [DEPLOIEMENT.md](DEPLOIEMENT.md).
