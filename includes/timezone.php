<?php
/**
 * SkillSync Centralized Date/Time & Timezone Management
 * Supports full IANA timezone database with canonical UTC storage and localized viewer display.
 */

// Ensure PHP defaults to canonical UTC
date_default_timezone_set('UTC');

/**
 * Returns the viewer's effective IANA timezone.
 * Hierarchy:
 *  1. Saved user preference in database (if logged in and set)
 *  2. Session timezone preference (if set)
 *  3. Detected browser cookie 'user_tz'
 *  4. Fallback: 'UTC'
 */
function getUserTimezone() {
    static $resolvedTz = null;
    if ($resolvedTz !== null) {
        return $resolvedTz;
    }

    // 1. Saved user preference from database
    if (function_exists('isLoggedIn') && isLoggedIn()) {
        $user = function_exists('getCurrentUser') ? getCurrentUser() : null;
        if ($user && !empty($user['timezone']) && isValidTimezone($user['timezone'])) {
            $resolvedTz = $user['timezone'];
            return $resolvedTz;
        }
    }

    // 2. Session timezone
    if (!empty($_SESSION['user_tz']) && isValidTimezone($_SESSION['user_tz'])) {
        $resolvedTz = $_SESSION['user_tz'];
        return $resolvedTz;
    }

    // 3. Browser auto-detected cookie
    if (!empty($_COOKIE['user_tz'])) {
        $cookieTz = urldecode($_COOKIE['user_tz']);
        if (isValidTimezone($cookieTz)) {
            $resolvedTz = $cookieTz;
            return $resolvedTz;
        }
    }

    // 4. Default fallback
    $resolvedTz = 'UTC';
    return $resolvedTz;
}

/**
 * Validate that an identifier exists in the IANA timezone database
 */
function isValidTimezone($tzIdentifier) {
    if (!$tzIdentifier || !is_string($tzIdentifier)) return false;
    static $validIdentifiers = null;
    if ($validIdentifiers === null) {
        $validIdentifiers = array_flip(DateTimeZone::listIdentifiers());
    }
    return isset($validIdentifiers[$tzIdentifier]);
}

/**
 * Format a canonical UTC timestamp string or unix timestamp into the viewer's local timezone.
 * Example format: 'M j, Y \a\t g:i A' -> "Sep 16, 2026 at 5:30 PM"
 */
function formatUserDateTime($utcTimestamp, $format = 'M j, Y \a\t g:i A', $userTz = null) {
    if (empty($utcTimestamp)) return '';
    try {
        $dt = createUtcDateTime($utcTimestamp);
        $targetTz = ($userTz && isValidTimezone($userTz)) ? $userTz : getUserTimezone();
        $dt = $dt->setTimezone(new DateTimeZone($targetTz));
        return $dt->format($format);
    } catch (\Exception $e) {
        return (string)$utcTimestamp;
    }
}

/**
 * Format a canonical UTC timestamp with timezone abbreviation (e.g. "Sep 16, 2026 at 5:30 PM IST")
 */
function formatUserDateTimeWithTz($utcTimestamp, $userTz = null) {
    return formatUserDateTime($utcTimestamp, 'M j, Y \a\t g:i A T', $userTz);
}

/**
 * Format a canonical UTC timestamp for time-only display (e.g. "5:30 PM" in chat)
 */
function formatUserTime($utcTimestamp, $format = 'g:i A', $userTz = null) {
    return formatUserDateTime($utcTimestamp, $format, $userTz);
}

/**
 * Format a canonical UTC timestamp for date-only display (e.g. "Sep 16, 2026")
 */
function formatUserDate($utcTimestamp, $format = 'M j, Y', $userTz = null) {
    return formatUserDateTime($utcTimestamp, $format, $userTz);
}

/**
 * Helper to parse any UTC timestamp (string or integer) into a UTC DateTime object
 */
function createUtcDateTime($utcTimestamp) {
    if (is_numeric($utcTimestamp)) {
        $dt = new DateTime('@' . (int)$utcTimestamp);
        $dt->setTimezone(new DateTimeZone('UTC'));
        return $dt;
    }
    // String like "2026-09-16 12:00:00"
    return new DateTime((string)$utcTimestamp, new DateTimeZone('UTC'));
}

/**
 * Convert user-entered local date & time into canonical UTC for storage.
 * Used for session scheduling.
 */
function convertLocalToUtc($dateStr, $timeStr, $sourceTz = null) {
    $tzName = ($sourceTz && isValidTimezone($sourceTz)) ? $sourceTz : getUserTimezone();
    $sourceTzObj = new DateTimeZone($tzName);

    // Combine date and time (e.g. "2026-09-20 18:00:00")
    $localStr = trim($dateStr) . ' ' . trim($timeStr);
    $dt = new DateTime($localStr, $sourceTzObj);

    // Convert to canonical UTC
    $dt->setTimezone(new DateTimeZone('UTC'));

    return [
        'canonical_utc'  => $dt->format('Y-m-d H:i:s'),
        'utc_date'       => $dt->format('Y-m-d'),
        'utc_time'       => $dt->format('H:i:s'),
        'creator_tz'     => $tzName,
    ];
}

/**
 * Format a session row for the viewer, taking into account creator timezone and viewer timezone.
 * Shows viewer local time clearly and displays creator context if different.
 */
function formatSessionTimeForViewer($session, $viewerTz = null) {
    $viewerTimezone = ($viewerTz && isValidTimezone($viewerTz)) ? $viewerTz : getUserTimezone();

    // Determine the canonical UTC instant
    $utcInstant = null;
    if (!empty($session['canonical_start_utc'])) {
        $utcInstant = new DateTime($session['canonical_start_utc'], new DateTimeZone('UTC'));
    } elseif (!empty($session['proposed_date']) && !empty($session['proposed_time'])) {
        // Fallback for legacy session records without canonical_start_utc
        $creatorTzName = !empty($session['creator_timezone']) && isValidTimezone($session['creator_timezone'])
            ? $session['creator_timezone']
            : 'UTC';
        $localStr = $session['proposed_date'] . ' ' . $session['proposed_time'];
        $utcInstant = new DateTime($localStr, new DateTimeZone($creatorTzName));
        $utcInstant->setTimezone(new DateTimeZone('UTC'));
    }

    if (!$utcInstant) {
        return [
            'date_display' => $session['proposed_date'] ?? '',
            'time_display' => $session['proposed_time'] ?? '',
            'tz_badge'     => '',
            'dual_display' => '',
        ];
    }

    // Convert to viewer's local timezone
    $viewerDt = clone $utcInstant;
    $viewerDt->setTimezone(new DateTimeZone($viewerTimezone));

    $viewerDateStr = $viewerDt->format('M j, Y');
    $viewerTimeStr = $viewerDt->format('g:i A');
    $viewerTzAbbr  = $viewerDt->format('T'); // e.g. "IST", "EDT", "BST"

    $result = [
        'date_display' => $viewerDateStr,
        'time_display' => $viewerTimeStr . ' ' . $viewerTzAbbr,
        'tz_badge'     => $viewerTzAbbr,
        'dual_display' => '',
    ];

    // If creator timezone is recorded and differs from viewer timezone, provide context
    if (!empty($session['creator_timezone']) && isValidTimezone($session['creator_timezone']) && $session['creator_timezone'] !== $viewerTimezone) {
        $creatorDt = clone $utcInstant;
        $creatorDt->setTimezone(new DateTimeZone($session['creator_timezone']));
        $creatorTimeStr = $creatorDt->format('g:i A T');
        $result['dual_display'] = "({$creatorTimeStr} in partner's timezone)";
    }

    return $result;
}

/**
 * Curated list of popular IANA timezones grouped by region for dropdown selection.
 */
function getCommonTimezones() {
    return [
        'UTC' => [
            'UTC' => 'UTC (Coordinated Universal Time)',
        ],
        'Asia' => [
            'Asia/Kolkata'   => 'India Standard Time (Asia/Kolkata - IST)',
            'Asia/Dubai'     => 'Gulf Standard Time (Asia/Dubai - GST)',
            'Asia/Singapore' => 'Singapore Time (Asia/Singapore - SGT)',
            'Asia/Tokyo'     => 'Japan Standard Time (Asia/Tokyo - JST)',
            'Asia/Hong_Kong' => 'Hong Kong Time (Asia/Hong_Kong - HKT)',
            'Asia/Bangkok'   => 'Indochina Time (Asia/Bangkok - ICT)',
            'Asia/Jakarta'   => 'Western Indonesia Time (Asia/Jakarta - WIB)',
            'Asia/Dhaka'     => 'Bangladesh Standard Time (Asia/Dhaka - BST)',
            'Asia/Karachi'   => 'Pakistan Standard Time (Asia/Karachi - PKT)',
            'Asia/Riyadh'    => 'Arabia Standard Time (Asia/Riyadh - AST)',
        ],
        'Americas' => [
            'America/New_York'    => 'Eastern Time (US & Canada - New York)',
            'America/Chicago'     => 'Central Time (US & Canada - Chicago)',
            'America/Denver'      => 'Mountain Time (US & Canada - Denver)',
            'America/Los_Angeles' => 'Pacific Time (US & Canada - Los Angeles)',
            'America/Toronto'     => 'Eastern Time (Canada - Toronto)',
            'America/Vancouver'   => 'Pacific Time (Canada - Vancouver)',
            'America/Sao_Paulo'   => 'Brasília Time (Brazil - São Paulo)',
            'America/Buenos_Aires'=> 'Argentina Time (Buenos Aires)',
        ],
        'Europe' => [
            'Europe/London'    => 'Greenwich / British Time (Europe/London - GMT/BST)',
            'Europe/Paris'     => 'Central European Time (Europe/Paris - CET/CEST)',
            'Europe/Berlin'    => 'Central European Time (Europe/Berlin - CET/CEST)',
            'Europe/Rome'      => 'Central European Time (Europe/Rome - CET/CEST)',
            'Europe/Madrid'    => 'Central European Time (Europe/Madrid - CET/CEST)',
            'Europe/Amsterdam' => 'Central European Time (Europe/Amsterdam - CET/CEST)',
            'Europe/Athens'    => 'Eastern European Time (Europe/Athens - EET/EEST)',
        ],
        'Australia & Pacific' => [
            'Australia/Sydney'    => 'Australian Eastern Time (Sydney - AEST/AEDT)',
            'Australia/Melbourne' => 'Australian Eastern Time (Melbourne - AEST/AEDT)',
            'Australia/Brisbane'  => 'Australian Eastern Standard Time (Brisbane - AEST)',
            'Australia/Perth'     => 'Australian Western Standard Time (Perth - AWST)',
            'Pacific/Auckland'    => 'New Zealand Time (Auckland - NZST/NZDT)',
        ],
        'Africa' => [
            'Africa/Cairo'        => 'Eastern European Time (Cairo - EET)',
            'Africa/Johannesburg' => 'South Africa Standard Time (Johannesburg - SAST)',
            'Africa/Lagos'        => 'West Africa Time (Lagos - WAT)',
            'Africa/Nairobi'      => 'East Africa Time (Nairobi - EAT)',
        ],
    ];
}

/**
 * Announcement Helpers
 */

/**
 * Returns count of active announcements that have not yet been seen by user
 */
function getUnseenAnnouncementCount($pdo, $userId) {
    if (!$userId) return 0;
    try {
        $stmt = $pdo->prepare("
            SELECT COUNT(*) 
            FROM announcements a 
            WHERE a.is_active = 1 
              AND a.id NOT IN (SELECT announcement_id FROM announcement_views WHERE user_id = ?)
        ");
        $stmt->execute([$userId]);
        return (int)$stmt->fetchColumn();
    } catch (\Exception $e) {
        return 0;
    }
}

/**
 * Record that an announcement has been seen by user
 */
function markAnnouncementSeen($pdo, $userId, $announcementId) {
    if (!$userId || !$announcementId) return;
    try {
        $stmt = $pdo->prepare("INSERT IGNORE INTO announcement_views (user_id, announcement_id) VALUES (?, ?)");
        $stmt->execute([$userId, $announcementId]);
    } catch (\Exception $e) {
        // Ignore duplicate or foreign key errors
    }
}
