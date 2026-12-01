    </main>

    <footer class="site-footer">
        <div class="container">
            <div>
                <div class="brand">PetSmart</div>
                <p>The most curated adoption service in Asia, plus premium food, treats and accessories for every member of the family.</p>
            </div>
            <div>
                <h4>Shop</h4>
                <ul>
                    <li><a href="<?= e(url('user/products.php')) ?>">All products</a></li>
                    <li><a href="<?= e(url('user/products.php', ['category' => 'food'])) ?>">Food</a></li>
                    <li><a href="<?= e(url('user/products.php', ['category' => 'toys'])) ?>">Toys</a></li>
                    <li><a href="<?= e(url('user/cart.php')) ?>">Cart</a></li>
                </ul>
            </div>
            <div>
                <h4>Adopt</h4>
                <ul>
                    <li><a href="<?= e(url('user/pets.php')) ?>">Available pets</a></li>
                    <li><a href="<?= e(url('user/pets.php', ['species' => 'dog'])) ?>">Dogs</a></li>
                    <li><a href="<?= e(url('user/pets.php', ['species' => 'cat'])) ?>">Cats</a></li>
                </ul>
            </div>
            <div>
                <h4>PetSmart</h4>
                <ul>
                    <li><a href="<?= e(url('user/about.php')) ?>">About us</a></li>
                    <li><a href="<?= e(url('user/contact.php')) ?>">Contact</a></li>
                    <li><a href="<?= e(url('user/account.php')) ?>">My account</a></li>
                </ul>
            </div>
            <p class="copyright">&copy; 2022 PetSmart Limited. All rights reserved.</p>
        </div>
    </footer>

    <button class="toggle-btn" type="button" aria-label="Toggle dark mode" aria-pressed="false">
        <i class="fas fa-moon" aria-hidden="true"></i>
        <i class="fas fa-sun" aria-hidden="true"></i>
    </button>
</div>
<script src="<?= e(url('user/js/main.js')) ?>"></script>
</body>
</html>
