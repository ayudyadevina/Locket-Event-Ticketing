<?php

$footerVariant = $footerVariant ?? 'full';
$baseUrl = rtrim(BASE_URL, '/');
?>

<?php if (($layout ?? 'public') === 'admin'): ?>

            </main><!-- /.admin-content -->
        </div><!-- /.admin-main -->
    </div><!-- /.admin-shell -->

    <footer class="admin-footer">
        Copyright &copy; <?= date('Y') ?> LOCKET
    </footer>

<?php elseif ($footerVariant === 'minimal'): ?>

    </main><!-- /.public-main -->

    <footer class="public-footer-minimal">
        <div class="minimal-brand">
            <a class="locket-brand" href="<?= $baseUrl ?>/index.php">
                <span class="locket-brand-icon"><i class="bi bi-ticket-perforated-fill"></i></span>
                <span>LOCKET</span>
            </a>
        </div>
        <div class="footer-bottom">
            <span>Copyright &copy; <?= date('Y') ?> LOCKET</span>
        </div>
    </footer>

<?php else: ?>

    </main><!-- /.public-main -->

    <footer class="public-footer">
        <div class="row g-4 align-items-start">

            <div class="col-12 col-lg-3">
                <a class="locket-brand" href="<?= $baseUrl ?>/index.php">
                    <span class="locket-brand-icon"><i class="bi bi-ticket-perforated-fill"></i></span>
                    <span>LOCKET</span>
                </a>
                <p class="footer-tagline">Your Ticket to Every Moment</p>
            </div>

            <div class="col-6 col-lg-2">
                <h2 class="footer-heading">Tentang Kami</h2>
                <div class="footer-links">
                    <a href="<?= $baseUrl ?>/index.php#tentang">Tentang Kami</a>
                    <a href="<?= $baseUrl ?>/index.php#kontak">Hubungi Kami</a>
                    <a href="<?= $baseUrl ?>/index.php#biaya">Biaya</a>
                </div>
            </div>

            <div class="col-6 col-lg-4">
                <h2 class="footer-heading">Informasi</h2>
                <div class="footer-links">
                    <a href="<?= $baseUrl ?>/index.php#syarat">Syarat &amp; Ketentuan</a>
                    <a href="<?= $baseUrl ?>/index.php#privasi">Kebijakan Privasi dan Pemrosesan Data</a>
                    <a href="<?= $baseUrl ?>/index.php#faq">FAQ</a>
                    <a href="<?= $baseUrl ?>/index.php#validasi">Validasi Tiket</a>
                </div>
            </div>

            <div class="col-6 col-lg-3">
                <h2 class="footer-heading">Kategori Event</h2>
                <div class="footer-links">
                    <a href="<?= $baseUrl ?>/index.php?q=Musik">Musik</a>
                    <a href="<?= $baseUrl ?>/index.php?q=Seminar">Seminar</a>
                    <a href="<?= $baseUrl ?>/index.php?q=Olahraga">Olahraga</a>
                    <a href="<?= $baseUrl ?>/index.php?q=Pameran">Pameran</a>
                    <a href="<?= $baseUrl ?>/index.php?q=Kuliner">Kuliner</a>
                </div>
            </div>

        </div>

        <div class="footer-bottom">
            <span>Copyright &copy; <?= date('Y') ?> LOCKET</span>
            <div class="footer-socials" aria-label="Media sosial">
                <a href="#" aria-label="WhatsApp"><i class="bi bi-whatsapp"></i></a>
                <a href="#" aria-label="Instagram"><i class="bi bi-instagram"></i></a>
                <a href="#" aria-label="X"><i class="bi bi-twitter-x"></i></a>
                <a href="#" aria-label="Facebook"><i class="bi bi-facebook"></i></a>
            </div>
        </div>
    </footer>

<?php endif; ?>

<!-- Bootstrap 5 JavaScript Bundle -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<!-- LOCKET Shared Frontend Utilities -->
<script src="<?= locketEscape($baseUrl . '/assets/js/main.js') ?>"></script>

<?php if (!empty($extraScripts) && is_array($extraScripts)): ?>
    <?php foreach ($extraScripts as $script): ?>
        <script src="<?= locketEscape($baseUrl . '/' . ltrim($script, '/')) ?>"></script>
    <?php endforeach; ?>
<?php endif; ?>

</body>
</html>




