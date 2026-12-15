QUESTIONNAIRE ADHÉRENTS 2027 — Batterie & Compagnie
=====================================================

Contenu
-------
index.php            Le questionnaire public (lien à envoyer aux adhérents)
resultats.php        Résultats en direct, protégés par mot de passe — installable comme une appli
export.php           Exports : PDF à imprimer, PowerPoint à projeter, CSV brut
questions.php        Questions, types de soirées, date de clôture (modifiable)
config.php           Charge le mot de passe depuis config.local.php (à créer, non versionné)
manifest.webmanifest, sw.js, icones/   Fichiers de l'application installable
lib/                 Bibliothèques internes (FPDF, générateur PowerPoint, calculs) — bloqué au web
data/                Réponses (reponses.csv) — bloqué au web par .htaccess

Installation (PHP 7.4 ou plus, extension zip, Apache)
-----------------------------------------------------
1. Créez sur le serveur un fichier config.local.php contenant :
       <?php const MOT_DE_PASSE_RESULTATS = 'votre-mot-de-passe';
   Ce fichier est exclu du dépôt GitHub (.gitignore) : ne le commitez jamais.
   Tant qu'il n'existe pas, resultats.php refuse l'accès.
2. Déposez le dossier (ou déployez depuis cPanel > Git Version Control).
   Pensez aux fichiers cachés data/.htaccess et lib/.htaccess.
3. Le site doit être en HTTPS (obligatoire pour l'application installable).
4. Vérifiez que …/data/reponses.csv et …/lib/donnees.php renvoient une erreur 403.
5. Faites une réponse de test, regardez-la dans resultats.php, puis supprimez
   data/reponses.csv avant d'envoyer le lien aux adhérents.

Page des résultats
------------------
- Mise à jour automatique : la page vérifie toutes les 30 s et se recharge dès
  qu'une nouvelle réponse arrive (notification « 1 nouvelle réponse »).
- Bouton « Projeter » : plein écran, gros caractères, et coordonnées des bénévoles
  masquées. Échap ou « Quitter la projection » pour revenir.
- « PDF à imprimer » : rapport A4 (classement, graphiques, suggestions, remarques),
  avec en dernière page la liste des contacts bénévoles (document interne).
- « PowerPoint » : présentation 16:9 prête à projeter en réunion. Elle ne contient
  PAS les coordonnées des bénévoles, seulement leur nombre.
- La connexion est mémorisée 60 jours sur chaque appareil. Changer le mot de passe
  dans config.local.php déconnecte tous les appareils.

Installer l'application « Résultats B&C »
-----------------------------------------
- Android / Chrome / Edge : ouvrir …/resultats.php, se connecter, puis bouton
  « 📲 Installer » (ou menu ⋮ > Installer l'application).
- iPhone / iPad (Safari) : ouvrir …/resultats.php, se connecter, bouton Partager
  > « Sur l'écran d'accueil ».
- L'appli s'ouvre directement sur les résultats ; hors connexion, elle affiche la
  dernière version consultée.

Bon à savoir
------------
- Clôture automatique le 31 décembre 2026 à minuit (DATE_CLOTURE dans questions.php).
  Après cette date, la page affiche « Le questionnaire est terminé » et n'enregistre plus rien.
- Bénévolat : le prénom, l'e-mail et le téléphone ne sont demandés qu'à ceux qui
  répondent Oui ou Peut-être. S'ils ne laissent ni e-mail ni téléphone, un rappel
  s'affiche (ils peuvent quand même envoyer).
- Le questionnaire est anonyme : aucune IP n'est enregistrée. Les coordonnées ne sont
  conservées que pour les bénévoles.
- Les suggestions et remarques identiques sont regroupées (« … (×3) »).
- Un cookie affiche « déjà répondu » sur l'appareil après envoi. Un lien
  permet quand même à une autre personne du foyer de répondre.
- Anti-robots : champ piège invisible + délai minimum de 4 secondes.
- Si les colonnes changent alors que des réponses existent déjà, le CSV est converti
  automatiquement au nouveau format (une copie de l'ancien est gardée dans data/).

Version et mises à jour
-----------------------
Le numéro de version est affiché en bas du questionnaire, en bas de la page des
résultats, sur l'écran de connexion, dans le pied du PDF et sur la couverture du
PowerPoint. Il est défini dans version.php.
Après un « Update from Remote » dans cPanel, rechargez la page : le numéro doit
correspondre à la dernière version ci-dessous. L'appli installée se met à jour
toute seule (dans les 30 s si elle est ouverte).

Historique
- 1.3.2 (15/12/2026) : questionnaire prolongé jusqu'au 31 décembre
- 1.3.1 (21/11/2026) : choix « Sans objet » pour la question sur les enfants
- 1.3.0 (20/11/2026) : numéro de version affiché partout, mise à jour automatique de l'appli
- 1.2.0 (20/11/2026) : export PDF et PowerPoint, mode projection, suivi en direct, appli installable
- 1.1.0 (20/11/2026) : contact bénévoles (prénom, e-mail, téléphone), clôture au 20 décembre
- 1.0.0 (13/11/2026) : première version du questionnaire et de la page des résultats

Licences : FPDF (lib/fpdf, licence libre, voir lib/fpdf/license.txt).
