<?php
// Run with php tests/ClaimMatcherTest.php. No Omeka installation is needed.
use Oidc\Settings as S;
use Oidc\Stdlib\ClaimMatcher;

if (PHP_SAPI !== 'cli') {
    exit;
}

require_once dirname(__DIR__) . '/src/Settings.php';
require_once dirname(__DIR__) . '/src/Stdlib/ClaimMatcher.php';

// Claim, configured value, expected substring result, expected exact result.
$cases = [
    ['admin', 'admin', true, true],
    ['admins-readonly', 'admin', true, false],
    ['project-admin-pending', 'admin', true, false],
    ['Admin', 'admin', false, false],
    ['admin ', 'admin', true, false],
    ['CO:COU:library:members:active', 'library', true, false],
    [['other', 'members'], 'members', true, true],
    [['other', 'nonmembers'], 'members', true, false],
    [['mem', 'bers'], 'members', false, false],
    ['ann@example.org', 'ann@example.org', true, true],
    ['joann@example.org', 'ann@example.org', true, false],
    ['admin', '^admin$', false, false],
    ['0', '0', true, true],
    [[false, 0, null, ['0']], '0', false, false],
    [null, 'admin', false, false],
    ['admin', '', false, false],
];

foreach ($cases as [$claim, $needle, $substring, $exact]) {
    foreach ([S::MATCH_SUBSTRING => $substring, S::MATCH_EXACT => $exact, 'invalid' => false] as $mode => $expected) {
        if (ClaimMatcher::matches($claim, $needle, $mode) !== $expected) {
            throw new RuntimeException(sprintf(
                'Unexpected %s match for %s in %s',
                $mode,
                json_encode($needle),
                json_encode($claim)
            ));
        }
    }
}
echo "Claim matching tests passed.\n";
