</main>
<footer class="footer">
    <div class="container footer-inner">
        <div><span class="brand"><span class="brand-mark">ई</span>eMaasab</span>
            <p><?= e(t('footer.tagline')) ?></p></div>
        <p class="muted">© <?= date('Y') ?> eMaasab · <?= e(t('footer.links')) ?></p>
    </div>
</footer>
<script>window.I18N = <?= js_strings([
    'js.village_example', 'js.read_english', 'js.lesson', 'js.mode_ai', 'js.mode_offline', 'js.listen',
    'js.error', 'js.price_low', 'js.price_high', 'js.price_ok', 'js.hindi', 'js.english', 'js.read_roman',
]) ?>;</script>
<script src="assets/js/app.js"></script>
</body>
</html>
