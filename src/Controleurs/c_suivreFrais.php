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

$idVisiteur = '';
$leMois = '';

$ficheCle = filter_input(INPUT_POST, 'ficheCle', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
if ($ficheCle && strpos($ficheCle, '|') !== false) {
    list($idVisiteur, $leMois) = explode('|', $ficheCle, 2);
} else {
    $idVisiteur = (string) (filter_input(INPUT_POST, 'idVisiteur', FILTER_SANITIZE_FULL_SPECIAL_CHARS)
        ?: filter_input(INPUT_GET, 'idVisiteur', FILTER_SANITIZE_FULL_SPECIAL_CHARS));
    $leMois = (string) (filter_input(INPUT_POST, 'mois', FILTER_SANITIZE_FULL_SPECIAL_CHARS)
        ?: filter_input(INPUT_GET, 'mois', FILTER_SANITIZE_FULL_SPECIAL_CHARS));
}

$messageSucces = '';

switch ($action) {
    case 'selectionnerFiche':
        break;

    case 'afficherFiche':
        break;

    case 'mettreEnPaiement':
        if ($idVisiteur !== '' && $leMois !== '') {
            $infosVerif = $pdo->getLesInfosFicheFrais($idVisiteur, $leMois);
            if (!is_array($infosVerif)) {
                Utilitaires::ajouterErreur('Pas de fiche de frais pour ce visiteur ce mois');
            } elseif ($infosVerif['idEtat'] !== 'VA') {
                Utilitaires::ajouterErreur('Seule une fiche à l\'état « Validée » peut être mise en paiement.');
            } else {
                $pdo->majEtatFicheFrais($idVisiteur, $leMois, 'MP');
                $messageSucces = 'La fiche de frais du mois '
                    . substr($leMois, 4, 2) . '/' . substr($leMois, 0, 4)
                    . ' a bien été passée à l\'état « Mise en paiement ».';
            }
        }
        break;

    case 'rembourserFiche':
        if ($idVisiteur !== '' && $leMois !== '') {
            $infosVerif = $pdo->getLesInfosFicheFrais($idVisiteur, $leMois);
            if (!is_array($infosVerif)) {
                Utilitaires::ajouterErreur('Pas de fiche de frais pour ce visiteur ce mois');
            } elseif (!in_array($infosVerif['idEtat'], ['MP', 'VA'], true)) {
                Utilitaires::ajouterErreur('Cette fiche ne peut pas être marquée comme remboursée.');
            } else {
                $pdo->majEtatFicheFrais($idVisiteur, $leMois, 'RB');
                $messageSucces = 'La fiche de frais du mois '
                    . substr($leMois, 4, 2) . '/' . substr($leMois, 0, 4)
                    . ' a bien été enregistrée à l\'état « Remboursée ».';
            }
        }
        break;
}

$lesFichesPaiement = $pdo->getLesFichesSuiviPaiement();

if ($idVisiteur === '' && $leMois === '' && !empty($lesFichesPaiement) && $action === 'afficherFiche') {
    $idVisiteur = $lesFichesPaiement[0]['idVisiteur'];
    $leMois = $lesFichesPaiement[0]['mois'];
}

$cleSelectionnee = ($idVisiteur !== '' && $leMois !== '')
    ? ($idVisiteur . '|' . $leMois)
    : (($lesFichesPaiement[0]['idVisiteur'] ?? '') . '|' . ($lesFichesPaiement[0]['mois'] ?? ''));

$lesInfosFicheFrais = false;
$infosVisiteur = false;
$lesFraisForfait = array();
$lesFraisHorsForfait = array();

if ($action !== 'selectionnerFiche' && $idVisiteur !== '' && $leMois !== '') {
    $lesInfosFicheFrais = $pdo->getLesInfosFicheFrais($idVisiteur, $leMois);
    if (!is_array($lesInfosFicheFrais)) {
        Utilitaires::ajouterErreur('Pas de fiche de frais pour ce visiteur ce mois');
    } else {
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
