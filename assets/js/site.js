/* Публичная часть: мобильное меню и модальное окно с видео. */
(function ($) {
    'use strict';

    $(function () {
        // ---------------- Мобильное меню ----------------
        var $toggle = $('.js-menu-toggle');
        var $nav = $('#mobile-nav');

        if ($toggle.length && $nav.length) {
            var setOpen = function (open) {
                $toggle
                    .attr('aria-expanded', open ? 'true' : 'false')
                    .attr('aria-label', open ? 'Закрыть меню' : 'Открыть меню')
                    .toggleClass('is-open', open);
                $nav.attr('hidden', !open);
            };

            $toggle.on('click', function () {
                setOpen($toggle.attr('aria-expanded') !== 'true');
            });

            // Закрываем меню после перехода по ссылке
            $nav.on('click', 'a', function () {
                setOpen(false);
            });

            $(document).on('keyup', function (event) {
                if (event.key === 'Escape') {
                    setOpen(false);
                }
            });
        }

        // ---------------- Видео в «Загляните внутрь» ----------------
        var $modal = $('#video-modal');
        var player = document.getElementById('video-modal-player');

        if ($modal.length && player) {
            var $caption = $('#video-modal-caption');
            var lastFocus = null;

            var openVideo = function (src, title, poster) {
                if (!src) {
                    return;
                }
                lastFocus = document.activeElement;
                if (poster) {
                    player.setAttribute('poster', poster);
                } else {
                    player.removeAttribute('poster');
                }
                player.src = src;
                $caption.text(title || '');
                $modal.removeAttr('hidden');

                var playing = player.play();
                if (playing && typeof playing.catch === 'function') {
                    playing.catch(function () {
                        // автозапуск может быть заблокирован браузером — пользователь нажмёт play
                    });
                }
                $modal.find('.video-modal__close').trigger('focus');
            };

            var closeVideo = function () {
                player.pause();
                player.removeAttribute('src');
                player.load();
                $modal.attr('hidden', 'hidden');

                if (lastFocus && typeof lastFocus.focus === 'function') {
                    lastFocus.focus();
                }
            };

            $(document).on('click', '.js-video-open', function () {
                openVideo($(this).data('video'), $(this).data('title'), $(this).data('poster'));
            });

            $modal.on('click', '.js-video-close', function () {
                closeVideo();
            });

            $(document).on('keyup', function (event) {
                if (event.key === 'Escape' && $modal.is(':not([hidden])')) {
                    closeVideo();
                }
            });
        }
    });
})(jQuery);
