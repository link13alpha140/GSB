<?php

/**
 * Vue Sélection du visiteur et du mois pour la validation comptable (Tâche 1)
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
<h2>Validation des fiches de frais</h2>
<div class="card border-primary mb-4">
    <div class="card-header bg-primary text-white border-primary">
        <span class="bi bi-person-check-fill me-2"></span>Sélection du visiteur et du mois à contrôler
    </div>
    <div class="card-body">
        <form action="index.php?uc=validationFrais&action=afficherFiche" method="post" id="formChoixValidation">
            <div class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label for="filtreVisiteur" class="form-label fw-bold">Rechercher un nom :</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-search"></i></span>
                        <input type="text" id="filtreVisiteur" class="form-control"
                               placeholder="Taper un nom ou prénom..." autocomplete="off">
                    </div>
                </div>
                <div class="col-md-4">
                    <label for="lstVisiteurs" class="form-label fw-bold">Choisir le visiteur :</label>
                    <select id="lstVisiteurs" name="lstVisiteurs" class="form-select" required>
                        <?php foreach ($lesVisiteurs as $unVisiteur) {
                            $id = $unVisiteur['id'];
                            $nom = $unVisiteur['nom'];
                            $prenom = $unVisiteur['prenom'];
                            $selected = ($id === $visiteurASelectionner) ? 'selected' : '';
                            ?>
                            <option value="<?= htmlspecialchars($id) ?>" <?= $selected ?>>
                                <?= htmlspecialchars($nom . ' ' . $prenom) ?>
                            </option>
                        <?php } ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label for="lstMois" accesskey="n" class="form-label fw-bold">Mois :</label>
                    <select id="lstMois" name="lstMois" class="form-select" required>
                        <?php foreach ($lesMois as $unMois) {
                            $mois = $unMois['mois'];
                            $libMois = $unMois['numMois'] . '/' . $unMois['numAnnee'];
                            $selected = ($mois === $moisASelectionner) ? 'selected' : '';
                            ?>
                            <option value="<?= htmlspecialchars($mois) ?>" <?= $selected ?>>
                                <?= htmlspecialchars($libMois) ?>
                            </option>
                        <?php } ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <button id="ok" type="submit" class="btn btn-primary text-white w-100">
                        <span class="bi bi-eye-fill me-1"></span>Afficher
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const champFiltre = document.getElementById('filtreVisiteur');
    const selectVisiteur = document.getElementById('lstVisiteurs');
    if (!champFiltre || !selectVisiteur) {
        return;
    }
    const toutesLesOptions = Array.from(selectVisiteur.options).map(function (opt) {
        return { value: opt.value, text: opt.text };
    });

    champFiltre.addEventListener('input', function () {
        const recherche = champFiltre.value.trim().toLowerCase();
        const valeurActuelle = selectVisiteur.value;
        selectVisiteur.innerHTML = '';

        toutesLesOptions.forEach(function (item) {
            if (recherche === '' || item.text.toLowerCase().indexOf(recherche) !== -1) {
                const option = document.createElement('option');
                option.value = item.value;
                option.textContent = item.text;
                if (item.value === valeurActuelle) {
                    option.selected = true;
                }
                selectVisiteur.appendChild(option);
            }
        });
    });
});
</script>
