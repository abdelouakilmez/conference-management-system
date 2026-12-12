<?php
/*
 * conference.php — functions that read conference data from the database:
 * general information, capacity / remaining places, program and labels.
 */

const TBA = 'To Be Announced';

const CATEGORY_LABELS = [
    'student'      => 'Student',
    'professional' => 'Professional',
    'academic'     => 'Academic',
];

const STATUS_LABELS = [
    'pending'   => 'Pending',
    'confirmed' => 'Confirmed',
    'rejected'  => 'Rejected',
    'waitlist'  => 'Waiting list',
];

const SESSION_TYPES = [
    'keynote'  => 'Keynote',
    'talk'     => 'Research Talk',
    'workshop' => 'Workshop',
    'panel'    => 'Panel',
    'break'    => 'Break',
    'other'    => 'General',
];

/** The single row of conference_info (cached for the current request). */
function get_conference(bool $refresh = false): array
{
    static $conference = null;
    if ($conference === null || $refresh) {
        $conference = db()->query('SELECT * FROM conference_info WHERE id = 1')->fetch();
        if (!$conference) {
            // Every page needs this row: without it, show a clear message instead of many PHP warnings
            error_log('conference_info row id = 1 is missing');
            service_unavailable('The table conference_info is empty: import database/nexus_conference.sql again.');
        }
    }
    return $conference;
}

/* ------------------------------------------------------------------
 * Dates
 * ------------------------------------------------------------------ */

/** "12 – 13 May 2027", "12 May 2027" or "To Be Announced". */
function conference_dates_label(array $conf): string
{
    if (empty($conf['start_date'])) {
        return TBA;
    }
    $start = new DateTime($conf['start_date']);
    if (empty($conf['end_date']) || $conf['end_date'] === $start->format('Y-m-d')) {
        return $start->format('j F Y');
    }
    $end = new DateTime($conf['end_date']);
    if ($start->format('Y-m') === $end->format('Y-m')) {
        return $start->format('j') . ' – ' . $end->format('j F Y');
    }
    return $start->format('j M') . ' – ' . $end->format('j M Y');
}

/** Number of days of the conference (from the dates, or from the program). */
function conference_day_count(array $conf): int
{
    if (!empty($conf['start_date']) && !empty($conf['end_date'])) {
        $start = new DateTime(substr($conf['start_date'], 0, 10));
        $end   = new DateTime($conf['end_date']);
        return max(1, $start->diff($end)->days + 1);
    }
    $max = (int) db()->query('SELECT COALESCE(MAX(day_number), 0) FROM programme')->fetchColumn();
    return max(1, $max);
}

/** Calendar date of a conference day ("Tuesday 12 May 2027"), or '' when the start date is not set. */
function day_date(int $dayNumber, array $conf, string $format = 'l j F Y'): string
{
    if (empty($conf['start_date'])) {
        return '';
    }
    $date = new DateTime(substr($conf['start_date'], 0, 10));
    $date->modify('+' . ($dayNumber - 1) . ' day');
    return $date->format($format);
}

/** "Day 1 — Tuesday 12 May 2027", or "Day 1" when the date is not known. */
function day_label(int $dayNumber, array $conf, bool $long = true): string
{
    $date = day_date($dayNumber, $conf, $long ? 'l j F Y' : 'D j M');
    return 'Day ' . $dayNumber . ($date ? ' — ' . $date : '');
}

/** Countdown target in ISO 8601 format for JavaScript, or '' when TBA. */
function countdown_target(array $conf): string
{
    return empty($conf['start_date']) ? '' : (new DateTime($conf['start_date']))->format(DateTime::ATOM);
}

function format_time(string $time): string
{
    return substr($time, 0, 5); // "09:30:00" -> "09:30"
}

/* ------------------------------------------------------------------
 * Registrations, capacity and waiting list
 * ------------------------------------------------------------------ */

/** Number of registrations for each status, e.g. ['pending' => 3, ...]. */
function registration_counts(): array
{
    $counts = ['pending' => 0, 'confirmed' => 0, 'rejected' => 0, 'waitlist' => 0];
    $rows = db()->query('SELECT status, COUNT(*) AS total FROM inscriptions GROUP BY status')->fetchAll();
    foreach ($rows as $row) {
        $counts[$row['status']] = (int) $row['total'];
    }
    $counts['total'] = array_sum($counts);
    return $counts;
}

/**
 * Remaining places = capacity - (confirmed + pending).
 * Rejected and waiting-list registrations are not counted.
 * Returns null when no capacity is set (unlimited).
 */
function remaining_places(?array $conf = null): ?int
{
    $conf = $conf ?? get_conference();
    if ($conf['capacity'] === null || $conf['capacity'] === '') {
        return null;
    }
    $taken = (int) db()->query("SELECT COUNT(*) FROM inscriptions WHERE status IN ('confirmed', 'pending')")->fetchColumn();
    return max(0, (int) $conf['capacity'] - $taken);
}

/**
 * Checks a status change made by an organizer (list page and edit page).
 * Returns an error message, or null when the change is allowed.
 *  - Moving a registration INTO the counted places (pending / confirmed)
 *    needs a free place.
 *  - The waiting list only exists when a capacity is set.
 */
function status_change_error(string $oldStatus, string $newStatus): ?string
{
    if (!array_key_exists($newStatus, STATUS_LABELS)) {
        return 'Invalid status.';
    }
    $countsBefore = in_array($oldStatus, ['pending', 'confirmed'], true);
    $countsAfter = in_array($newStatus, ['pending', 'confirmed'], true);
    $remaining = remaining_places();

    if (!$countsBefore && $countsAfter && $remaining !== null && $remaining <= 0) {
        return 'The conference is full: increase the capacity or reject another registration first.';
    }
    if ($newStatus === 'waitlist' && $oldStatus !== 'waitlist' && $remaining === null) {
        return 'No capacity is set, so there is no waiting list. Set a maximum capacity first (Conference info).';
    }
    return null;
}

/**
 * Bonus feature — automatic promotion from the waiting list.
 * Called after a registration is rejected or deleted, or after the
 * capacity is increased: the oldest waiting registrations become
 * "pending" as long as places are available.
 *
 * $keepId: a registration that an organizer has JUST moved to the waiting
 * list on purpose. It is skipped, otherwise it would be promoted back
 * immediately and the organizer's choice would be lost.
 *
 * Returns the number of promoted registrations.
 */
function promote_waitlist(?int $keepId = null): int
{
    $keepId = $keepId ?? 0; // 0 never matches a real id
    $remaining = remaining_places(get_conference(true));
    if ($remaining === null) {
        // No capacity limit any more: everybody on the waiting list is promoted
        $stmt = db()->prepare("UPDATE inscriptions SET status = 'pending' WHERE status = 'waitlist' AND id <> ?");
        $stmt->execute([$keepId]);
        return $stmt->rowCount();
    }
    if ($remaining <= 0) {
        return 0;
    }
    $stmt = db()->prepare("SELECT id FROM inscriptions WHERE status = 'waitlist' AND id <> :keep ORDER BY created_at, id LIMIT :limit");
    $stmt->bindValue(':keep', $keepId, PDO::PARAM_INT);
    $stmt->bindValue(':limit', $remaining, PDO::PARAM_INT);
    $stmt->execute();
    $ids = $stmt->fetchAll(PDO::FETCH_COLUMN);

    $update = db()->prepare("UPDATE inscriptions SET status = 'pending' WHERE id = ?");
    foreach ($ids as $id) {
        $update->execute([$id]);
    }
    return count($ids);
}

/**
 * Builds the WHERE part of the registrations search (dashboard list + CSV export).
 * $filters comes from $_GET: q (text), status, category, session (program id).
 * Returns [$whereSql, $params] to be used in a prepared statement.
 */
function registration_filters(array $filters): array
{
    $where = [];
    $params = [];

    $q = trim((string) ($filters['q'] ?? ''));
    if ($q !== '') {
        // "NX-00012" or "12" searches by reference number
        if (preg_match('/^(?:NX-)?0*(\d+)$/i', $q, $match)) {
            $where[] = '(i.id = ? OR i.phone LIKE ?)';
            $params[] = (int) $match[1];
            $params[] = '%' . $q . '%';
        } else {
            $where[] = '(i.first_name LIKE ? OR i.last_name LIKE ? OR i.email LIKE ? OR i.organization LIKE ? OR CONCAT(i.first_name, \' \', i.last_name) LIKE ?)';
            for ($n = 0; $n < 5; $n++) {
                $params[] = '%' . $q . '%';
            }
        }
    }
    if (array_key_exists($filters['status'] ?? '', STATUS_LABELS)) {
        $where[] = 'i.status = ?';
        $params[] = $filters['status'];
    }
    if (array_key_exists($filters['category'] ?? '', CATEGORY_LABELS)) {
        $where[] = 'i.category = ?';
        $params[] = $filters['category'];
    }
    if (!empty($filters['session']) && ctype_digit((string) $filters['session'])) {
        $where[] = 'EXISTS (SELECT 1 FROM inscription_sessions s WHERE s.inscription_id = i.id AND s.programme_id = ?)';
        $params[] = (int) $filters['session'];
    }

    return [$where ? 'WHERE ' . implode(' AND ', $where) : '', $params];
}

/* ------------------------------------------------------------------
 * Program
 * ------------------------------------------------------------------ */

/** All sessions with their speaker, grouped by day: [1 => [...], 2 => [...]]. */
function get_program_by_day(): array
{
    $sql = 'SELECT p.*, i.full_name AS speaker_name, i.affiliation AS speaker_affiliation
            FROM programme p
            LEFT JOIN intervenants i ON i.id = p.speaker_id
            ORDER BY p.day_number, p.start_time, p.id';
    $days = [];
    foreach (db()->query($sql)->fetchAll() as $session) {
        $days[(int) $session['day_number']][] = $session;
    }
    return $days;
}

/** Bootstrap-friendly status badge. */
function status_badge(string $status): string
{
    $label = STATUS_LABELS[$status] ?? ucfirst($status);
    return '<span class="status-badge status-' . e($status) . '">' . e($label) . '</span>';
}
