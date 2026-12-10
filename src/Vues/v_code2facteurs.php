<?php

/**
 * Vue Authentification à deux facteurs (A2F)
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
<div class="alert alert-info" role="alert">
    Un email contenant un code à 4 chiffres vous a été envoyé, merci de le saisir ici...
</div>
<div class="row">
    <div class="col-md-6 offset-md-3">
        <div class="card mb-4">
            <div class="card-header">
                <h3 class="card-title h6 mb-0">Identification utilisateur - Authentification à deux facteurs (A2F)</h3>
            </div>
            <div class="card-body">
                <form role="form" method="post" action="index.php?uc=connexion&action=valideA2fConnexion">
                    <fieldset>
                        <div class="mb-3">
                            <div class="input-group">
                                <span class="input-group-text">
                                    <i class="bi bi-shield-lock-fill"></i>
                                </span>
                                <input class="form-control" placeholder="Code à 4 chiffres"
                                       name="code" type="text" maxlength="4" inputmode="numeric" required autofocus>
                            </div>
                        </div>
                        <input class="btn btn-lg btn-success w-100" type="submit" value="Valider le code">
                    </fieldset>
                </form>
            </div>
        </div>
    </div>
</div>
