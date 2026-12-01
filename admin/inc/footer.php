        </div><!--end container-->

        <footer class="footer">
            2022 &copy; PetSmart Limited.
        </footer>
    </div><!--end body content-->
</section>

<script src="<?= e(url('admin/assets/js/jquery-3.2.1.min.js')) ?>"></script>
<script src="<?= e(url('admin/assets/js/popper.min.js')) ?>"></script>
<script src="<?= e(url('admin/assets/js/bootstrap.min.js')) ?>"></script>
<script src="<?= e(url('admin/assets/js/jquery-migrate.js')) ?>"></script>
<script src="<?= e(url('admin/assets/js/modernizr.min.js')) ?>"></script>
<script src="<?= e(url('admin/assets/js/jquery.slimscroll.min.js')) ?>"></script>
<script src="<?= e(url('admin/assets/js/slidebars.min.js')) ?>"></script>
<?php foreach ($extraScripts ?? [] as $src): ?>
    <script src="<?= e(url($src)) ?>"></script>
<?php endforeach; ?>
<script src="<?= e(url('admin/assets/js/jquery.app.js')) ?>"></script>
<script>
    // Confirmation prompts for destructive actions.
    document.querySelectorAll('form[data-confirm]').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            if (!window.confirm(form.getAttribute('data-confirm'))) e.preventDefault();
        });
    });
</script>
<?php if (!empty($inlineScript)) echo '<script>' . $inlineScript . '</script>'; ?>
</body>
</html>
