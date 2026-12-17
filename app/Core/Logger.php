<?php
namespace ITOMS;
/** File logger. Messages are scrubbed of anything that looks like a credential. */
class Logger {
    public static function error(string $m): void { self::write('ERROR', $m); }
    public static function info(string $m): void { self::write('INFO', $m); }
    private static function write(string $lvl, string $m): void {
        $m = preg_replace('/(pass(word)?|secret|token|key)=\S+/i', '$1=[redacted]', $m);
        $dir = ITOMS_ROOT . '/storage/logs';
        if (!is_dir($dir) || !is_writable($dir)) { return; }
        @file_put_contents($dir . '/app-' . gmdate('Y-m') . '.log', '[' . gmdate('c') . "] $lvl $m\n", FILE_APPEND | LOCK_EX);
    }
}
