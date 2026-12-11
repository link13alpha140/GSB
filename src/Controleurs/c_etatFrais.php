<?php

/**
 * Gestion de l'affichage des frais et de l'export PDF (Tâches 6, 7 et 8)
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

use Outils\PdfGsb;
use Outils\Utilitaires;

$action = filter_input(INPUT_GET, 'action', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
$idVisiteur = $_SESSION['idV'];

switch ($action) {
    case 'selectionnerMois':
        $lesMois = $pdo->getLesMoisDisponibles($idVisiteur);
        if (empty($lesMois)) {
            Utilitaires::ajouterErreur('Aucune fiche de frais disponible pour votre compte.');
            include PATH_VIEWS . 'v_erreurs.php';
        } else {
            $lesCles = array_keys($lesMois);
            $moisASelectionner = $lesCles[0];
            include PATH_VIEWS . 'v_listeMois.php';
        }
        break;

    case 'voirEtatFrais':
        $leMois = filter_input(INPUT_POST, 'lstMois', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
        $lesMois = $pdo->getLesMoisDisponibles($idVisiteur);
        $moisASelectionner = $leMois;
        include PATH_VIEWS . 'v_listeMois.php';

        $lesInfosFicheFrais = $pdo->getLesInfosFicheFrais($idVisiteur, $leMois);
        if (is_array($lesInfosFicheFrais)) {
            $infosVisiteur = $pdo->getInfosCompletesVisiteur($idVisiteur);
            $lesFraisHorsForfait = $pdo->getLesFraisHorsForfait($idVisiteur, $leMois);
            $lesFraisForfait = $pdo->getLesFraisForfait($idVisiteur, $leMois);
            $numAnnee = substr($leMois, 0, 4);
            $numMois = substr($leMois, 4, 2);
            $libEtat = $lesInfosFicheFrais['libEtat'];
            $montantValide = $lesInfosFicheFrais['montantValide'];
            $nbJustificatifs = $lesInfosFicheFrais['nbJustificatifs'];
            $dateModif = Utilitaires::dateAnglaisVersFrancais($lesInfosFicheFrais['dateModif']);
            include PATH_VIEWS . 'v_etatFrais.php';
        }
        break;

    case 'telechargerPdf':
        $leMois = (string) filter_input(INPUT_GET, 'mois', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
        $lesInfosFicheFrais = $pdo->getLesInfosFicheFrais($idVisiteur, $leMois);
        if (!preg_match('/^[0-9]{6}$/', $leMois) || !is_array($lesInfosFicheFrais)) {
            require_once PATH_VIEWS . 'v_entete.php';
            Utilitaires::ajouterErreur('Fiche de frais introuvable pour la génération du PDF.');
            include PATH_VIEWS . 'v_erreurs.php';
            require PATH_VIEWS . 'v_pied.php';
            exit;
        }
        PdfGsb::envoyerPdfFicheFrais($pdo, $idVisiteur, $leMois);
        exit;
}
