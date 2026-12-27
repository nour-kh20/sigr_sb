<footer class="site-footer">
    <div class="footer-inner">
        <div class="footer-item">
            <i class="fa-solid fa-headset"></i>
            <div>
                <strong><?php echo t('help_center'); ?></strong>
                <span class="ltr"><?php echo help_phone(); ?></span>
            </div>
        </div>
        <div class="footer-item">
            <i class="fa-solid fa-shield-halved"></i>
            <div>
                <strong><?php echo t('data_security'); ?></strong>
                <span><?php echo t('data_security_sub'); ?></span>
            </div>
        </div>
        <div class="footer-item">
            <i class="fa-regular fa-clock"></i>
            <div>
                <strong><?php echo t('work_hours'); ?></strong>
                <span><?php echo t('reception_days'); ?><br><?php echo t('reception_hours'); ?></span>
            </div>
        </div>
    </div>
    <div class="footer-bottom">
        <div class="footer-bottom-inner">
            <span>© <?php echo date('Y'); ?> SIGR-SB — <?php echo t('rights'); ?></span>
            <span><?php echo t('together'); ?></span>
        </div>
    </div>
</footer>

<script>
document.querySelectorAll('.text-size button').forEach(function (b) {
    b.addEventListener('click', function () {
        var s = b.getAttribute('data-size');
        document.documentElement.style.fontSize = s + '%';
        try { localStorage.setItem('sigr_fs', s); } catch (e) {}
    });
});
</script>
</body>
</html>