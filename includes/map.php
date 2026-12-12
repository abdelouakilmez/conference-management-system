<?php
/*
 * map.php — shows the venue on an OpenStreetMap map (no API key needed).
 * Uses $conf['latitude'] / $conf['longitude'] from conference_info.
 * Optional: $mapHeight (pixels) before including.
 */
$mapHeight = $mapHeight ?? 420;
$lat = $conf['latitude'];
$lng = $conf['longitude'];
?>
<div class="map-frame" style="min-height: <?= (int) $mapHeight ?>px">
    <?php if ($lat !== null && $lng !== null): ?>
        <?php
        $lat = (float) $lat;
        $lng = (float) $lng;
        $d = 0.008; // zoom: size of the visible area around the venue
        $bbox = ($lng - $d) . ',' . ($lat - $d / 2) . ',' . ($lng + $d) . ',' . ($lat + $d / 2);
        $mapUrl = 'https://www.openstreetmap.org/export/embed.html?bbox=' . rawurlencode($bbox)
                . '&layer=mapnik&marker=' . rawurlencode($lat . ',' . $lng);
        ?>
        <iframe src="<?= e($mapUrl) ?>" style="min-height: <?= (int) $mapHeight ?>px"
                title="Map showing the location of <?= e($conf['venue_name']) ?>" loading="lazy"></iframe>
    <?php else: ?>
        <div class="map-placeholder" style="min-height: <?= (int) $mapHeight ?>px">
            <i class="bi bi-pin-map mb-3"></i>
            <h3 class="h5">Map coming soon</h3>
            <p class="mb-0">The location will be displayed here as soon as the venue is announced.</p>
        </div>
    <?php endif; ?>
</div>
