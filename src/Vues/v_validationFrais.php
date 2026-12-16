<?php

/**
 * Vue Validation d'une fiche de frais par le comptable (Tâches 1, 4 et 6)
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

$estModifiable = ($idEtat === 'CL');
?>
<hr>
<h2>Valider la fiche de frais <?= htmlspecialchars($numMois . '-' . $numAnnee) ?></h2>

<?php if (!$estModifiable) { ?>
    <div class="alert alert-info" role="alert">
        État de la fiche : <strong><?= htmlspecialchars($libEtat) ?></strong>
        (modifiée le <?= htmlspecialchars($dateModif) ?>
        <?php if ((float) $montantValide > 0) { ?>
            — Montant validé : <?= number_format((float) $montantValide, 2, ',', ' ') ?> €
        <?php } ?>).
        Seules les fiches clôturées peuvent être modifiées.
    </div>
<?php } ?>

<div class="row">
    <h3>Eléments forfaitisés</h3>
    <div class="col-md-4">
        <form method="post" action="index.php?uc=validationFrais&action=majFraisForfait" role="form">
            <input type="hidden" name="lstVisiteurs" value="<?= htmlspecialchars($visiteurASelectionner) ?>">
            <input type="hidden" name="lstMois" value="<?= htmlspecialchars($moisASelectionner) ?>">
            <fieldset <?= $estModifiable ? '' : 'disabled' ?>>
                <div class="mb-3">
                    <label for="idVehicule" class="form-label fw-bold">Type de véhicule</label>
                    <select id="idVehicule" name="idVehicule" class="form-select">
                        <?php foreach ($lesTypesVehicules as $unTypeVehicule) {
                            $codeVeh = $unTypeVehicule['id'];
                            $selectedVeh = ($codeVeh === ($infosVisiteur['idVehicule'] ?? '4CVE')) ? 'selected' : '';
                            ?>
                            <option value="<?= htmlspecialchars($codeVeh) ?>" <?= $selectedVeh ?>>
                                <?= htmlspecialchars($unTypeVehicule['libelle']) ?>
                                (<?= number_format((float) $unTypeVehicule['montant'], 2, ',', ' ') ?> €/km)
                            </option>
                        <?php } ?>
                    </select>
                </div>
                <?php foreach ($lesFraisForfait as $unFrais) {
                    $idFrais = $unFrais['idfrais'];
                    $libelle = $unFrais['libelle'];
                    $quantite = (int) $unFrais['quantite'];
                    ?>
                    <div class="mb-3">
                        <label for="frais_<?= htmlspecialchars($idFrais) ?>" class="form-label fw-bold">
                            <?= htmlspecialchars($libelle) ?>
                        </label>
                        <input type="text"
                               id="frais_<?= htmlspecialchars($idFrais) ?>"
                               name="lesFrais[<?= htmlspecialchars($idFrais) ?>]"
                               size="10" maxlength="5"
                               value="<?= htmlspecialchars((string) $quantite) ?>"
                               class="form-control">
                    </div>
                <?php } ?>
                <?php if ($estModifiable) { ?>
                    <button class="btn btn-success" type="submit">Corriger</button>
                    <button class="btn btn-danger" type="reset">Réinitialiser</button>
                <?php } ?>
            </fieldset>
        </form>
    </div>
</div>

<hr>
<div class="row">
    <div class="col-12">
        <div class="card border-info-subtle mb-4">
            <div class="card-header bg-info-subtle text-info-emphasis border-info-subtle">
                Descriptif des éléments hors forfait
            </div>
            <div class="table-responsive">
                <table class="table table-bordered mb-0">
                    <thead>
                        <tr>
                            <th class="date">Date</th>
                            <th class="libelle">Libellé</th>
                            <th class="montant">Montant</th>
                            <?php if ($estModifiable) { ?>
                                <th class="action">&nbsp;</th>
                            <?php } ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($lesFraisHorsForfait)) { ?>
                            <tr>
                                <td colspan="<?= $estModifiable ? 4 : 3 ?>">Aucun frais hors forfait pour ce mois.</td>
                            </tr>
                        <?php } else {
                            foreach ($lesFraisHorsForfait as $unFraisHorsForfait) {
                                $idHF = (int) $unFraisHorsForfait['id'];
                                $dateHF = $unFraisHorsForfait['date'];
                                $libelleHF = (string) $unFraisHorsForfait['libelle'];
                                $montantHF = (float) $unFraisHorsForfait['montant'];
                                $estRefuse = Utilitaires::estFraisRefuse($libelleHF);
                                ?>
                                <tr class="<?= $estRefuse ? 'table-secondary' : '' ?>">
                                    <?php if ($estModifiable) { ?>
                                        <form method="post" action="index.php?uc=validationFrais&action=majFraisHorsForfait">
                                            <input type="hidden" name="lstVisiteurs" value="<?= htmlspecialchars($visiteurASelectionner) ?>">
                                            <input type="hidden" name="lstMois" value="<?= htmlspecialchars($moisASelectionner) ?>">
                                            <input type="hidden" name="idFrais" value="<?= $idHF ?>">
                                            <td>
                                                <input type="text" name="dateFrais" class="form-control"
                                                       value="<?= htmlspecialchars($dateHF) ?>" maxlength="10">
                                            </td>
                                            <td>
                                                <input type="text" name="libelle" class="form-control"
                                                       value="<?= htmlspecialchars($libelleHF) ?>" maxlength="100">
                                            </td>
                                            <td>
                                                <input type="text" name="montant" class="form-control"
                                                       value="<?= htmlspecialchars(number_format($montantHF, 2, '.', '')) ?>" maxlength="10">
                                            </td>
                                            <td>
                                                <button type="submit" class="btn btn-success btn-sm">Corriger</button>
                                                <button type="reset" class="btn btn-danger btn-sm">Réinitialiser</button>
                                                <?php if (!$estRefuse) { ?>
                                                    <button type="submit"
                                                            formaction="index.php?uc=validationFrais&action=refuserFraisHorsForfait"
                                                            onclick="return confirm('Voulez-vous vraiment refuser ce frais ?');"
                                                            class="btn btn-warning btn-sm">
                                                        Refuser
                                                    </button>
                                                <?php } ?>
                                                <button type="submit"
                                                        formaction="index.php?uc=validationFrais&action=reporterFraisHorsForfait"
                                                        onclick="return confirm('Voulez-vous reporter ce frais au mois suivant ?');"
                                                        class="btn btn-primary btn-sm">
                                                    Reporter
                                                </button>
                                            </td>
                                        </form>
                                    <?php } else { ?>
                                        <td><?= htmlspecialchars($dateHF) ?></td>
                                        <td><?= htmlspecialchars($libelleHF) ?></td>
                                        <td><?= number_format($montantHF, 2, ',', ' ') ?> €</td>
                                    <?php } ?>
                                </tr>
                            <?php }
                        } ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-4">
        <form method="post" action="index.php?uc=validationFrais&action=validerFiche" role="form">
            <input type="hidden" name="lstVisiteurs" value="<?= htmlspecialchars($visiteurASelectionner) ?>">
            <input type="hidden" name="lstMois" value="<?= htmlspecialchars($moisASelectionner) ?>">
            <div class="mb-3">
                <label for="nbJustificatifs" class="form-label fw-bold">Nombre de justificatifs : </label>
                <input type="number" id="nbJustificatifs" name="nbJustificatifs" min="0" max="999"
                       value="<?= $nbJustificatifs ?>" class="form-control"
                       <?= $estModifiable ? '' : 'disabled' ?>>
            </div>
            <?php if ($estModifiable) { ?>
                <button type="submit" class="btn btn-success"
                        onclick="return confirm('Voulez-vous valider cette fiche de frais ?');">
                    Valider
                </button>
                <button type="reset" class="btn btn-danger">Réinitialiser</button>
            <?php } ?>
        </form>
    </div>
</div>
