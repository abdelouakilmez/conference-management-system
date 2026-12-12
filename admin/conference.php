<?php
/*
 * admin/conference.php — Edit the general information of the conference
 * (title, theme, description, objectives, audience, topics, dates, venue,
 *  address, map coordinates, capacity, contacts and social media).
 */
define('IN_ADMIN', true);
require_once __DIR__ . '/../includes/init.php';
require_login();

$conf = get_conference();
$errors = [];
$form = $conf; // values displayed in the form

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        flash('danger', 'Session expired, please try again.');
        redirect('conference.php');
    }

    $form = [
        'title'           => post('title', 150),
        'theme'           => post('theme', 255),
        'description'     => post('description', 2000),
        'context'         => post('context', 4000),
        'objectives'      => post('objectives', 4000),
        'target_audience' => post('target_audience', 4000),
        'topics'          => post('topics', 4000),
        'start_date'      => post('start_date', 20),
        'end_date'        => post('end_date', 10),
        'venue_name'      => post('venue_name', 150),
        'address'         => post('address', 255),
        'latitude'        => post('latitude', 12),
        'longitude'       => post('longitude', 12),
        'capacity'        => post('capacity', 7),
        'contact_email'   => post('contact_email', 150),
        'contact_phone'   => post('contact_phone', 30),
        'facebook_url'    => post('facebook_url', 255),
        'instagram_url'   => post('instagram_url', 255),
        'linkedin_url'    => post('linkedin_url', 255),
        'x_url'           => post('x_url', 255),
    ];

    // Required texts
    foreach (['title' => 'Title', 'theme' => 'Theme', 'description' => 'Description', 'venue_name' => 'Venue name', 'address' => 'Address'] as $field => $label) {
        if ($form[$field] === '') {
            $errors[$field] = $label . ' is required (write "To Be Announced" if unknown).';
        }
    }

    // Dates: start = date + time, end = date (both optional)
    // strict_date() refuses impossible dates such as 2027-02-31 (PHP would silently turn it into 3 March)
    $start = $form['start_date'] !== '' ? strict_date($form['start_date'], ['Y-m-d\TH:i', 'Y-m-d\TH:i:s']) : null;
    $end = $form['end_date'] !== '' ? strict_date($form['end_date'], ['Y-m-d']) : null;
    if ($form['start_date'] !== '' && !$start) {
        $errors['start_date'] = 'Invalid start date.';
    }
    if ($form['end_date'] !== '' && !$end) {
        $errors['end_date'] = 'Invalid end date.';
    }
    if ($end && !$start) {
        $errors['end_date'] = 'Set the start date first.';
    }
    if ($start && $end && $end->format('Y-m-d') < $start->format('Y-m-d')) {
        $errors['end_date'] = 'The end date must be after the start date.';
    }

    // Coordinates: both or none
    $hasLat = $form['latitude'] !== '';
    $hasLng = $form['longitude'] !== '';
    if ($hasLat !== $hasLng) {
        $errors['latitude'] = 'Enter both latitude and longitude, or leave both empty.';
    } elseif ($hasLat) {
        if (!is_numeric($form['latitude']) || abs((float) $form['latitude']) > 90) {
            $errors['latitude'] = 'Latitude must be a number between -90 and 90.';
        }
        if (!is_numeric($form['longitude']) || abs((float) $form['longitude']) > 180) {
            $errors['longitude'] = 'Longitude must be a number between -180 and 180.';
        }
    }

    // Capacity: empty = unlimited
    if ($form['capacity'] !== '' && (!ctype_digit($form['capacity']) || (int) $form['capacity'] < 1)) {
        $errors['capacity'] = 'Capacity must be a whole number greater than 0 (or empty for no limit).';
    }

    // Contacts
    if ($form['contact_email'] !== '' && !is_valid_email($form['contact_email'])) {
        $errors['contact_email'] = 'Invalid e-mail address.';
    }
    if ($form['contact_phone'] !== '' && !is_valid_phone($form['contact_phone'])) {
        $errors['contact_phone'] = 'Invalid phone number.';
    }
    foreach (['facebook_url', 'instagram_url', 'linkedin_url', 'x_url'] as $field) {
        if ($form[$field] !== '' && !is_valid_url($form[$field])) {
            $errors[$field] = 'Enter a full link starting with https://';
        }
    }

    if (!$errors) {
        $nullIfEmpty = fn($value) => $value === '' ? null : $value;

        $stmt = db()->prepare(
            'UPDATE conference_info SET
                title = :title, theme = :theme, description = :description, context = :context,
                objectives = :objectives, target_audience = :target_audience, topics = :topics,
                start_date = :start_date, end_date = :end_date, venue_name = :venue_name, address = :address,
                latitude = :latitude, longitude = :longitude, capacity = :capacity,
                contact_email = :contact_email, contact_phone = :contact_phone,
                facebook_url = :facebook_url, instagram_url = :instagram_url, linkedin_url = :linkedin_url, x_url = :x_url
             WHERE id = 1'
        );
        $stmt->execute([
            ':title'           => $form['title'],
            ':theme'           => $form['theme'],
            ':description'     => $form['description'],
            ':context'         => $nullIfEmpty($form['context']),
            ':objectives'      => $nullIfEmpty($form['objectives']),
            ':target_audience' => $nullIfEmpty($form['target_audience']),
            ':topics'          => $nullIfEmpty($form['topics']),
            ':start_date'      => $start ? $start->format('Y-m-d H:i:s') : null,
            ':end_date'        => $end ? $end->format('Y-m-d') : null,
            ':venue_name'      => $form['venue_name'],
            ':address'         => $form['address'],
            ':latitude'        => $hasLat ? (float) $form['latitude'] : null,
            ':longitude'       => $hasLng ? (float) $form['longitude'] : null,
            ':capacity'        => $form['capacity'] === '' ? null : (int) $form['capacity'],
            ':contact_email'   => $nullIfEmpty($form['contact_email']),
            ':contact_phone'   => $nullIfEmpty($form['contact_phone']),
            ':facebook_url'    => $nullIfEmpty($form['facebook_url']),
            ':instagram_url'   => $nullIfEmpty($form['instagram_url']),
            ':linkedin_url'    => $nullIfEmpty($form['linkedin_url']),
            ':x_url'           => $nullIfEmpty($form['x_url']),
        ]);

        // More places? Promote people from the waiting list automatically.
        $promoted = promote_waitlist();
        flash('success', 'Conference information saved.' . ($promoted ? " $promoted registration(s) promoted from the waiting list." : ''));
        redirect('conference.php');
    }
} else {
    // Format database values for the HTML inputs
    $form['start_date'] = $conf['start_date'] ? date('Y-m-d\TH:i', strtotime($conf['start_date'])) : '';
}

/** Print an input with its label and error message. */
function input_field(array $form, array $errors, string $name, string $label, string $type = 'text', string $help = '', string $attributes = ''): void
{
    $invalid = isset($errors[$name]) ? ' is-invalid' : '';
    echo '<label class="form-label" for="' . $name . '">' . e($label) . '</label>';
    echo '<input class="form-control' . $invalid . '" type="' . $type . '" id="' . $name . '" name="' . $name . '" value="' . e($form[$name] ?? '') . '" ' . $attributes . '>';
    if ($help) {
        echo '<div class="form-text">' . e($help) . '</div>';
    }
    if ($invalid) {
        echo '<div class="invalid-feedback">' . e($errors[$name]) . '</div>';
    }
}
function textarea_field(array $form, array $errors, string $name, string $label, int $rows = 4, string $help = ''): void
{
    $invalid = isset($errors[$name]) ? ' is-invalid' : '';
    echo '<label class="form-label" for="' . $name . '">' . e($label) . '</label>';
    echo '<textarea class="form-control' . $invalid . '" id="' . $name . '" name="' . $name . '" rows="' . $rows . '">' . e($form[$name] ?? '') . '</textarea>';
    if ($help) {
        echo '<div class="form-text">' . e($help) . '</div>';
    }
    if ($invalid) {
        echo '<div class="invalid-feedback">' . e($errors[$name]) . '</div>';
    }
}

$pageTitle = 'Conference information';
$pageSubtitle = 'Everything displayed on the public website. Empty optional fields are shown as "To Be Announced".';
$activeAdmin = 'conference';
require __DIR__ . '/../includes/admin_header.php';
?>

<?php if ($errors): ?>
    <div class="alert alert-danger">Some fields are not valid. Please check the highlighted fields.</div>
<?php endif; ?>

<form method="post" action="conference.php" novalidate>
    <?= csrf_field() ?>
    <div class="row g-4">
        <div class="col-xl-7">
            <div class="panel">
                <h2 class="panel-title">Presentation</h2>
                <div class="row g-3">
                    <div class="col-md-6"><?php input_field($form, $errors, 'title', 'Conference title', 'text', '', 'required maxlength="150"'); ?></div>
                    <div class="col-md-6"><?php input_field($form, $errors, 'theme', 'Theme', 'text', '', 'required maxlength="255"'); ?></div>
                    <div class="col-12"><?php textarea_field($form, $errors, 'description', 'General description', 3); ?></div>
                    <div class="col-12"><?php textarea_field($form, $errors, 'context', 'Context', 4); ?></div>
                    <div class="col-12"><?php textarea_field($form, $errors, 'objectives', 'Scientific and educational objectives', 5, 'One objective per line.'); ?></div>
                    <div class="col-md-6"><?php textarea_field($form, $errors, 'target_audience', 'Target audience', 5, 'One group per line.'); ?></div>
                    <div class="col-md-6"><?php textarea_field($form, $errors, 'topics', 'Topics covered', 5, 'One topic per line.'); ?></div>
                </div>
            </div>
        </div>

        <div class="col-xl-5">
            <div class="panel">
                <h2 class="panel-title">Dates &amp; capacity</h2>
                <div class="row g-3">
                    <div class="col-sm-7"><?php input_field($form, $errors, 'start_date', 'Start (date and time)', 'datetime-local', 'Used by the countdown. Empty = To Be Announced.'); ?></div>
                    <div class="col-sm-5"><?php input_field($form, $errors, 'end_date', 'End date', 'date'); ?></div>
                    <div class="col-12"><?php input_field($form, $errors, 'capacity', 'Maximum capacity', 'number', 'Leave empty for no limit. Remaining = capacity − (confirmed + pending).', 'min="1" step="1"'); ?></div>
                </div>
            </div>

            <div class="panel">
                <h2 class="panel-title">Venue &amp; map</h2>
                <div class="row g-3">
                    <div class="col-12"><?php input_field($form, $errors, 'venue_name', 'Venue name', 'text', '', 'required maxlength="150"'); ?></div>
                    <div class="col-12"><?php input_field($form, $errors, 'address', 'Full address', 'text', '', 'required maxlength="255"'); ?></div>
                    <div class="col-6"><?php input_field($form, $errors, 'latitude', 'Latitude', 'text', 'e.g. 36.365000', 'inputmode="decimal"'); ?></div>
                    <div class="col-6"><?php input_field($form, $errors, 'longitude', 'Longitude', 'text', 'e.g. 6.614700', 'inputmode="decimal"'); ?></div>
                    <div class="col-12 form-hint-list">Tip: on openstreetmap.org, right-click the venue → "Show address" to read its coordinates.</div>
                </div>
            </div>

            <div class="panel">
                <h2 class="panel-title">Contacts &amp; social media</h2>
                <div class="row g-3">
                    <div class="col-sm-6"><?php input_field($form, $errors, 'contact_email', 'Contact e-mail', 'email'); ?></div>
                    <div class="col-sm-6"><?php input_field($form, $errors, 'contact_phone', 'Contact phone', 'tel'); ?></div>
                    <div class="col-12"><?php input_field($form, $errors, 'facebook_url', 'Facebook link', 'url', '', 'placeholder="https://"'); ?></div>
                    <div class="col-12"><?php input_field($form, $errors, 'instagram_url', 'Instagram link', 'url', '', 'placeholder="https://"'); ?></div>
                    <div class="col-12"><?php input_field($form, $errors, 'linkedin_url', 'LinkedIn link', 'url', '', 'placeholder="https://"'); ?></div>
                    <div class="col-12"><?php input_field($form, $errors, 'x_url', 'X (Twitter) link', 'url', 'Only official accounts. Empty links are hidden on the website.', 'placeholder="https://"'); ?></div>
                </div>
            </div>
        </div>
    </div>

    <div class="d-flex gap-2 justify-content-end">
        <a href="../index.php" target="_blank" class="btn btn-outline-forest">Preview website</a>
        <button type="submit" class="btn btn-primary"><i class="bi bi-check2 me-1"></i>Save changes</button>
    </div>
</form>

<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
