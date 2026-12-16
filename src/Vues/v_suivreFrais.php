<?php

/**
 * Vue Suivi du paiement des fiches de frais par le comptable (Tâche 2)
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
<h2>Suivre le paiement des fiches de frais</h2>

<?php if (empty($lesVisiteursSuivi)) { ?>
    <div class="alert alert-info" role="alert">
        Aucune fiche de frais validée ou mise en paiement n'est en attente.
    </div>
<?php } else { ?>
    <form action="index.php?uc=suivreFrais&action=afficherFiche" method="post" role="form">
        <div class="row">
            <div class="col-md-4">
                <div class="mb-3">
                    <label for="filtreSuivi" class="form-label fw-bold">Rechercher un visiteur : </label>
                    <input type="text" id="filtreSuivi" class="form-control mb-2"
                           placeholder="Saisir un nom..." autocomplete="off">
                    <label for="lstVisiteursSuivi" class="form-label fw-bold">Visiteur : </label>
                    <select id="lstVisiteursSuivi" name="lstVisiteurs" class="form-select">
                        <?php foreach ($lesVisiteursSuivi as $unVisiteur) {
                            $id = $unVisiteur['id'];
                            $selected = ($id == $visiteurASelectionner) ? 'selected' : '';
                            ?>
                            <option value="<?= htmlspecialchars($id) ?>" <?= $selected ?>>
                                <?= htmlspecialchars($unVisiteur['nom'] . ' ' . $unVisiteur['prenom']) ?>
                            </option>
                        <?php } ?>
                    </select>
                </div>
            </div>
            <div class="col-md-4">
                <div class="mb-3">
                    <label for="lstMoisSuivi" class="form-label fw-bold">Mois : </label>
                    <select id="lstMoisSuivi" name="lstMois" class="form-select">
                        <?php foreach ($lesMoisSuivi as $unMois) {
                            $codeM = $unMois['mois'];
                            $selected = ($codeM == $moisASelectionner) ? 'selected' : '';
                            ?>
                            <option value="<?= htmlspecialchars($codeM) ?>" <?= $selected ?>>
                                <?= htmlspecialchars($unMois['numMois'] . '/' . $unMois['numAnnee'] . ' (' . $unMois['libEtat'] . ')') ?>
                            </option>
                        <?php } ?>
                    </select>
                </div>
                <input id="ok" type="submit" value="Valider" class="btn btn-success" role="button">
                <input id="annuler" type="reset" value="Effacer" class="btn btn-danger" role="button">
            </div>
        </div>
    </form>
<?php } ?>

<?php if (is_array($lesInfosFicheFrais)) {
    $numAnnee = substr($leMois, 0, 4);
    $numMois = substr($leMois, 4, 2);
    $idEtatFiche = $lesInfosFicheFrais['idEtat'];
    $libEtatFiche = $lesInfosFicheFrais['libEtat'];
    $dateModifFr = Utilitaires::dateAnglaisVersFrancais($lesInfosFicheFrais['dateModif']);
    $montantValideFiche = (float) $lesInfosFicheFrais['montantValide'];
    $nbJustificatifsFiche = (int) $lesInfosFicheFrais['nbJustificatifs'];
    ?>
    <hr>
    <div class="card border-primary mb-4">
        <div class="card-header bg-primary text-white border-primary">
            Fiche de frais du mois <?= htmlspecialchars($numMois . '-' . $numAnnee) ?>
            — <?= htmlspecialchars(($infosVisiteur['prenom'] ?? '') . ' ' . ($infosVisiteur['nom'] ?? '')) ?> :
        </div>
        <div class="card-body">
            <strong><u>Etat :</u></strong> <?= htmlspecialchars($libEtatFiche) ?>
            depuis le <?= htmlspecialchars($dateModifFr) ?> <br>
            <strong><u>Montant validé :</u></strong> <?= number_format($montantValideFiche, 2, ',', ' ') ?> € <br>
            <strong><u>Véhicule déclaré :</u></strong>
            <?= htmlspecialchars($infosVisiteur['libelleVehicule'] ?? 'Véhicule 4CV Essence') ?>
            (<?= number_format((float) ($infosVisiteur['tarifKm'] ?? 0.62), 2, ',', ' ') ?> €/km)
        </div>
    </div>

    <div class="card border-info-subtle mb-4">
        <div class="card-header bg-info-subtle text-info-emphasis border-info-subtle">Eléments forfaitisés</div>
        <div class="table-responsive">
            <table class="table table-bordered mb-0">
                <tr>
                    <?php foreach ($lesFraisForfait as $unFraisForfait) { ?>
                        <th><?= htmlspecialchars($unFraisForfait['libelle']) ?></th>
                    <?php } ?>
                </tr>
                <tr>
                    <?php foreach ($lesFraisForfait as $unFraisForfait) { ?>
                        <td class="qteForfait"><?= htmlspecialchars((string) $unFraisForfait['quantite']) ?></td>
                    <?php } ?>
                </tr>
            </table>
        </div>
    </div>

    <div class="card border-info-subtle mb-4">
        <div class="card-header bg-info-subtle text-info-emphasis border-info-subtle">
            Descriptif des éléments hors forfait - <?= $nbJustificatifsFiche ?> justificatifs reçus
        </div>
        <div class="table-responsive">
            <table class="table table-bordered mb-0">
                <tr>
                    <th class="date">Date</th>
                    <th class="libelle">Libellé</th>
                    <th class="montant">Montant</th>
                </tr>
                <?php if (empty($lesFraisHorsForfait)) { ?>
                    <tr>
                        <td colspan="3">Aucun élément hors forfait.</td>
                    </tr>
                <?php } else {
                    foreach ($lesFraisHorsForfait as $unFraisHorsForfait) {
                        $libHF = (string) $unFraisHorsForfait['libelle'];
                        $refuse = Utilitaires::estFraisRefuse($libHF);
                        ?>
                        <tr class="<?= $refuse ? 'table-secondary' : '' ?>">
                            <td><?= htmlspecialchars($unFraisHorsForfait['date']) ?></td>
                            <td><?= htmlspecialchars($libHF) ?></td>
                            <td><?= number_format((float) $unFraisHorsForfait['montant'], 2, ',', ' ') ?> €</td>
                        </tr>
                    <?php }
                } ?>
            </table>
        </div>
    </div>

    <?php if ($idEtatFiche === 'VA') { ?>
        <form method="post" action="index.php?uc=suivreFrais&action=mettreEnPaiement">
            <input type="hidden" name="idVisiteur" value="<?= htmlspecialchars($idVisiteur) ?>">
            <input type="hidden" name="mois" value="<?= htmlspecialchars($leMois) ?>">
            <button type="submit" class="btn btn-success"
                    onclick="return confirm('Confirmer la mise en paiement de cette fiche ?');">
                Mettre en paiement
            </button>
        </form>
    <?php } elseif ($idEtatFiche === 'MP') { ?>
        <form method="post" action="index.php?uc=suivreFrais&action=rembourserFiche">
            <input type="hidden" name="idVisiteur" value="<?= htmlspecialchars($idVisiteur) ?>">
            <input type="hidden" name="mois" value="<?= htmlspecialchars($leMois) ?>">
            <button type="submit" class="btn btn-success"
                    onclick="return confirm('Confirmer le remboursement de cette fiche ?');">
                Indiquer comme remboursée
            </button>
        </form>
    <?php } ?>
<?php } ?>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const moisParVisiteur = <?= json_encode($moisSuiviParVisiteur, JSON_UNESCAPED_UNICODE) ?>;
    const champFiltre = document.getElementById('filtreSuivi');
    const selectVisiteur = document.getElementById('lstVisiteursSuivi');
    const selectMois = document.getElementById('lstMoisSuivi');

    if (!selectVisiteur || !selectMois) {
        return;
    }

    const toutesOptions = Array.from(selectVisiteur.options).map(function (opt) {
        return { value: opt.value, text: opt.text };
    });
    const visiteurInitial = selectVisiteur.value;
    const moisInitial = selectMois.value;

    function majMoisSuivi(idVisiteur) {
        const liste = moisParVisiteur[idVisiteur] || [];
        selectMois.innerHTML = '';
        liste.forEach(function (item) {
            const opt = document.createElement('option');
            opt.value = item.mois;
            opt.textContent = item.numMois + '/' + item.numAnnee + ' (' + item.libEtat + ')';
            selectMois.appendChild(opt);
        });
    }

    selectVisiteur.addEventListener('change', function () {
        majMoisSuivi(selectVisiteur.value);
    });

    if (champFiltre) {
        champFiltre.addEventListener('input', function () {
            const recherche = champFiltre.value.trim().toLowerCase();
            const ancienVisiteur = selectVisiteur.value;
            selectVisiteur.innerHTML = '';

            toutesOptions.forEach(function (item) {
                if (recherche === '' || item.text.toLowerCase().indexOf(recherche) !== -1) {
                    const option = document.createElement('option');
                    option.value = item.value;
                    option.textContent = item.text;
                    if (item.value === ancienVisiteur) {
                        option.selected = true;
                    }
                    selectVisiteur.appendChild(option);
                }
            });

            if (selectVisiteur.value !== ancienVisiteur) {
                majMoisSuivi(selectVisiteur.value);
            }
        });
    }

    if (selectVisiteur.form) {
        selectVisiteur.form.addEventListener('reset', function () {
            setTimeout(function () {
                selectVisiteur.innerHTML = '';
                toutesOptions.forEach(function (item) {
                    const option = document.createElement('option');
                    option.value = item.value;
                    option.textContent = item.text;
                    option.selected = (item.value === visiteurInitial);
                    selectVisiteur.appendChild(option);
                });
                majMoisSuivi(visiteurInitial);
                if (moisInitial) {
                    selectMois.value = moisInitial;
                }
            }, 0);
        });
    }
});
</script>
