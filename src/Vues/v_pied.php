<?php

/**
 * Vue du pied de page.
 */

?>
        <?php if ($estConnecte) { ?>
                </main>
                <footer class="app-footer">
                    <p class="mb-0">© GSB 2027</p>
                </footer>
            </div>
        </div>
        <?php } else { ?>
            </div>
            <footer class="footer">
                <div class="container">
                    <p class="text-muted">© GSB 2027</p>
                </div>
            </footer>
        <?php } ?>
    </body>
</html>
