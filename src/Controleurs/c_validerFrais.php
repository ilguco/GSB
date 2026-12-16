<?php

/**
 * Gestion de la validation des fiches de frais par le comptable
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

$action = filter_input(INPUT_GET, 'action', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
$idVisiteur = filter_input(INPUT_POST, 'idVisiteur', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
$mois = filter_input(INPUT_POST, 'mois', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
$message = '';
$lesVisiteurs = $pdo->getLesVisiteurs();
$lesMois = $pdo->getLesMoisDisponiblesComptable();
$visiteurSelectionne = null;
foreach ($lesVisiteurs as $unVisiteur) {
    if ($unVisiteur['id'] === $idVisiteur) {
        $visiteurSelectionne = $unVisiteur;
        break;
    }
}
$actionsFiche = [
    'modifierForfait', 'refuserHorsForfait', 'reporterHorsForfait',
    'validerFiche', 'validerPaiement',
];

if (in_array($action, $actionsFiche, true)) {
    $fiche = $idVisiteur && $mois
        ? $pdo->getLesInfosFicheFrais($idVisiteur, $mois)
        : null;

    if (!$fiche) {
        Utilitaires::ajouterErreur('Pas de fiche de frais pour ce visiteur ce mois');
    } else {
        $actionAutorisee = false;
        if ($action === 'modifierForfait') {
            $actionAutorisee = in_array($fiche['idEtat'], ['CL', 'MP'], true);
        } elseif ($action === 'validerPaiement') {
            $actionAutorisee = $fiche['idEtat'] === 'MP';
        } else {
            $actionAutorisee = $fiche['idEtat'] === 'CL';
        }

        if (!$actionAutorisee) {
            Utilitaires::ajouterErreur('Cette action n’est pas possible pour l’état actuel de la fiche.');
        } else {
            switch ($action) {
            case 'modifierForfait':
                $lesFrais = filter_input(INPUT_POST, 'lesFrais', FILTER_DEFAULT, FILTER_FORCE_ARRAY);
                if (is_array($lesFrais) && Utilitaires::lesQteFraisValides($lesFrais)) {
                    $pdo->majFraisForfait($idVisiteur, $mois, $lesFrais);
                    if ($fiche['idEtat'] === 'MP') {
                        $pdo->majMontantValide($idVisiteur, $mois);
                    }
                    $message = 'Les frais forfaitisés ont été actualisés.';
                } else {
                    Utilitaires::ajouterErreur(
                        'Les quantités doivent être des nombres entiers positifs ou nuls.'
                    );
                }
                break;
            case 'refuserHorsForfait':
                $idFrais = filter_input(INPUT_POST, 'idFrais', FILTER_VALIDATE_INT);
                if ($idFrais && $pdo->refuserFraisHorsForfait($idFrais, $idVisiteur, $mois)) {
                    $message = 'Le frais hors forfait a été refusé.';
                } else {
                    Utilitaires::ajouterErreur('Ce frais est introuvable ou déjà refusé.');
                }
                break;
            case 'reporterHorsForfait':
                $idFrais = filter_input(INPUT_POST, 'idFrais', FILTER_VALIDATE_INT);
                if ($idFrais && $pdo->reporterFraisHorsForfait($idFrais, $idVisiteur, $mois)) {
                    $message = 'Le frais hors forfait a été reporté au mois suivant.';
                } else {
                    Utilitaires::ajouterErreur('Ce frais hors forfait est introuvable.');
                }
                break;
            case 'validerFiche':
                $pdo->majMontantValide($idVisiteur, $mois);
                $pdo->majEtatFicheFrais($idVisiteur, $mois, 'VA');
                $message = 'La fiche de frais est validée.';
                break;
            case 'validerPaiement':
                $pdo->majEtatFicheFrais($idVisiteur, $mois, 'RB');
                $message = 'Le paiement de la fiche a été validé.';
                break;
            }
        }
    }
}

$lesInfosFicheFrais = null;
$lesFraisForfait = [];
$lesFraisHorsForfait = [];
if ($idVisiteur && $mois) {
    $lesInfosFicheFrais = $pdo->getLesInfosFicheFrais($idVisiteur, $mois);
    if ($lesInfosFicheFrais) {
        $lesFraisForfait = $pdo->getLesFraisForfait($idVisiteur, $mois);
        $lesFraisHorsForfait = $pdo->getLesFraisHorsForfait($idVisiteur, $mois);
    } elseif (Utilitaires::nbErreurs() === 0) {
        Utilitaires::ajouterErreur('Pas de fiche de frais pour ce visiteur ce mois');
    }
}

if (Utilitaires::nbErreurs() !== 0) {
    include PATH_VIEWS . 'v_erreurs.php';
}

include PATH_VIEWS . 'v_validerFrais.php';
