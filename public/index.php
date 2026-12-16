<?php

/**
 * Index du projet GSB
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

use Modeles\PdoGsb;
use Outils\Utilitaires;

require '../vendor/autoload.php';
require '../config/define.php';

session_start();

$pdo = PdoGsb::getPdoGsb();
$estConnecte = Utilitaires::estConnecte();
$estConnecteComptable = Utilitaires::estConnecteComptable();

if ($estConnecteComptable) {
    $accueil = 'accueilComptable';
    $controleurAccueil = 'c_accueilComptable.php';
    $vueEntete = 'v_enteteComptable.php';
} else {
    $accueil = 'accueilVisiteur';
    $controleurAccueil = 'c_accueil.php';
    $vueEntete = 'v_entete.php';
}

$uc = filter_input(INPUT_GET, 'uc', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
$uc = empty($uc) || $uc === 'accueil' ? $accueil : $uc;
$pagesComptable = ['accueilComptable', 'validerFrais', 'suivrePaiements', 'deconnexion'];
$accesAutorise = $estConnecteComptable
    ? in_array($uc, $pagesComptable, true)
    : ($estConnecte
        ? $uc !== 'accueilComptable' && $uc !== 'validerFrais'
            && $uc !== 'suivrePaiements' && $uc !== 'connexion'
        : $uc === 'connexion');

if (!$accesAutorise) {
    $uc = $estConnecte || $estConnecteComptable ? $accueil : 'connexion';
}

require PATH_VIEWS . $vueEntete;

switch ($uc) {
    case 'connexion':
        include PATH_CTRLS . 'c_connexion.php';
        break;
    case 'accueilVisiteur':
        include PATH_CTRLS . 'c_accueil.php';
        break;
    case 'accueilComptable':
        include PATH_CTRLS . 'c_accueilComptable.php';
        break;
    case 'validerFrais':
        include PATH_CTRLS . 'c_validerFrais.php';
        break;
    case 'suivrePaiements':
        include PATH_CTRLS . 'c_suivrePaiements.php';
        break;
    case 'gererFrais':
        include PATH_CTRLS . 'c_gererFrais.php';
        break;
    case 'etatFrais':
        include PATH_CTRLS . 'c_etatFrais.php';
        break;
    case 'deconnexion':
        include PATH_CTRLS . 'c_deconnexion.php';
        break;
    default:
        include PATH_CTRLS . $controleurAccueil;
        break;
}
require PATH_VIEWS . 'v_pied.php';
