<div id="ethernet-tab"></div>
<div id="lister" style="font-size: large; float: right;">
    <a href="/show/listing/ethernet/ethernet" data-toggle="tooltip" data-placement="top" title="" data-i18n="[title]ethernet.list_tooltip">
        <i class="btn btn-default tab-btn fa fa-list-alt"></i>
    </a>
</div>
<div id="report_btn" style="font-size: large; float: right;">
    <a href="/show/report/ethernet/ethernet" data-toggle="tooltip" data-placement="top" title="" data-i18n="[title]ethernet.report_tooltip">
        <i class="btn btn-default tab-btn fa fa-bar-chart-o"></i>
    </a>
</div>
<h2><i class="fa fa-network-wired"></i> <span data-i18n="ethernet.clienttab"></span></h2>

<div id="ethernet-msg" data-i18n="listing.loading" class="col-lg-12 text-center"></div>

<script>
$(document).on('appReady', function(){
    var $scope = $('#ethernet-tab').closest('.tab-pane, #ethernet-tab').parent();
    if (!$scope.length) {
        $scope = $(document);
    }
    $scope.find('[data-toggle="tooltip"]').tooltip({
        placement: 'top',
        container: 'body'
    });

    // Prefer this order: identity/names near top, hex IDs at bottom
    var fieldOrder = [
        'BSD_Device_Name', 'bus', 'vendor_name', 'product_name',
        'link_active', 'current_link_speed', 'max_link_speed', 'current_media',
        'driver', 'mac_address', 'avb_support', 'usb_device_speed',
        'pcie_link_speed', 'pcie_link_width', 'device_type',
        'device_id', 'product_id', 'vendor_id', 'revision_id',
        'subsystem_id', 'subsystem_vendor_id'
    ];
    var skipThese = {id: 1, name: 1, serial_number: 1};

    function formatMbps(mbps) {
        if (mbps === null || mbps === '' || typeof mbps === 'undefined') {
            return '';
        }
        var n = parseFloat(mbps);
        if (isNaN(n)) {
            return String(mbps);
        }
        if (n >= 1000) {
            var gb = n / 1000;
            return (Math.floor(gb) === gb ? String(gb) : gb.toFixed(1)) + ' Gb/s';
        }
        return String(Math.round(n)) + ' Mb/s';
    }

    function isYesLike(value) {
        return /^(yes|true|1)$/i.test(String(value).trim());
    }

    function isNoLike(value) {
        return /^(no|false|0)$/i.test(String(value).trim());
    }

    function fillValueCell($td, prop, d) {
        var value = d[prop];

        if (prop === 'link_active') {
            var on = Number(value) === 1;
            $td.append(
                $('<span/>')
                    .addClass(on ? 'label label-success' : 'label label-danger')
                    .text(on ? i18n.t('yes') : i18n.t('no'))
            );
            return;
        }

        if (prop === 'avb_support') {
            if (isYesLike(value)) {
                $td.append($('<span/>').addClass('label label-success').text(String(value)));
            } else if (isNoLike(value)) {
                $td.append($('<span/>').addClass('label label-danger').text(String(value)));
            } else {
                $td.text(String(value));
            }
            return;
        }

        if (prop === 'current_link_speed') {
            var text = formatMbps(value);
            var cur = parseFloat(value);
            var max = parseFloat(d.max_link_speed);
            if (!isNaN(cur) && !isNaN(max) && cur < max) {
                $td.append($('<span/>').addClass('label label-info').text(text));
            } else {
                $td.text(text);
            }
            return;
        }

        if (prop === 'max_link_speed') {
            $td.text(formatMbps(value));
            return;
        }

        $td.text(String(value));
    }

    function appendRow($tbody, prop, d) {
        if (d[prop] == null || d[prop] === '') {
            return;
        }
        var $td = $('<td>');
        fillValueCell($td, prop, d);
        $tbody.append(
            $('<tr>').append(
                $('<th>').text(i18n.t('ethernet.' + prop)),
                $td
            )
        );
    }

    $.getJSON(appUrl + '/module/ethernet/get_data/' + serialNumber, function(data){

        if( ! data || data == "" || ! data.length){
            $('#ethernet-msg').text(i18n.t('ethernet.no_ethernet'));
            $('#ethernet-cnt').html("");
        } else {
            $('#ethernet-msg').text('');
            $('#ethernet-count-view').removeClass('hide');
            $('#ethernet-cnt').text(data.length);

            $.each(data, function(i,d){
                var $tbody = $('<tbody>');
                var seen = {};

                $.each(fieldOrder, function(_, prop){
                    if (skipThese[prop] || !Object.prototype.hasOwnProperty.call(d, prop)) {
                        return;
                    }
                    seen[prop] = 1;
                    appendRow($tbody, prop, d);
                });

                // Any remaining non-skipped fields
                for (var prop in d){
                    if (!Object.prototype.hasOwnProperty.call(d, prop)) {
                        continue;
                    }
                    if (skipThese[prop] || seen[prop]) {
                        continue;
                    }
                    appendRow($tbody, prop, d);
                }

                $('#ethernet-tab')
                    .append($('<h4>')
                        .append($('<i>')
                            .addClass('fa fa-network-wired'))
                        .append(document.createTextNode(' ' + (d.name || ''))))
                    .append($('<div style="max-width:550px;">')
                        .append($('<table>')
                            .addClass('table table-striped table-condensed')
                            .append($tbody)));
            });
        }
    });
});
</script>
