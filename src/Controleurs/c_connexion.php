<?php

/**
 * Gestion de la connexion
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

$action = filter_input(INPUT_GET, 'action', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
if (!$uc) {
    $uc = 'demandeconnexion';
}

switch ($action) {
    case 'demandeConnexion':
        include PATH_VIEWS . 'v_connexion.php';
        break;
    case 'valideConnexion':
        $login = filter_input(INPUT_POST, 'login', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
        $mdp = filter_input(INPUT_POST, 'mdp', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
        if(!empty($login || $mdp)) {
        $visiteur = $pdo->getInfosVisiteur($login, $mdp);
        if (!password_verify($mdp,$pdo->getMdpVisiteur($login))) {
            Utilitaires::ajouterErreur('Login ou mot de passe incorrect');
            include PATH_VIEWS . 'v_entete.php';
            include PATH_VIEWS . 'v_erreurs.php';
            include PATH_VIEWS . 'v_connexion.php';
        } else {
            $id = $visiteur['id'];
            $nom = $visiteur['nom'];
            $prenom = $visiteur['prenom'];
            $role = $visiteur['role'];
            if ($role == "visiteur") {
                Utilitaires::connecter($id, $nom, $prenom, $role);
                include PATH_VIEWS . 'v_entete.php';
            } else {
                Utilitaires::connecterC($id, $nom, $prenom, $role);
                include PATH_VIEWS . 'v_enteteC.php';
            }
            $email = $visiteur['email'];
            $code = rand(1000, 1100);
            if ($role == "visiteur") {
                $pdo->setCodeA2f($id,$code);
            }
            else {
                $pdo->setCodeA2fC($id,$code);
            }
            
            mail($email, '[GSB-AppliFrais] Code de vérification', "Code : $code");
            
            include PATH_VIEWS . 'v_code2facteurs.php';
        }
        } else {
            Utilitaires::ajouterErreur('Login ou mot de passe vide');
            include PATH_VIEWS . 'v_entete.php';
            include PATH_VIEWS . 'v_erreurs.php';
            include PATH_VIEWS . 'v_connexion.php';
        }
        break;
    case 'valideA2fConnexion':
        $code = filter_input(INPUT_POST, 'code', FILTER_SANITIZE_NUMBER_INT);
        if ($_SESSION['role'] == "visiteur") {
            if ($pdo->getCodeVisiteur($_SESSION['idV'])  !== $code) {
                Utilitaires::ajouterErreur('Code de vérification incorrect');
                include PATH_VIEWS . 'v_entete.php';
                include PATH_VIEWS . 'v_erreurs.php';
                include PATH_VIEWS . 'v_code2facteurs.php';
            } else {
                Utilitaires::connecterA2f($code);
                header('Location: index.php?uc=accueil');
            }
        } else {
            if ($pdo->getCodeVisiteur($_SESSION['idC'])  !== $code) {
                Utilitaires::ajouterErreur('Code de vérification incorrect');
                include PATH_VIEWS . 'v_enteteC.php';
                include PATH_VIEWS . 'v_erreurs.php';
                include PATH_VIEWS . 'v_code2facteurs.php';
            } else {
                Utilitaires::connecterA2f($code);
                header('Location: index.php?uc=accueilC');
            }
        }
    break;
    default:
        include PATH_VIEWS . 'v_connexion.php';
        break;
}
