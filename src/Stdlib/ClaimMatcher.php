<?php
namespace Oidc\Stdlib;

use Oidc\Settings as S;

/**
 * Match one complete claim value at a time, including multi-valued claims.
 */
final class ClaimMatcher
{
    public static function matches(mixed $claim, string $needle, mixed $mode): bool
    {
        if ($needle === '') {
            return false;
        }

        $values = is_array($claim) ? $claim : [$claim];
        foreach ($values as $value) {
            if (!is_string($value)) {
                continue;
            }
            if ($mode === S::MATCH_EXACT && $value === $needle) {
                return true;
            }
            if ($mode === S::MATCH_SUBSTRING && str_contains($value, $needle)) {
                return true;
            }
        }
        return false;
    }
}
