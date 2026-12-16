<?php

/**
 * Contrôleur du suivi du paiement des fiches de frais par le service comptable (Tâche 2)
 *
 * PHP Version 8
 *
 * @category  PPE
 * @package   GSB
 * @author    Réseau CERTA <contact@reseaucerta.org>
 * @author    José GIL <jgil@ac-nice.fr>
 * @copyright 2026 Réseau CERTA
 * @license   Réseau CERTA
 * @version   GIT: <0>
 * @link      http://www.reseaucerta.org Contexte « Laboratoire GSB »
 */

use Outils\Utilitaires;

if (!$estConnecteC) {
    include PATH_VIEWS . 'v_connexion.php';
    return;
}

require_once PATH_VIEWS . 'v_enteteC.php';

$action = filter_input(INPUT_GET, 'action', FILTER_SANITIZE_FULL_SPECIAL_CHARS) ?: 'selectionnerFiche';

$idVisiteur = (string) (filter_input(INPUT_POST, 'lstVisiteurs', FILTER_SANITIZE_FULL_SPECIAL_CHARS)
    ?: filter_input(INPUT_POST, 'idVisiteur', FILTER_SANITIZE_FULL_SPECIAL_CHARS)
    ?: filter_input(INPUT_GET, 'idVisiteur', FILTER_SANITIZE_FULL_SPECIAL_CHARS));

$leMois = (string) (filter_input(INPUT_POST, 'lstMois', FILTER_SANITIZE_FULL_SPECIAL_CHARS)
    ?: filter_input(INPUT_POST, 'mois', FILTER_SANITIZE_FULL_SPECIAL_CHARS)
    ?: filter_input(INPUT_GET, 'mois', FILTER_SANITIZE_FULL_SPECIAL_CHARS));

$messageSucces = '';

switch ($action) {
    case 'selectionnerFiche':
    case 'afficherFiche':
        break;

    case 'mettreEnPaiement':
        if ($idVisiteur !== '' && $leMois !== '') {
            $infosVerif = $pdo->getLesInfosFicheFrais($idVisiteur, $leMois);
            if (!is_array($infosVerif)) {
                Utilitaires::ajouterErreur('Pas de fiche de frais pour ce visiteur ce mois');
            } elseif ($infosVerif['idEtat'] !== 'VA') {
                Utilitaires::ajouterErreur('Seule une fiche validée peut être mise en paiement.');
            } else {
                $pdo->majEtatFicheFrais($idVisiteur, $leMois, 'MP');
                $messageSucces = 'La fiche de frais a bien été mise en paiement.';
            }
        }
        break;

    case 'rembourserFiche':
        if ($idVisiteur !== '' && $leMois !== '') {
            $infosVerif = $pdo->getLesInfosFicheFrais($idVisiteur, $leMois);
            if (!is_array($infosVerif)) {
                Utilitaires::ajouterErreur('Pas de fiche de frais pour ce visiteur ce mois');
            } elseif (!in_array($infosVerif['idEtat'], ['MP', 'VA'], true)) {
                Utilitaires::ajouterErreur('Cette fiche ne peut pas être passée à l\'état remboursée.');
            } else {
                $pdo->majEtatFicheFrais($idVisiteur, $leMois, 'RB');
                $messageSucces = 'La fiche de frais est désormais enregistrée comme remboursée.';
            }
        }
        break;
}

$lesFichesPaiement = $pdo->getLesFichesSuiviPaiement();

$lesVisiteursSuivi = array();
$moisSuiviParVisiteur = array();
foreach ($lesFichesPaiement as $uneFiche) {
    $idVis = $uneFiche['idVisiteur'];
    if (!isset($lesVisiteursSuivi[$idVis])) {
        $lesVisiteursSuivi[$idVis] = array(
            'id' => $idVis,
            'nom' => $uneFiche['nom'],
            'prenom' => $uneFiche['prenom']
        );
    }
    $moisCode = $uneFiche['mois'];
    $moisSuiviParVisiteur[$idVis][] = array(
        'mois' => $moisCode,
        'numAnnee' => substr($moisCode, 0, 4),
        'numMois' => substr($moisCode, 4, 2),
        'libEtat' => $uneFiche['libEtat']
    );
}

usort($lesVisiteursSuivi, function ($a, $b) {
    return strcasecmp($a['nom'] . ' ' . $a['prenom'], $b['nom'] . ' ' . $b['prenom']);
});

if ($idVisiteur !== '' && isset($moisSuiviParVisiteur[$idVisiteur])) {
    $visiteurASelectionner = $idVisiteur;
} else {
    $visiteurASelectionner = $lesVisiteursSuivi[0]['id'] ?? '';
}

$lesMoisSuivi = $moisSuiviParVisiteur[$visiteurASelectionner] ?? array();
if ($leMois !== '' && in_array($leMois, array_column($lesMoisSuivi, 'mois'), true)) {
    $moisASelectionner = $leMois;
} else {
    $moisASelectionner = $lesMoisSuivi[0]['mois'] ?? '';
}

$lesInfosFicheFrais = false;
$infosVisiteur = false;
$lesFraisForfait = array();
$lesFraisHorsForfait = array();

$idCibleAffichage = ($idVisiteur !== '') ? $idVisiteur : $visiteurASelectionner;
$moisCibleAffichage = ($leMois !== '') ? $leMois : $moisASelectionner;

if ($action !== 'selectionnerFiche' && $idCibleAffichage !== '' && $moisCibleAffichage !== '') {
    $lesInfosFicheFrais = $pdo->getLesInfosFicheFrais($idCibleAffichage, $moisCibleAffichage);
    if (!is_array($lesInfosFicheFrais)) {
        Utilitaires::ajouterErreur('Pas de fiche de frais pour ce visiteur ce mois');
    } else {
        $idVisiteur = $idCibleAffichage;
        $leMois = $moisCibleAffichage;
        $infosVisiteur = $pdo->getInfosCompletesVisiteur($idVisiteur);
        $lesFraisForfait = $pdo->getLesFraisForfait($idVisiteur, $leMois);
        $lesFraisHorsForfait = $pdo->getLesFraisHorsForfait($idVisiteur, $leMois);
    }
}

if (Utilitaires::nbErreurs() > 0) {
    include PATH_VIEWS . 'v_erreurs.php';
}
if ($messageSucces !== '') {
    echo '<div class="alert alert-success" role="alert">' . htmlspecialchars($messageSucces) . '</div>';
}

include PATH_VIEWS . 'v_suivreFrais.php';
