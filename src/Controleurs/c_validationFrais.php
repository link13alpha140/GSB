<?php

/**
 * Gestion de l'accueil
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

if ($estConnecteC) {
    $action = filter_input(INPUT_GET, 'action', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
    include_once PATH_VIEWS . 'v_enteteC.php';
    switch ($action) {
        case 'selectionnerVisiteur':
            $lesVisiteurs = $pdo->getVisiteurs();
            $lesCles = array_keys($lesVisiteurs);
            $visiteurASelectionner = $lesCles[0];
            include PATH_VIEWS . 'v_listeVisiteur.php';
            include PATH_VIEWS . 'v_listeMoisC.php';
            break;
        case 'selectionnerMois':
            $lesVisiteurs = $pdo->getVisiteurs();
            $idVisiteur = filter_input(INPUT_POST, 'lstVisiteurs', FILTER_SANITIZE_STRING);
            $visiteurASelectionner = $idVisiteur;
            include PATH_VIEWS . 'v_listeVisiteur.php';
            $lesMois = $pdo->getLesMoisDisponibles($idVisiteur);
            $lesCles = array_keys($lesMois);
            $moisASelectionner = $lesCles[0];
            include PATH_VIEWS . 'v_listeMoisC.php';
            break;
        case 'afficherFiche':
          $lesVisiteurs = $pdo->getVisiteurs();
          include PATH_VIEWS . 'v_listeVisiteur.php';
          $idVisiteur = filter_input(INPUT_POST, 'lstVisiteurs', FILTER_SANITIZE_STRING);
          $visiteurASelectionner = $idVisiteur;
          $lesMois = $pdo->getLesMoisDisponibles($idVisiteur);
          $leMois = filter_input(INPUT_POST, 'lstMois', FILTER_SANITIZE_STRING);
          $moisASelectionner = $leMois;
          include PATH_VIEWS . 'v_listeMoisC.php';
          break;

    }

} else {
    include PATH_VIEWS . 'v_connexion.php';
}