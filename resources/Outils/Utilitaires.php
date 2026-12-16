<?php

/**
 * Fonctions utilitaires pour l'application GSB
 *
 * PHP Version 8
 *
 * @category  PPE
 * @package   GSB
 * @author    Cheri Bibi - Réseau CERTA <contact@reseaucerta.org>
 * @author    José GIL <jgil@ac-nice.fr>
 * @copyright 2026 Réseau CERTA
 * @license   Réseau CERTA
 * @version   GIT: <0>
 * @link      http://www.php.net/manual/fr/book.pdo.php PHP Data Objects sur php.net
 */

namespace Outils;

/**
 * Classe abstraite regroupant les fonctions utilitaires métier et de session de GSB.
 *
 * @category PPE
 * @package  GSB
 */
abstract class Utilitaires
{
    /**
     * Teste si un quelconque visiteur est connecté (authentifié + A2F validé)
     *
     * @return bool vrai ou faux
     */
    public static function estConnecte(): bool
    {
        return isset($_SESSION['idV']) && isset($_SESSION['codeA2f']);
    }

    /**
     * Teste si un quelconque comptable est connecté (authentifié + A2F validé)
     *
     * @return bool vrai ou faux
     */
    public static function estConnecteC(): bool
    {
        return isset($_SESSION['idC']) && isset($_SESSION['codeA2f']);
    }

    /**
     * Valide la seconde étape d'authentification A2F en session
     *
     * @param string $code Code A2F validé
     *
     * @return void
     */
    public static function connecterA2f($code): void
    {
        $_SESSION['codeA2f'] = $code;
    }

    /**
     * Enregistre dans une variable session les infos d'un visiteur
     *
     * @param string $idVisiteur ID du visiteur
     * @param string $nom        Nom du visiteur
     * @param string $prenom     Prénom du visiteur
     * @param string $role       Rôle de l'utilisateur
     *
     * @return void
     */
    public static function connecter($idVisiteur, $nom, $prenom, $role = 'visiteur'): void
    {
        unset($_SESSION['idC'], $_SESSION['codeA2f']);
        $_SESSION['idV'] = $idVisiteur;
        $_SESSION['nom'] = $nom;
        $_SESSION['prenom'] = $prenom;
        $_SESSION['role'] = $role;
    }

    /**
     * Enregistre dans une variable session les infos d'un comptable
     *
     * @param string $idComptable ID du comptable
     * @param string $nom         Nom du comptable
     * @param string $prenom      Prénom du comptable
     * @param string $role        Rôle de l'utilisateur
     *
     * @return void
     */
    public static function connecterC($idComptable, $nom, $prenom, $role = 'comptable'): void
    {
        unset($_SESSION['idV'], $_SESSION['codeA2f']);
        $_SESSION['idC'] = $idComptable;
        $_SESSION['nom'] = $nom;
        $_SESSION['prenom'] = $prenom;
        $_SESSION['role'] = $role;
    }

    /**
     * Détruit la session active
     *
     * @return void
     */
    public static function deconnecter(): void
    {
        $_SESSION = array();
        session_destroy();
    }

    /**
     * Transforme une date au format français jj/mm/aaaa vers le format anglais aaaa-mm-jj
     *
     * @param string $maDate au format jj/mm/aaaa
     *
     * @return string Date au format anglais aaaa-mm-jj
     */
    public static function dateFrancaisVersAnglais($maDate): string
    {
        @list($jour, $mois, $annee) = explode('/', $maDate);
        return date('Y-m-d', mktime(0, 0, 0, (int) $mois, (int) $jour, (int) $annee));
    }

    /**
     * Transforme une date au format anglais aaaa-mm-jj vers le format français jj/mm/aaaa
     *
     * @param string $maDate au format aaaa-mm-jj
     *
     * @return string Date au format français jj/mm/aaaa
     */
    public static function dateAnglaisVersFrancais($maDate): string
    {
        if (strpos((string) $maDate, '/') !== false) {
            return (string) $maDate;
        }
        @list($annee, $mois, $jour) = explode('-', (string) $maDate);
        return $jour . '/' . $mois . '/' . $annee;
    }

    /**
     * Retourne le mois au format aaaamm selon le jour dans le mois
     *
     * @param string $date au format jj/mm/aaaa
     *
     * @return string Mois au format aaaamm
     */
    public static function getMois($date): string
    {
        @list($jour, $mois, $annee) = explode('/', $date);
        unset($jour);
        if (strlen((string) $mois) === 1) {
            $mois = '0' . $mois;
        }
        return $annee . $mois;
    }

    /**
     * Retourne le mois suivant au format aaaamm
     *
     * @param string $mois Mois au format aaaamm
     *
     * @return string Mois suivant au format aaaamm
     */
    public static function getMoisSuivant(string $mois): string
    {
        $numAnnee = (int) substr($mois, 0, 4);
        $numMois = (int) substr($mois, 4, 2);
        if ($numMois === 12) {
            $numAnnee++;
            $numMois = 1;
        } else {
            $numMois++;
        }
        return sprintf('%04d%02d', $numAnnee, $numMois);
    }

    /**
     * Retourne les 12 derniers mois à partir de la date du jour (format aaaamm, numAnnee, numMois)
     *
     * @return array Liste des mois récents
     */
    public static function getLesDouzeDerniersMois(): array
    {
        $lesMois = array();
        for ($i = 0; $i < 12; $i++) {
            $timestamp = strtotime("-$i months", strtotime(date('Y-m-01')));
            $numAnnee = date('Y', $timestamp);
            $numMois = date('m', $timestamp);
            $codeMois = $numAnnee . $numMois;
            $lesMois[$codeMois] = array(
                'mois' => $codeMois,
                'numAnnee' => $numAnnee,
                'numMois' => $numMois
            );
        }
        return $lesMois;
    }

    /**
     * Retourne le nom français d'un mois (01..12) et son année à partir d'un code aaaamm
     *
     * @param string $mois Code mois au format aaaamm
     *
     * @return string Exemple : "Juillet 2026"
     */
    public static function getLibelleMois(string $mois): string
    {
        $nomsMois = array(
            1 => 'Janvier',
            2 => 'Février',
            3 => 'Mars',
            4 => 'Avril',
            5 => 'Mai',
            6 => 'Juin',
            7 => 'Juillet',
            8 => 'Août',
            9 => 'Septembre',
            10 => 'Octobre',
            11 => 'Novembre',
            12 => 'Décembre'
        );
        $numAnnee = substr($mois, 0, 4);
        $numMois = (int) substr($mois, 4, 2);
        $nom = $nomsMois[$numMois] ?? substr($mois, 4, 2);
        return $nom . ' ' . $numAnnee;
    }

    /**
     * Indique si le libellé d'un frais hors forfait correspond à un frais refusé
     *
     * @param string $libelle Libellé de la ligne hors forfait
     *
     * @return bool vrai si le libellé commence par "REFUSE :"
     */
    public static function estFraisRefuse(string $libelle): bool
    {
        return strncmp(trim($libelle), 'REFUSE :', 8) === 0;
    }

    /**
     * Indique si une valeur est un entier positif ou nul
     *
     * @param mixed $valeur Valeur à tester
     *
     * @return bool vrai ou faux
     */
    public static function estEntierPositif($valeur): bool
    {
        $chaine = (string) $valeur;
        return $chaine !== '' && preg_match('/[^0-9]/', $chaine) === 0;
    }

    /**
     * Indique si un tableau de valeurs est constitué d'entiers positifs ou nuls
     *
     * @param array $tabEntiers Un tableau d'entiers
     *
     * @return bool vrai ou faux
     */
    public static function estTableauEntiers($tabEntiers): bool
    {
        if (!is_array($tabEntiers) || empty($tabEntiers)) {
            return false;
        }
        foreach ($tabEntiers as $unEntier) {
            if (!self::estEntierPositif($unEntier)) {
                return false;
            }
        }
        return true;
    }

    /**
     * Vérifie si une date est inférieure d'un an à la date actuelle
     *
     * @param string $dateTestee Date à tester au format jj/mm/aaaa
     *
     * @return bool vrai ou faux
     */
    public static function estDateDepassee($dateTestee): bool
    {
        $dateActuelle = date('d/m/Y');
        @list($jour, $mois, $annee) = explode('/', $dateActuelle);
        $annee--;
        $anPasse = $annee . $mois . $jour;
        @list($jourTeste, $moisTeste, $anneeTeste) = explode('/', $dateTestee);
        return ($anneeTeste . $moisTeste . $jourTeste < $anPasse);
    }

    /**
     * Vérifie la validité du format d'une date française jj/mm/aaaa
     *
     * @param string $date Date à tester
     *
     * @return bool vrai ou faux
     */
    public static function estDateValide($date): bool
    {
        $tabDate = explode('/', (string) $date);
        if (count($tabDate) !== 3) {
            return false;
        }
        if (!self::estTableauEntiers($tabDate)) {
            return false;
        }
        return checkdate((int) $tabDate[1], (int) $tabDate[0], (int) $tabDate[2]);
    }

    /**
     * Vérifie que le tableau de frais ne contient que des valeurs numériques entières
     *
     * @param array $lesFrais Tableau d'entiers
     *
     * @return bool vrai ou faux
     */
    public static function lesQteFraisValides($lesFrais): bool
    {
        return self::estTableauEntiers($lesFrais);
    }

    /**
     * Vérifie la validité des trois arguments : la date, le libellé du frais et le montant
     *
     * @param string $dateFrais Date des frais (jj/mm/aaaa)
     * @param string $libelle   Libellé des frais
     * @param mixed  $montant   Montant des frais
     *
     * @return void
     */
    public static function valideInfosFrais($dateFrais, $libelle, $montant): void
    {
        if ($dateFrais == '') {
            self::ajouterErreur('Le champ date ne doit pas être vide');
        } else {
            if (!self::estDateValide($dateFrais)) {
                self::ajouterErreur('Date invalide');
            } else {
                if (self::estDateDepassee($dateFrais)) {
                    self::ajouterErreur("date d'enregistrement du frais dépassé, plus de 1 an");
                }
            }
        }
        if (trim((string) $libelle) == '') {
            self::ajouterErreur('Le champ description ne peut pas être vide');
        }
        if ($montant === '' || $montant === false || $montant === null) {
            self::ajouterErreur('Le champ montant ne peut pas être vide');
        } elseif (!is_numeric($montant) || (float) $montant <= 0) {
            self::ajouterErreur('Le champ montant doit être numérique et positif');
        }
    }

    /**
     * Ajoute le libellé d'une erreur au tableau des erreurs
     *
     * @param string $msg Libellé de l'erreur
     *
     * @return void
     */
    public static function ajouterErreur($msg): void
    {
        if (!isset($_REQUEST['erreurs'])) {
            $_REQUEST['erreurs'] = array();
        }
        $_REQUEST['erreurs'][] = $msg;
    }

    /**
     * Retourne le nombre de lignes du tableau des erreurs
     *
     * @return int le nombre d'erreurs
     */
    public static function nbErreurs(): int
    {
        if (!isset($_REQUEST['erreurs'])) {
            return 0;
        }
        return count($_REQUEST['erreurs']);
    }
}
