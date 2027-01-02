# Changements

Les changements notables de Bootstrap Darkroom (redux), version par version.

## [1.1.0]

Cette version met Bootstrap Darkroom (redux) en conformité avec les règles de publication du catalogue d'extensions de Piwigo (PEM).

### Modifié

- Les nouvelles versions sont annoncées et installées par le seul gestionnaire d'extensions de Piwigo.
- Les bibliothèques et les polices dont le thème a besoin (éditeur riche et éditeur de CSS du panneau) sont livrées avec lui : il ne les télécharge plus depuis le site de l'éditeur et ne les charge plus depuis jsDelivr. L'archive est un peu plus lourde.

### Corrigé

- Page photo : le pied de page ne se retrouve plus imbriqué dans le bloc d'informations, avec Disqus ou quand le visiteur ne peut pas commenter.

## [1.0.0]

Première version publique de Bootstrap Darkroom (redux) : un thème Piwigo qui met les photos au premier plan, avec un style sombre inspiré de Lightroom, un diaporama plein écran et une mise en page adaptée au téléphone, à la tablette et à l'ordinateur. Fork autonome de Bootstrap Darkroom de Thomas Kuther, il reprend la place de l'original sans rien faire perdre : thème sélectionné, réglages, préférences des utilisateurs et thèmes enfants sont conservés.

### Ajouté

**Un style pensé pour les photos**

- Darkroom, le style par défaut : une palette sombre à faible contraste, sans éblouissement, qui ne rivalise pas avec les images.
- Plus de 30 styles de couleurs (Bootswatch, Bootstrap Material Design et Darkroom), choisis dans une grille de vignettes.
- Une bascule clair / foncé pour les visiteurs, facultative : le webmestre choisit un style clair et un style foncé, et un bouton lune / soleil apparaît dans la barre de navigation. Un nouveau visiteur reçoit le mode de son système.
- Un en-tête facultatif : image de fond pleine largeur en fondu, ou grand bandeau d'accueil.
- Des cartes alignées : les vignettes d'albums et de photos s'alignent rangée par rangée, quelle que soit la longueur des titres.

**Une navigation pensée pour les images**

- Un diaporama plein écran : lecture automatique, vidéo HTML5, et vignettes d'album qui peuvent l'ouvrir directement.
- Les données de prise de vue dans le diaporama : la touche `i` ou la languette au bord droit fait glisser les données EXIF de la photo — boîtier, objectif et exposition d'un coup d'œil, puis tous les champs que la galerie affiche. L'ouvrir ne compte aucune visite.
- Un carrousel sur la page d'une photo pour passer à l'image suivante sans retourner à l'album.
- Une mise en page adaptative : barres de navigation, carrousel, diaporama et vidéo s'ajustent à l'écran, et les images se chargent à la demande, à la taille adaptée à l'appareil.
- Des plugins mieux accueillis : les boutons qu'ils ajoutent à la barre ne la cassent plus, et ils peuvent ajouter leurs propres lignes au panneau d'informations d'une photo.

**Un thème à configurer à votre main**

- Un panneau de réglages à onglets, avec une légende et une infobulle sur chaque réglage ; les réglages qui dépendent d'un autre n'apparaissent que lorsqu'ils servent.
- Un éditeur de CSS intégré, dont les surcharges sont conservées hors du dossier du thème et survivent donc aux mises à jour ; les thèmes enfants restent possibles.
- Une section de maintenance pour exporter, importer et réinitialiser les réglages, réservée au webmestre.
- Une page « À propos » publique : mentions légales de la galerie, crédits et licences de chaque composant redistribué.
- Une reprise sans perte depuis l'original : après le remplacement des fichiers, le webmestre qui parcourt la galerie voit un message avec un lien vers la page de réglages du thème ; l'ouvrir termine la reprise, sans toucher aux réglages.

**Respectueux des visiteurs**

- Aucune requête vers un tiers pour l'affichage : toutes les polices sont servies par votre propre serveur et les avatars de commentaires sont une image locale (ni Google Fonts, ni Gravatar).
- Le thème est disponible en français et en anglais.
