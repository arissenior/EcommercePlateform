    </main>

    <!-- Footer -->
    <footer>
        <div class="footer-main">
            <div class="container">
                <div class="footer-grid">
                    <!-- Section informations -->
                    <div class="footer-section">
                        <h3><?php echo SITE_NAME; ?></h3>
                        <p>Votre boutique de confiance pour des chaussures de qualité à Douala. Nous proposons les meilleures marques aux prix les plus compétitifs.</p>
                        <div class="social-links">
                            <a href="#"><i class="fab fa-facebook"></i></a>
                            <a href="#"><i class="fab fa-twitter"></i></a>
                            <a href="#"><i class="fab fa-instagram"></i></a>
                            <a href="#"><i class="fab fa-whatsapp"></i></a>
                        </div>
                    </div>

                    <!-- Section liens rapides -->
                    <div class="footer-section">
                        <h4>Liens Rapides</h4>
                        <ul>
                            <li><a href="index.php">Accueil</a></li>
                            <li><a href="catalogue.php">Catalogue</a></li>
                            <li><a href="promotions.php">Promotions</a></li>
                            <li><a href="nouveautes.php">Nouveautés</a></li>
                            <li><a href="contact.php">Contact</a></li>
                        </ul>
                    </div>

                    <!-- Section catégories -->
                    <div class="footer-section">
                        <h4>Catégories</h4>
                        <ul>
                            <?php
                            $stmt = $pdo->query("SELECT * FROM categories LIMIT 5");
                            while($category = $stmt->fetch()):
                            ?>
                            <li><a href="catalogue.php?categorie=<?php echo $category['id']; ?>"><?php echo $category['nom']; ?></a></li>
                            <?php endwhile; ?>
                        </ul>
                    </div>

                    <!-- Section contact -->
                    <div class="footer-section">
                        <h4>Contact</h4>
                        <div class="contact-info">
                            <p><i class="fas fa-map-marker-alt"></i> Douala, Cameroun</p>
                            <p><i class="fas fa-phone"></i> +237 6XX XX XX XX</p>
                            <p><i class="fas fa-envelope"></i> <?php echo SITE_EMAIL; ?></p>
                            <p><i class="fas fa-clock"></i> Lun - Sam: 8h00 - 18h00</p>
                        </div>
                    </div>

                    <!-- Section newsletter -->
                    <div class="footer-section">
                        <h4>Newsletter</h4>
                        <p>Inscrivez-vous pour recevoir nos offres spéciales</p>
                        <form class="newsletter-form" id="newsletterForm">
                            <input type="email" placeholder="Votre email" required>
                            <button type="submit">S'inscrire</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <div class="footer-bottom">
            <div class="container">
                <div class="footer-bottom-content">
                    <p>&copy; <?php echo date('Y'); ?> <?php echo SITE_NAME; ?>. Tous droits réservés.</p>
                    <div class="footer-bottom-links">
                        <a href="conditions.php">Conditions d'utilisation</a>
                        <a href="confidentialite.php">Politique de confidentialité</a>
                        <a href="mentions.php">Mentions légales</a>
                    </div>
                </div>
            </div>
        </div>
    </footer>

    <!-- Scripts JavaScript -->
    <script src="js/script.js"></script>
    
    <!-- Scripts spécifiques à la page -->
    <?php if (isset($page_scripts)): ?>
        <?php foreach ($page_scripts as $script): ?>
            <script src="js/<?php echo $script; ?>"></script>
        <?php endforeach; ?>
    <?php endif; ?>
</body>
</html>