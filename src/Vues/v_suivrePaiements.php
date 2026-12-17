<?php

/**
 * Vue de suivi des paiements des fiches de frais
 *
 * PHP Version 8
 *
 * @category  PPE
 * @package   GSB
 * @author    Réseau CERTA <contact@reseaucerta.org>
 * @copyright 2026 Réseau CERTA
 * @license   Réseau CERTA
 * @link      https://getbootstrap.com/docs/5.3/ Documentation Bootstrap v5.3
 */

$libellesMois = [
    '01' => 'janvier', '02' => "février", '03' => 'mars', '04' => 'avril',
    '05' => 'mai', '06' => 'juin', '07' => 'juillet', '08' => "août",
    '09' => 'septembre', '10' => 'octobre', '11' => 'novembre', '12' => "décembre",
];
?>
<h2>Suivre les paiements des frais</h2>

<?php if ($message !== '') { ?>
<div class="alert alert-success" role="status">
    <?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?>
</div>
<?php } ?>
<?php if ($erreur !== '') { ?>
<div class="alert alert-danger" role="alert">
    <?= htmlspecialchars($erreur, ENT_QUOTES, 'UTF-8') ?>
</div>
<?php } ?>

<form method="post" action="index.php?uc=suivrePaiements" role="form">
    <div class="row">
        <div class="col-md-4">
            <h3>Sélectionner un mois :</h3>
        </div>
        <div class="col-md-5">
            <div class="mb-3">
                <label for="mois">Mois :</label>
                <select id="mois" name="mois" class="form-control" required>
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
            <button type="submit" class="btn btn-primary">Afficher les visiteurs</button>
        </div>
    </div>
</form>

<?php if ($mois === null || $mois === '') { ?>
<p>Sélectionnez un mois pour afficher les visiteurs et l'état de leurs paiements.</p>
<?php } elseif (!$lesFiches) { ?>
<p>Aucune fiche de frais pour ce mois.</p>
<?php } else {
    $numMois = substr($mois, 4, 2);
    $annee = substr($mois, 0, 4);
?>
<h3>Fiches de <?= htmlspecialchars(($libellesMois[$numMois] ?? $numMois) . ' ' . $annee, ENT_QUOTES, 'UTF-8') ?></h3>
<div class="table-responsive">
    <table class="table table-bordered">
        <thead>
            <tr>
                <th>Visiteur</th>
                <th>Montant validé</th>
                <th>État du paiement</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($lesFiches as $uneFiche) {
            $etat = $uneFiche['idetat'];
            if ($etat === null) {
                $classeEtat = 'text-bg-secondary';
                $libelleEtat = 'Pas de fiche pour ce mois';
            } elseif ($etat === 'RB') {
                $classeEtat = 'text-bg-success';
                $libelleEtat = "Remboursée";
            } elseif ($etat === 'VA') {
                $classeEtat = 'text-bg-warning';
                $libelleEtat = 'Validée';
            } elseif ($etat === 'MP') {
                $classeEtat = 'text-bg-info';
                $libelleEtat = 'Mise en paiement';
            } else {
                $classeEtat = 'text-bg-secondary';
                $libelleEtat = $uneFiche['libEtat'];
            }
        ?>
            <tr>
                <td><?= htmlspecialchars(trim($uneFiche['prenom'] . ' ' . $uneFiche['nom']), ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= $uneFiche['montantvalide'] === null ? '-' : htmlspecialchars((string) $uneFiche['montantvalide'], ENT_QUOTES, 'UTF-8') . ' &euro;' ?></td>
                <td><span class="badge <?= $classeEtat ?>"><?= htmlspecialchars($libelleEtat, ENT_QUOTES, 'UTF-8') ?></span></td>
                <td>
                    <?php if ($etat === 'VA' || $etat === 'MP' || $etat === 'RB') { ?>
                    <form method="post" action="index.php?uc=suivrePaiements&action=afficherFiche">
                        <input type="hidden" name="idVisiteur" value="<?= htmlspecialchars($uneFiche['idvisiteur'], ENT_QUOTES, 'UTF-8') ?>">
                        <input type="hidden" name="mois" value="<?= htmlspecialchars($mois, ENT_QUOTES, 'UTF-8') ?>">
                        <button type="submit" class="btn btn-primary btn-sm">Afficher la fiche</button>
                    </form>
                    <?php } else { ?>
                    -
                    <?php } ?>
                </td>
            </tr>
        <?php } ?>
        </tbody>
    </table>
</div>
<?php } ?>

<?php if ($ficheSelectionnee) { ?>
<div class="card mt-4">
    <div class="card-header text-bg-primary">
        Fiche de <?= htmlspecialchars(trim($visiteurSelectionne['prenom'] . ' ' . $visiteurSelectionne['nom']), ENT_QUOTES, 'UTF-8') ?>
        - <?= htmlspecialchars(($libellesMois[substr($mois, 4, 2)] ?? substr($mois, 4, 2)) . ' ' . substr($mois, 0, 4), ENT_QUOTES, 'UTF-8') ?>
    </div>
    <div class="card-body">
        <p>État : <?= htmlspecialchars($ficheSelectionnee['libEtat'], ENT_QUOTES, 'UTF-8') ?></p>
        <p>Montant validé : <?= $ficheSelectionnee['montantValide'] === null ? '-' : htmlspecialchars((string) $ficheSelectionnee['montantValide'], ENT_QUOTES, 'UTF-8') . ' &euro;' ?></p>

        <?php if (!$lesFraisForfait) { ?>
        <div class="card border-info mb-3">
            <div class="card-header text-bg-info">Éléments forfaitisés</div>
            <div class="card-body">Aucun frais forfaitisé pour cette fiche.</div>
        </div>
        <?php } else { ?>
        <div class="card border-info mb-3">
            <div class="card-header text-bg-info">Éléments forfaitisés</div>
            <div class="table-responsive">
                <table class="table table-bordered mb-0">
                    <thead><tr>
                        <?php foreach ($lesFraisForfait as $unFrais) { ?>
                        <th scope="col"><?= htmlspecialchars($unFrais['libelle'], ENT_QUOTES, 'UTF-8') ?></th>
                        <?php } ?>
                    </tr></thead>
                    <tbody><tr>
                        <?php foreach ($lesFraisForfait as $unFrais) { ?>
                        <td class="qteForfait"><?= (int) $unFrais['quantite'] ?></td>
                        <?php } ?>
                    </tr></tbody>
                </table>
            </div>
        </div>
        <?php } ?>
        <h3>Frais hors forfait</h3>
        <?php if (!$lesFraisHorsForfait) { ?>
        <p>Aucun frais hors forfait pour cette fiche.</p>
        <?php } else { ?>
        <div class="table-responsive">
            <table class="table table-bordered">
                <thead><tr><th>Date</th><th>Libellé</th><th>Montant</th></tr></thead>
                <tbody>
                <?php foreach ($lesFraisHorsForfait as $unFrais) { ?>
                    <tr>
                        <td><?= htmlspecialchars($unFrais['date'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($unFrais['libelle'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars((string) $unFrais['montant'], ENT_QUOTES, 'UTF-8') ?> &euro;</td>
                    </tr>
                <?php } ?>
                </tbody>
            </table>
        </div>
        <?php } ?>

        <?php if ($ficheSelectionnee['idEtat'] === 'VA') { ?>
        <form method="post" action="index.php?uc=suivrePaiements&action=mettreEnPaiement">
            <input type="hidden" name="idVisiteur" value="<?= htmlspecialchars($idVisiteur, ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="mois" value="<?= htmlspecialchars($mois, ENT_QUOTES, 'UTF-8') ?>">
            <button type="submit" class="btn btn-primary">Mettre en paiement</button>
        </form>
        <?php } ?>
        <?php if ($ficheSelectionnee['idEtat'] === 'VA' || $ficheSelectionnee['idEtat'] === 'MP') { ?>
        <form method="post" action="index.php?uc=suivrePaiements&action=confirmerPaiement">
            <input type="hidden" name="idVisiteur" value="<?= htmlspecialchars($idVisiteur, ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="mois" value="<?= htmlspecialchars($mois, ENT_QUOTES, 'UTF-8') ?>">
            <button type="submit" class="btn btn-success">Valider le paiement</button>
        </form>
        <?php } ?>
    </div>
</div>
<?php } ?>
