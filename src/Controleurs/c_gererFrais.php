<?php

/**
 * Gestion de la saisie des frais par le visiteur médical (incluant la puissance véhicule - Tâche 6)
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

$idVisiteur = $_SESSION['idV'];
$mois = Utilitaires::getMois(date('d/m/Y'));
$numAnnee = substr($mois, 0, 4);
$numMois = substr($mois, 4, 2);
$action = filter_input(INPUT_GET, 'action', FILTER_SANITIZE_FULL_SPECIAL_CHARS);

if ($pdo->estPremierFraisMois($idVisiteur, $mois)) {
    $pdo->creeNouvellesLignesFrais($idVisiteur, $mois);
}

$infosFicheCourante = $pdo->getLesInfosFicheFrais($idVisiteur, $mois);
$ficheOuverte = !is_array($infosFicheCourante) || $infosFicheCourante['idEtat'] === 'CR';

switch ($action) {
    case 'saisirFrais':
        break;
    case 'validerMajFraisForfait':
        if (!$ficheOuverte) {
            Utilitaires::ajouterErreur('Cette fiche est clôturée et ne peut plus être modifiée.');
            include PATH_VIEWS . 'v_erreurs.php';
            break;
        }
        $lesFrais = filter_input(INPUT_POST, 'lesFrais', FILTER_DEFAULT, FILTER_FORCE_ARRAY);
        $idVehicule = filter_input(INPUT_POST, 'idVehicule', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
        if ($idVehicule) {
            $pdo->majVehiculeVisiteur($idVisiteur, $idVehicule, $mois);
        }
        if (Utilitaires::lesQteFraisValides($lesFrais)) {
            $pdo->majFraisForfait($idVisiteur, $mois, $lesFrais);
        } else {
            Utilitaires::ajouterErreur('Les valeurs des frais doivent être numériques');
            include PATH_VIEWS . 'v_erreurs.php';
        }
        break;
    case 'validerCreationFrais':
        if (!$ficheOuverte) {
            Utilitaires::ajouterErreur('Cette fiche est clôturée et ne peut plus être modifiée.');
            include PATH_VIEWS . 'v_erreurs.php';
            break;
        }
        $dateBrute = (string) filter_input(INPUT_POST, 'dateFrais', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
        $dateFrais = ($dateBrute !== '' && strpos($dateBrute, '-') !== false)
            ? Utilitaires::dateAnglaisVersFrancais($dateBrute)
            : $dateBrute;
        $libelle = trim((string) filter_input(INPUT_POST, 'libelle', FILTER_SANITIZE_FULL_SPECIAL_CHARS));
        $montantSaisi = str_replace(',', '.', (string) filter_input(INPUT_POST, 'montant', FILTER_DEFAULT));
        $montant = filter_var($montantSaisi, FILTER_VALIDATE_FLOAT);
        Utilitaires::valideInfosFrais($dateFrais, $libelle, $montant);
        if (Utilitaires::nbErreurs() != 0) {
            include PATH_VIEWS . 'v_erreurs.php';
        } else {
            $pdo->creeNouveauFraisHorsForfait($idVisiteur, $mois, $libelle, $dateFrais, (float) $montant);
        }
        break;
    case 'supprimerFrais':
        if (!$ficheOuverte) {
            Utilitaires::ajouterErreur('Cette fiche est clôturée et ne peut plus être modifiée.');
            include PATH_VIEWS . 'v_erreurs.php';
            break;
        }
        $idFrais = filter_input(INPUT_GET, 'idFrais', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
        $pdo->supprimerFraisHorsForfait($idFrais);
        break;
}

$infosVisiteur = $pdo->getInfosCompletesVisiteur($idVisiteur);
$lesTypesVehicules = $pdo->getLesTypesVehicules();
$lesFraisHorsForfait = $pdo->getLesFraisHorsForfait($idVisiteur, $mois);
$lesFraisForfait = $pdo->getLesFraisForfait($idVisiteur, $mois);

require PATH_VIEWS . 'v_listeFraisForfait.php';
require PATH_VIEWS . 'v_listeFraisHorsForfait.php';
