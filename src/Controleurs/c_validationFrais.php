<?php

/**
 * Contrôleur de validation des fiches de frais par le service comptable (Tâches 1, 4 et 6)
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

$moisCourant = Utilitaires::getMois(date('d/m/Y'));
$pdo->cloturerFichesFraisAvantMois($moisCourant);

$action = filter_input(INPUT_GET, 'action', FILTER_SANITIZE_FULL_SPECIAL_CHARS) ?: 'selectionnerVisiteur';

$idVisiteur = filter_input(INPUT_POST, 'lstVisiteurs', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
if (!$idVisiteur) {
    $idVisiteur = filter_input(INPUT_GET, 'idVisiteur', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
}

$leMois = filter_input(INPUT_POST, 'lstMois', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
if (!$leMois) {
    $leMois = filter_input(INPUT_GET, 'mois', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
}

$messageSucces = '';

switch ($action) {
    case 'selectionnerVisiteur':
    case 'afficherFiche':
        break;

    case 'majFraisForfait':
        $lesFrais = filter_input(INPUT_POST, 'lesFrais', FILTER_DEFAULT, FILTER_FORCE_ARRAY);
        $idVehicule = filter_input(INPUT_POST, 'idVehicule', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
        if ($idVisiteur && $idVehicule) {
            $pdo->majVehiculeVisiteur($idVisiteur, $idVehicule, (string) $leMois);
        }
        if ($idVisiteur && $leMois && Utilitaires::lesQteFraisValides($lesFrais)) {
            $pdo->majFraisForfait($idVisiteur, $leMois, $lesFrais);
            $messageSucces = 'La modification des éléments forfaitisés a bien été prise en compte.';
        } else {
            Utilitaires::ajouterErreur('Les valeurs des frais doivent être numériques');
        }
        break;

    case 'majFraisHorsForfait':
        $idFrais = filter_input(INPUT_POST, 'idFrais', FILTER_VALIDATE_INT);
        $dateFrais = trim((string) filter_input(INPUT_POST, 'dateFrais', FILTER_SANITIZE_FULL_SPECIAL_CHARS));
        $libelle = trim((string) filter_input(INPUT_POST, 'libelle', FILTER_SANITIZE_FULL_SPECIAL_CHARS));
        $montantSaisi = str_replace(',', '.', (string) filter_input(INPUT_POST, 'montant', FILTER_DEFAULT));
        $montant = filter_var($montantSaisi, FILTER_VALIDATE_FLOAT);

        if (strpos($dateFrais, '-') !== false) {
            $dateFrais = Utilitaires::dateAnglaisVersFrancais($dateFrais);
        }

        Utilitaires::valideInfosFrais($dateFrais, $libelle, $montant);
        if (Utilitaires::nbErreurs() === 0 && $idFrais) {
            $pdo->majFraisHorsForfait($idFrais, $libelle, $dateFrais, (float) $montant);
            $messageSucces = 'La ligne de frais hors forfait a bien été modifiée.';
        }
        break;

    case 'refuserFraisHorsForfait':
        $idFrais = filter_input(INPUT_POST, 'idFrais', FILTER_VALIDATE_INT)
            ?: filter_input(INPUT_GET, 'idFrais', FILTER_VALIDATE_INT);
        if ($idFrais) {
            $pdo->refuserFraisHorsForfait($idFrais);
            $messageSucces = 'Le frais hors forfait a été refusé.';
        }
        break;

    case 'reporterFraisHorsForfait':
        $idFrais = filter_input(INPUT_POST, 'idFrais', FILTER_VALIDATE_INT)
            ?: filter_input(INPUT_GET, 'idFrais', FILTER_VALIDATE_INT);
        if ($idFrais) {
            $moisCible = $pdo->reporterFraisHorsForfait($idFrais);
            if ($moisCible !== null) {
                $libMoisCible = substr($moisCible, 4, 2) . '/' . substr($moisCible, 0, 4);
                $messageSucces = 'Le frais hors forfait a été reporté sur le mois ' . $libMoisCible . '.';
            }
        }
        break;

    case 'validerFiche':
        $nbJustificatifs = filter_input(INPUT_POST, 'nbJustificatifs', FILTER_VALIDATE_INT);
        if ($nbJustificatifs === false || $nbJustificatifs === null || $nbJustificatifs < 0) {
            Utilitaires::ajouterErreur('Le nombre de justificatifs doit être un entier positif ou nul.');
        } elseif ($idVisiteur && $leMois) {
            $infosVerification = $pdo->getLesInfosFicheFrais($idVisiteur, $leMois);
            if (!is_array($infosVerification)) {
                Utilitaires::ajouterErreur('Pas de fiche de frais pour ce visiteur ce mois');
            } elseif ($infosVerification['idEtat'] !== 'CL') {
                Utilitaires::ajouterErreur('Seule une fiche clôturée peut être validée.');
            } else {
                $montantCalcule = $pdo->validerFicheFrais($idVisiteur, $leMois, $nbJustificatifs);
                $messageSucces = 'La fiche de frais a bien été validée (Montant validé : '
                    . number_format($montantCalcule, 2, ',', ' ') . ' €).';
            }
        }
        break;
}

$lesVisiteurs = $pdo->getVisiteurs();
$moisParVisiteur = $pdo->getMoisGroupesParVisiteur();

$visiteurASelectionner = $idVisiteur ?: ($lesVisiteurs[0]['id'] ?? '');
$lesMois = $moisParVisiteur[$visiteurASelectionner] ?? array();

if ($leMois && in_array($leMois, array_column($lesMois, 'mois'), true)) {
    $moisASelectionner = $leMois;
} else {
    $moisASelectionner = '';
    foreach ($lesMois as $m) {
        if ($m['idEtat'] === 'CL') {
            $moisASelectionner = $m['mois'];
            break;
        }
    }
    if ($moisASelectionner === '' && !empty($lesMois)) {
        $moisASelectionner = $lesMois[0]['mois'];
    }
}

if (Utilitaires::nbErreurs() > 0) {
    include PATH_VIEWS . 'v_erreurs.php';
}
if ($messageSucces !== '') {
    echo '<div class="alert alert-success" role="alert">' . htmlspecialchars($messageSucces) . '</div>';
}

include PATH_VIEWS . 'v_listeVisiteur.php';

if ($action !== 'selectionnerVisiteur' && $visiteurASelectionner !== '') {
    if ($moisASelectionner === '') {
        Utilitaires::ajouterErreur('Pas de fiche de frais pour ce visiteur ce mois');
        include PATH_VIEWS . 'v_erreurs.php';
    } else {
        $lesInfosFicheFrais = $pdo->getLesInfosFicheFrais($visiteurASelectionner, $moisASelectionner);
        if (!is_array($lesInfosFicheFrais)) {
            Utilitaires::ajouterErreur('Pas de fiche de frais pour ce visiteur ce mois');
            include PATH_VIEWS . 'v_erreurs.php';
        } else {
            $numAnnee = substr($moisASelectionner, 0, 4);
            $numMois = substr($moisASelectionner, 4, 2);
            $idEtat = $lesInfosFicheFrais['idEtat'];
            $libEtat = $lesInfosFicheFrais['libEtat'];
            $montantValide = $lesInfosFicheFrais['montantValide'];
            $nbJustificatifs = (int) $lesInfosFicheFrais['nbJustificatifs'];
            $dateModif = Utilitaires::dateAnglaisVersFrancais($lesInfosFicheFrais['dateModif']);

            $infosVisiteur = $pdo->getInfosCompletesVisiteur($visiteurASelectionner);
            $lesTypesVehicules = $pdo->getLesTypesVehicules();
            $lesFraisForfait = $pdo->getLesFraisForfait($visiteurASelectionner, $moisASelectionner);
            $lesFraisHorsForfait = $pdo->getLesFraisHorsForfait($visiteurASelectionner, $moisASelectionner);

            include PATH_VIEWS . 'v_validationFrais.php';
        }
    }
}
