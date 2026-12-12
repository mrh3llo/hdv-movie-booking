(function ($) {
    'use strict';

    function setStatus($dot, $text, ok, label) {
        $dot.removeClass('is-ok is-down').addClass(ok ? 'is-ok' : 'is-down');
        $text.text(label);
    }

    $(function () {
        var $button = $('#health-refresh');
        var $panel = $('#health-panel');

        if (!$button.length || !$panel.length) {
            return;
        }

        $button.on('click', function () {
            var url = $panel.data('health-url');

            $button.prop('disabled', true);
            $('#health-loading').removeClass('hide');
            $('#health-error').addClass('hide');

            $.ajax({
                url: url,
                method: 'GET',
                dataType: 'json',
                cache: false,
                timeout: 8000
            }).done(function (response) {
                var data = response.data || {};
                var database = data.database || {};
                var apiOk = data.status === 'ok';
                var dbOk = database.status === 'ok';

                $panel.removeClass('panel-success panel-danger').addClass(apiOk ? 'panel-success' : 'panel-danger');
                setStatus($('#health-status'), $('#health-status-text'), apiOk, apiOk ? 'Hoạt động' : 'Suy giảm');
                setStatus($('#health-database'), $('#health-database-text'), dbOk, dbOk ? 'Kết nối tốt' : 'Không kết nối được');

                $('#health-environment').text(data.environment || '—');
                $('#health-version').text(data.version || '—');
                $('#health-time').text(data.time || '—');
            }).fail(function (xhr) {
                var message = (xhr.responseJSON && xhr.responseJSON.error && xhr.responseJSON.error.message)
                    ? xhr.responseJSON.error.message
                    : 'Không kết nối được API. Kiểm tra máy chủ API đang chạy.';

                $panel.removeClass('panel-success').addClass('panel-danger');
                setStatus($('#health-status'), $('#health-status-text'), false, 'Không xác định');
                setStatus($('#health-database'), $('#health-database-text'), false, 'Không xác định');
                $('#health-error').text(message).removeClass('hide');
            }).always(function () {
                $('#health-loading').addClass('hide');
                $button.prop('disabled', false);
            });
        });
    });
})(jQuery);

(function ($) {
    'use strict';

    $(function () {
        var $seatMap = $('.seat-map');
        if (!$seatMap.length) {
            return;
        }

        function refreshSelection() {
            var $checked = $seatMap.find('input[name="seatIds[]"]:checked');
            var names = [];
            var total = 0;

            $checked.each(function () {
                var $label = $(this).closest('.seat-toggle');
                names.push($label.data('seat'));
                total += parseInt($label.data('price'), 10) || 0;
                $label.addClass('is-selected');
            });

            $seatMap.find('.seat-toggle').not($checked.closest('.seat-toggle')).removeClass('is-selected');
            $('#selected-seats').text(names.length ? names.join(', ') : 'Chưa chọn');
            $('#selected-total').text(total.toLocaleString('vi-VN') + ' ₫');
            $('#hold-submit').prop('disabled', names.length === 0);

            if ($checked.length >= 8) {
                $seatMap.find('input[name="seatIds[]"]:not(:checked)').prop('disabled', true)
                    .closest('.seat-toggle').addClass('disabled');
            } else {
                $seatMap.find('input[name="seatIds[]"]:not(:checked)').each(function () {
                    var $input = $(this);
                    var $label = $input.closest('.seat-toggle');
                    if (!$label.hasClass('is-held') && !$label.hasClass('is-sold') && !$label.hasClass('is-unavailable')) {
                        $input.prop('disabled', false);
                        $label.removeClass('disabled');
                    }
                });
            }
        }

        $seatMap.on('change', 'input[name="seatIds[]"]', refreshSelection);
        refreshSelection();

        $('#hold-submit').on('click', function () {
            if (!$seatMap.find('input[name="seatIds[]"]:checked').length) {
                return false;
            }
        });
    });
})(jQuery);

/* Đếm ngược thời gian giữ ghế ở trang thanh toán. */
(function ($) {
    'use strict';

    $(function () {
        var $counter = $('#hold-countdown');
        if (!$counter.length) {
            return;
        }
        var expiresAt = $counter.data('expires-at');
        if (!expiresAt) {
            return;
        }
        var expires = new Date(String(expiresAt).replace(' ', 'T')).getTime();
        function tick() {
            var remaining = Math.max(0, Math.floor((expires - Date.now()) / 1000));
            var minutes = Math.floor(remaining / 60);
            var seconds = String(remaining % 60).padStart(2, '0');
            $counter.text(minutes + ':' + seconds);
            if (remaining === 0) {
                $counter.addClass('text-danger');
                $('#payment-submit').prop('disabled', true);
            }
        }
        tick();
        window.setInterval(tick, 1000);
    });
})(jQuery);

/* Phase 02: chặn bấm gửi lặp khi form đang xử lý. */
(function ($) {
    'use strict';

    $(function () {
        $('form[data-loading]').on('submit', function () {
            var $form = $(this);
            if ($form.data('submitting')) {
                return false;
            }
            $form.data('submitting', true);
            $form.find('button[type="submit"]').prop('disabled', true).addClass('is-loading');
        });
    });
})(jQuery);
