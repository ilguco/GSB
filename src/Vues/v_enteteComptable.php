<?php

/**
 * Vue Entête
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
 * @link      https://getbootstrap.com/docs/5.3/ Documentation Bootstrap v5.3
 */

?>
<!DOCTYPE html>
<html lang="fr">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <link href="./styles/bootstrap/bootstrap.css" rel="stylesheet">
        <link href="./styles/style.css" rel="stylesheet">
    </head>
    <body<?php if ($estConnecte) { ?> class="app-body"<?php } ?>>
        <?php
        $uc = filter_input(INPUT_GET, 'uc', FILTER_SANITIZE_FULL_SPECIAL_CHARS);

        if ($estConnecte) {
            $navigation = [
                [
                    'uc' => 'accueil',
                    'href' => 'index.php',
                    'icon' => 'glyphicon-home',
                    'label' => 'Accueil',
                ],
                [
                    'uc' => 'gererFrais',
                    'href' => 'index.php?uc=gererFrais&action=saisirFrais',
                    'icon' => 'glyphicon-pencil',
                    'label' => 'Valider les fiches de frais',
                ],
                [
                    'uc' => 'etatFrais',
                    'href' => 'index.php?uc=etatFrais&action=selectionnerMois',
                    'icon' => 'glyphicon-list-alt',
                    'label' => 'Suivre le paiement des fiches de frais',
                ],
                [
                    'uc' => 'deconnexion',
                    'href' => 'index.php?uc=deconnexion&action=demandeDeconnexion',
                    'icon' => 'glyphicon-log-out',
                    'label' => 'Déconnexion',
                ],
            ];
            ?>
        <div class="app-layout">
            <aside class="app-sidebar d-flex flex-column flex-shrink-0 p-3 bg-body-tertiary"
                   aria-label="Navigation principale">
                <a href="index.php"
                   class="d-flex align-items-center mb-3 text-decoration-none link-body-emphasis">
                    <img src="./images/logo.jpg" class="app-sidebar-logo me-2"
                         alt="" width="48" height="48">
                    <span class="fs-5 fw-semibold">Galaxy-Swiss Bourdin</span>
                </a>
                <hr>
                <nav aria-label="Menu principal">
                    <ul class="nav nav-pills flex-column mb-0">
                        <?php foreach ($navigation as $item) {
                            $actif = $uc === $item['uc'] || ($item['uc'] === 'accueil' && empty($uc));
                            ?>
                        <li class="nav-item">
                            <a href="<?= htmlspecialchars($item['href'], ENT_QUOTES, 'UTF-8') ?>"
                               class="nav-link<?= $actif ? ' active' : ' link-body-emphasis' ?>"
                               <?= $actif ? 'aria-current="page"' : '' ?>>
                                <span class="glyphicon <?= htmlspecialchars($item['icon'], ENT_QUOTES, 'UTF-8') ?> me-2"
                                      aria-hidden="true"></span>
                                <?= htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8') ?>
                            </a>
                        </li>
                        <?php } ?>
                    </ul>
                </nav>
            </aside>
            <div class="app-content">
                <main class="app-main container-fluid p-3 p-lg-4">
            </div>
        <?php } else { ?>
            <div class="container">
                <h1>
                    <img src="./images/logo.jpg"
                         class="img-fluid d-block mx-auto"
                         alt="Laboratoire Galaxy-Swiss Bourdin"
                         title="Laboratoire Galaxy-Swiss Bourdin">
                </h1>
        <?php } ?>
            </div>
        </div>
    </body>
            
