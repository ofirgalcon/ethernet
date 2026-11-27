<div class="col-lg-4 col-md-6">
    <div class="panel panel-default" id="ethernet_speed-widget">
        <div
            class="panel-heading"
            data-toggle="tooltip"
            data-placement="top"
            data-i18n="[title]ethernet.tooltips.speeds"
            data-container="body">
            <h3 class="panel-title"><i class="fa fa-tachometer"></i>
                <span data-i18n="ethernet.speeds"></span>
                <span class="counter badge"></span>
                <list-link data-url="/show/listing/ethernet/ethernet"></list-link>
            </h3>
        </div>
        <div class="list-group scroll-box"></div>
    </div><!-- /panel -->
</div><!-- /col -->

<script>
$(document).on('appUpdate', function(e, lang) {

    var $panel = $('#ethernet_speed-widget');
    var box = $panel.find('div.scroll-box');

    $panel.find('[data-toggle="tooltip"]').tooltip({
        placement: 'top',
        container: 'body'
    });

    $.getJSON(appUrl + '/module/ethernet/get_ethernet_speed', function(data) {

        box.empty();

        if (data.length) {
            $.each(data, function(i, d) {
                var badge = '<span class="badge pull-right">' + d.count + '</span>';
                if (!d.max_link_speed && d.max_link_speed !== 0) {
                    box.append('<span class="list-group-item">' + i18n.t('empty') + badge + '</span>');
                } else {
                    // Hash uses raw Mbps so server-side listing search matches the integer column
                    var label = d.max_link_speed_label || d.max_link_speed;
                    box.append(
                        $('<a>')
                            .addClass('list-group-item')
                            .attr('href', appUrl + '/show/listing/ethernet/ethernet#' + encodeURIComponent(d.max_link_speed))
                            .text(label)
                            .append(badge)
                    );
                }
            });
            $panel.find('.counter').text(data.length);
        } else {
            box.append('<span class="list-group-item">' + i18n.t('ethernet.no_ethernet') + '</span>');
            $panel.find('.counter').text('');
        }
    });
});
</script>
