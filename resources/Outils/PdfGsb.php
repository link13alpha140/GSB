<?php

/**
 * Générateur d'états de frais au format PDF avec mise en cache Green-IT (Tâches 7 et 8)
 *
 * Génère la fiche de remboursement au format PDF via FPDF en s'inspirant du modèle
 * officiel GSB (REMBOURSEMENT DE FRAIS ENGAGÉS) et met en cache le fichier généré
 * sur le disque afin qu'il ne soit produit qu'une seule et unique fois (Green-IT).
 *
 * PHP Version 8
 *
 * @category  PPE
 * @package   GSB
 * @author    Réseau CERTA <contact@reseaucerta.org>
 * @copyright 2026 Réseau CERTA
 * @license   Réseau CERTA
 */

namespace Outils;

use Modeles\PdoGsb;

require_once __DIR__ . '/fpdf/fpdf.php';

/**
 * Générateur et gestionnaire de cache PDF pour les états de frais remboursés (Tâches 7 et 8).
 *
 * @category PPE
 * @package  GSB
 */
class PdfGsb
{
    /**
     * Retourne le chemin absolu du répertoire de stockage des PDF mis en cache.
     *
     * @return string Chemin du dossier resources/pdf
     */
    private static function getDossierCache(): string
    {
        $dossier = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'pdf';
        if (!is_dir($dossier)) {
            mkdir($dossier, 0775, true);
        }
        return $dossier;
    }

    /**
     * Construit le chemin du fichier PDF en cache pour un visiteur et un mois donnés.
     *
     * @param string $idVisiteur ID du visiteur
     * @param string $mois       Mois au format aaaamm
     *
     * @return string Chemin complet du fichier PDF
     */
    public static function getCheminCache(string $idVisiteur, string $mois): string
    {
        $idPropre = preg_replace('/[^a-zA-Z0-9_-]/', '', $idVisiteur);
        $moisPropre = preg_replace('/[^0-9]/', '', $mois);
        return self::getDossierCache()
            . DIRECTORY_SEPARATOR
            . 'REMBOURSEMENT_FRAIS_' . $moisPropre . '_' . $idPropre . '.pdf';
    }

    /**
     * Supprime le PDF mis en cache lorsqu'une fiche de frais est modifiée,
     * pour garantir la cohérence des données tout en évitant toute régénération inutile.
     *
     * @param string $idVisiteur ID du visiteur
     * @param string $mois       Mois au format aaaamm
     *
     * @return void
     */
    public static function invaliderCache(string $idVisiteur, string $mois): void
    {
        $chemin = self::getCheminCache($idVisiteur, $mois);
        if (is_file($chemin)) {
            @unlink($chemin);
        }
    }

    /**
     * Convertit une chaîne UTF-8 en encodage Windows-1252 attendu par les polices natives FPDF.
     *
     * @param string $texte Texte en UTF-8
     *
     * @return string Texte encodé en Windows-1252
     */
    private static function encoderTexte(string $texte): string
    {
        if (function_exists('iconv')) {
            $converti = @iconv('UTF-8', 'windows-1252//TRANSLIT//IGNORE', $texte);
            if ($converti !== false) {
                return $converti;
            }
        }
        return mb_convert_encoding($texte, 'ISO-8859-1', 'UTF-8');
    }

    /**
     * Formate un montant monétaire avec 2 décimales et le symbole euro.
     *
     * @param float $montant Montant numérique
     *
     * @return string Montant formaté encodé pour FPDF
     */
    private static function formaterMontant(float $montant): string
    {
        return self::encoderTexte(number_format($montant, 2, ',', ' ') . ' €');
    }

    /**
     * Retourne le chemin du fichier PDF de la fiche de frais :
     * - s'il existe déjà en cache (Tâche 8 Green-IT), le retourne immédiatement sans aucun recalcul ;
     * - sinon, le génère une unique fois avec FPDF et l'enregistre sur disque (Tâche 7).
     *
     * @param PdoGsb $pdo        Instance d'accès aux données
     * @param string $idVisiteur ID du visiteur
     * @param string $mois       Mois au format aaaamm
     *
     * @return string Chemin complet du PDF prêt à être servi
     */
    public static function obtenirOuGenererPdf(PdoGsb $pdo, string $idVisiteur, string $mois): string
    {
        $cheminPdf = self::getCheminCache($idVisiteur, $mois);
        if (is_file($cheminPdf) && filesize($cheminPdf) > 0) {
            return $cheminPdf;
        }

        $infosVisiteur = $pdo->getInfosCompletesVisiteur($idVisiteur);
        $infosFiche = $pdo->getLesInfosFicheFrais($idVisiteur, $mois);
        $lesFraisForfait = $pdo->getLesFraisForfait($idVisiteur, $mois);
        $lesFraisHorsForfait = $pdo->getLesFraisHorsForfait($idVisiteur, $mois);

        $nomComplet = trim(($infosVisiteur['prenom'] ?? '') . ' ' . mb_strtoupper((string) ($infosVisiteur['nom'] ?? '')));
        $libelleMois = Utilitaires::getLibelleMois($mois);
        $numMois = substr($mois, 4, 2);
        $numAnnee = substr($mois, 0, 4);
        $libEtat = (string) ($infosFiche['libEtat'] ?? '');
        $idEtat = (string) ($infosFiche['idEtat'] ?? 'CR');
        $dateModif = Utilitaires::dateAnglaisVersFrancais((string) ($infosFiche['dateModif'] ?? date('Y-m-d')));
        $nbJustificatifs = (int) ($infosFiche['nbJustificatifs'] ?? 0);
        $libelleVehicule = (string) ($infosVisiteur['libelleVehicule'] ?? 'Véhicule 4CV Essence');
        $tarifKm = (float) ($infosVisiteur['tarifKm'] ?? 0.62);

        $pdf = new \FPDF('P', 'mm', 'A4');
        $pdf->SetMargins(15, 15, 15);
        $pdf->SetAutoPageBreak(true, 20);
        $pdf->AddPage();

        // Logo GSB centré
        $cheminLogo = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'public'
            . DIRECTORY_SEPARATOR . 'images' . DIRECTORY_SEPARATOR . 'logo.jpg';
        if (is_file($cheminLogo)) {
            $pdf->Image($cheminLogo, 82, 12, 46);
            $pdf->Ln(30);
        } else {
            $pdf->Ln(10);
        }

        // Cadre principal de l'état de frais
        $pdf->SetDrawColor(31, 73, 125);
        $pdf->SetFillColor(31, 73, 125);
        $pdf->SetTextColor(255, 255, 255);
        $pdf->SetFont('Helvetica', 'B', 13);
        $pdf->Cell(180, 10, self::encoderTexte('REMBOURSEMENT DE FRAIS ENGAGÉS'), 1, 1, 'C', true);

        $pdf->Ln(4);

        // Informations Visiteur & Période
        $pdf->SetTextColor(33, 37, 41);
        $pdf->SetFont('Helvetica', 'B', 10);
        $pdf->Cell(42, 7, self::encoderTexte('Visiteur'), 0, 0, 'L');
        $pdf->SetFont('Helvetica', '', 10);
        $pdf->Cell(50, 7, self::encoderTexte($idVisiteur), 0, 0, 'L');
        $pdf->SetFont('Helvetica', 'B', 10);
        $pdf->Cell(88, 7, self::encoderTexte($nomComplet), 0, 1, 'L');

        $pdf->SetFont('Helvetica', 'B', 10);
        $pdf->Cell(42, 7, self::encoderTexte('Mois'), 0, 0, 'L');
        $pdf->SetFont('Helvetica', '', 10);
        $pdf->Cell(138, 7, self::encoderTexte($libelleMois), 0, 1, 'L');

        $pdf->SetFont('Helvetica', 'B', 10);
        $pdf->Cell(42, 7, self::encoderTexte('Véhicule déclaré'), 0, 0, 'L');
        $pdf->SetFont('Helvetica', '', 10);
        $pdf->Cell(
            138,
            7,
            self::encoderTexte($libelleVehicule . ' (' . number_format($tarifKm, 2, ',', ' ') . ' €/km)'),
            0,
            1,
            'L'
        );

        $pdf->SetFont('Helvetica', 'B', 10);
        $pdf->Cell(42, 7, self::encoderTexte('État de la fiche'), 0, 0, 'L');
        $pdf->SetFont('Helvetica', '', 10);
        $pdf->Cell(
            138,
            7,
            self::encoderTexte($libEtat . ' (mise à jour le ' . $dateModif . ' — ' . $nbJustificatifs . ' justificatif(s))'),
            0,
            1,
            'L'
        );

        $pdf->Ln(5);

        // Tableau 1 : Frais Forfaitaires
        $pdf->SetFillColor(217, 237, 247);
        $pdf->SetTextColor(31, 73, 125);
        $pdf->SetFont('Helvetica', 'B', 10);
        $pdf->Cell(75, 8, self::encoderTexte('Frais Forfaitaires'), 1, 0, 'C', true);
        $pdf->Cell(30, 8, self::encoderTexte('Quantité'), 1, 0, 'C', true);
        $pdf->Cell(37, 8, self::encoderTexte('Montant unitaire'), 1, 0, 'C', true);
        $pdf->Cell(38, 8, self::encoderTexte('Total'), 1, 1, 'C', true);

        $pdf->SetTextColor(33, 37, 41);
        $pdf->SetFont('Helvetica', '', 10);

        $totalForfait = 0.0;
        foreach ($lesFraisForfait as $unFrais) {
            $libFrais = (string) $unFrais['libelle'];
            if ($unFrais['idfrais'] === 'KM') {
                $libFrais .= ' (' . $libelleVehicule . ')';
            }
            $quantite = (int) $unFrais['quantite'];
            $pu = (float) $unFrais['montant'];
            $totalLigne = $quantite * $pu;
            $totalForfait += $totalLigne;

            $pdf->Cell(75, 8, self::encoderTexte($libFrais), 1, 0, 'L');
            $pdf->Cell(30, 8, (string) $quantite, 1, 0, 'R');
            $pdf->Cell(37, 8, self::formaterMontant($pu), 1, 0, 'R');
            $pdf->Cell(38, 8, self::formaterMontant($totalLigne), 1, 1, 'R');
        }

        $pdf->Ln(6);

        // Tableau 2 : Autres Frais (Hors Forfait)
        $pdf->SetFont('Helvetica', 'B', 11);
        $pdf->SetTextColor(31, 73, 125);
        $pdf->Cell(180, 8, self::encoderTexte('Autres Frais'), 0, 1, 'C');

        $pdf->SetFillColor(217, 237, 247);
        $pdf->SetFont('Helvetica', 'B', 10);
        $pdf->Cell(35, 8, self::encoderTexte('Date'), 1, 0, 'C', true);
        $pdf->Cell(107, 8, self::encoderTexte('Libellé'), 1, 0, 'C', true);
        $pdf->Cell(38, 8, self::encoderTexte('Montant'), 1, 1, 'C', true);

        $pdf->SetTextColor(33, 37, 41);
        $pdf->SetFont('Helvetica', '', 10);

        $totalHorsForfait = 0.0;
        if (empty($lesFraisHorsForfait)) {
            $pdf->SetFont('Helvetica', 'I', 10);
            $pdf->Cell(180, 8, self::encoderTexte('Aucun frais hors forfait pour cette période.'), 1, 1, 'C');
        } else {
            foreach ($lesFraisHorsForfait as $unFraisHF) {
                $dateHF = (string) $unFraisHF['date'];
                $libHF = (string) $unFraisHF['libelle'];
                $montantHF = (float) $unFraisHF['montant'];
                $estRefuse = Utilitaires::estFraisRefuse($libHF);

                if ($estRefuse) {
                    $pdf->SetTextColor(130, 130, 130);
                    $pdf->SetFont('Helvetica', 'I', 9);
                } else {
                    $totalHorsForfait += $montantHF;
                    $pdf->SetTextColor(33, 37, 41);
                    $pdf->SetFont('Helvetica', '', 10);
                }

                $libCourt = mb_strlen($libHF) > 58 ? mb_substr($libHF, 0, 55) . '...' : $libHF;
                $texteMontantHF = self::formaterMontant($montantHF);

                $pdf->Cell(35, 8, self::encoderTexte($dateHF), 1, 0, 'C');
                $pdf->Cell(107, 8, self::encoderTexte($libCourt), 1, 0, 'L');
                $pdf->Cell(38, 8, $texteMontantHF, 1, 1, 'R');
            }
        }

        // Calcul du total général affiché
        $totalGeneral = in_array($idEtat, ['VA', 'MP', 'RB'], true) && (float) ($infosFiche['montantValide'] ?? 0) > 0
            ? (float) $infosFiche['montantValide']
            : round($totalForfait + $totalHorsForfait, 2);

        $pdf->Ln(4);
        $pdf->SetTextColor(31, 73, 125);
        $pdf->SetFillColor(217, 237, 247);
        $pdf->SetFont('Helvetica', 'B', 11);
        $pdf->Cell(105, 9, '', 0, 0);
        $pdf->Cell(37, 9, self::encoderTexte('TOTAL ' . $numMois . '/' . $numAnnee), 1, 0, 'L', true);
        $pdf->SetTextColor(33, 37, 41);
        $pdf->Cell(38, 9, self::formaterMontant($totalGeneral), 1, 1, 'R');

        // Zone de signature en bas à droite
        $pdf->Ln(14);
        $pdf->SetTextColor(33, 37, 41);
        $pdf->SetFont('Helvetica', '', 10);
        $pdf->Cell(105, 7, '', 0, 0);
        $pdf->Cell(75, 7, self::encoderTexte('Fait à Paris, le ' . $dateModif), 0, 1, 'L');
        $pdf->Cell(105, 7, '', 0, 0);
        $pdf->Cell(75, 7, self::encoderTexte("Vu l'agent comptable"), 0, 1, 'L');

        $pdf->Output('F', $cheminPdf);

        return $cheminPdf;
    }

    /**
     * Envoie le fichier PDF (depuis le cache disque ou après première génération) au navigateur HTTP.
     *
     * @param PdoGsb $pdo        Instance d'accès aux données
     * @param string $idVisiteur ID du visiteur
     * @param string $mois       Mois au format aaaamm
     *
     * @return void
     */
    public static function envoyerPdfFicheFrais(PdoGsb $pdo, string $idVisiteur, string $mois): void
    {
        $cheminPdf = self::obtenirOuGenererPdf($pdo, $idVisiteur, $mois);
        $infosVisiteur = $pdo->getInfosCompletesVisiteur($idVisiteur);
        $nomFamille = strtoupper((string) preg_replace(
            '/[^a-zA-Z0-9_-]/',
            '',
            @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', (string) ($infosVisiteur['nom'] ?? $idVisiteur)) ?: $idVisiteur
        ));
        $nomTelechargement = 'REMBOURSEMENT_FRAIS_' . $mois . '-' . $nomFamille . '.pdf';

        if (ob_get_length()) {
            ob_end_clean();
        }

        header('Content-Type: application/pdf');
        header('Content-Disposition: inline; filename="' . $nomTelechargement . '"');
        header('Content-Length: ' . filesize($cheminPdf));
        header('Cache-Control: private, max-age=0, must-revalidate');
        readfile($cheminPdf);
    }
}
