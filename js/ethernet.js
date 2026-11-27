/**
 * Format Mbps integer as human-readable link speed.
 */
function ethernetFormatMbpsLabel(mbps) {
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

function ethernetIsYesLike(value) {
    return /^(yes|true|1)$/i.test(String(value).trim());
}

function ethernetIsNoLike(value) {
    return /^(no|false|0)$/i.test(String(value).trim());
}

/**
 * Max link speed (plain text Mbps → Gb/s).
 */
var formatEthernetMbps = function(colNumber, row){
    var col = $('td:eq('+colNumber+')', row),
        raw = col.text();
    if (raw === '' || raw === null || raw === 'Unknown') {
        return;
    }
    if (isNaN(parseFloat(raw))) {
        return;
    }
    col.text(ethernetFormatMbpsLabel(raw));
};

/**
 * Current link speed; label-info when slower than max (adjacent next column).
 */
var formatEthernetCurrentMbps = function(colNumber, row){
    var col = $('td:eq('+colNumber+')', row),
        raw = col.text();
    if (raw === '' || raw === null || raw === 'Unknown') {
        return;
    }
    var current = parseFloat(raw);
    if (isNaN(current)) {
        return;
    }
    var label = ethernetFormatMbpsLabel(current);
    // Listing keeps current_link_speed immediately before max_link_speed
    var max = parseFloat($('td:eq('+(colNumber+1)+')', row).text());
    if (!isNaN(max) && current < max) {
        col.html($('<span/>').addClass('label label-info').text(label));
    } else {
        col.text(label);
    }
};

/**
 * Format link_active 1/0 for listings.
 */
var formatEthernetLinkActive = function(colNumber, row){
    var col = $('td:eq('+colNumber+')', row),
        raw = col.text();
    if (raw === '1') {
        col.html($('<span/>').addClass('label label-success').text(i18n.t('yes')));
    } else if (raw === '0') {
        col.html($('<span/>').addClass('label label-danger').text(i18n.t('no')));
    }
};

/**
 * Format AVB Yes/No (and true/false/1/0) for listings.
 */
var formatEthernetAvb = function(colNumber, row){
    var col = $('td:eq('+colNumber+')', row),
        raw = col.text();
    if (raw === '' || raw === null) {
        return;
    }
    if (ethernetIsYesLike(raw)) {
        col.html($('<span/>').addClass('label label-success').text(raw));
    } else if (ethernetIsNoLike(raw)) {
        col.html($('<span/>').addClass('label label-danger').text(raw));
    }
};

window.formatEthernetMbps = formatEthernetMbps;
window.formatEthernetCurrentMbps = formatEthernetCurrentMbps;
window.formatEthernetLinkActive = formatEthernetLinkActive;
window.formatEthernetAvb = formatEthernetAvb;
