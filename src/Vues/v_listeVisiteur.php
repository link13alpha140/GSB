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
<h2>Valider une fiche de frais</h2>
<form action="index.php?uc=validationFrais&action=afficherFiche" method="post" role="form">
    <div class="row">
        <div class="col-md-4">
            <div class="mb-3">
                <label for="filtreVisiteur" class="form-label fw-bold">Rechercher un visiteur : </label>
                <input type="text" id="filtreVisiteur" class="form-control mb-2"
                       placeholder="Saisir un nom..." autocomplete="off">
                <label for="lstVisiteurs" class="form-label fw-bold">Choisir le visiteur : </label>
                <select id="lstVisiteurs" name="lstVisiteurs" class="form-select">
                    <?php foreach ($lesVisiteurs as $unVisiteur) {
                        $id = $unVisiteur['id'];
                        $nom = $unVisiteur['nom'];
                        $prenom = $unVisiteur['prenom'];
                        $selected = ($id == $visiteurASelectionner) ? 'selected' : '';
                        ?>
                        <option value="<?= htmlspecialchars($id) ?>" <?= $selected ?>>
                            <?= htmlspecialchars($nom . ' ' . $prenom) ?>
                        </option>
                    <?php } ?>
                </select>
            </div>
        </div>
        <div class="col-md-4">
            <div class="mb-3">
                <label for="lstMois" accesskey="n" class="form-label fw-bold">Mois : </label>
                <select id="lstMois" name="lstMois" class="form-select">
                    <?php if (empty($lesMois)) { ?>
                        <option value="">Aucune fiche disponible</option>
                    <?php } else {
                        foreach ($lesMois as $unMois) {
                            $mois = $unMois['mois'];
                            $libMois = $unMois['numMois'] . '/' . $unMois['numAnnee'];
                            $selected = ($mois == $moisASelectionner) ? 'selected' : '';
                            ?>
                            <option value="<?= htmlspecialchars($mois) ?>" <?= $selected ?>>
                                <?= htmlspecialchars($libMois) ?>
                            </option>
                        <?php }
                    } ?>
                </select>
            </div>
            <input id="ok" type="submit" value="Valider" class="btn btn-success" role="button">
            <input id="annuler" type="reset" value="Effacer" class="btn btn-danger" role="button">
        </div>
    </div>
</form>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const moisParVisiteur = <?= json_encode($moisParVisiteur, JSON_UNESCAPED_UNICODE) ?>;
    const champFiltre = document.getElementById('filtreVisiteur');
    const selectVisiteur = document.getElementById('lstVisiteurs');
    const selectMois = document.getElementById('lstMois');

    if (!selectVisiteur || !selectMois) {
        return;
    }

    const toutesLesOptions = Array.from(selectVisiteur.options).map(function (opt) {
        return { value: opt.value, text: opt.text };
    });
    const visiteurInitial = selectVisiteur.value;
    const moisInitial = selectMois.value;

    function majListeMois(idVisiteur) {
        const liste = moisParVisiteur[idVisiteur] || [];
        selectMois.innerHTML = '';

        if (liste.length === 0) {
            const optVide = document.createElement('option');
            optVide.value = '';
            optVide.textContent = 'Aucune fiche disponible';
            selectMois.appendChild(optVide);
            return;
        }

        let moisParDefaut = liste[0].mois;
        for (let i = 0; i < liste.length; i++) {
            if (liste[i].idEtat === 'CL') {
                moisParDefaut = liste[i].mois;
                break;
            }
        }

        liste.forEach(function (item) {
            const opt = document.createElement('option');
            opt.value = item.mois;
            opt.textContent = item.numMois + '/' + item.numAnnee;
            if (item.mois === moisParDefaut) {
                opt.selected = true;
            }
            selectMois.appendChild(opt);
        });
    }

    selectVisiteur.addEventListener('change', function () {
        majListeMois(selectVisiteur.value);
    });

    if (champFiltre) {
        champFiltre.addEventListener('input', function () {
            const recherche = champFiltre.value.trim().toLowerCase();
            const ancienVisiteur = selectVisiteur.value;
            selectVisiteur.innerHTML = '';

            toutesLesOptions.forEach(function (item) {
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
                majListeMois(selectVisiteur.value);
            }
        });
    }

    if (selectVisiteur.form) {
        selectVisiteur.form.addEventListener('reset', function () {
            setTimeout(function () {
                selectVisiteur.innerHTML = '';
                toutesLesOptions.forEach(function (item) {
                    const option = document.createElement('option');
                    option.value = item.value;
                    option.textContent = item.text;
                    option.selected = (item.value === visiteurInitial);
                    selectVisiteur.appendChild(option);
                });
                majListeMois(visiteurInitial);
                if (moisInitial) {
                    selectMois.value = moisInitial;
                }
            }, 0);
        });
    }
});
</script>
