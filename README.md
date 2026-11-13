QUESTIONNAIRE ADHÉRENTS 2027 — Batterie & Compagnie
=====================================================

Contenu
-------
index.php      Le questionnaire public (lien à envoyer aux adhérents)
resultats.php  Synthèse des réponses + export CSV, protégée par mot de passe
questions.php  Liste des questions et des types de soirées (modifiable)
config.php     Charge le mot de passe depuis config.local.php (à créer, non versionné)
data/          Dossier où sont stockées les réponses (reponses.csv), bloqué au web par .htaccess

Installation (PHP 7.4 ou plus, Apache)
--------------------------------------
1. Créez sur le serveur un fichier config.local.php contenant :
       <?php const MOT_DE_PASSE_RESULTATS = 'votre-mot-de-passe';
   Ce fichier est exclu du dépôt GitHub (.gitignore) : ne le commitez jamais.
   Tant qu'il n'existe pas, resultats.php refuse l'accès.
2. Déposez tout le dossier par FTP, par exemple dans /questionnaire-2027/.
   Pensez au fichier caché data/.htaccess.
3. Vérifiez que PHP peut écrire dans data/ (droits 750 ou 755).
4. Contrôlez que https://votre-site/questionnaire-2027/data/reponses.csv renvoie
   bien une erreur 403 (après une première réponse de test).
5. Faites une réponse de test, regardez-la dans resultats.php, puis supprimez
   data/reponses.csv avant d'envoyer le lien aux adhérents.

Liens
-----
Adhérents : https://votre-site/questionnaire-2027/
CA        : https://votre-site/questionnaire-2027/resultats.php

Bon à savoir
------------
- Le questionnaire est anonyme : aucune IP n'est enregistrée. L'e-mail est facultatif.
- Un cookie affiche « déjà répondu » sur l'appareil après envoi. Un lien
  permet quand même à une autre personne du foyer de répondre.
- Anti-robots : champ piège invisible + délai minimum de 4 secondes.
- Le CSV (séparateur ;) s'ouvre directement dans Excel.
- Pour modifier les questions, éditez questions.php AVANT la diffusion.
  Si vous les changez en cours de collecte, les colonnes du CSV seront décalées.
