<?php

/**
 * Vue Liste des frais au forfait (avec choix du type de véhicule - Tâche 6)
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
<div class="row">
    <h2>Renseigner ma fiche de frais du mois
        <?php echo htmlspecialchars($numMois . '-' . $numAnnee) ?>
    </h2>
    <h3>Eléments forfaitisés</h3>
    <div class="col-md-5">
        <form method="post"
              action="index.php?uc=gererFrais&action=validerMajFraisForfait"
              role="form">
            <fieldset>
                <?php if (!empty($lesTypesVehicules)) { ?>
                    <div class="mb-3">
                        <label for="idVehicule" class="form-label fw-bold">
                            Type de véhicule (indemnité kilométrique)
                        </label>
                        <select id="idVehicule" name="idVehicule" class="form-select">
                            <?php foreach ($lesTypesVehicules as $unVehicule) {
                                $codeVeh = $unVehicule['id'];
                                $selVeh = ($codeVeh === ($infosVisiteur['idVehicule'] ?? '4CVE')) ? 'selected' : '';
                                ?>
                                <option value="<?= htmlspecialchars($codeVeh) ?>" <?= $selVeh ?>>
                                    <?= htmlspecialchars($unVehicule['libelle']) ?>
                                    (<?= number_format((float) $unVehicule['montant'], 2, ',', ' ') ?> €/km)
                                </option>
                            <?php } ?>
                        </select>
                    </div>
                <?php } ?>
                <?php
                foreach ($lesFraisForfait as $unFrais) {
                    $idFrais = $unFrais['idfrais'];
                    $libelle = htmlspecialchars($unFrais['libelle']);
                    $quantite = $unFrais['quantite'];
                    $montantUnitaire = isset($unFrais['montant'])
                        ? ' (' . number_format((float) $unFrais['montant'], 2, ',', ' ') . ' €)'
                        : '';
                    ?>
                    <div class="mb-3">
                        <label for="idFrais_<?php echo htmlspecialchars($idFrais) ?>" class="form-label fw-bold">
                            <?php echo $libelle ?>
                            <small class="text-muted fw-normal"><?php echo htmlspecialchars($montantUnitaire) ?></small>
                        </label>
                        <input type="text" id="idFrais_<?php echo htmlspecialchars($idFrais) ?>"
                               name="lesFrais[<?php echo htmlspecialchars($idFrais) ?>]"
                               size="10" maxlength="5"
                               value="<?php echo htmlspecialchars((string) $quantite) ?>"
                               class="form-control">
                    </div>
                    <?php
                }
                ?>
                <button class="btn btn-success" type="submit">Ajouter</button>
                <button class="btn btn-danger" type="reset">Effacer</button>
            </fieldset>
        </form>
    </div>
</div>
