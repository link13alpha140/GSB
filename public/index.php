<?php

/**
 * Index du projet GSB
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

use Modeles\PdoGsb;
use Outils\Utilitaires;

require '../vendor/autoload.php';
require '../config/define.php';

session_start();

$pdo = PdoGsb::getPdoGsb();
$estConnecte = Utilitaires::estConnecte();
$estConnecteC = Utilitaires::estConnecteC();

$uc = filter_input(INPUT_GET, 'uc', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
$action = filter_input(INPUT_GET, 'action', FILTER_SANITIZE_FULL_SPECIAL_CHARS);

if (!$estConnecte && !$estConnecteC) {
    $uc = 'connexion';
} elseif (empty($uc)) {
    $uc = $estConnecteC ? 'accueilC' : 'accueil';
} elseif ($estConnecte && in_array($uc, ['accueilC', 'validationFrais', 'suivreFrais', 'deconnexionC'], true)) {
    $uc = 'accueil';
} elseif ($estConnecteC && in_array($uc, ['accueil', 'gererFrais', 'etatFrais', 'deconnexion'], true)) {
    $uc = 'accueilC';
}

$enteteDifferee = ($uc === 'connexion' && in_array($action, ['valideConnexion', 'valideA2fConnexion'], true))
    || ($uc === 'etatFrais' && $action === 'telechargerPdf')
    || (in_array($uc, ['deconnexion', 'deconnexionC'], true) && $action === 'demandeDeconnexion');

if (!$enteteDifferee) {
    if ($estConnecteC) {
        require_once PATH_VIEWS . 'v_enteteC.php';
    } else {
        require_once PATH_VIEWS . 'v_entete.php';
    }
}

switch ($uc) {
    case 'connexion':
        include PATH_CTRLS . 'c_connexion.php';
        break;
    case 'accueil':
        include PATH_CTRLS . 'c_accueil.php';
        break;
    case 'accueilC':
        include PATH_CTRLS . 'c_accueilC.php';
        break;
    case 'gererFrais':
        include PATH_CTRLS . 'c_gererFrais.php';
        break;
    case 'etatFrais':
        include PATH_CTRLS . 'c_etatFrais.php';
        break;
    case 'validationFrais':
        include PATH_CTRLS . 'c_validationFrais.php';
        break;
    case 'suivreFrais':
        include PATH_CTRLS . 'c_suivreFrais.php';
        break;
    case 'deconnexion':
        include PATH_CTRLS . 'c_deconnexion.php';
        break;
    case 'deconnexionC':
        include PATH_CTRLS . 'c_deconnexionC.php';
        break;
    default:
        Utilitaires::ajouterErreur('Page non trouvée, veuillez vérifier votre lien...');
        include PATH_VIEWS . 'v_erreurs.php';
        break;
}

if (!($uc === 'etatFrais' && $action === 'telechargerPdf')) {
    require PATH_VIEWS . 'v_pied.php';
}
