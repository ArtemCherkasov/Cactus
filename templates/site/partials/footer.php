<?php
/**
 * Подвал сайта.
 *
 * @var array $contacts
 * @var \Kaktus\View\Brand $brand
 * @var array $nav
 */
$year = date('Y');
?>
<footer class="site-footer">
    <div class="container site-footer__grid">
        <div>
            <div class="brand brand--footer">
                <span class="brand__mark brand__mark--footer<?= $brand->hasLogo() ? ' brand__mark--logo' : '' ?>"><?= $brand->mark(24) ?></span>
                <span class="brand__text">
                    <span class="brand__name">Кактус</span>
                    <span class="brand__tagline">частный детский сад</span>
                </span>
            </div>
            <p class="site-footer__about">
                Маленький сад с большой заботой: тёплые воспитатели, домашняя кухня
                и дни, наполненные открытиями.
            </p>
        </div>

        <div>
            <h3 class="site-footer__heading">Разделы</h3>
            <ul class="site-footer__list">
                <?php foreach ($nav as $link): ?>
                    <li><a href="<?= e($link['href']) ?>" class="site-footer__link"><?= e($link['label']) ?></a></li>
                <?php endforeach; ?>
            </ul>
        </div>

        <div>
            <h3 class="site-footer__heading">Контакты</h3>
            <ul class="site-footer__list site-footer__contacts">
                <li>
                    <a href="<?= e(tel_href($contacts['phone'] ?? '')) ?>" class="site-footer__link site-footer__contact">
                        <?= icon('phone', 16) ?><span><?= e($contacts['phone'] ?? '') ?></span>
                    </a>
                </li>
                <li>
                    <a href="mailto:<?= e($contacts['email'] ?? '') ?>" class="site-footer__link site-footer__contact">
                        <?= icon('mail', 16) ?><span><?= e($contacts['email'] ?? '') ?></span>
                    </a>
                </li>
                <li class="site-footer__contact">
                    <?= icon('map-pin', 16) ?><span><?= e($contacts['address'] ?? '') ?></span>
                </li>
                <li class="site-footer__contact">
                    <?= icon('clock', 16) ?><span><?= e($contacts['hours'] ?? '') ?></span>
                </li>
            </ul>
        </div>
    </div>

    <div class="site-footer__bottom">
        <div class="container site-footer__bottom-inner">
            <span>© <?= e((string)$year) ?> Детский сад «Кактус»</span>
            <span class="site-footer__bottom-right">
                <span>Растим тёплых, любопытных и добрых людей</span>
                <a href="admin/" class="site-footer__admin">Админ-панель</a>
            </span>
        </div>
    </div>
</footer>
<script src="<?= e(asset('assets/js/jquery.min.js')) ?>"></script>
<script src="<?= e(asset('assets/js/site.js')) ?>" defer></script>
</body>
</html>
