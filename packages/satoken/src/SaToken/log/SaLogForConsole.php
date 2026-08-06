<?php

namespace SaToken\Log;

use SaToken\SaManager;
use SaToken\Util\StrFormatter;

/**
 * Sa-Token 日志实现类 [ 控制台打印 ]
 *
 * @author click33
 * @since 1.33.0
 */
class SaLogForConsole implements SaLog
{
    public const int trace = 1;
    public const int debug = 2;
    public const int info = 3;
    public const int warn = 4;
    public const int error = 5;
    public const int fatal = 6;

    public const string LOG_PREFIX = 'SaLog -->: ';
    public const string TRACE_PREFIX = 'SA [TRACE]-->: ';
    public const string DEBUG_PREFIX = 'SA [DEBUG]-->: ';
    public const string INFO_PREFIX = 'SA [INFO] -->: ';
    public const string WARN_PREFIX = 'SA [WARN] -->: ';
    public const string ERROR_PREFIX = 'SA [ERROR]-->: ';
    public const string FATAL_PREFIX = 'SA [FATAL]-->: ';

    public const string TRACE_COLOR = "\033[39m";
    public const string DEBUG_COLOR = "\033[34m";
    public const string INFO_COLOR = "\033[32m";
    public const string WARN_COLOR = "\033[33m";
    public const string ERROR_COLOR = "\033[31m";
    public const string FATAL_COLOR = "\033[35m";
    public const string DEFAULT_COLOR = "\033[39m";

    public function trace(string $str, array $args = []): void
    {
        $this->println(self::trace, self::TRACE_COLOR, self::TRACE_PREFIX, $str, $args);
    }

    public function debug(string $str, array $args = []): void
    {
        $this->println(self::debug, self::DEBUG_COLOR, self::DEBUG_PREFIX, $str, $args);
    }

    public function info(string $str, array $args = []): void
    {
        $this->println(self::info, self::INFO_COLOR, self::INFO_PREFIX, $str, $args);
    }

    public function warn(string $str, array $args = []): void
    {
        $this->println(self::warn, self::WARN_COLOR, self::WARN_PREFIX, $str, $args);
    }

    public function error(string $str, array $args = []): void
    {
        $this->println(self::error, self::ERROR_COLOR, self::ERROR_PREFIX, $str, $args);
    }

    public function fatal(string $str, array $args = []): void
    {
        $this->println(self::fatal, self::FATAL_COLOR, self::FATAL_PREFIX, $str, $args);
    }

    /**
     * 打印日志到控制台
     */
    public function println(int $level, string $color, string $prefix, string $str, array $args = []): void
    {
        $config = SaManager::getConfig();
        if ($config->getIsLog() && $level >= $config->getLogLevelInt()) {
            $content = $prefix . StrFormatter::format($str, $args);
            if ($config->getIsColorLog() === true) {
                echo $color . $content . self::DEFAULT_COLOR . PHP_EOL;
            } else {
                echo $content . PHP_EOL;
            }
        }
    }
}
