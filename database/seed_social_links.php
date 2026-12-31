<?php
/**
 * One-off content pass: store the official WRC LinkedIn company page URLs in
 * site_settings so they can be managed from Admin -> Site Settings.
 *
 *  - linkedin_url       Public company page URL used on the website social rail
 *                       and JSON-LD structured data.
 *  - linkedin_admin_url Private admin dashboard URL kept in the backend only.
 *
 * Marker-guarded so future edits saved from the dashboard survive every deploy.
 *
 * Standalone:  php database/seed_social_links.php
 * Re-run:      DELETE FROM site_settings WHERE setting_key = 'social_linkedin_v1';
 */

if ( !isset( $pdo ) || !( $pdo instanceof PDO ) ) {
    require_once dirname( __DIR__ ) . '/includes/config.php';
}

const WRC_SOCIAL_LINKEDIN_MARKER = 'social_linkedin_v1';

try {
    $marker = $pdo->prepare( 'SELECT setting_value FROM site_settings WHERE setting_key = ?' );
    $marker->execute( [ WRC_SOCIAL_LINKEDIN_MARKER ] );
    if ( $marker->fetchColumn() === 'done' ) {
        echo "LinkedIn settings already applied; left untouched.\n";
        return;
    }
} catch ( Throwable $error ) {
    // Older database without site_settings: fail soft below.
}

$publicLinkedinUrl = 'https://www.linkedin.com/company/145285731/';
$adminLinkedinUrl  = 'https://www.linkedin.com/company/145285731/admin/dashboard/';

try {
    $find = $pdo->prepare( 'SELECT setting_value FROM site_settings WHERE setting_key = ? LIMIT 1' );
    $upsert = $pdo->prepare(
        'INSERT INTO site_settings (setting_key, setting_value, setting_group)
         VALUES (?, ?, ?)
         ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), setting_group = VALUES(setting_group)'
    );

    $find->execute( [ 'linkedin_url' ] );
    $existingPublic = $find->fetchColumn();
    if (
        $existingPublic === false
        || trim( (string) $existingPublic ) === ''
        || trim( (string) $existingPublic ) === 'https://www.linkedin.com/company/wrc-pakistan'
    ) {
        $upsert->execute( [ 'linkedin_url', $publicLinkedinUrl, 'social' ] );
    }

    $find->execute( [ 'linkedin_admin_url' ] );
    $existingAdmin = $find->fetchColumn();
    if ( $existingAdmin === false || trim( (string) $existingAdmin ) === '' ) {
        $upsert->execute( [ 'linkedin_admin_url', $adminLinkedinUrl, 'social' ] );
    }

    $upsert->execute( [ WRC_SOCIAL_LINKEDIN_MARKER, 'done', 'system' ] );
    echo "LinkedIn settings saved to site_settings.\n";
} catch ( Throwable $error ) {
    fwrite( STDERR, 'WARNING: could not save LinkedIn settings: ' . $error->getMessage() . "\n" );
}
