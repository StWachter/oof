<?php
/**
 * Anonymize IP addresses
 *
 * This class is also used by a resolver of the transport package, so it must not have dependencies.
 *
 * @package consentfriend
 * @subpackage helper
 */

namespace TreehillStudio\ConsentFriend\Helper;

/**
 * Class IpAnonymizer
 */
class IpAnonymizer
{
    /**
     * Remove the last byte of an IPv4 address and the last 80 bits of an IPv6 address, so only the /24 respectively the
     * /48 network is left.
     *
     * Already anonymized addresses can be passed too, also those with the weaker IPv6 masking used before 1.10.1.
     *
     * @param string $ip
     * @return string An empty string, if the address is not valid
     */
    public static function anonymize(string $ip): string
    {
        // Remove the zone index of link local addresses
        $ip = preg_replace('/%.*$/', '', $ip);

        if (strpos($ip, ':') === false) {
            return preg_replace('/\.\d*$/', '.XXX', $ip);
        }

        // IPv4 mapped addresses are anonymized like IPv4 addresses
        if (preg_match('/^::ffff:(\d+\.\d+\.\d+)\.(\d+|XXX)$/i', $ip, $matches)) {
            return '::ffff:' . $matches[1] . '.XXX';
        }

        if (preg_match('/XXXX(:XXXX)*$/', $ip, $matches)) {
            $groups = self::getMaskedGroups(substr($ip, 0, -strlen($matches[0])), substr_count($matches[0], 'XXXX'));
        } else {
            // An address with an embedded and already anonymized IPv4 address
            $ip = preg_replace('/\.XXX$/', '.0', $ip);
            if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) {
                return '';
            }
            $packed = inet_pton($ip);
            if (substr($packed, 0, 12) === str_repeat("\0", 10) . "\xff\xff") {
                return '::ffff:' . self::anonymize(inet_ntop(substr($packed, 12)));
            }
            $groups = str_split(bin2hex(substr($packed, 0, 6)), 4);
        }

        $network = [];
        foreach (array_slice($groups, 0, 3) as $group) {
            $network[] = dechex(hexdec($group));
        }

        return implode(':', $network) . str_repeat(':XXXX', 5);
    }

    /**
     * Get the leading groups of a masked IPv6 address. The compressed zeros are filled in again.
     *
     * @param string $prefix The part before the masked groups
     * @param int $masked The number of masked groups
     * @return array
     */
    private static function getMaskedGroups(string $prefix, int $masked): array
    {
        $split = function ($part) {
            return array_values(array_filter(explode(':', $part), 'strlen'));
        };

        if (strpos($prefix, '::') !== false) {
            list($head, $tail) = explode('::', $prefix, 2);
            $head = $split($head);
            $tail = $split($tail);
            $zeros = max(0, 8 - $masked - count($head) - count($tail));
            $groups = array_merge($head, array_fill(0, $zeros, '0'), $tail);
        } else {
            // The weaker masking could cut off the '::', then the missing groups are zeros
            $groups = $split($prefix);
        }

        return array_pad($groups, 3, '0');
    }
}
