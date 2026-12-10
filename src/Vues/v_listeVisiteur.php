<?php

/**
 * Vue Liste des mois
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
 * @link      https://getbootstrap.com/docs/3.3/ Documentation Bootstrap v3
 */

?>
<h2>Sélectionner un visiteur</h2>
<div class="row">
    <div class="col-md-4">
        <form action="index.php?uc=validationFrais&action=selectionnerMois" 
              method="post" role="form">
            <div class="mb-3">
                <label for="lstVisiteurs" class="form-label">Visiteur : </label>
                <select id="lstVisiteurs" name="lstVisiteurs" class="form-select">
                <?php
                    foreach ($lesVisiteurs as $unVisiteur) {
                        $id = $unVisiteur['id'];
                        $nom = $unVisiteur['nom'];
                        $prenom = $unVisiteur['prenom'];
                        if ($id == $visiteurASelectionner) {
                            ?>
                            <option selected value="<?php echo $id ?>">
                                <?php echo $nom . ' ' . $prenom ?> </option>
                            <?php
                        }else{
                            ?>
                            <option value="<?php echo $id ?>">
                                <?php echo $nom . ' ' . $prenom ?> </option>
                            <?php
                        }
                    }
                ?>
                </select>               
            </div>
            <input id="ok" type="submit" value="Selectionner" class="btn btn-success">
        </form>
    </div>
    