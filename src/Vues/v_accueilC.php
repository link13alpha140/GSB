<?php

/**
 * Vue Accueil Comptable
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

?>
<div id="accueil">
    <h2>
        Gestion des frais<small class="text-muted fw-normal fs-5"> - Comptable :
            <?= htmlspecialchars($_SESSION['prenom'] . ' ' . $_SESSION['nom']) ?></small>
    </h2>
</div>
<div class="row">
    <div class="col-md-12">
        <div class="card border-primary mb-4">
            <div class="card-header bg-primary text-white border-primary">
                <h3 class="card-title h6 mb-0">
                    <span class="bi bi-bookmark-fill"></span>
                    Navigation comptable
                </h3>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-12 col-md-12 d-flex flex-wrap gap-3">
                        <a href="index.php?uc=validationFrais&action=selectionnerVisiteur"
                           class="btn btn-primary btn-lg text-white" role="button">
                            <span class="bi bi-check2-square"></span>
                            <br>Valider les fiches de frais</a>
                        <a href="index.php?uc=suivreFrais&action=selectionnerFiche"
                           class="btn btn-warning btn-lg text-white" role="button">
                            <span class="bi bi-currency-euro"></span>
                            <br>Suivre le paiement des fiches</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
