<?php

/**
 * Vue Accueil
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
<div id="accueil">
    <h2>
        Gestion des frais<small> - Comptable : 
            <?= $_SESSION['prenom'] . ' ' . $_SESSION['nom'] ?></small>
    </h2>
</div>
<div class="row">
    <div class="col-md-12">
        <div class="card border-primary mb-3">
            <div class="card-header text-bg-primary">
                <h3 class="card-title">
                    <span class="glyphicon glyphicon-bookmark"></span>
                    Espace comptable
                </h3>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-12 col-md-12">
                        <a href="index.php?uc=validerFrais" class="btn btn-primary btn-lg">
                            <span class="glyphicon glyphicon-ok"></span>
                            <br>Valider une fiche de frais
                        </a>
                        <a href="index.php?uc=suivrePaiements"  class="btn btn-primary btn-lg">
                            <span class="glyphicon glyphicon-list"></span>
                            <br>Suivre les paiements
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
