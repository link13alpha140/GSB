<?php

/**
 * Vue Validation détaillée d'une fiche de frais par le comptable (Tâches 1, 4 et 6)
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
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
    <h3 class="text-primary mb-0">
        Valider la fiche de frais <?= htmlspecialchars($numMois . '/' . $numAnnee) ?>
        — <?= htmlspecialchars(($infosVisiteur['prenom'] ?? '') . ' ' . ($infosVisiteur['nom'] ?? '')) ?>
    </h3>
    <span class="badge <?= $estModifiable ? 'bg-primary' : 'bg-secondary' ?> fs-6">
        État : <?= htmlspecialchars($libEtat) ?> (modifiée le <?= htmlspecialchars($dateModif) ?>)
    </span>
</div>

<?php if (!$estModifiable) { ?>
    <div class="alert alert-warning" role="alert">
        Cette fiche est actuellement à l'état <strong>« <?= htmlspecialchars($libEtat) ?> »</strong>
        <?php if ((float) $montantValide > 0) { ?>
            (Montant validé : <strong><?= number_format((float) $montantValide, 2, ',', ' ') ?> €</strong>)
        <?php } ?>.
        Seules les fiches à l'état <strong>« Saisie clôturée »</strong> peuvent être modifiées et validées ici.
        <?php if (in_array($idEtat, ['VA', 'MP'], true)) { ?>
            <a href="index.php?uc=suivreFrais&action=afficherFiche&idVisiteur=<?= urlencode($visiteurASelectionner) ?>&mois=<?= urlencode($moisASelectionner) ?>"
               class="alert-link ms-2">Aller au suivi du paiement &rarr;</a>
        <?php } ?>
    </div>
<?php } ?>

<div class="row mb-4">
    <div class="col-md-5">
        <div class="card border-primary h-100">
            <div class="card-header bg-primary text-white border-primary">
                Eléments forfaitisés
            </div>
            <div class="card-body">
                <form method="post" action="index.php?uc=validationFrais&action=majFraisForfait">
                    <input type="hidden" name="lstVisiteurs" value="<?= htmlspecialchars($visiteurASelectionner) ?>">
                    <input type="hidden" name="lstMois" value="<?= htmlspecialchars($moisASelectionner) ?>">
                    <fieldset <?= $estModifiable ? '' : 'disabled' ?>>
                        <div class="mb-3">
                            <label for="idVehicule" class="form-label fw-bold">
                                Puissance du véhicule (barème kilométrique) :
                            </label>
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
                        <hr>
                        <?php foreach ($lesFraisForfait as $unFrais) {
                            $idFrais = $unFrais['idfrais'];
                            $libelle = $unFrais['libelle'];
                            $quantite = (int) $unFrais['quantite'];
                            $tarifUnitaire = (float) $unFrais['montant'];
                            ?>
                            <div class="mb-3">
                                <label for="frais_<?= htmlspecialchars($idFrais) ?>" class="form-label fw-bold">
                                    <?= htmlspecialchars($libelle) ?>
                                    <small class="text-muted fw-normal">
                                        (<?= number_format($tarifUnitaire, 2, ',', ' ') ?> €)
                                    </small>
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
                            <div class="d-flex gap-2">
                                <button class="btn btn-success" type="submit">Corriger</button>
                                <button class="btn btn-secondary" type="reset">Réinitialiser</button>
                            </div>
                        <?php } ?>
                    </fieldset>
                </form>
            </div>
        </div>
    </div>

    <div class="col-md-7 mt-4 mt-md-0">
        <div class="card border-primary mb-4">
            <div class="card-header bg-primary text-white border-primary">
                Descriptif des éléments hors forfait
            </div>
            <div class="table-responsive">
                <table class="table table-bordered align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 18%;">Date</th>
                            <th>Libellé</th>
                            <th style="width: 18%;">Montant (€)</th>
                            <?php if ($estModifiable) { ?>
                                <th style="width: 30%;">Actions</th>
                            <?php } ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($lesFraisHorsForfait)) { ?>
                            <tr>
                                <td colspan="<?= $estModifiable ? 4 : 3 ?>" class="text-center text-muted py-3">
                                    Aucun frais hors forfait pour ce mois.
                                </td>
                            </tr>
                        <?php } else {
                            foreach ($lesFraisHorsForfait as $unFraisHorsForfait) {
                                $idHF = (int) $unFraisHorsForfait['id'];
                                $dateHF = $unFraisHorsForfait['date'];
                                $libelleHF = (string) $unFraisHorsForfait['libelle'];
                                $montantHF = (float) $unFraisHorsForfait['montant'];
                                $estRefuse = Utilitaires::estFraisRefuse($libelleHF);
                                ?>
                                <tr class="<?= $estRefuse ? 'table-secondary text-muted' : '' ?>">
                                    <?php if ($estModifiable) { ?>
                                        <form method="post" action="index.php?uc=validationFrais&action=majFraisHorsForfait">
                                            <input type="hidden" name="lstVisiteurs" value="<?= htmlspecialchars($visiteurASelectionner) ?>">
                                            <input type="hidden" name="lstMois" value="<?= htmlspecialchars($moisASelectionner) ?>">
                                            <input type="hidden" name="idFrais" value="<?= $idHF ?>">
                                            <td>
                                                <input type="text" name="dateFrais" class="form-control form-control-sm"
                                                       value="<?= htmlspecialchars($dateHF) ?>" maxlength="10">
                                            </td>
                                            <td>
                                                <input type="text" name="libelle" class="form-control form-control-sm"
                                                       value="<?= htmlspecialchars($libelleHF) ?>" maxlength="100">
                                            </td>
                                            <td>
                                                <input type="text" name="montant" class="form-control form-control-sm"
                                                       value="<?= htmlspecialchars(number_format($montantHF, 2, '.', '')) ?>" maxlength="10">
                                            </td>
                                            <td>
                                                <div class="d-flex flex-wrap gap-1">
                                                    <button type="submit" class="btn btn-success btn-sm">Corriger</button>
                                                    <button type="reset" class="btn btn-secondary btn-sm">Réinitialiser</button>
                                                    <?php if (!$estRefuse) { ?>
                                                        <button type="submit"
                                                                formaction="index.php?uc=validationFrais&action=refuserFraisHorsForfait"
                                                                onclick="return confirm('Voulez-vous refuser ce frais hors forfait (ajout de REFUSE : en début de libellé) ?');"
                                                                class="btn btn-danger btn-sm">
                                                            Refuser
                                                        </button>
                                                    <?php } else { ?>
                                                        <span class="badge bg-danger align-self-center">Refusé</span>
                                                    <?php } ?>
                                                    <button type="submit"
                                                            formaction="index.php?uc=validationFrais&action=reporterFraisHorsForfait"
                                                            onclick="return confirm('Reporter ce frais hors forfait sur la fiche du mois suivant ?');"
                                                            class="btn btn-warning btn-sm text-white">
                                                        Reporter
                                                    </button>
                                                </div>
                                            </td>
                                        </form>
                                    <?php } else { ?>
                                        <td><?= htmlspecialchars($dateHF) ?></td>
                                        <td>
                                            <?= htmlspecialchars($libelleHF) ?>
                                            <?php if ($estRefuse) { ?>
                                                <span class="badge bg-danger ms-1">Non pris en compte</span>
                                            <?php } ?>
                                        </td>
                                        <td><?= number_format($montantHF, 2, ',', ' ') ?> €</td>
                                    <?php } ?>
                                </tr>
                            <?php }
                        } ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card border-primary">
            <div class="card-body">
                <form method="post" action="index.php?uc=validationFrais&action=validerFiche">
                    <input type="hidden" name="lstVisiteurs" value="<?= htmlspecialchars($visiteurASelectionner) ?>">
                    <input type="hidden" name="lstMois" value="<?= htmlspecialchars($moisASelectionner) ?>">
                    <div class="row align-items-end g-3">
                        <div class="col-sm-5">
                            <label for="nbJustificatifs" class="form-label fw-bold">Nombre de justificatifs :</label>
                            <input type="number" id="nbJustificatifs" name="nbJustificatifs" min="0" max="999"
                                   value="<?= $nbJustificatifs ?>" class="form-control"
                                   <?= $estModifiable ? '' : 'disabled' ?>>
                        </div>
                        <div class="col-sm-7">
                            <div class="p-2 bg-body-tertiary rounded border">
                                <small class="text-muted d-block">Montant total calculé (hors frais refusés) :</small>
                                <strong class="fs-5 text-primary">
                                    <?= number_format($montantEstime, 2, ',', ' ') ?> €
                                </strong>
                            </div>
                        </div>
                    </div>
                    <?php if ($estModifiable) { ?>
                        <div class="mt-3 d-flex gap-2">
                            <button type="submit" class="btn btn-success"
                                    onclick="return confirm('Confirmez-vous la validation définitive de cette fiche de frais ?');">
                                <span class="bi bi-check-circle-fill me-1"></span>Valider la fiche
                            </button>
                            <button type="reset" class="btn btn-secondary">Réinitialiser</button>
                        </div>
                    <?php } ?>
                </form>
            </div>
        </div>
    </div>
</div>
