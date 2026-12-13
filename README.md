# BCA SureCart vers FluentCRM

Outil interne Be Clicked Agency, hors gamme Zelvo. Il sert sur clients.beclicked.agency et sur les sites clients qui utilisent SureCart et FluentCRM.

## Ce qu'il fait

Il ajoute le choix « FluentCRM : étiquette » dans le bloc Intégrations de chaque fiche produit SureCart, à côté de « Add WordPress User Role ».

- **À l'achat**, l'étiquette choisie est posée sur le contact FluentCRM de l'acheteur. Si le contact n'existe pas, il est créé avec le statut « transactionnel » : aucun consentement marketing n'est supposé.
- **À la révocation** (abonnement résilié, remboursement), l'étiquette est retirée.
- **Par tarif ou variante** : SureCart permet de limiter une intégration à un tarif précis. On peut donc poser une étiquette différente par tarif.
- **Création à la volée** : dans le champ « Étiquette FluentCRM », on tape un nom. S'il n'existe pas, la première ligne propose « + Créer l'étiquette ». L'étiquette est créée dès l'enregistrement du produit. Seuls les administrateurs voient cette proposition.
- **Automatisations** : la pose de l'étiquette déclenche le déclencheur « Tag ajouté » de FluentCRM, comme une pose manuelle.

Un produit sans cette intégration n'est pas concerné.

## Prérequis

- SureCart et FluentCRM actifs. Sans l'un des deux, l'extension se met en veille et le signale sur l'écran Extensions.
- **L'acheteur doit avoir un compte WordPress.** SureCart ne lance ses intégrations que pour un client lié à un utilisateur WordPress. Sur une boutique où l'on achète sans compte, l'étiquette n'est jamais posée.
- PHP 8.0 ou plus, WordPress 6.0 ou plus.

## Installation sur un site

1. Extensions, Ajouter, Téléverser : le zip `bca-surecart-fluentcrm.zip` de la dernière release GitHub.
2. Activer.
3. Faire le test de validation ci-dessous.

Les mises à jour arrivent ensuite dans Extensions comme pour n'importe quelle extension. Le client ne voit aucune mention de GitHub.

## Passage depuis l'ancien mu-plugin (version 1.x)

La version 1.x était un fichier unique dans `wp-content/mu-plugins/`. Le nom d'intégration (`bca/fluentcrm-tag`) n'a pas changé : les réglages déjà faits sur les produits sont conservés.

1. Installer et activer l'extension. Un avertissement signale l'ancien fichier : tant qu'il est là, c'est lui qui travaille.
2. Supprimer `wp-content/mu-plugins/bca-surecart-fluentcrm.php`.
3. Ouvrir une fiche produit : l'intégration est toujours là.

## Avant d'installer chez un client

- [ ] SureCart et FluentCRM sont actifs
- [ ] Les acheteurs ont un compte WordPress (réglage de création de compte dans SureCart)
- [ ] Repérer les automatisations FluentCRM qui posent déjà une étiquette après un achat SureCart. Une fois l'intégration réglée sur le produit, retirer l'étape de pose d'étiquette (ou l'automatisation entière si elle ne fait que ça), sinon les deux font le même travail
- [ ] Noter le site dans la documentation du parc

## Test de validation

Sur chaque nouveau site, et après chaque nouvelle version, sur un site de test d'abord :

1. Sur un produit de test, ajouter l'intégration et créer une étiquette à la volée. Enregistrer. Vérifier qu'elle existe dans FluentCRM.
2. Passer une commande à 0 € (coupon de 100 %) avec un compte de test. Vérifier l'étiquette sur la fiche contact.
3. Si le contact n'existait pas : vérifier qu'il a le statut « transactionnel ».
4. Révoquer l'achat (SureCart, Commandes, Révoquer l'achat). Vérifier que l'étiquette a disparu.
5. Supprimer la commande et le contact de test.

## Réglages optionnels

Dans `wp-config.php`, valables pour tout le site :

```php
define( 'BCA_SC_FCRM_NEW_STATUS', 'transactional' ); // statut d'un contact créé par un achat
define( 'BCA_SC_FCRM_REMOVE_ON_REVOKE', true );      // false = l'étiquette reste après une révocation
```

`BCA_SC_FCRM_REMOVE_ON_REVOKE` à `false` sert aux sites qui ne vendent que du ponctuel et veulent garder la trace d'un achat même remboursé.

## Comportements à connaître

- **Renommer une étiquette** dans FluentCRM ne casse rien. Une étiquette créée à la volée est retrouvée par son slug, qui ne change pas au renommage.
- **Supprimer une étiquette** créée à la volée : elle est recréée au prochain achat. Une étiquette choisie dans la liste et supprimée ensuite s'affiche « Étiquette introuvable » sur le produit, et plus rien n'est posé.
- **Désinstaller l'extension** ne supprime aucune étiquette ni aucun contact. Les achats passés ne sont pas recalculés.
- **Erreurs** : elles sont écrites dans le journal PHP avec le préfixe `[BCA SureCart FluentCRM]`. Rien n'est affiché au client et l'achat n'est jamais bloqué.

## Structure

```
bca-surecart-fluentcrm.php       en-tête, chargement, avertissements
includes/class-integration.php   l'intégration SureCart (étiquettes, achat, révocation)
includes/class-updater.php       mises à jour par GitHub Releases
.github/workflows/release.yml    construction du zip et publication
```

À ne jamais changer : le nom d'intégration `bca/fluentcrm-tag` dans `class-integration.php`. SureCart l'enregistre sur chaque produit.

## Publier une version

1. Passer la version dans `bca-surecart-fluentcrm.php` (en-tête `Version:` et constante `BCASCF_VERSION`, les deux identiques).
2. Commit et push.
3. GitHub, Actions, Release, Run workflow. Le workflow refuse une version déjà publiée ou deux numéros différents.

Les sites voient la mise à jour dans l'heure.

## Historique

- **2.0.0** (décembre 2026) : passage du mu-plugin à une extension classique, mises à jour automatiques par GitHub Releases, avertissement si l'ancien mu-plugin est présent, veille signalée si SureCart ou FluentCRM manque. Logique d'étiquettes inchangée.
- **1.1.0** (11 décembre 2026) : création d'étiquette à la volée depuis la fiche produit.
- **1.0.0** (11 décembre 2026) : première version, mu-plugin pour clients.beclicked.agency.
