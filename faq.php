<?php
/*
 * faq.php — Frequently asked questions   (Aymen — Conference Information)
 * Bootstrap accordion. Questions are grouped by category in a PHP array
 * so they are easy to edit. Dates, venue and capacity come from the database.
 */
require_once __DIR__ . '/includes/init.php';

$conf = get_conference();
$remaining = remaining_places($conf);
$dates = conference_dates_label($conf);
$capacityText = $remaining === null
    ? 'The number of places has not been limited yet.'
    : 'The conference has ' . (int) $conf['capacity'] . ' places; ' . $remaining . ' are still available right now.';

$faq = [
    'Registration' => [
        ['How do I register?',
         'Fill in the <a href="registration.php">registration form</a> with your personal information, your participant category and the sessions you would like to attend. You will see a confirmation with your reference number right after submitting.'],
        ['Is the number of places limited?',
         e($capacityText) . ' When the conference is full, new participants can join an automatic waiting list and are promoted as soon as a place becomes free.'],
        ['What happens after I register?',
         'Your registration is first marked as <strong>pending</strong>. The organizing team then reviews it and marks it as <strong>confirmed</strong> (or rejected, for example if a required document is missing).'],
        ['Which documents do students need?',
         'Students must upload a proof of enrollment (enrollment certificate or student card) as a PDF, JPG, PNG or WebP file of 5 MB maximum. The upload field appears automatically when you choose the "Student" category.'],
    ],
    'Fees' => [
        ['How much does registration cost?',
         'Registration fees are <span class="tba">To Be Announced</span>. They will be published on this page and on the registration form as soon as they are officially decided.'],
    ],
    'Cancellation' => [
        ['How can I cancel or change my registration?',
         'Send a message with the e-mail address you registered with through the <a href="contact.php">contact form</a>. Cancelling early frees your place for a participant on the waiting list.'],
    ],
    'Access & venue' => [
        ['When and where does the conference take place?',
         'Dates: <strong>' . e($dates) . '</strong>. Venue: <strong>' . e($conf['venue_name']) . '</strong>. The map and the full address are available on the <a href="venue.php">venue page</a>.'],
        ['Is the venue accessible to people with reduced mobility?',
         'Please contact the organizers before the event so we can plan any assistance you need.'],
    ],
    'Conference activities' => [
        ['What kind of sessions are offered?',
         'The <a href="program.php">program</a> includes keynotes, research talks, panels and hands-on workshops covering the conference topics.'],
        ['Will catering be provided?',
         'Catering details (coffee breaks, meals) are <span class="tba">To Be Announced</span> and will be shared with registered participants.'],
        ['Will I receive a certificate of attendance?',
         'Certificate details are <span class="tba">To Be Announced</span>. Confirmed participants will be informed by the organizing team.'],
    ],
];

$pageTitle = 'FAQ';
$activePage = 'faq';
require __DIR__ . '/includes/header.php';
?>

<header class="page-hero">
    <div class="container">
        <span class="eyebrow">FAQ</span>
        <h1>Frequently asked questions</h1>
        <p>Registration, fees, cancellation, access and activities: the answers to the most common questions.</p>
    </div>
</header>

<section class="section">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-9">
                <div class="accordion nexus-accordion" id="faqAccordion">
                    <?php $number = 0; foreach ($faq as $category => $questions): ?>
                        <h2 class="faq-category"><?= e($category) ?></h2>
                        <?php foreach ($questions as [$question, $answer]): $number++; ?>
                            <div class="accordion-item">
                                <h3 class="accordion-header" id="faqHeading<?= $number ?>">
                                    <button class="accordion-button<?= $number === 1 ? '' : ' collapsed' ?>" type="button"
                                            data-bs-toggle="collapse" data-bs-target="#faqCollapse<?= $number ?>"
                                            aria-expanded="<?= $number === 1 ? 'true' : 'false' ?>" aria-controls="faqCollapse<?= $number ?>">
                                        <?= e($question) ?>
                                    </button>
                                </h3>
                                <div id="faqCollapse<?= $number ?>" class="accordion-collapse collapse<?= $number === 1 ? ' show' : '' ?>"
                                     aria-labelledby="faqHeading<?= $number ?>" data-bs-parent="#faqAccordion">
                                    <div class="accordion-body"><?= $answer /* trusted HTML written above, dynamic parts escaped */ ?></div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endforeach; ?>
                </div>

                <div class="nexus-card mt-5 d-md-flex align-items-center justify-content-between gap-4">
                    <div>
                        <h2 class="h4 mb-1">Still have a question?</h2>
                        <p class="text-muted-nexus mb-md-0">Send a message to the organizing team.</p>
                    </div>
                    <a href="contact.php" class="btn btn-primary">Contact us</a>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
