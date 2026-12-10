<?php

/**
 * Gestion de la connexion et de l'authentification à deux facteurs (A2F)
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
        require_once PATH_VIEWS . 'v_entete.php';
        include PATH_VIEWS . 'v_connexion.php';
        break;
    case 'valideConnexion':
        $login = trim((string) filter_input(INPUT_POST, 'login', FILTER_SANITIZE_FULL_SPECIAL_CHARS));
        $mdp = (string) filter_input(INPUT_POST, 'mdp', FILTER_DEFAULT);
        if ($login !== '' && $mdp !== '') {
            $visiteur = $pdo->getInfosVisiteur($login);
            $mdpHash = $pdo->getMdpVisiteur($login);
            if (!is_array($visiteur) || $mdpHash === '' || !password_verify($mdp, $mdpHash)) {
                Utilitaires::ajouterErreur('Login ou mot de passe incorrect');
                require_once PATH_VIEWS . 'v_entete.php';
                include PATH_VIEWS . 'v_erreurs.php';
                include PATH_VIEWS . 'v_connexion.php';
            } else {
                $id = $visiteur['id'];
                $nom = $visiteur['nom'];
                $prenom = $visiteur['prenom'];
                $role = $visiteur['role'];
                $email = $visiteur['email'] ?? '';
                $code = (string) random_int(1000, 9999);
                if ($role === 'visiteur') {
                    Utilitaires::connecter($id, $nom, $prenom, $role);
                    $pdo->setCodeA2f($id, $code);
                    require_once PATH_VIEWS . 'v_entete.php';
                } else {
                    Utilitaires::connecterC($id, $nom, $prenom, $role);
                    $pdo->setCodeA2fC($id, $code);
                    require_once PATH_VIEWS . 'v_enteteC.php';
                }
                if ($email !== '') {
                    @mail($email, '[GSB-AppliFrais] Code de vérification', "Code : $code");
                }
                include PATH_VIEWS . 'v_code2facteurs.php';
            }
        } else {
            Utilitaires::ajouterErreur('Login ou mot de passe vide');
            require_once PATH_VIEWS . 'v_entete.php';
            include PATH_VIEWS . 'v_erreurs.php';
            include PATH_VIEWS . 'v_connexion.php';
        }
        break;
    case 'valideA2fConnexion':
        $code = trim((string) filter_input(INPUT_POST, 'code', FILTER_SANITIZE_NUMBER_INT));
        $role = $_SESSION['role'] ?? '';
        if ($role === 'visiteur' && isset($_SESSION['idV'])) {
            if ((string) $pdo->getCodeVisiteur($_SESSION['idV']) !== $code || $code === '') {
                Utilitaires::ajouterErreur('Code de vérification incorrect');
                require_once PATH_VIEWS . 'v_entete.php';
                include PATH_VIEWS . 'v_erreurs.php';
                include PATH_VIEWS . 'v_code2facteurs.php';
            } else {
                Utilitaires::connecterA2f($code);
                header('Location: index.php?uc=accueil');
                exit;
            }
        } elseif ($role === 'comptable' && isset($_SESSION['idC'])) {
            if ((string) $pdo->getCodeComptable($_SESSION['idC']) !== $code || $code === '') {
                Utilitaires::ajouterErreur('Code de vérification incorrect');
                require_once PATH_VIEWS . 'v_enteteC.php';
                include PATH_VIEWS . 'v_erreurs.php';
                include PATH_VIEWS . 'v_code2facteurs.php';
            } else {
                Utilitaires::connecterA2f($code);
                header('Location: index.php?uc=accueilC');
                exit;
            }
        } else {
            header('Location: index.php');
            exit;
        }
        break;
    default:
        require_once PATH_VIEWS . 'v_entete.php';
        include PATH_VIEWS . 'v_connexion.php';
        break;
}
