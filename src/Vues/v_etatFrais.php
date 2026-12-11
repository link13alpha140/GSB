<?php

/**
 * Vue État de Frais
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

?>
<hr>
<div class="card border-primary mb-4">
    <div class="card-header bg-primary text-white border-primary">Fiche de frais du mois
        <?php echo htmlspecialchars($numMois . '-' . $numAnnee) ?> :</div>
    <div class="card-body">
        <strong><u>Etat :</u></strong> <?php echo htmlspecialchars($libEtat) ?>
        depuis le <?php echo htmlspecialchars($dateModif) ?> <br>
        <strong><u>Montant validé :</u></strong> <?php echo number_format((float) $montantValide, 2, ',', ' ') ?> € <br>
        <?php if (is_array($infosVisiteur)) { ?>
            <strong><u>Véhicule déclaré :</u></strong>
            <?php echo htmlspecialchars($infosVisiteur['libelleVehicule']) ?>
            (<?php echo number_format((float) $infosVisiteur['tarifKm'], 2, ',', ' ') ?> €/km)
        <?php } ?>
    </div>
</div>
<div class="card border-info-subtle mb-4">
    <div class="card-header bg-info-subtle text-info-emphasis border-info-subtle">Eléments forfaitisés</div>
    <div class="table-responsive">
        <table class="table table-bordered mb-0">
            <tr>
                <?php
                foreach ($lesFraisForfait as $unFraisForfait) {
                    $libelle = $unFraisForfait['libelle']; ?>
                    <th><?php echo htmlspecialchars($libelle) ?></th>
                    <?php
                }
                ?>
            </tr>
            <tr>
                <?php
                foreach ($lesFraisForfait as $unFraisForfait) {
                    $quantite = $unFraisForfait['quantite']; ?>
                    <td class="qteForfait"><?php echo htmlspecialchars((string) $quantite) ?></td>
                    <?php
                }
                ?>
            </tr>
        </table>
    </div>
</div>
<div class="card border-info-subtle mb-4">
    <div class="card-header bg-info-subtle text-info-emphasis border-info-subtle">Descriptif des éléments hors forfait -
        <?php echo (int) $nbJustificatifs ?> justificatifs reçus</div>
    <div class="table-responsive">
        <table class="table table-bordered mb-0">
            <tr>
                <th class="date">Date</th>
                <th class="libelle">Libellé</th>
                <th class="montant">Montant</th>
            </tr>
            <?php
            foreach ($lesFraisHorsForfait as $unFraisHorsForfait) {
                $date = $unFraisHorsForfait['date'];
                $libelleBrut = (string) $unFraisHorsForfait['libelle'];
                $estRefuse = Utilitaires::estFraisRefuse($libelleBrut);
                $montant = (float) $unFraisHorsForfait['montant']; ?>
                <tr class="<?php echo $estRefuse ? 'table-secondary text-muted' : '' ?>">
                    <td><?php echo htmlspecialchars($date) ?></td>
                    <td>
                        <?php echo htmlspecialchars($libelleBrut) ?>
                        <?php if ($estRefuse) { ?>
                            <span class="badge bg-danger ms-1">Refusé</span>
                        <?php } ?>
                    </td>
                    <td><?php echo number_format($montant, 2, ',', ' ') ?> €</td>
                </tr>
                <?php
            }
            ?>
        </table>
    </div>
</div>
