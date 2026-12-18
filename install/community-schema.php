<?php
declare(strict_types=1);

function lgh_install_schema(PDO $pdo): void {
    // Upgrade-only core migrations are already covered by schema.sql and suite-schema.php.
    // Forum guards expect the seed version until all community tables have been created.
    $steps=[
        '20261027_00_network_guard.php',
        '20261027_network_forum.php',
        '20261027_z_forum_classic.php',
        '20261027_zz_reputation.php',
        '20261028_bridge_accounts.php',
        '20261115_levelgamehub.php',
        '20261115_levelgamehub_activity.php',
        '20261115_levelgamehub_mentions.php',
        '20261115_levelgamehub_levelface.php',
        '20261115_levelgamehub_push.php',
        '20261115_levelgamehub_live_notices.php',
        '20261115_levelgamehub_profile_settings.php',
        '20261115_levelgamehub_id_email.php',
        '20261115_levelgamehub_feed_quotes.php',
        '20261117_levelgamehub_share_forum_topic.php',
        '20261117_levelgamehub_feed_pin_order.php',
    ];
    foreach($steps as $step){
        $migration=require dirname(__DIR__).'/upgrade/migrations/'.$step;
        $migration($pdo);
    }
}
