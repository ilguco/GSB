<?php

/**
 * Vue de validation des fiches de frais par le comptable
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

$libellesMois = [
    '01' => 'janvier', '02' => 'février', '03' => 'mars', '04' => 'avril',
    '05' => 'mai', '06' => 'juin', '07' => 'juillet', '08' => 'août',
    '09' => 'septembre', '10' => 'octobre', '11' => 'novembre', '12' => 'décembre',
];
?>
<h2>Valider une fiche de frais</h2>

<?php if ($message !== '') { ?>
<div class="alert alert-success" role="status">
    <?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?>
</div>
<?php } ?>

<form method="post" action="index.php?uc=validerFrais&action=afficherFiche" class="card card-body mb-4">
    <div class="row g-3 align-items-end">
        <div class="col-md-5">
            <label for="idVisiteur" class="form-label">Visiteur</label>
            <select name="idVisiteur" id="idVisiteur" class="form-select" required>
                <option value="">Choisir un visiteur</option>
                <?php foreach ($lesVisiteurs as $unVisiteur) { ?>
                <option value="<?= htmlspecialchars($unVisiteur['id'], ENT_QUOTES, 'UTF-8') ?>"
                    <?= $idVisiteur === $unVisiteur['id'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars(trim($unVisiteur['prenom'] . ' ' . $unVisiteur['nom']), ENT_QUOTES, 'UTF-8') ?>
                </option>
                <?php } ?>
            </select>
        </div>
        <div class="col-md-4">
            <label for="mois" class="form-label">Mois</label>
            <select name="mois" id="mois" class="form-select" required>
                <option value="">Choisir un mois</option>
                <?php foreach ($lesMois as $unMois) {
                    $annee = substr($unMois, 0, 4);
                    $numMois = substr($unMois, 4, 2);
                ?>
                <option value="<?= htmlspecialchars($unMois, ENT_QUOTES, 'UTF-8') ?>"
                    <?= $mois === $unMois ? 'selected' : '' ?>>
                    <?= htmlspecialchars(($libellesMois[$numMois] ?? $numMois) . ' ' . $annee, ENT_QUOTES, 'UTF-8') ?>
                </option>
                <?php } ?>
            </select>
        </div>
        <div class="col-md-3">
            <button type="submit" class="btn btn-primary">Afficher la fiche</button>
        </div>
    </div>
</form>

<?php if ($lesInfosFicheFrais) { ?>
<div class="card mb-4">
    <div class="card-header text-bg-primary">
        Fiche de <strong><?= htmlspecialchars(trim($visiteurSelectionne['prenom'] . ' ' . $visiteurSelectionne['nom']), ENT_QUOTES, 'UTF-8') ?></strong>
        - <?= htmlspecialchars(($libellesMois[substr($mois, 4, 2)] ?? substr($mois, 4, 2)) . ' ' . substr($mois, 0, 4), ENT_QUOTES, 'UTF-8') ?>
    </div>
    <div class="card-body">
        <p>État : <?= htmlspecialchars($lesInfosFicheFrais['libEtat'], ENT_QUOTES, 'UTF-8') ?></p>
        <?php if ($lesInfosFicheFrais['idEtat'] !== 'CL') { ?>
        <div class="alert alert-warning" role="status">
            Une fiche en mise en paiement peut encore être modifiée avant son remboursement.
        </div>
        <p>Montant validé : <?= htmlspecialchars((string) $lesInfosFicheFrais['montantValide'], ENT_QUOTES, 'UTF-8') ?> &euro;</p>
        <?php } ?>

        <h3>Frais forfaitisés</h3>
        <form method="post" action="index.php?uc=validerFrais&action=modifierForfait">
            <input type="hidden" name="idVisiteur" value="<?= htmlspecialchars($idVisiteur, ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="mois" value="<?= htmlspecialchars($mois, ENT_QUOTES, 'UTF-8') ?>">
            <div class="row">
                <?php foreach ($lesFraisForfait as $unFrais) { ?>
                <div class="col-md-4 mb-3">
                    <label class="form-label" for="frais-<?= htmlspecialchars($unFrais['idfrais'], ENT_QUOTES, 'UTF-8') ?>">
                        <?= htmlspecialchars($unFrais['libelle'], ENT_QUOTES, 'UTF-8') ?>
                        (<?= htmlspecialchars((string) $unFrais['montant'], ENT_QUOTES, 'UTF-8') ?> &euro; par unité)
                    </label>
                    <input class="form-control" type="number" min="0" step="1"
                           id="frais-<?= htmlspecialchars($unFrais['idfrais'], ENT_QUOTES, 'UTF-8') ?>"
                           name="lesFrais[<?= htmlspecialchars($unFrais['idfrais'], ENT_QUOTES, 'UTF-8') ?>]"
                           value="<?= (int) $unFrais['quantite'] ?>" required
                           <?= in_array($lesInfosFicheFrais['idEtat'], ['CL', 'MP'], true) ? '' : 'disabled' ?>>
                </div>
                <?php } ?>
            </div>
            <?php if (in_array($lesInfosFicheFrais['idEtat'], ['CL', 'MP'], true)) { ?>
            <button type="submit" class="btn btn-primary">Enregistrer les frais forfaitisés</button>
            <?php } ?>
        </form>

        <h3 class="mt-4">Frais hors forfait</h3>
        <?php if (!$lesFraisHorsForfait) { ?>
        <p>Aucun frais hors forfait pour cette fiche.</p>
        <?php } else { ?>
        <div class="table-responsive">
            <table class="table table-bordered align-middle">
                <thead>
                    <tr><th>Date</th><th>Libellé</th><th>Montant</th></tr>
                </thead>
                <tbody>
                <?php foreach ($lesFraisHorsForfait as $unFrais) {
                    $refuse = strpos($unFrais['libelle'], 'REFUSE : ') === 0;
                ?>
                    <tr>
                        <td><?= htmlspecialchars($unFrais['date'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td>
                            <?= htmlspecialchars($unFrais['libelle'], ENT_QUOTES, 'UTF-8') ?>
                            <?php if ($lesInfosFicheFrais['idEtat'] === 'CL' && !$refuse) { ?>
                            <div class="mt-1">
                                <form method="post" action="index.php?uc=validerFrais&action=refuserHorsForfait" class="d-inline">
                                    <input type="hidden" name="idVisiteur" value="<?= htmlspecialchars($idVisiteur, ENT_QUOTES, 'UTF-8') ?>">
                                    <input type="hidden" name="mois" value="<?= htmlspecialchars($mois, ENT_QUOTES, 'UTF-8') ?>">
                                    <input type="hidden" name="idFrais" value="<?= (int) $unFrais['id'] ?>">
                                    <button type="submit" class="btn btn-outline-danger btn-sm">Refuser</button>
                                </form>
                                <form method="post" action="index.php?uc=validerFrais&action=reporterHorsForfait" class="d-inline">
                                    <input type="hidden" name="idVisiteur" value="<?= htmlspecialchars($idVisiteur, ENT_QUOTES, 'UTF-8') ?>">
                                    <input type="hidden" name="mois" value="<?= htmlspecialchars($mois, ENT_QUOTES, 'UTF-8') ?>">
                                    <input type="hidden" name="idFrais" value="<?= (int) $unFrais['id'] ?>">
                                    <button type="submit" class="btn btn-outline-secondary btn-sm">Reporter</button>
                                </form>
                            </div>
                            <?php } ?>
                        </td>
                        <td><?= htmlspecialchars($unFrais['montant'], ENT_QUOTES, 'UTF-8') ?> €</td>
                    </tr>
                <?php } ?>
                </tbody>
            </table>
        </div>
        <?php } ?>

        <?php if ($lesInfosFicheFrais['idEtat'] === 'CL') { ?>
        <form method="post" action="index.php?uc=validerFrais&action=validerFiche" class="mt-3">
            <input type="hidden" name="idVisiteur" value="<?= htmlspecialchars($idVisiteur, ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="mois" value="<?= htmlspecialchars($mois, ENT_QUOTES, 'UTF-8') ?>">
            <button type="submit" class="btn btn-success">Valider la fiche</button>
        </form>
        <?php } elseif ($lesInfosFicheFrais['idEtat'] === 'MP') { ?>
        <form method="post" action="index.php?uc=validerFrais&action=validerPaiement" class="mt-3">
            <input type="hidden" name="idVisiteur" value="<?= htmlspecialchars($idVisiteur, ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="mois" value="<?= htmlspecialchars($mois, ENT_QUOTES, 'UTF-8') ?>">
            <button type="submit" class="btn btn-success">Valider le paiement</button>
        </form>
        <?php } ?>
    </div>
</div>
<?php } ?>
