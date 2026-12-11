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
<h2>Suivi du paiement des fiches de frais</h2>
<div class="card border-primary mb-4">
    <div class="card-header bg-primary text-white border-primary">
        <span class="bi bi-currency-euro me-2"></span>Sélection d'une fiche validée ou mise en paiement
    </div>
    <div class="card-body">
        <?php if (empty($lesFichesPaiement)) { ?>
            <div class="alert alert-info mb-0" role="alert">
                Aucune fiche de frais n'est actuellement en attente de mise en paiement ou de remboursement.
            </div>
        <?php } else { ?>
            <form action="index.php?uc=suivreFrais&action=afficherFiche" method="post">
                <div class="row g-3 align-items-end">
                    <div class="col-md-4">
                        <label for="filtreSuivi" class="form-label fw-bold">Filtrer rapidement :</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-search"></i></span>
                            <input type="text" id="filtreSuivi" class="form-control"
                                   placeholder="Nom, prénom, mois ou état..." autocomplete="off">
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label for="ficheCle" class="form-label fw-bold">Fiche de frais (Validée / Mise en paiement) :</label>
                        <select id="ficheCle" name="ficheCle" class="form-select" required>
                            <?php foreach ($lesFichesPaiement as $uneFiche) {
                                $cle = $uneFiche['idVisiteur'] . '|' . $uneFiche['mois'];
                                $periode = substr($uneFiche['mois'], 4, 2) . '/' . substr($uneFiche['mois'], 0, 4);
                                $montantOpt = number_format((float) $uneFiche['montantValide'], 2, ',', ' ');
                                $texteOption = $uneFiche['nom'] . ' ' . $uneFiche['prenom']
                                    . ' — ' . $periode
                                    . ' — [' . $uneFiche['libEtat'] . '] — '
                                    . $montantOpt . ' €';
                                $selected = ($cle === $cleSelectionnee) ? 'selected' : '';
                                ?>
                                <option value="<?= htmlspecialchars($cle) ?>" <?= $selected ?>>
                                    <?= htmlspecialchars($texteOption) ?>
                                </option>
                            <?php } ?>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-primary text-white w-100">
                            <span class="bi bi-eye-fill me-1"></span>Consulter
                        </button>
                    </div>
                </div>
            </form>
        <?php } ?>
    </div>
</div>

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
        <div class="card-header bg-primary text-white border-primary d-flex flex-wrap justify-content-between align-items-center">
            <span>
                Fiche de frais du mois <strong><?= htmlspecialchars($numMois . '/' . $numAnnee) ?></strong> —
                Visiteur : <strong><?= htmlspecialchars(($infosVisiteur['prenom'] ?? '') . ' ' . ($infosVisiteur['nom'] ?? '')) ?></strong>
            </span>
            <span class="badge bg-light text-dark">
                <?= htmlspecialchars($libEtatFiche) ?>
            </span>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-6">
                    <p class="mb-1">
                        <strong><u>État actuel :</u></strong> <?= htmlspecialchars($libEtatFiche) ?>
                        depuis le <?= htmlspecialchars($dateModifFr) ?>
                    </p>
                    <p class="mb-1">
                        <strong><u>Véhicule déclaré :</u></strong>
                        <?= htmlspecialchars($infosVisiteur['libelleVehicule'] ?? 'Véhicule 4CV Essence') ?>
                        (<?= number_format((float) ($infosVisiteur['tarifKm'] ?? 0.62), 2, ',', ' ') ?> €/km)
                    </p>
                </div>
                <div class="col-md-6 text-md-end">
                    <p class="mb-1">
                        <strong><u>Justificatifs reçus :</u></strong> <?= $nbJustificatifsFiche ?>
                    </p>
                    <p class="mb-0 fs-5">
                        <strong><u>Montant validé :</u></strong>
                        <span class="text-primary fw-bold">
                            <?= number_format($montantValideFiche, 2, ',', ' ') ?> €
                        </span>
                    </p>
                </div>
            </div>
        </div>
    </div>

    <div class="card border-info-subtle mb-4">
        <div class="card-header bg-info-subtle text-info-emphasis border-info-subtle">
            Eléments forfaitisés
        </div>
        <div class="table-responsive">
            <table class="table table-bordered mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Libellé</th>
                        <th>Quantité</th>
                        <th>Montant unitaire</th>
                        <th>Total</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($lesFraisForfait as $unFraisForfait) {
                        $qte = (int) $unFraisForfait['quantite'];
                        $pu = (float) $unFraisForfait['montant'];
                        $sousTotal = $qte * $pu;
                        ?>
                        <tr>
                            <td><?= htmlspecialchars($unFraisForfait['libelle']) ?></td>
                            <td><?= $qte ?></td>
                            <td><?= number_format($pu, 2, ',', ' ') ?> €</td>
                            <td><?= number_format($sousTotal, 2, ',', ' ') ?> €</td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card border-info-subtle mb-4">
        <div class="card-header bg-info-subtle text-info-emphasis border-info-subtle">
            Descriptif des éléments hors forfait — <?= $nbJustificatifsFiche ?> justificatif(s) reçu(s)
        </div>
        <div class="table-responsive">
            <table class="table table-bordered mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="date">Date</th>
                        <th class="libelle">Libellé</th>
                        <th class="montant">Montant</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($lesFraisHorsForfait)) { ?>
                        <tr>
                            <td colspan="3" class="text-center text-muted py-3">Aucun élément hors forfait.</td>
                        </tr>
                    <?php } else {
                        foreach ($lesFraisHorsForfait as $unFraisHorsForfait) {
                            $libHF = (string) $unFraisHorsForfait['libelle'];
                            $refuse = Utilitaires::estFraisRefuse($libHF);
                            ?>
                            <tr class="<?= $refuse ? 'table-secondary text-muted' : '' ?>">
                                <td><?= htmlspecialchars($unFraisHorsForfait['date']) ?></td>
                                <td>
                                    <?= htmlspecialchars($libHF) ?>
                                    <?php if ($refuse) { ?>
                                        <span class="badge bg-danger ms-2">Refusé (non remboursé)</span>
                                    <?php } ?>
                                </td>
                                <td><?= number_format((float) $unFraisHorsForfait['montant'], 2, ',', ' ') ?> €</td>
                            </tr>
                        <?php }
                    } ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="d-flex flex-wrap gap-3 mb-4">
        <?php if ($idEtatFiche === 'VA') { ?>
            <form method="post" action="index.php?uc=suivreFrais&action=mettreEnPaiement">
                <input type="hidden" name="idVisiteur" value="<?= htmlspecialchars($idVisiteur) ?>">
                <input type="hidden" name="mois" value="<?= htmlspecialchars($leMois) ?>">
                <button type="submit" class="btn btn-primary btn-lg text-white"
                        onclick="return confirm('Confirmez-vous la mise en paiement de cette fiche de frais ?');">
                    <span class="bi bi-send-check-fill me-2"></span>Mettre en paiement
                </button>
            </form>
        <?php } ?>

        <?php if ($idEtatFiche === 'MP') { ?>
            <form method="post" action="index.php?uc=suivreFrais&action=rembourserFiche">
                <input type="hidden" name="idVisiteur" value="<?= htmlspecialchars($idVisiteur) ?>">
                <input type="hidden" name="mois" value="<?= htmlspecialchars($leMois) ?>">
                <button type="submit" class="btn btn-success btn-lg"
                        onclick="return confirm('Confirmez-vous que le remboursement a été effectué ?');">
                    <span class="bi bi-check2-all me-2"></span>Confirmer le remboursement (Fiche payée)
                </button>
            </form>
        <?php } ?>
    </div>
<?php } ?>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const champFiltre = document.getElementById('filtreSuivi');
    const selectFiche = document.getElementById('ficheCle');
    if (!champFiltre || !selectFiche) {
        return;
    }
    const toutesOptions = Array.from(selectFiche.options).map(function (opt) {
        return { value: opt.value, text: opt.text };
    });

    champFiltre.addEventListener('input', function () {
        const recherche = champFiltre.value.trim().toLowerCase();
        const valeurCourante = selectFiche.value;
        selectFiche.innerHTML = '';
        toutesOptions.forEach(function (item) {
            if (recherche === '' || item.text.toLowerCase().indexOf(recherche) !== -1) {
                const option = document.createElement('option');
                option.value = item.value;
                option.textContent = item.text;
                if (item.value === valeurCourante) {
                    option.selected = true;
                }
                selectFiche.appendChild(option);
            }
        });
    });
});
</script>
