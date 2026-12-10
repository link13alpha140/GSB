<?php

/**
 * Script autonome de clôture automatique des fiches de frais des mois écoulés
 *
 * Clôture toutes les fiches restées à l'état 'CR' antérieures au mois courant
 * au début de la campagne de validation comptable.
 *
 * PHP Version 8
 *
 * @category  PPE
 * @package   GSB
 * @author    Réseau CERTA <contact@reseaucerta.org>
 * @copyright 2026 Réseau CERTA
 * @license   Réseau CERTA
 */

use Modeles\PdoGsb;
use Outils\Utilitaires;

require __DIR__ . '/../vendor/autoload.php';

$pdo = PdoGsb::getPdoGsb();
$moisCourant = Utilitaires::getMois(date('d/m/Y'));
$nbFichesCloturees = $pdo->cloturerFichesFraisAvantMois($moisCourant);

echo $nbFichesCloturees . " fiche(s) de frais clôturée(s) pour les périodes antérieures à " . $moisCourant . ".\n";
