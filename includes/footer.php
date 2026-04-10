<?php
$current_year = date('Y');
?>
<footer class="site-footer">
    <div class="site-footer__inner">

        <span class="site-footer__brand">🌿 SmartCrop</span>

        <span class="site-footer__divider" aria-hidden="true">·</span>

        <span class="site-footer__powered">Powered by AgTech Core</span>

        <span class="site-footer__divider" aria-hidden="true">·</span>

        <span class="site-footer__copy">
            &copy; <?= $current_year ?> SmartCrop. All rights reserved.
        </span>

    </div>
</footer>

</body>
</html>

<style>
/* ── Site Footer ──────────────────────────────────────────── */
.site-footer {
    background: #f9fafb;
    border-top: 1px solid var(--border, #e0e0e0);
    margin-top: auto;
    padding: 18px 24px;
}

.site-footer__inner {
    max-width: 1200px;
    margin: 0 auto;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-wrap: wrap;
    gap: 10px;
    font-family: var(--font-body, 'DM Sans', sans-serif);
    font-size: 0.80rem;
    color: var(--muted, #6b7280);
}

.site-footer__brand {
    font-weight: 600;
    color: #2d6a00;
    letter-spacing: -0.2px;
}

.site-footer__divider {
    color: var(--border, #e0e0e0);
    user-select: none;
}

.site-footer__powered {
    font-style: italic;
}

.site-footer__copy {
    /* inherits muted color */
}

@media (max-width: 480px) {
    .site-footer__inner {
        flex-direction: column;
        gap: 4px;
        text-align: center;
    }

    .site-footer__divider { display: none; }
}
</style>
