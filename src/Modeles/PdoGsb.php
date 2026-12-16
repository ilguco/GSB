<?php

/**
 * Classe d'accès aux données.
 *
 * PHP Version 8
 *
 * @category  PPE
 * @package   GSB
 * @author    Cheri Bibi - Réseau CERTA <contact@reseaucerta.org>
 * @author    José GIL <jgil@ac-nice.fr>
 * @copyright 2026 Réseau CERTA
 * @license   Réseau CERTA
 * @version   GIT: <0>
 * @link      http://www.php.net/manual/fr/book.pdo.php PHP Data Objects sur php.net
 */

/**
 * Classe d'accès aux données.
 *
 * Utilise les services de la classe PDO
 * pour l'application GSB
 * Les attributs sont tous statiques,
 * les 4 premiers pour la connexion
 * $connexion de type PDO
 * $instance qui contiendra l'unique instance de la classe
 *
 * PHP Version 8
 *
 * @category  PPE
 * @package   GSB
 * @author    Cheri Bibi - Réseau CERTA <contact@reseaucerta.org>
 * @author    José GIL <jgil@ac-nice.fr>
 * @copyright 2026 Réseau CERTA
 * @license   Réseau CERTA
 * @version   Release: 1.0
 * @link      http://www.php.net/manual/fr/book.pdo.php PHP Data Objects sur php.net
 */

namespace Modeles;

use PDO;
use Outils\Utilitaires;

require '../config/bdd.php';

class PdoGsb
{
    protected $connexion;
    private static $instance = null;

    /**
     * Constructeur privé, crée l'instance de PDO qui sera sollicitée
     * pour toutes les méthodes de la classe
     */
    private function __construct()
    {
        $this->connexion = new PDO(DB_DSN, DB_USER, DB_PWD);
        $this->connexion->query('SET CHARACTER SET utf8');
    }

    /**
     * Méthode destructeur appelée dès qu'il n'y a plus de référence sur un
     * objet donné, ou dans n'importe quel ordre pendant la séquence d'arrêt.
     */
    public function __destruct()
    {
        $this->connexion = null;
    }

    /**
     * Fonction statique qui crée l'unique instance de la classe
     * Appel : $instancePdoGsb = PdoGsb::getPdoGsb();
     *
     * @return l'unique objet de la classe PdoGsb
     */
    public static function getPdoGsb(): PdoGsb
    {
        if (self::$instance == null) {
            self::$instance = new PdoGsb();
        }
        return self::$instance;
    }

    /**
     * Retourne les informations d'un utilisateur
     *
     * @param String $login Login de l'utilisateur
     * @param String $mdp   Mot de passe de l'utilisateur
     *
     * @return l'id, le nom et le prénom sous la forme d'un tableau associatif
     */
    
    public function getUtilisateur($login, $mdp): ?array
    {
        $requetePrepare = $this->connexion->prepare(
            'SELECT visiteur.id AS id, visiteur.nom AS nom, visiteur.prenom AS prenom, "visiteur" AS role '
            . 'FROM visiteur '
            . 'WHERE visiteur.login = :loginVisiteur AND visiteur.mdp = :mdpVisiteur '
            . 'UNION ALL '
            . 'SELECT comptable.id AS id, comptable.nom AS nom, comptable.prenom AS prenom, "comptable" AS role '
            . 'FROM comptable '
            . 'WHERE comptable.login = :loginComptable AND comptable.mdp = :mdpComptable '
        );
        $requetePrepare->bindValue(':loginVisiteur', $login, PDO::PARAM_STR);
        $requetePrepare->bindValue(':mdpVisiteur', $mdp, PDO::PARAM_STR);
        $requetePrepare->bindValue(':loginComptable', $login, PDO::PARAM_STR);
        $requetePrepare->bindValue(':mdpComptable', $mdp, PDO::PARAM_STR);
        $requetePrepare->execute();
        $utilisateur = $requetePrepare->fetch(PDO::FETCH_ASSOC);
        return $utilisateur ?: null;
    }

    /**
     * Retourne la liste des visiteurs pour le choix du comptable
     *
     * @return array Les visiteurs triés par nom et prénom
     */
    public function getLesVisiteurs(): array
    {
        $requetePrepare = $this->connexion->prepare(
            'SELECT id, nom, prenom FROM visiteur ORDER BY nom, prenom'
        );
        $requetePrepare->execute();
        return $requetePrepare->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Retourne tous les mois qui ont une fiche de frais
     *
     * @return array Les mois disponibles au format aaaamm
     */
    public function getLesMoisDisponiblesComptable(): array
    {
        $requetePrepare = $this->connexion->prepare(
            'SELECT DISTINCT mois FROM fichefrais ORDER BY mois DESC'
        );
        $requetePrepare->execute();
        return $requetePrepare->fetchAll(PDO::FETCH_COLUMN);
    }

    /**
     * Retourne les fiches de frais pour le suivi des paiements du comptable
     *
     * @param string $mois Mois choisi au format aaaamm
     *
     * @return array Les fiches avec le nom du visiteur et leur état
     */
    public function getLesFichesPaiementComptable($mois): array
    {
        $requetePrepare = $this->connexion->prepare(
            'SELECT visiteur.id AS idvisiteur, visiteur.nom, visiteur.prenom, '
            . 'fichefrais.mois, fichefrais.montantvalide, fichefrais.idetat, '
            . 'etat.libelle AS libEtat '
            . 'FROM visiteur '
            . 'LEFT JOIN fichefrais ON fichefrais.idvisiteur = visiteur.id '
            . 'AND fichefrais.mois = :mois '
            . 'LEFT JOIN etat ON etat.id = fichefrais.idetat '
            . 'ORDER BY visiteur.nom, visiteur.prenom'
        );
        $requetePrepare->bindValue(':mois', $mois, PDO::PARAM_STR);
        $requetePrepare->execute();
        return $requetePrepare->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Retourne sous forme d'un tableau associatif toutes les lignes de frais
     * hors forfait concernées par les deux arguments.
     * La boucle foreach ne peut être utilisée ici car on procède
     * à une modification de la structure itérée - transformation du champ date-
     *
     * @param String $idVisiteur ID du visiteur
     * @param String $mois       Mois sous la forme aaaamm
     *
     * @return tous les champs des lignes de frais hors forfait sous la forme
     * d'un tableau associatif
     */
    public function getLesFraisHorsForfait($idVisiteur, $mois): array
    {
        $requetePrepare = $this->connexion->prepare(
            'SELECT * FROM lignefraishorsforfait '
            . 'WHERE lignefraishorsforfait.idvisiteur = :unIdVisiteur '
            . 'AND lignefraishorsforfait.mois = :unMois'
        );
        $requetePrepare->bindParam(':unIdVisiteur', $idVisiteur, PDO::PARAM_STR);
        $requetePrepare->bindParam(':unMois', $mois, PDO::PARAM_STR);
        $requetePrepare->execute();
        $lesLignes = $requetePrepare->fetchAll();
        $nbLignes = count($lesLignes);
        for ($i = 0; $i < $nbLignes; $i++) {
            $date = $lesLignes[$i]['date'];
            $lesLignes[$i]['date'] = Utilitaires::dateAnglaisVersFrancais($date);
        }
        return $lesLignes;
    }

    /**
     * Retourne le nombre de justificatif d'un visiteur pour un mois donné
     *
     * @param String $idVisiteur ID du visiteur
     * @param String $mois       Mois sous la forme aaaamm
     *
     * @return le nombre entier de justificatifs
     */
    public function getNbjustificatifs($idVisiteur, $mois): int
    {
        $requetePrepare = $this->connexion->prepare(
            'SELECT fichefrais.nbjustificatifs as nb FROM fichefrais '
            . 'WHERE fichefrais.idvisiteur = :unIdVisiteur '
            . 'AND fichefrais.mois = :unMois'
        );
        $requetePrepare->bindParam(':unIdVisiteur', $idVisiteur, PDO::PARAM_STR);
        $requetePrepare->bindParam(':unMois', $mois, PDO::PARAM_STR);
        $requetePrepare->execute();
        $laLigne = $requetePrepare->fetch();
        return $laLigne['nb'];
    }

    /**
     * Retourne sous forme d'un tableau associatif toutes les lignes de frais
     * au forfait concernées par les deux arguments
     *
     * @param String $idVisiteur ID du visiteur
     * @param String $mois       Mois sous la forme aaaamm
     *
     * @return l'id, le libelle et la quantité sous la forme d'un tableau
     * associatif
     */
    public function getLesFraisForfait($idVisiteur, $mois): array
    {
        $requetePrepare = $this->connexion->prepare(
            'SELECT fraisforfait.id as idfrais, '
            . 'fraisforfait.libelle as libelle, '
            . 'fraisforfait.montant as montant, '
            . 'lignefraisforfait.quantite as quantite '
            . 'FROM lignefraisforfait '
            . 'INNER JOIN fraisforfait '
            . 'ON fraisforfait.id = lignefraisforfait.idfraisforfait '
            . 'WHERE lignefraisforfait.idvisiteur = :unIdVisiteur '
            . 'AND lignefraisforfait.mois = :unMois '
            . 'ORDER BY lignefraisforfait.idfraisforfait'
        );
        $requetePrepare->bindParam(':unIdVisiteur', $idVisiteur, PDO::PARAM_STR);
        $requetePrepare->bindParam(':unMois', $mois, PDO::PARAM_STR);
        $requetePrepare->execute();
        return $requetePrepare->fetchAll();
    }

    /**
     * Retourne tous les id de la table FraisForfait
     *
     * @return un tableau associatif
     */
    public function getLesIdFrais(): array
    {
        $requetePrepare = $this->connexion->prepare(
            'SELECT fraisforfait.id as idfrais '
            . 'FROM fraisforfait ORDER BY fraisforfait.id'
        );
        $requetePrepare->execute();
        return $requetePrepare->fetchAll();
    }

    /**
     * Met à jour la table ligneFraisForfait
     * Met à jour la table ligneFraisForfait pour un visiteur et
     * un mois donné en enregistrant les nouveaux montants
     *
     * @param String $idVisiteur ID du visiteur
     * @param String $mois       Mois sous la forme aaaamm
     * @param Array  $lesFrais   tableau associatif de clé idFrais et
     *                           de valeur la quantité pour ce frais
     *
     * @return null
     */
    public function majFraisForfait($idVisiteur, $mois, $lesFrais): void
    {
        $lesCles = array_keys($lesFrais);
        foreach ($lesCles as $unIdFrais) {
            $qte = $lesFrais[$unIdFrais];
            $requetePrepare = $this->connexion->prepare(
                'UPDATE lignefraisforfait '
                . 'SET lignefraisforfait.quantite = :uneQte '
                . 'WHERE lignefraisforfait.idvisiteur = :unIdVisiteur '
                . 'AND lignefraisforfait.mois = :unMois '
                . 'AND lignefraisforfait.idfraisforfait = :idFrais'
            );
            $requetePrepare->bindParam(':uneQte', $qte, PDO::PARAM_INT);
            $requetePrepare->bindParam(':unIdVisiteur', $idVisiteur, PDO::PARAM_STR);
            $requetePrepare->bindParam(':unMois', $mois, PDO::PARAM_STR);
            $requetePrepare->bindParam(':idFrais', $unIdFrais, PDO::PARAM_STR);
            $requetePrepare->execute();
        }
    }

    /**
     * Calcule et enregistre le montant validé d'une fiche de frais.
     * Les frais refusés ne sont pas ajoutés au montant.
     *
     * @param string $idVisiteur Identifiant du visiteur
     * @param string $mois       Mois au format aaaamm
     */
    public function majMontantValide($idVisiteur, $mois): void
    {
        $requetePrepare = $this->connexion->prepare(
            'SELECT SUM(lignefraisforfait.quantite * fraisforfait.montant) '
            . 'FROM lignefraisforfait '
            . 'INNER JOIN fraisforfait ON fraisforfait.id = lignefraisforfait.idfraisforfait '
            . 'WHERE lignefraisforfait.idvisiteur = :unIdVisiteur '
            . 'AND lignefraisforfait.mois = :unMois'
        );
        $requetePrepare->bindValue(':unIdVisiteur', $idVisiteur, PDO::PARAM_STR);
        $requetePrepare->bindValue(':unMois', $mois, PDO::PARAM_STR);
        $requetePrepare->execute();
        $montantForfait = (float) $requetePrepare->fetchColumn();

        $requetePrepare = $this->connexion->prepare(
            'SELECT SUM(montant) FROM lignefraishorsforfait '
            . "WHERE idvisiteur = :unIdVisiteur AND mois = :unMois "
            . "AND libelle NOT LIKE 'REFUSE : %'"
        );
        $requetePrepare->bindValue(':unIdVisiteur', $idVisiteur, PDO::PARAM_STR);
        $requetePrepare->bindValue(':unMois', $mois, PDO::PARAM_STR);
        $requetePrepare->execute();
        $montantHorsForfait = (float) $requetePrepare->fetchColumn();

        $montantValide = number_format($montantForfait + $montantHorsForfait, 2, '.', '');
        $requetePrepare = $this->connexion->prepare(
            'UPDATE fichefrais SET montantvalide = :montantValide '
            . 'WHERE idvisiteur = :unIdVisiteur AND mois = :unMois'
        );
        $requetePrepare->bindValue(':montantValide', $montantValide, PDO::PARAM_STR);
        $requetePrepare->bindValue(':unIdVisiteur', $idVisiteur, PDO::PARAM_STR);
        $requetePrepare->bindValue(':unMois', $mois, PDO::PARAM_STR);
        $requetePrepare->execute();
    }

    /**
     * Met à jour le nombre de justificatifs de la table ficheFrais
     * pour le mois et le visiteur concerné
     *
     * @param String  $idVisiteur      ID du visiteur
     * @param String  $mois            Mois sous la forme aaaamm
     * @param Integer $nbJustificatifs Nombre de justificatifs
     *
     * @return null
     */
    public function majNbJustificatifs($idVisiteur, $mois, $nbJustificatifs): void
    {
        $requetePrepare = $this->connexion->prepare(
            'UPDATE fichefrais '
            . 'SET nbjustificatifs = :unNbJustificatifs '
            . 'WHERE fichefrais.idvisiteur = :unIdVisiteur '
            . 'AND fichefrais.mois = :unMois'
        );
        $requetePrepare->bindParam(
            ':unNbJustificatifs',
            $nbJustificatifs,
            PDO::PARAM_INT
        );
        $requetePrepare->bindParam(':unIdVisiteur', $idVisiteur, PDO::PARAM_STR);
        $requetePrepare->bindParam(':unMois', $mois, PDO::PARAM_STR);
        $requetePrepare->execute();
    }

    /**
     * Teste si un visiteur possède une fiche de frais pour le mois passé en argument
     *
     * @param String $idVisiteur ID du visiteur
     * @param String $mois       Mois sous la forme aaaamm
     *
     * @return vrai ou faux
     */
    public function estPremierFraisMois($idVisiteur, $mois): bool
    {
        $boolReturn = false;
        $requetePrepare = $this->connexion->prepare(
            'SELECT fichefrais.mois FROM fichefrais '
            . 'WHERE fichefrais.mois = :unMois '
            . 'AND fichefrais.idvisiteur = :unIdVisiteur'
        );
        $requetePrepare->bindParam(':unMois', $mois, PDO::PARAM_STR);
        $requetePrepare->bindParam(':unIdVisiteur', $idVisiteur, PDO::PARAM_STR);
        $requetePrepare->execute();
        if (!$requetePrepare->fetch()) {
            $boolReturn = true;
        }
        return $boolReturn;
    }

    /**
     * Retourne le dernier mois en cours d'un visiteur
     *
     * @param String $idVisiteur ID du visiteur
     *
     * @return le mois sous la forme aaaamm
     */
    public function dernierMoisSaisi($idVisiteur): string
    {
        $requetePrepare = $this->connexion->prepare(
            'SELECT MAX(mois) as dernierMois '
            . 'FROM fichefrais '
            . 'WHERE fichefrais.idvisiteur = :unIdVisiteur'
        );
        $requetePrepare->bindParam(':unIdVisiteur', $idVisiteur, PDO::PARAM_STR);
        $requetePrepare->execute();
        $laLigne = $requetePrepare->fetch();
        $dernierMois = $laLigne['dernierMois'];
        return $dernierMois;
    }

    /**
     * Crée une nouvelle fiche de frais et les lignes de frais au forfait
     * pour un visiteur et un mois donnés
     *
     * Récupère le dernier mois en cours de traitement, met à 'CL' son champs
     * idEtat, crée une nouvelle fiche de frais avec un idEtat à 'CR' et crée
     * les lignes de frais forfait de quantités nulles
     *
     * @param String $idVisiteur ID du visiteur
     * @param String $mois       Mois sous la forme aaaamm
     *
     * @return null
     */
    public function creeNouvellesLignesFrais($idVisiteur, $mois): void
    {
        $dernierMois = $this->dernierMoisSaisi($idVisiteur);
        $laDerniereFiche = $this->getLesInfosFicheFrais($idVisiteur, $dernierMois);
        if ($laDerniereFiche['idEtat'] == 'CR') {
            $this->majEtatFicheFrais($idVisiteur, $dernierMois, 'CL');
        }
        $requetePrepare = $this->connexion->prepare(
            'INSERT INTO fichefrais (idvisiteur,mois,nbjustificatifs,'
            . 'montantvalide,datemodif,idetat) '
            . "VALUES (:unIdVisiteur,:unMois,0,0,now(),'CR')"
        );
        $requetePrepare->bindParam(':unIdVisiteur', $idVisiteur, PDO::PARAM_STR);
        $requetePrepare->bindParam(':unMois', $mois, PDO::PARAM_STR);
        $requetePrepare->execute();
        $lesIdFrais = $this->getLesIdFrais();
        foreach ($lesIdFrais as $unIdFrais) {
            $requetePrepare = $this->connexion->prepare(
                'INSERT INTO lignefraisforfait (idvisiteur,mois,'
                . 'idfraisforfait,quantite) '
                . 'VALUES(:unIdVisiteur, :unMois, :idFrais, 0)'
            );
            $requetePrepare->bindParam(':unIdVisiteur', $idVisiteur, PDO::PARAM_STR);
            $requetePrepare->bindParam(':unMois', $mois, PDO::PARAM_STR);
            $requetePrepare->bindParam(':idFrais', $unIdFrais['idfrais'], PDO::PARAM_STR);
            $requetePrepare->execute();
        }
    }

    /**
     * Crée un nouveau frais hors forfait pour un visiteur un mois donné
     * à partir des informations fournies en paramètre
     *
     * @param String $idVisiteur ID du visiteur
     * @param String $mois       Mois sous la forme aaaamm
     * @param String $libelle    Libellé du frais
     * @param String $date       Date du frais au format français jj//mm/aaaa
     * @param Float  $montant    Montant du frais
     *
     * @return null
     */
    public function creeNouveauFraisHorsForfait($idVisiteur, $mois, $libelle, $date, $montant): void
    {
        $dateFr = Utilitaires::dateFrancaisVersAnglais($date);
        $requetePrepare = $this->connexion->prepare(
            'INSERT INTO lignefraishorsforfait '
            . 'VALUES (null, :unIdVisiteur,:unMois, :unLibelle, :uneDateFr,'
            . ':unMontant) '
        );
        $requetePrepare->bindParam(':unIdVisiteur', $idVisiteur, PDO::PARAM_STR);
        $requetePrepare->bindParam(':unMois', $mois, PDO::PARAM_STR);
        $requetePrepare->bindParam(':unLibelle', $libelle, PDO::PARAM_STR);
        $requetePrepare->bindParam(':uneDateFr', $dateFr, PDO::PARAM_STR);
        $requetePrepare->bindParam(':unMontant', $montant, PDO::PARAM_INT);
        $requetePrepare->execute();
    }

    /**
     * Supprime le frais hors forfait dont l'id est passé en argument
     *
     * @param String $idFrais ID du frais
     *
     * @return null
     */
    public function supprimerFraisHorsForfait($idFrais): void
    {
        $requetePrepare = $this->connexion->prepare(
            'DELETE FROM lignefraishorsforfait '
            . 'WHERE lignefraishorsforfait.id = :unIdFrais'
        );
        $requetePrepare->bindParam(':unIdFrais', $idFrais, PDO::PARAM_STR);
        $requetePrepare->execute();
    }

    /**
     * Marque une ligne hors forfait comme refusée sans la supprimer
     *
     * @param int    $idFrais    Identifiant de la ligne hors forfait
     * @param string $idVisiteur Identifiant du visiteur
     * @param string $mois       Mois de la fiche au format aaaamm
     *
     * @return bool Vrai si la ligne a été marquée comme refusée
     */
    public function refuserFraisHorsForfait($idFrais, $idVisiteur, $mois): bool
    {
        $requetePrepare = $this->connexion->prepare(
            "UPDATE lignefraishorsforfait "
            . "SET libelle = LEFT(CONCAT('REFUSE : ', libelle), 100) "
            . "WHERE id = :idFrais AND idvisiteur = :idVisiteur AND mois = :mois "
            . "AND libelle NOT LIKE 'REFUSE : %'"
        );
        $requetePrepare->bindValue(':idFrais', $idFrais, PDO::PARAM_INT);
        $requetePrepare->bindValue(':idVisiteur', $idVisiteur, PDO::PARAM_STR);
        $requetePrepare->bindValue(':mois', $mois, PDO::PARAM_STR);
        $requetePrepare->execute();
        return $requetePrepare->rowCount() > 0;
    }

    /**
     * Reporte une ligne hors forfait vers la fiche du mois suivant
     *
     * @param int    $idFrais    Identifiant de la ligne hors forfait
     * @param string $idVisiteur Identifiant du visiteur
     * @param string $mois       Mois de la fiche au format aaaamm
     *
     * @return bool Vrai si la ligne a été reportée
     */
    public function reporterFraisHorsForfait($idFrais, $idVisiteur, $mois): bool
    {
        $annee = (int) substr($mois, 0, 4);
        $numMois = (int) substr($mois, 4, 2);
        $moisSuivant = date('Ym', mktime(0, 0, 0, $numMois + 1, 1, $annee));

        $this->connexion->beginTransaction();
        try {
            $requetePrepare = $this->connexion->prepare(
                'SELECT id FROM lignefraishorsforfait '
                . 'WHERE id = :idFrais AND idvisiteur = :idVisiteur AND mois = :mois '
                . "AND libelle NOT LIKE 'REFUSE : %' "
                . 'FOR UPDATE'
            );
            $requetePrepare->bindValue(':idFrais', $idFrais, PDO::PARAM_INT);
            $requetePrepare->bindValue(':idVisiteur', $idVisiteur, PDO::PARAM_STR);
            $requetePrepare->bindValue(':mois', $mois, PDO::PARAM_STR);
            $requetePrepare->execute();

            if (!$requetePrepare->fetch()) {
                $this->connexion->rollBack();
                return false;
            }

            $this->creerFicheFraisComptable($idVisiteur, $moisSuivant);
            $requetePrepare = $this->connexion->prepare(
                'UPDATE lignefraishorsforfait SET mois = :moisSuivant '
                . 'WHERE id = :idFrais AND idvisiteur = :idVisiteur AND mois = :mois'
            );
            $requetePrepare->bindValue(':moisSuivant', $moisSuivant, PDO::PARAM_STR);
            $requetePrepare->bindValue(':idFrais', $idFrais, PDO::PARAM_INT);
            $requetePrepare->bindValue(':idVisiteur', $idVisiteur, PDO::PARAM_STR);
            $requetePrepare->bindValue(':mois', $mois, PDO::PARAM_STR);
            $requetePrepare->execute();
            $this->connexion->commit();
            return true;
        } catch (\Throwable $erreur) {
            $this->connexion->rollBack();
            throw $erreur;
        }
    }

    /**
     * Crée une fiche ouverte avec les frais forfaitisés à zéro si nécessaire
     *
     * @param string $idVisiteur Identifiant du visiteur
     * @param string $mois       Mois de la fiche au format aaaamm
     *
     * @return void
     */
    private function creerFicheFraisComptable($idVisiteur, $mois): void
    {
        $requetePrepare = $this->connexion->prepare(
            'SELECT COUNT(*) FROM fichefrais WHERE idvisiteur = :idVisiteur AND mois = :mois'
        );
        $requetePrepare->bindValue(':idVisiteur', $idVisiteur, PDO::PARAM_STR);
        $requetePrepare->bindValue(':mois', $mois, PDO::PARAM_STR);
        $requetePrepare->execute();
        if ($requetePrepare->fetchColumn() > 0) {
            return;
        }

        $requetePrepare = $this->connexion->prepare(
            "INSERT INTO fichefrais (idvisiteur, mois, nbjustificatifs, montantvalide, datemodif, idetat) "
            . "VALUES (:idVisiteur, :mois, 0, 0, NOW(), 'CR')"
        );
        $requetePrepare->bindValue(':idVisiteur', $idVisiteur, PDO::PARAM_STR);
        $requetePrepare->bindValue(':mois', $mois, PDO::PARAM_STR);
        $requetePrepare->execute();

        foreach ($this->getLesIdFrais() as $unFrais) {
            $requetePrepare = $this->connexion->prepare(
                'INSERT INTO lignefraisforfait (idvisiteur, mois, idfraisforfait, quantite) '
                . 'VALUES (:idVisiteur, :mois, :idFrais, 0)'
            );
            $requetePrepare->bindValue(':idVisiteur', $idVisiteur, PDO::PARAM_STR);
            $requetePrepare->bindValue(':mois', $mois, PDO::PARAM_STR);
            $requetePrepare->bindValue(':idFrais', $unFrais['idfrais'], PDO::PARAM_STR);
            $requetePrepare->execute();
        }
    }

    /**
     * Retourne les mois pour lesquel un visiteur a une fiche de frais
     *
     * @param String $idVisiteur ID du visiteur
     *
     * @return un tableau associatif de clé un mois -aaaamm- et de valeurs
     *         l'année et le mois correspondant
     */
    public function getLesMoisDisponibles($idVisiteur): array
    {
        $requetePrepare = $this->connexion->prepare(
            'SELECT fichefrais.mois AS mois FROM fichefrais '
            . 'WHERE fichefrais.idvisiteur = :unIdVisiteur '
            . 'ORDER BY fichefrais.mois desc'
        );
        $requetePrepare->bindParam(':unIdVisiteur', $idVisiteur, PDO::PARAM_STR);
        $requetePrepare->execute();
        $lesMois = array();
        while ($laLigne = $requetePrepare->fetch()) {
            $mois = $laLigne['mois'];
            $numAnnee = substr($mois, 0, 4);
            $numMois = substr($mois, 4, 2);
            $lesMois[] = array(
                'mois' => $mois,
                'numAnnee' => $numAnnee,
                'numMois' => $numMois
            );
        }
        return $lesMois;
    }

    /**
     * Retourne les informations d'une fiche de frais d'un visiteur pour un
     * mois donné
     *
     * @param String $idVisiteur ID du visiteur
     * @param String $mois       Mois sous la forme aaaamm
     *
     * @return un tableau avec des champs de jointure entre une fiche de frais
     *         et la ligne d'état
     */
    public function getLesInfosFicheFrais($idVisiteur, $mois): ?array
    {
        $requetePrepare = $this->connexion->prepare(
            'SELECT fichefrais.idetat as idEtat, '
            . 'fichefrais.datemodif as dateModif,'
            . 'fichefrais.nbjustificatifs as nbJustificatifs, '
            . 'fichefrais.montantvalide as montantValide, '
            . 'etat.libelle as libEtat '
            . 'FROM fichefrais '
            . 'INNER JOIN etat ON fichefrais.idetat = etat.id '
            . 'WHERE fichefrais.idvisiteur = :unIdVisiteur '
            . 'AND fichefrais.mois = :unMois'
        );
        $requetePrepare->bindParam(':unIdVisiteur', $idVisiteur, PDO::PARAM_STR);
        $requetePrepare->bindParam(':unMois', $mois, PDO::PARAM_STR);
        $requetePrepare->execute();
        $laLigne = $requetePrepare->fetch();
        return $laLigne ?: null;
    }

    /**
     * Modifie l'état et la date de modification d'une fiche de frais.
     * Modifie le champ idEtat et met la date de modif à aujourd'hui.
     *
     * @param String $idVisiteur ID du visiteur
     * @param String $mois       Mois sous la forme aaaamm
     * @param String $etat       Nouvel état de la fiche de frais
     *
     * @return null
     */
    public function majEtatFicheFrais($idVisiteur, $mois, $etat): void
    {
        $requetePrepare = $this->connexion->prepare(
            'UPDATE fichefrais '
            . 'SET idetat = :unEtat, datemodif = now() '
            . 'WHERE fichefrais.idvisiteur = :unIdVisiteur '
            . 'AND fichefrais.mois = :unMois'
        );
        $requetePrepare->bindParam(':unEtat', $etat, PDO::PARAM_STR);
        $requetePrepare->bindParam(':unIdVisiteur', $idVisiteur, PDO::PARAM_STR);
        $requetePrepare->bindParam(':unMois', $mois, PDO::PARAM_STR);
        $requetePrepare->execute();
    }
}
