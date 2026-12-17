<?php

/**
 * Affichage du suivi des paiements des fiches de frais
 *
 * PHP Version 8
 *
 * @category  PPE
 * @package   GSB
 * @author    Réseau CERTA <contact@reseaucerta.org>
 * @copyright 2026 Réseau CERTA
 * @license   Réseau CERTA
 */

use Outils\Utilitaires;

$action = filter_input(INPUT_GET, 'action', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
$idVisiteur = filter_input(INPUT_POST, 'idVisiteur', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
$mois = filter_input(INPUT_POST, 'mois', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
$message = '';
$erreur = '';
$lesMois = $pdo->getLesMoisDisponiblesComptable();
$lesFiches = [];
$visiteurSelectionne = null;
$ficheSelectionnee = null;
$lesFraisForfait = [];
$lesFraisHorsForfait = [];

if ($action === 'modifierForfait') {
    $fiche = $idVisiteur && $mois
        ? $pdo->getLesInfosFicheFrais($idVisiteur, $mois)
        : null;
    $lesFrais = filter_input(INPUT_POST, 'lesFrais', FILTER_DEFAULT, FILTER_FORCE_ARRAY);

    if (!$fiche || !in_array($fiche['idEtat'], ['VA', 'MP'], true)) {
        $erreur = 'Cette fiche ne permet plus de modifier les frais forfaitisés.';
    } elseif (is_array($lesFrais) && Utilitaires::lesQteFraisValides($lesFrais)) {
        $pdo->majFraisForfait($idVisiteur, $mois, $lesFrais);
        $pdo->majMontantValide($idVisiteur, $mois);
        $message = 'Les frais forfaitisés ont été actualisés.';
    } else {
        $erreur = 'Les quantités doivent être des nombres entiers positifs ou nuls.';
    }
}

if (in_array($action, ['mettreEnPaiement', 'confirmerPaiement'], true)) {
    $fiche = $idVisiteur && $mois
        ? $pdo->getLesInfosFicheFrais($idVisiteur, $mois)
        : null;

    if ($action === 'mettreEnPaiement' && $fiche && $fiche['idEtat'] === 'VA') {
        $pdo->majEtatFicheFrais($idVisiteur, $mois, 'MP');
        $message = 'La fiche est mise en paiement.';
    } elseif ($action === 'confirmerPaiement' && $fiche
        && in_array($fiche['idEtat'], ['VA', 'MP'], true)) {
        $pdo->majEtatFicheFrais($idVisiteur, $mois, 'RB');
        $message = 'Le paiement effectué a été confirmé.';
    } else {
        $erreur = 'Cette fiche ne peut pas être mise à jour pour le paiement.';
    }
}

if ($mois !== null && $mois !== '') {
    $lesFiches = $pdo->getLesFichesPaiementComptable($mois);
}

if (in_array($action, ['afficherFiche', 'modifierForfait', 'mettreEnPaiement', 'confirmerPaiement'], true)
    && $idVisiteur && $mois) {
    $ficheSelectionnee = $pdo->getLesInfosFicheFrais($idVisiteur, $mois);

    if ($ficheSelectionnee && in_array($ficheSelectionnee['idEtat'], ['VA', 'MP', 'RB'], true)) {
        foreach ($lesFiches as $uneFiche) {
            if ($uneFiche['idvisiteur'] === $idVisiteur) {
                $visiteurSelectionne = $uneFiche;
                break;
            }
        }
        $lesFraisForfait = $pdo->getLesFraisForfait($idVisiteur, $mois);
        $lesFraisHorsForfait = $pdo->getLesFraisHorsForfait($idVisiteur, $mois);
    } else {
        $ficheSelectionnee = null;
        if ($erreur === '') {
            $erreur = 'Pas de fiche de frais disponible pour ce visiteur ce mois.';
        }
    }
}

include PATH_VIEWS . 'v_suivrePaiements.php';
