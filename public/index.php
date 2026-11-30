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
$role = $_SESSION['role'] ?? 'visiteur';

if ($role === 'comptable') {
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
$pagesComptable = ['accueilComptable', 'deconnexion'];
$accesAutorise = !$estConnecte
    ? $uc === 'connexion'
    : ($role === 'comptable'
        ? in_array($uc, $pagesComptable, true)
        : $uc !== 'accueilComptable' && $uc !== 'connexion');

if (!$accesAutorise) {
    $uc = $estConnecte ? $accueil : 'connexion';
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
