<?php

if ($estConnecte) {
    include_once PATH_VIEWS . 'v_enteteComptable.php';
	include PATH_VIEWS . 'v_accueilComptable.php';
} else {
    include PATH_VIEWS . 'v_connexion.php';
}

