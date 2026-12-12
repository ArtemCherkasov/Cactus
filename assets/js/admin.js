/* Админ-панель: повторяемые блоки и предупреждение о несохранённых изменениях. */
(function ($) {
    'use strict';

    $(function () {
        var dirty = false;
        var $form = $('[data-admin-form]');

        // Генерация уникального ID для строки
        function generateRowId() {
            return 'r' + Date.now() + '_' + Math.random().toString(36).substr(2, 6);
        }

        // Добавить блок — клонируем шаблон (append переносит узлы и опустошил бы его)
        $(document).on('click', '.js-rep-add', function () {
            var $rep = $(this).closest('[data-rep]');
            var template = $rep.find('.rep__template').prop('content');
            var html = template ? $(template).children().clone() : $();
            if (html.length) {
                var newId = generateRowId();
                // Заменяем старый ID в именах/идентификаторах на новый.
                // [for] нужен отдельно: подписи не имеют name и иначе остались бы с битой связью.
                html.find('[name], [for]').each(function () {
                    var $field = $(this);
                    $.each(['name', 'id', 'for'], function (_, attr) {
                        var value = $field.attr(attr);
                        if (value) {
                            $field.attr(attr, value.replace(/r\d+_[a-z0-9]+/, newId));
                        }
                    });
                });
                $rep.find('.rep__list').append(html);
                dirty = true;
            }
        });

        // Удалить блок
        $(document).on('click', '.js-rep-remove', function () {
            $(this).closest('.rep__row').remove();
            dirty = true;
        });

        // Превью выбранного файла: миниатюра меняется сразу, ещё до сохранения
        $(document).on('change', '.field__file-input', function () {
            var file = this.files && this.files[0];
            if (!file || !file.type) {
                return;
            }

            var $thumb = $(this).closest('.field__image-row').find('.field__thumb');
            var $capture = $(this).closest('.field--image').find('.js-poster-capture');

            if (file.type.indexOf('video/') === 0) {
                capturePoster(file, $thumb, $capture);
                dirty = true;
                return;
            }

            if (file.type.indexOf('image/') !== 0) {
                return;
            }
            if (!window.URL || typeof window.URL.createObjectURL !== 'function') {
                return;
            }

            var previous = $thumb.data('preview');
            if (previous) {
                window.URL.revokeObjectURL(previous);
            }

            var url = window.URL.createObjectURL(file);
            $thumb.data('preview', url);

            var $img = $thumb.find('.field__thumb-img');
            if ($img.length) {
                $img.attr('src', url);
            } else {
                $thumb.empty().append($('<img class="field__thumb-img" alt="">').attr('src', url));
            }

            dirty = true;
        });

        // Кадр из выбранного видео → скрытое поле poster_data (сохранится как превью)
        function capturePoster(file, $thumb, $capture) {
            if (!$capture.length || !window.URL || typeof window.URL.createObjectURL !== 'function') {
                return;
            }

            var url = window.URL.createObjectURL(file);
            var video = document.createElement('video');
            var finished = false;
            var cleaned = false;

            var cleanup = function () {
                if (cleaned) {
                    return;
                }
                cleaned = true;
                window.URL.revokeObjectURL(url);
                video.removeAttribute('src');
                if (typeof video.load === 'function') {
                    video.load();
                }
            };

            var draw = function () {
                if (finished) {
                    return;
                }
                finished = true;

                var width = video.videoWidth;
                var height = video.videoHeight;
                if (!width || !height) {
                    cleanup();
                    return;
                }

                // 4:3 — как у плитки галереи
                var targetWidth = 640;
                var targetHeight = 480;
                var ratio = targetWidth / targetHeight;
                var sourceWidth = width;
                var sourceHeight = height;
                var sourceX = 0;
                var sourceY = 0;

                if (width / height > ratio) {
                    sourceWidth = height * ratio;
                    sourceX = (width - sourceWidth) / 2;
                } else {
                    sourceHeight = width / ratio;
                    sourceY = (height - sourceHeight) / 2;
                }

                var canvas = document.createElement('canvas');
                canvas.width = targetWidth;
                canvas.height = targetHeight;
                canvas.getContext('2d').drawImage(
                    video, sourceX, sourceY, sourceWidth, sourceHeight, 0, 0, targetWidth, targetHeight
                );

                var data;
                try {
                    data = canvas.toDataURL('image/jpeg', 0.85);
                } catch (error) {
                    cleanup();
                    return;
                }

                $capture.val(data);
                $thumb.empty().append($('<img class="field__thumb-img" alt="">').attr('src', data));

                // Старое превью больше не соответствует новому видео
                var $posterHidden = $thumb.closest('.rep__row-main').find('input[type="hidden"][name$="[poster]"]');
                if ($posterHidden.length) {
                    $posterHidden.val('');
                    $posterHidden.closest('.field--image').find('.field__thumb')
                        .empty().append('<span class="field__thumb-empty">нет файла</span>');
                }

                cleanup();
            };

            video.preload = 'metadata';
            video.muted = true;
            video.playsInline = true;

            video.addEventListener('loadedmetadata', function () {
                if (!isFinite(video.duration) || video.duration <= 0) {
                    draw();
                    return;
                }
                video.currentTime = Math.min(1, video.duration * 0.25);
            });
            video.addEventListener('seeked', draw);
            video.addEventListener('loadeddata', function () {
                // На случай, если браузер не пришлёт seeked
                window.setTimeout(draw, 1500);
            });
            video.addEventListener('error', function () {
                finished = true;
                cleanup();
            });

            video.src = url;
            if (typeof video.load === 'function') {
                video.load();
            }
        }

        // Предупреждение при уходе с несохранённой формы
        if ($form.length) {
            $form.on('input change', ':input', function () {
                dirty = true;
            });
            $form.on('submit', function () {
                dirty = false;
            });
            $(window).on('beforeunload', function () {
                if (dirty) {
                    return 'Изменения ещё не сохранены.';
                }
            });
        }
    });
})(jQuery);
