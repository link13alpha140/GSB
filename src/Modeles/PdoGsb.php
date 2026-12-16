<?php

/**
 * Classe d'accès aux données PdoGsb
 *
 * Utilise les services de la classe PDO pour l'application GSB
 * (Visiteurs médicaux et Services comptables).
 *
 * PHP Version 8
 *
 * @category  PPE
 * @package   GSB
 * @author    Cheri Bibi - Réseau CERTA <contact@reseaucerta.org>
 * @author    José GIL <jgil@ac-nice.fr>
 * @copyright 2026 Réseau CERTA
 * @license   Réseau CERTA
 * @version   Release: 2.0
 * @link      http://www.php.net/manual/fr/book.pdo.php PHP Data Objects sur php.net
 */

namespace Modeles;

use PDO;
use Outils\PdfGsb;
use Outils\Utilitaires;

require_once __DIR__ . '/../../config/bdd.php';

/**
 * Classe d'accès aux données de l'application GSB (Singleton PDO).
 *
 * @category PPE
 * @package  GSB
 */
class PdoGsb
{
    /**
     * Instance PDO active vers la base de données MySQL.
     *
     * @var PDO|null
     */
    protected $connexion;

    /**
     * Instance unique de la classe PdoGsb (Singleton).
     *
     * @var PdoGsb|null
     */
    private static $instance = null;

    /**
     * Constructeur privé, crée l'instance de PDO qui sera sollicitée
     * pour toutes les méthodes de la classe et vérifie les référentiels requis.
     */
    private function __construct()
    {
        $this->connexion = new PDO(DB_DSN, DB_USER, DB_PWD);
        $this->connexion->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->connexion->query('SET CHARACTER SET utf8');
        $this->initialiserReferentielsMetier();
    }

    /**
     * Méthode destructeur appelée dès qu'il n'y a plus de référence sur l'objet.
     */
    public function __destruct()
    {
        $this->connexion = null;
    }

    /**
     * Fonction statique qui crée l'unique instance de la classe (Singleton).
     *
     * @return PdoGsb L'unique objet de la classe PdoGsb
     */
    public static function getPdoGsb(): PdoGsb
    {
        if (self::$instance === null) {
            self::$instance = new PdoGsb();
        }
        return self::$instance;
    }

    /**
     * Garantit de façon non destructive la présence de l'état 'MP' (Mise en paiement)
     * et du référentiel de barème kilométrique par type de véhicule (Tâches 2 et 6).
     *
     * @return void
     */
    private function initialiserReferentielsMetier(): void
    {
        try {
            $this->connexion->exec(
                "INSERT IGNORE INTO etat (id, libelle) VALUES ('MP', 'Mise en paiement')"
            );
            $this->connexion->exec(
                "UPDATE etat SET libelle = 'Validée' "
                . "WHERE id = 'VA' AND libelle = 'Validée et mise en paiement'"
            );

            $this->connexion->exec(
                'CREATE TABLE IF NOT EXISTS typevehicule ('
                . 'id char(6) NOT NULL, '
                . 'libelle varchar(50) NOT NULL, '
                . 'montant decimal(5,2) NOT NULL, '
                . 'PRIMARY KEY (id)'
                . ') ENGINE=InnoDB DEFAULT CHARSET=utf8mb3'
            );
            $this->connexion->exec(
                "INSERT IGNORE INTO typevehicule (id, libelle, montant) VALUES "
                . "('4CVD', 'Véhicule 4CV Diesel', 0.52), "
                . "('56CVD', 'Véhicule 5/6CV Diesel', 0.58), "
                . "('4CVE', 'Véhicule 4CV Essence', 0.62), "
                . "('56CVE', 'Véhicule 5/6CV Essence', 0.67)"
            );

            $colVehicule = $this->connexion->query("SHOW COLUMNS FROM visiteur LIKE 'idvehicule'");
            if ($colVehicule && !$colVehicule->fetch()) {
                $this->connexion->exec(
                    "ALTER TABLE visiteur ADD COLUMN idvehicule char(6) NOT NULL DEFAULT '4CVE'"
                );
            }

            $fkVehicule = $this->connexion->query(
                "SELECT CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE "
                . "WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'visiteur' "
                . "AND COLUMN_NAME = 'idvehicule' AND REFERENCED_TABLE_NAME = 'typevehicule'"
            );
            if ($fkVehicule && !$fkVehicule->fetch()) {
                $this->connexion->exec(
                    'ALTER TABLE visiteur ADD CONSTRAINT visiteur_ibfk_1 '
                    . 'FOREIGN KEY (idvehicule) REFERENCES typevehicule (id)'
                );
            }
        } catch (\Throwable $exception) {
            // Poursuit sans bloquer l'application si l'utilisateur SQL a des droits DDL restreints
        }
    }

    /**
     * Invalide le fichier PDF en cache d'une fiche de frais lorsqu'elle est modifiée (Tâche 8 Green-IT).
     *
     * @param string $idVisiteur ID du visiteur
     * @param string $mois       Mois au format aaaamm
     *
     * @return void
     */
    private function invaliderCachePdf(string $idVisiteur, string $mois): void
    {
        if (class_exists(PdfGsb::class)) {
            PdfGsb::invaliderCache($idVisiteur, $mois);
        }
    }

    /**
     * Retourne les informations d'un utilisateur (visiteur ou comptable) à partir de son login.
     *
     * @param string $login Login de l'utilisateur
     * @param string $mdp   Paramètre conservé par rétrocompatibilité
     *
     * @return array|false Tableau associatif (id, nom, prenom, email, role) ou false
     */
    public function getInfosVisiteur($login, $mdp = '')
    {
        $requetePrepare = $this->connexion->prepare(
            'SELECT visiteur.id AS id, visiteur.nom AS nom, '
            . 'visiteur.prenom AS prenom, visiteur.email AS email, "visiteur" AS role '
            . 'FROM visiteur '
            . 'WHERE visiteur.login = :unLogin '
            . 'UNION '
            . 'SELECT comptable.id AS id, comptable.nom AS nom, '
            . 'comptable.prenom AS prenom, comptable.email AS email, "comptable" AS role '
            . 'FROM comptable '
            . 'WHERE comptable.login = :unLogin'
        );
        $requetePrepare->bindParam(':unLogin', $login, PDO::PARAM_STR);
        $requetePrepare->execute();
        return $requetePrepare->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Récupère le mot de passe haché d'un compte (visiteur ou comptable).
     *
     * @param string $login Login du compte
     *
     * @return string Hash du mot de passe ou chaîne vide si login inconnu
     */
    public function getMdpVisiteur($login): string
    {
        $requetePrepare = $this->connexion->prepare(
            'SELECT mdp FROM visiteur WHERE visiteur.login = :unLogin '
            . 'UNION '
            . 'SELECT mdp FROM comptable WHERE comptable.login = :unLogin'
        );
        $requetePrepare->bindParam(':unLogin', $login, PDO::PARAM_STR);
        $requetePrepare->execute();
        $ligne = $requetePrepare->fetch(PDO::FETCH_OBJ);
        return $ligne ? (string) $ligne->mdp : '';
    }

    /**
     * Enregistre le code A2F d'un visiteur.
     *
     * @param string $id   ID du visiteur
     * @param string $code Code A2F à 4 chiffres
     *
     * @return void
     */
    public function setCodeA2f($id, $code): void
    {
        $requetePrepare = $this->connexion->prepare(
            'UPDATE visiteur SET codea2f = :unCode WHERE visiteur.id = :unIdVisiteur'
        );
        $requetePrepare->bindParam(':unCode', $code, PDO::PARAM_STR);
        $requetePrepare->bindParam(':unIdVisiteur', $id, PDO::PARAM_STR);
        $requetePrepare->execute();
    }

    /**
     * Enregistre le code A2F d'un comptable.
     *
     * @param string $id   ID du comptable
     * @param string $code Code A2F à 4 chiffres
     *
     * @return void
     */
    public function setCodeA2fC($id, $code): void
    {
        $requetePrepare = $this->connexion->prepare(
            'UPDATE comptable SET codea2f = :unCode WHERE comptable.id = :unIdComptable'
        );
        $requetePrepare->bindParam(':unCode', $code, PDO::PARAM_STR);
        $requetePrepare->bindParam(':unIdComptable', $id, PDO::PARAM_STR);
        $requetePrepare->execute();
    }

    /**
     * Récupère le code A2F d'un visiteur.
     *
     * @param string $id ID du visiteur
     *
     * @return string Code A2F stocké ou chaîne vide
     */
    public function getCodeVisiteur($id): string
    {
        $requetePrepare = $this->connexion->prepare(
            'SELECT visiteur.codea2f AS codeA2f FROM visiteur WHERE visiteur.id = :unId'
        );
        $requetePrepare->bindParam(':unId', $id, PDO::PARAM_STR);
        $requetePrepare->execute();
        $ligne = $requetePrepare->fetch(PDO::FETCH_ASSOC);
        return $ligne ? (string) $ligne['codeA2f'] : '';
    }

    /**
     * Récupère le code A2F d'un comptable.
     *
     * @param string $id ID du comptable
     *
     * @return string Code A2F stocké ou chaîne vide
     */
    public function getCodeComptable($id): string
    {
        $requetePrepare = $this->connexion->prepare(
            'SELECT comptable.codea2f AS codeA2f FROM comptable WHERE comptable.id = :unId'
        );
        $requetePrepare->bindParam(':unId', $id, PDO::PARAM_STR);
        $requetePrepare->execute();
        $ligne = $requetePrepare->fetch(PDO::FETCH_ASSOC);
        return $ligne ? (string) $ligne['codeA2f'] : '';
    }

    /**
     * Retourne les informations complètes d'un visiteur (identité, adresse et barème véhicule).
     *
     * @param string $idVisiteur ID du visiteur
     *
     * @return array|false Informations du visiteur
     */
    public function getInfosCompletesVisiteur(string $idVisiteur)
    {
        $requetePrepare = $this->connexion->prepare(
            'SELECT visiteur.id AS id, visiteur.nom AS nom, visiteur.prenom AS prenom, '
            . 'visiteur.adresse AS adresse, visiteur.cp AS cp, visiteur.ville AS ville, '
            . "COALESCE(visiteur.idvehicule, '4CVE') AS idVehicule, "
            . "COALESCE(typevehicule.libelle, 'Véhicule 4CV Essence') AS libelleVehicule, "
            . 'COALESCE(typevehicule.montant, 0.62) AS tarifKm '
            . 'FROM visiteur '
            . 'LEFT JOIN typevehicule ON visiteur.idvehicule = typevehicule.id '
            . 'WHERE visiteur.id = :unIdVisiteur'
        );
        $requetePrepare->bindParam(':unIdVisiteur', $idVisiteur, PDO::PARAM_STR);
        $requetePrepare->execute();
        return $requetePrepare->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Retourne l'ensemble des catégories de véhicules et leurs tarifs kilométriques (Tâche 6).
     *
     * @return array Liste des types de véhicules
     */
    public function getLesTypesVehicules(): array
    {
        $requetePrepare = $this->connexion->prepare(
            'SELECT id, libelle, montant FROM typevehicule ORDER BY montant ASC'
        );
        $requetePrepare->execute();
        return $requetePrepare->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Met à jour le type de véhicule associé à un visiteur (Tâche 6).
     *
     * @param string $idVisiteur ID du visiteur
     * @param string $idVehicule Code du type de véhicule
     * @param string $mois       Mois éventuel dont le cache PDF doit être rafraîchi
     *
     * @return void
     */
    public function majVehiculeVisiteur(string $idVisiteur, string $idVehicule, string $mois = ''): void
    {
        $verif = $this->connexion->prepare(
            'SELECT id FROM typevehicule WHERE id = :idVehicule'
        );
        $verif->bindParam(':idVehicule', $idVehicule, PDO::PARAM_STR);
        $verif->execute();
        if (!$verif->fetch()) {
            return;
        }

        $requetePrepare = $this->connexion->prepare(
            'UPDATE visiteur SET idvehicule = :idVehicule WHERE id = :unIdVisiteur'
        );
        $requetePrepare->bindParam(':idVehicule', $idVehicule, PDO::PARAM_STR);
        $requetePrepare->bindParam(':unIdVisiteur', $idVisiteur, PDO::PARAM_STR);
        $requetePrepare->execute();

        if ($mois !== '') {
            $this->invaliderCachePdf($idVisiteur, $mois);
        }
    }

    /**
     * Retourne sous forme d'un tableau associatif toutes les lignes de frais
     * hors forfait concernées par les deux arguments.
     *
     * @param string $idVisiteur ID du visiteur
     * @param string $mois       Mois sous la forme aaaamm
     *
     * @return array Toutes les lignes hors forfait avec date au format jj/mm/aaaa
     */
    public function getLesFraisHorsForfait($idVisiteur, $mois): array
    {
        $requetePrepare = $this->connexion->prepare(
            'SELECT * FROM lignefraishorsforfait '
            . 'WHERE lignefraishorsforfait.idvisiteur = :unIdVisiteur '
            . 'AND lignefraishorsforfait.mois = :unMois '
            . 'ORDER BY lignefraishorsforfait.date ASC, lignefraishorsforfait.id ASC'
        );
        $requetePrepare->bindParam(':unIdVisiteur', $idVisiteur, PDO::PARAM_STR);
        $requetePrepare->bindParam(':unMois', $mois, PDO::PARAM_STR);
        $requetePrepare->execute();
        $lesLignes = $requetePrepare->fetchAll(PDO::FETCH_ASSOC);
        $nbLignes = count($lesLignes);
        for ($i = 0; $i < $nbLignes; $i++) {
            $date = $lesLignes[$i]['date'];
            $lesLignes[$i]['date'] = Utilitaires::dateAnglaisVersFrancais($date);
        }
        return $lesLignes;
    }

    /**
     * Retourne une ligne de frais hors forfait par son identifiant.
     *
     * @param int $idFrais Identifiant de la ligne hors forfait
     *
     * @return array|false Détails de la ligne ou false
     */
    public function getUnFraisHorsForfait(int $idFrais)
    {
        $requetePrepare = $this->connexion->prepare(
            'SELECT * FROM lignefraishorsforfait WHERE id = :unIdFrais'
        );
        $requetePrepare->bindParam(':unIdFrais', $idFrais, PDO::PARAM_INT);
        $requetePrepare->execute();
        return $requetePrepare->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Retourne le nombre de justificatifs d'un visiteur pour un mois donné.
     *
     * @param string $idVisiteur ID du visiteur
     * @param string $mois       Mois sous la forme aaaamm
     *
     * @return int Le nombre entier de justificatifs
     */
    public function getNbjustificatifs($idVisiteur, $mois): int
    {
        $requetePrepare = $this->connexion->prepare(
            'SELECT fichefrais.nbjustificatifs AS nb FROM fichefrais '
            . 'WHERE fichefrais.idvisiteur = :unIdVisiteur '
            . 'AND fichefrais.mois = :unMois'
        );
        $requetePrepare->bindParam(':unIdVisiteur', $idVisiteur, PDO::PARAM_STR);
        $requetePrepare->bindParam(':unMois', $mois, PDO::PARAM_STR);
        $requetePrepare->execute();
        $laLigne = $requetePrepare->fetch(PDO::FETCH_ASSOC);
        return $laLigne ? (int) $laLigne['nb'] : 0;
    }

    /**
     * Retourne toutes les lignes de frais au forfait d'un visiteur pour un mois donné,
     * en appliquant dynamiquement le tarif kilométrique lié à la puissance de son véhicule (Tâche 6).
     *
     * @param string $idVisiteur ID du visiteur
     * @param string $mois       Mois sous la forme aaaamm
     *
     * @return array Tableau associatif (idfrais, libelle, quantite, montant)
     */
    public function getLesFraisForfait($idVisiteur, $mois): array
    {
        $requetePrepare = $this->connexion->prepare(
            'SELECT fraisforfait.id AS idfrais, '
            . 'fraisforfait.libelle AS libelle, '
            . 'lignefraisforfait.quantite AS quantite, '
            . "CASE WHEN fraisforfait.id = 'KM' "
            . 'THEN COALESCE(typevehicule.montant, fraisforfait.montant) '
            . 'ELSE fraisforfait.montant END AS montant '
            . 'FROM lignefraisforfait '
            . 'INNER JOIN fraisforfait ON fraisforfait.id = lignefraisforfait.idfraisforfait '
            . 'INNER JOIN visiteur ON visiteur.id = lignefraisforfait.idvisiteur '
            . 'LEFT JOIN typevehicule ON typevehicule.id = visiteur.idvehicule '
            . 'WHERE lignefraisforfait.idvisiteur = :unIdVisiteur '
            . 'AND lignefraisforfait.mois = :unMois '
            . 'ORDER BY lignefraisforfait.idfraisforfait'
        );
        $requetePrepare->bindParam(':unIdVisiteur', $idVisiteur, PDO::PARAM_STR);
        $requetePrepare->bindParam(':unMois', $mois, PDO::PARAM_STR);
        $requetePrepare->execute();
        return $requetePrepare->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Retourne tous les id de la table FraisForfait.
     *
     * @return array Tableau associatif des identifiants de frais forfaitaires
     */
    public function getLesIdFrais(): array
    {
        $requetePrepare = $this->connexion->prepare(
            'SELECT fraisforfait.id AS idfrais FROM fraisforfait ORDER BY fraisforfait.id'
        );
        $requetePrepare->execute();
        return $requetePrepare->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Met à jour la table ligneFraisForfait pour un visiteur et un mois donnés.
     *
     * @param string $idVisiteur ID du visiteur
     * @param string $mois       Mois sous la forme aaaamm
     * @param array  $lesFrais   Tableau associatif [idFrais => quantite]
     *
     * @return void
     */
    public function majFraisForfait($idVisiteur, $mois, $lesFrais): void
    {
        $lesCles = array_keys($lesFrais);
        foreach ($lesCles as $unIdFrais) {
            $qte = (int) $lesFrais[$unIdFrais];
            $requetePrepare = $this->connexion->prepare(
                'UPDATE lignefraisforfait '
                . 'SET lignefraisforfait.quantite = :uneQte '
                . 'WHERE lignefraisforfait.idvisiteur = :unIdVisiteur '
                . 'AND lignefraisforfait.mois = :unMois '
                . 'AND lignefraisforfait.idfraisforfait = :idFrais'
            );
            $requetePrepare->bindParam(':uneQte', $qte, PDO::PARAM_INT);
            $requetePrepare->bindParam(':unIdVisiteur', $idVisiteur, PDO::PARAM_STR);
            $requetePrepare->bindParam(':unMois', $mois, PDO::PARAM_STR);
            $requetePrepare->bindParam(':idFrais', $unIdFrais, PDO::PARAM_STR);
            $requetePrepare->execute();
        }
        $majDate = $this->connexion->prepare(
            'UPDATE fichefrais SET datemodif = now() '
            . 'WHERE idvisiteur = :unIdVisiteur AND mois = :unMois'
        );
        $majDate->bindParam(':unIdVisiteur', $idVisiteur, PDO::PARAM_STR);
        $majDate->bindParam(':unMois', $mois, PDO::PARAM_STR);
        $majDate->execute();

        $this->invaliderCachePdf($idVisiteur, $mois);
    }

    /**
     * Met à jour le nombre de justificatifs de la table ficheFrais.
     *
     * @param string $idVisiteur      ID du visiteur
     * @param string $mois            Mois sous la forme aaaamm
     * @param int    $nbJustificatifs Nombre de justificatifs
     *
     * @return void
     */
    public function majNbJustificatifs($idVisiteur, $mois, $nbJustificatifs): void
    {
        $nb = (int) $nbJustificatifs;
        $requetePrepare = $this->connexion->prepare(
            'UPDATE fichefrais '
            . 'SET nbjustificatifs = :unNbJustificatifs, datemodif = now() '
            . 'WHERE fichefrais.idvisiteur = :unIdVisiteur '
            . 'AND fichefrais.mois = :unMois'
        );
        $requetePrepare->bindParam(':unNbJustificatifs', $nb, PDO::PARAM_INT);
        $requetePrepare->bindParam(':unIdVisiteur', $idVisiteur, PDO::PARAM_STR);
        $requetePrepare->bindParam(':unMois', $mois, PDO::PARAM_STR);
        $requetePrepare->execute();

        $this->invaliderCachePdf($idVisiteur, $mois);
    }

    /**
     * Teste si un visiteur ne possède pas encore de fiche de frais pour le mois passé en argument.
     *
     * @param string $idVisiteur ID du visiteur
     * @param string $mois       Mois sous la forme aaaamm
     *
     * @return bool vrai si aucune fiche n'existe pour ce mois
     */
    public function estPremierFraisMois($idVisiteur, $mois): bool
    {
        $requetePrepare = $this->connexion->prepare(
            'SELECT fichefrais.mois FROM fichefrais '
            . 'WHERE fichefrais.mois = :unMois '
            . 'AND fichefrais.idvisiteur = :unIdVisiteur'
        );
        $requetePrepare->bindParam(':unMois', $mois, PDO::PARAM_STR);
        $requetePrepare->bindParam(':unIdVisiteur', $idVisiteur, PDO::PARAM_STR);
        $requetePrepare->execute();
        return !$requetePrepare->fetch();
    }

    /**
     * Retourne le dernier mois en cours d'un visiteur.
     *
     * @param string $idVisiteur ID du visiteur
     *
     * @return string|null Le mois sous la forme aaaamm ou null si aucune fiche
     */
    public function dernierMoisSaisi($idVisiteur): ?string
    {
        $requetePrepare = $this->connexion->prepare(
            'SELECT MAX(mois) AS dernierMois '
            . 'FROM fichefrais '
            . 'WHERE fichefrais.idvisiteur = :unIdVisiteur'
        );
        $requetePrepare->bindParam(':unIdVisiteur', $idVisiteur, PDO::PARAM_STR);
        $requetePrepare->execute();
        $laLigne = $requetePrepare->fetch(PDO::FETCH_ASSOC);
        return $laLigne && $laLigne['dernierMois'] !== null ? (string) $laLigne['dernierMois'] : null;
    }

    /**
     * Crée une fiche de frais vierge à l'état 'CR' et ses lignes forfaitisées à 0 sans modifier d'autre fiche.
     *
     * @param string $idVisiteur ID du visiteur
     * @param string $mois       Mois sous la forme aaaamm
     *
     * @return void
     */
    public function creeFicheFraisInitiale(string $idVisiteur, string $mois): void
    {
        $requetePrepare = $this->connexion->prepare(
            'INSERT INTO fichefrais (idvisiteur, mois, nbjustificatifs, montantvalide, datemodif, idetat) '
            . "VALUES (:unIdVisiteur, :unMois, 0, 0, now(), 'CR')"
        );
        $requetePrepare->bindParam(':unIdVisiteur', $idVisiteur, PDO::PARAM_STR);
        $requetePrepare->bindParam(':unMois', $mois, PDO::PARAM_STR);
        $requetePrepare->execute();

        $lesIdFrais = $this->getLesIdFrais();
        foreach ($lesIdFrais as $unIdFrais) {
            $reqLigne = $this->connexion->prepare(
                'INSERT INTO lignefraisforfait (idvisiteur, mois, idfraisforfait, quantite) '
                . 'VALUES (:unIdVisiteur, :unMois, :idFrais, 0)'
            );
            $reqLigne->bindParam(':unIdVisiteur', $idVisiteur, PDO::PARAM_STR);
            $reqLigne->bindParam(':unMois', $mois, PDO::PARAM_STR);
            $reqLigne->bindParam(':idFrais', $unIdFrais['idfrais'], PDO::PARAM_STR);
            $reqLigne->execute();
        }
    }

    /**
     * Crée une nouvelle fiche de frais lors de la première saisie mensuelle du visiteur,
     * en clôturant au préalable sa dernière fiche si elle était encore à l'état 'CR'.
     *
     * @param string $idVisiteur ID du visiteur
     * @param string $mois       Mois sous la forme aaaamm
     *
     * @return void
     */
    public function creeNouvellesLignesFrais($idVisiteur, $mois): void
    {
        $dernierMois = $this->dernierMoisSaisi($idVisiteur);
        if ($dernierMois !== null) {
            $laDerniereFiche = $this->getLesInfosFicheFrais($idVisiteur, $dernierMois);
            if (is_array($laDerniereFiche) && $laDerniereFiche['idEtat'] === 'CR') {
                $this->majEtatFicheFrais($idVisiteur, $dernierMois, 'CL');
            }
        }
        $this->creeFicheFraisInitiale($idVisiteur, $mois);
    }

    /**
     * Crée un nouveau frais hors forfait pour un visiteur et un mois donnés.
     *
     * @param string $idVisiteur ID du visiteur
     * @param string $mois       Mois sous la forme aaaamm
     * @param string $libelle    Libellé du frais
     * @param string $date       Date du frais au format français jj/mm/aaaa
     * @param float  $montant    Montant du frais
     *
     * @return void
     */
    public function creeNouveauFraisHorsForfait($idVisiteur, $mois, $libelle, $date, $montant): void
    {
        $dateAnglaise = Utilitaires::dateFrancaisVersAnglais($date);
        $montantStr = number_format((float) $montant, 2, '.', '');
        $requetePrepare = $this->connexion->prepare(
            'INSERT INTO lignefraishorsforfait (idvisiteur, mois, libelle, date, montant) '
            . 'VALUES (:unIdVisiteur, :unMois, :unLibelle, :uneDate, :unMontant)'
        );
        $requetePrepare->bindParam(':unIdVisiteur', $idVisiteur, PDO::PARAM_STR);
        $requetePrepare->bindParam(':unMois', $mois, PDO::PARAM_STR);
        $requetePrepare->bindParam(':unLibelle', $libelle, PDO::PARAM_STR);
        $requetePrepare->bindParam(':uneDate', $dateAnglaise, PDO::PARAM_STR);
        $requetePrepare->bindParam(':unMontant', $montantStr, PDO::PARAM_STR);
        $requetePrepare->execute();

        $this->invaliderCachePdf($idVisiteur, $mois);
    }

    /**
     * Modifie une ligne de frais hors forfait existante (contrôle comptable - Tâche 1).
     *
     * @param int    $idFrais Identifiant de la ligne hors forfait
     * @param string $libelle Nouveau libellé
     * @param string $dateFr  Nouvelle date au format jj/mm/aaaa
     * @param float  $montant Nouveau montant
     *
     * @return void
     */
    public function majFraisHorsForfait(int $idFrais, string $libelle, string $dateFr, float $montant): void
    {
        $ligne = $this->getUnFraisHorsForfait($idFrais);
        if (!is_array($ligne)) {
            return;
        }
        $dateAnglaise = Utilitaires::dateFrancaisVersAnglais($dateFr);
        $libelleTronque = mb_substr(trim($libelle), 0, 100);
        $montantStr = number_format($montant, 2, '.', '');

        $requetePrepare = $this->connexion->prepare(
            'UPDATE lignefraishorsforfait '
            . 'SET libelle = :unLibelle, date = :uneDate, montant = :unMontant '
            . 'WHERE id = :unIdFrais'
        );
        $requetePrepare->bindParam(':unLibelle', $libelleTronque, PDO::PARAM_STR);
        $requetePrepare->bindParam(':uneDate', $dateAnglaise, PDO::PARAM_STR);
        $requetePrepare->bindParam(':unMontant', $montantStr, PDO::PARAM_STR);
        $requetePrepare->bindParam(':unIdFrais', $idFrais, PDO::PARAM_INT);
        $requetePrepare->execute();

        $this->invaliderCachePdf($ligne['idvisiteur'], $ligne['mois']);
    }

    /**
     * Supprime le frais hors forfait dont l'id est passé en argument (utilisé côté visiteur avant clôture).
     *
     * @param string|int $idFrais ID du frais
     *
     * @return void
     */
    public function supprimerFraisHorsForfait($idFrais): void
    {
        $ligne = $this->getUnFraisHorsForfait((int) $idFrais);
        $requetePrepare = $this->connexion->prepare(
            'DELETE FROM lignefraishorsforfait WHERE lignefraishorsforfait.id = :unIdFrais'
        );
        $requetePrepare->bindParam(':unIdFrais', $idFrais, PDO::PARAM_STR);
        $requetePrepare->execute();

        if (is_array($ligne)) {
            $this->invaliderCachePdf($ligne['idvisiteur'], $ligne['mois']);
        }
    }

    /**
     * Refuse une ligne de frais hors forfait sans la supprimer :
     * préfixe le libellé par "REFUSE : " en tronquant à 100 caractères maximum (Tâches 1 & 4, Exception 8.b).
     *
     * @param int $idFrais Identifiant de la ligne hors forfait
     *
     * @return void
     */
    public function refuserFraisHorsForfait(int $idFrais): void
    {
        $ligne = $this->getUnFraisHorsForfait($idFrais);
        if (!is_array($ligne)) {
            return;
        }
        $libelleActuel = trim((string) $ligne['libelle']);
        if (Utilitaires::estFraisRefuse($libelleActuel)) {
            return;
        }
        $nouveauLibelle = mb_substr('REFUSE : ' . $libelleActuel, 0, 100);

        $requetePrepare = $this->connexion->prepare(
            'UPDATE lignefraishorsforfait SET libelle = :nouveauLibelle WHERE id = :unIdFrais'
        );
        $requetePrepare->bindParam(':nouveauLibelle', $nouveauLibelle, PDO::PARAM_STR);
        $requetePrepare->bindParam(':unIdFrais', $idFrais, PDO::PARAM_INT);
        $requetePrepare->execute();

        $this->invaliderCachePdf($ligne['idvisiteur'], $ligne['mois']);
    }

    /**
     * Reporte une ligne de frais hors forfait sur le mois suivant (Tâche 1, Exceptions 7.a & 8.a).
     * Crée la fiche du mois suivant à l'état 'CR' avec des forfaits à 0 si elle n'existe pas encore.
     *
     * @param int $idFrais Identifiant de la ligne hors forfait
     *
     * @return string|null Le code du mois cible (aaaamm) ou null si introuvable
     */
    public function reporterFraisHorsForfait(int $idFrais): ?string
    {
        $ligne = $this->getUnFraisHorsForfait($idFrais);
        if (!is_array($ligne)) {
            return null;
        }
        $idVisiteur = $ligne['idvisiteur'];
        $moisOrigine = $ligne['mois'];
        $moisSuivant = Utilitaires::getMoisSuivant($moisOrigine);

        if ($this->estPremierFraisMois($idVisiteur, $moisSuivant)) {
            $this->creeFicheFraisInitiale($idVisiteur, $moisSuivant);
        }

        $libelle = trim((string) $ligne['libelle']);
        if (Utilitaires::estFraisRefuse($libelle)) {
            $libelle = trim(substr($libelle, 8));
        }

        $requetePrepare = $this->connexion->prepare(
            'UPDATE lignefraishorsforfait '
            . 'SET mois = :moisSuivant, libelle = :unLibelle '
            . 'WHERE id = :unIdFrais'
        );
        $requetePrepare->bindParam(':moisSuivant', $moisSuivant, PDO::PARAM_STR);
        $requetePrepare->bindParam(':unLibelle', $libelle, PDO::PARAM_STR);
        $requetePrepare->bindParam(':unIdFrais', $idFrais, PDO::PARAM_INT);
        $requetePrepare->execute();

        $this->invaliderCachePdf($idVisiteur, $moisOrigine);
        $this->invaliderCachePdf($idVisiteur, $moisSuivant);

        return $moisSuivant;
    }

    /**
     * Retourne les mois pour lesquels un visiteur a une fiche de frais (clé = aaaamm).
     *
     * @param string $idVisiteur ID du visiteur
     *
     * @return array Tableau associatif indexé par mois (aaaamm)
     */
    public function getLesMoisDisponibles($idVisiteur): array
    {
        $requetePrepare = $this->connexion->prepare(
            'SELECT fichefrais.mois AS mois FROM fichefrais '
            . 'WHERE fichefrais.idvisiteur = :unIdVisiteur '
            . 'ORDER BY fichefrais.mois DESC'
        );
        $requetePrepare->bindParam(':unIdVisiteur', $idVisiteur, PDO::PARAM_STR);
        $requetePrepare->execute();
        $lesMois = array();
        while ($laLigne = $requetePrepare->fetch(PDO::FETCH_ASSOC)) {
            $mois = $laLigne['mois'];
            $numAnnee = substr($mois, 0, 4);
            $numMois = substr($mois, 4, 2);
            $lesMois[$mois] = array(
                'mois' => $mois,
                'numAnnee' => $numAnnee,
                'numMois' => $numMois
            );
        }
        return $lesMois;
    }

    /**
     * Retourne la liste des mois proposés à la validation comptable :
     * combine les 12 derniers mois selon la date du jour et les mois ayant des fiches clôturées ('CL') en base.
     *
     * @return array Tableau associatif indexé par mois (aaaamm), trié par ordre décroissant
     */
    public function getLesMoisValidation(): array
    {
        $lesMois = Utilitaires::getLesDouzeDerniersMois();
        $requetePrepare = $this->connexion->prepare(
            "SELECT DISTINCT mois FROM fichefrais WHERE idetat = 'CL' ORDER BY mois DESC"
        );
        $requetePrepare->execute();
        while ($laLigne = $requetePrepare->fetch(PDO::FETCH_ASSOC)) {
            $mois = $laLigne['mois'];
            if (!isset($lesMois[$mois])) {
                $lesMois[$mois] = array(
                    'mois' => $mois,
                    'numAnnee' => substr($mois, 0, 4),
                    'numMois' => substr($mois, 4, 2)
                );
            }
        }
        krsort($lesMois);
        return $lesMois;
    }

    /**
     * Retourne la correspondance de tous les mois existants groupés par identifiant visiteur.
     *
     * @return array Tableau [idVisiteur => [ ['mois' => '202608', 'numAnnee' => '2026', 'numMois' => '08', 'idEtat' => 'CL'], ... ]]
     */
    public function getMoisGroupesParVisiteur(): array
    {
        $requetePrepare = $this->connexion->prepare(
            'SELECT idvisiteur AS idVisiteur, mois, idetat AS idEtat '
            . 'FROM fichefrais '
            . 'ORDER BY idvisiteur ASC, mois DESC'
        );
        $requetePrepare->execute();
        $resultat = array();
        while ($ligne = $requetePrepare->fetch(PDO::FETCH_ASSOC)) {
            $idVis = $ligne['idVisiteur'];
            $mois = $ligne['mois'];
            $resultat[$idVis][] = array(
                'mois' => $mois,
                'numAnnee' => substr($mois, 0, 4),
                'numMois' => substr($mois, 4, 2),
                'idEtat' => $ligne['idEtat']
            );
        }
        return $resultat;
    }

    /**
     * Clôture automatiquement toutes les fiches restées à l'état 'CR' des mois antérieurs au mois courant.
     *
     * @param string $moisCourant Mois courant sous la forme aaaamm
     *
     * @return int Nombre de fiches clôturées
     */
    public function cloturerFichesFraisAvantMois(string $moisCourant): int
    {
        $requetePrepare = $this->connexion->prepare(
            "UPDATE fichefrais SET idetat = 'CL', datemodif = now() "
            . "WHERE idetat = 'CR' AND mois < :moisCourant"
        );
        $requetePrepare->bindParam(':moisCourant', $moisCourant, PDO::PARAM_STR);
        $requetePrepare->execute();
        return $requetePrepare->rowCount();
    }

    /**
     * Retourne les informations d'une fiche de frais d'un visiteur pour un mois donné.
     *
     * @param string $idVisiteur ID du visiteur
     * @param string $mois       Mois sous la forme aaaamm
     *
     * @return array|false Informations de la fiche ou false si inexistante
     */
    public function getLesInfosFicheFrais($idVisiteur, $mois)
    {
        $requetePrepare = $this->connexion->prepare(
            'SELECT fichefrais.idetat AS idEtat, '
            . 'fichefrais.datemodif AS dateModif, '
            . 'fichefrais.nbjustificatifs AS nbJustificatifs, '
            . 'fichefrais.montantvalide AS montantValide, '
            . 'etat.libelle AS libEtat '
            . 'FROM fichefrais '
            . 'INNER JOIN etat ON fichefrais.idetat = etat.id '
            . 'WHERE fichefrais.idvisiteur = :unIdVisiteur '
            . 'AND fichefrais.mois = :unMois'
        );
        $requetePrepare->bindParam(':unIdVisiteur', $idVisiteur, PDO::PARAM_STR);
        $requetePrepare->bindParam(':unMois', $mois, PDO::PARAM_STR);
        $requetePrepare->execute();
        return $requetePrepare->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Modifie l'état et la date de modification d'une fiche de frais.
     *
     * @param string $idVisiteur ID du visiteur
     * @param string $mois       Mois sous la forme aaaamm
     * @param string $etat       Nouvel état de la fiche ('CR', 'CL', 'VA', 'MP', 'RB')
     *
     * @return void
     */
    public function majEtatFicheFrais($idVisiteur, $mois, $etat): void
    {
        $requetePrepare = $this->connexion->prepare(
            'UPDATE fichefrais '
            . 'SET idetat = :unEtat, datemodif = now() '
            . 'WHERE fichefrais.idvisiteur = :unIdVisiteur '
            . 'AND fichefrais.mois = :unMois'
        );
        $requetePrepare->bindParam(':unEtat', $etat, PDO::PARAM_STR);
        $requetePrepare->bindParam(':unIdVisiteur', $idVisiteur, PDO::PARAM_STR);
        $requetePrepare->bindParam(':unMois', $mois, PDO::PARAM_STR);
        $requetePrepare->execute();

        $this->invaliderCachePdf($idVisiteur, $mois);
    }

    /**
     * Calcule le montant total remboursable d'une fiche de frais :
     * somme des forfaits (avec barème kilométrique véhicule - Tâche 6)
     * + somme des frais hors forfait non refusés (hors préfixe "REFUSE :" - Tâche 4).
     *
     * @param string $idVisiteur ID du visiteur
     * @param string $mois       Mois sous la forme aaaamm
     *
     * @return float Montant total calculé
     */
    public function calculerMontantFiche(string $idVisiteur, string $mois): float
    {
        $totalForfait = 0.0;
        $lesFraisForfait = $this->getLesFraisForfait($idVisiteur, $mois);
        foreach ($lesFraisForfait as $unFrais) {
            $totalForfait += ((int) $unFrais['quantite']) * ((float) $unFrais['montant']);
        }

        $totalHorsForfait = 0.0;
        $lesFraisHorsForfait = $this->getLesFraisHorsForfait($idVisiteur, $mois);
        foreach ($lesFraisHorsForfait as $unFraisHF) {
            if (!Utilitaires::estFraisRefuse((string) $unFraisHF['libelle'])) {
                $totalHorsForfait += (float) $unFraisHF['montant'];
            }
        }

        return round($totalForfait + $totalHorsForfait, 2);
    }

    /**
     * Valide définitivement une fiche de frais clôturée :
     * enregistre le nombre de justificatifs, le montant validé calculé, l'état 'VA' et la date du jour (Tâche 1).
     *
     * @param string $idVisiteur      ID du visiteur
     * @param string $mois            Mois sous la forme aaaamm
     * @param int    $nbJustificatifs Nombre de justificatifs reçus
     *
     * @return float Montant validé enregistré
     */
    public function validerFicheFrais(string $idVisiteur, string $mois, int $nbJustificatifs): float
    {
        $montantValide = $this->calculerMontantFiche($idVisiteur, $mois);
        $montantStr = number_format($montantValide, 2, '.', '');

        $requetePrepare = $this->connexion->prepare(
            "UPDATE fichefrais "
            . "SET nbjustificatifs = :nbJustificatifs, "
            . "montantvalide = :montantValide, "
            . "idetat = 'VA', "
            . "datemodif = now() "
            . "WHERE idvisiteur = :unIdVisiteur AND mois = :unMois"
        );
        $requetePrepare->bindParam(':nbJustificatifs', $nbJustificatifs, PDO::PARAM_INT);
        $requetePrepare->bindParam(':montantValide', $montantStr, PDO::PARAM_STR);
        $requetePrepare->bindParam(':unIdVisiteur', $idVisiteur, PDO::PARAM_STR);
        $requetePrepare->bindParam(':unMois', $mois, PDO::PARAM_STR);
        $requetePrepare->execute();

        $this->invaliderCachePdf($idVisiteur, $mois);

        return $montantValide;
    }

    /**
     * Retourne la liste complète des visiteurs triée par nom et prénom.
     *
     * @return array Liste des visiteurs (id, nom, prenom)
     */
    public function getVisiteurs(): array
    {
        $requetePrepare = $this->connexion->prepare(
            'SELECT visiteur.id AS id, visiteur.nom AS nom, visiteur.prenom AS prenom '
            . 'FROM visiteur '
            . 'ORDER BY visiteur.nom ASC, visiteur.prenom ASC'
        );
        $requetePrepare->execute();
        return $requetePrepare->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Retourne toutes les fiches de frais éligibles au suivi du paiement ('VA' ou 'MP') (Tâche 2).
     *
     * @return array Liste des fiches validées ou mises en paiement avec identité du visiteur
     */
    public function getLesFichesSuiviPaiement(): array
    {
        $requetePrepare = $this->connexion->prepare(
            'SELECT fichefrais.idvisiteur AS idVisiteur, '
            . 'fichefrais.mois AS mois, '
            . 'fichefrais.montantvalide AS montantValide, '
            . 'fichefrais.nbjustificatifs AS nbJustificatifs, '
            . 'fichefrais.datemodif AS dateModif, '
            . 'fichefrais.idetat AS idEtat, '
            . 'etat.libelle AS libEtat, '
            . 'visiteur.nom AS nom, '
            . 'visiteur.prenom AS prenom '
            . 'FROM fichefrais '
            . 'INNER JOIN visiteur ON visiteur.id = fichefrais.idvisiteur '
            . 'INNER JOIN etat ON etat.id = fichefrais.idetat '
            . "WHERE fichefrais.idetat IN ('VA', 'MP') "
            . 'ORDER BY fichefrais.mois DESC, visiteur.nom ASC, visiteur.prenom ASC'
        );
        $requetePrepare->execute();
        return $requetePrepare->fetchAll(PDO::FETCH_ASSOC);
    }
}
