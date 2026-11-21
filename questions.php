<?php
date_default_timezone_set('Europe/Paris');
require_once __DIR__ . '/version.php';
// Définition du questionnaire — modifier ici pour ajouter/retirer des questions.
// Attention : changer les clés après le début de la collecte décale les colonnes du CSV.

const TITRE = 'Vos envies pour la saison 2027';
const ASSO  = 'Batterie & Compagnie';

const TYPES = [
    'Musique' => [
        'rock_pop'   => 'Rock / pop / reprises',
        'jazz'       => 'Jazz / blues / funk',
        'chanson'    => 'Chanson française',
        'folk'       => 'Soirée américaine (folk / country)',
        'hard_rock'  => 'Hard rock',
        'classique'  => 'Musique classique / de chambre',
        'monde'      => 'Musiques du monde',
        'italienne'  => 'Soirée italienne',
        'espagnole'  => 'Soirée espagnole / flamenco',
    ],
    'Spectacles' => [
        'theatre'       => 'Théâtre / café-théâtre',
        'humoriste'     => 'Humoriste',
        'cabaret'       => 'Cabaret',
        'burlesque'     => 'Cabaret burlesque',
        'son_lumiere'   => 'Spectacle son et lumière / vidéo',
        'lumineux_8dec' => 'Spectacle lumineux du 8 décembre',
        'escrime'       => "Spectacle d'escrime",
        'enfants'       => 'Spectacle pour enfants (conte, marionnettes…)',
    ],
    'Soirées conviviales' => [
        'live_dansant' => 'Soirée live dansante',
        'danse_salon'  => 'Danse de salon',
        'film'         => 'Projection de film',
        'match'        => 'Projection de match (rugby / foot)',
        'tarot'        => 'Soirée tarot',
        'petanque'     => 'Tournoi de pétanque',
        'caritative'   => 'Soirée caritative',
    ],
    'Culture' => [
        'patrimoine' => 'Conférence des Journées du patrimoine',
        'expo_photo' => 'Exposition photo',
        'marche'     => 'Marché de créateurs',
    ],
];

// Questions à choix. type : radio (une réponse) ou multi (plusieurs réponses).
const CHOIX = [
    'participation' => ['section' => 1, 'type' => 'radio', 'label' => 'Combien de soirées Batterie & Compagnie avez-vous suivies en 2026 ?',
        'options' => ['Aucune', '1 à 2', '3 à 5', 'Plus de 5']],
    'ambiance' => ['section' => 3, 'type' => 'radio', 'label' => 'Pendant une soirée, vous préférez…',
        'options' => ['Danser', 'Rester assis et écouter', 'Les deux']],
    'lieux' => ['section' => 3, 'type' => 'multi', 'label' => 'Vos lieux préférés (plusieurs réponses possibles)',
        'options' => ['Salle intérieure', 'Théâtre de verdure', 'Extérieur']],
    'moments' => ['section' => 3, 'type' => 'multi', 'label' => 'Les moments qui vous arrangent (plusieurs réponses possibles)',
        'options' => ['Vendredi soir', 'Samedi soir', 'Dimanche après-midi']],
    'saisons' => ['section' => 3, 'type' => 'multi', 'label' => 'Les saisons qui vous attirent (plusieurs réponses possibles)',
        'options' => ['Printemps', 'Été', 'Automne', 'Hiver']],
    'prix' => ['section' => 4, 'type' => 'radio', 'label' => "Quel prix d'entrée vous paraît acceptable ?",
        'options' => ['Gratuit seulement', "Jusqu'à 10 €", '10 à 15 €', '15 à 20 €', 'Plus de 20 €']],
    'enfants' => ['section' => 4, 'type' => 'radio', 'label' => 'Viendriez-vous avec des enfants ?',
        'options' => ['Oui', 'Non', 'Sans objet']],
    'soirees_libres' => ['section' => 5, 'type' => 'radio', 'label' => 'Les « soirées libres » sans programmation vous intéressent-elles ?',
        'options' => ['Oui', 'Non', 'Pourquoi pas']],
    'benevole' => ['section' => 5, 'type' => 'radio', 'label' => 'Seriez-vous prêt(e) à donner un coup de main bénévole ?',
        'options' => ['Oui', 'Peut-être', 'Non']],
];

// Champs texte libres.
// 'contact' => true : champ affiché seulement si on répond Oui / Peut-être au bénévolat.
// Les nouvelles colonnes sont ajoutées EN FIN de liste pour ne pas décaler le CSV existant.
const TEXTES = [
    'suggestion' => ['section' => 5, 'type' => 'text',     'label' => 'Un groupe ou un artiste à nous suggérer ?', 'max' => 300],
    'email'      => ['section' => 5, 'type' => 'email',    'label' => 'Votre e-mail', 'max' => 150, 'contact' => true],
    'remarques'  => ['section' => 5, 'type' => 'textarea', 'label' => 'Autres remarques ou idées', 'max' => 2000],
    'prenom'     => ['section' => 5, 'type' => 'text',     'label' => 'Votre prénom (et nom si vous le souhaitez)', 'max' => 80, 'contact' => true],
    'telephone'  => ['section' => 5, 'type' => 'tel',      'label' => 'Votre téléphone (facultatif)', 'max' => 20, 'contact' => true],
];

// Après cette date, le questionnaire n'accepte plus de réponses (heure de Paris).
const DATE_CLOTURE = '2026-12-20 23:59:59';

function questionnaire_clos(): bool {
    return time() > strtotime(DATE_CLOTURE);
}

function date_cloture_lisible(): string {
    $mois = [1 => 'janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
    $t = strtotime(DATE_CLOTURE);
    return (int)date('j', $t) . ' ' . $mois[(int)date('n', $t)];
}

const SECTIONS = [
    1 => 'Votre participation',
    2 => 'Vos envies',
    3 => 'Le format',
    4 => 'Le prix',
    5 => 'Pour finir',
];

const NOTES_LIBELLES = [1 => 'Pas intéressé', 5 => "J'y serai !"];

const FICHIER_CSV = __DIR__ . '/data/reponses.csv';

function toutes_les_cles_types(): array {
    $k = [];
    foreach (TYPES as $groupe) foreach ($groupe as $cle => $_) $k[] = $cle;
    return $k;
}

function libelle_type(string $cle): string {
    foreach (TYPES as $groupe) if (isset($groupe[$cle])) return $groupe[$cle];
    return $cle;
}

// Ordre des colonnes du CSV.
function colonnes_csv(): array {
    $cols = ['date'];
    $cols[] = 'participation';
    foreach (toutes_les_cles_types() as $k) $cols[] = 'note_' . $k;
    foreach (CHOIX as $k => $_) if ($k !== 'participation') $cols[] = $k;
    foreach (TEXTES as $k => $_) $cols[] = $k;
    return $cols;
}

function h(?string $s): string {
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

const SEP_MULTI = ' | ';
