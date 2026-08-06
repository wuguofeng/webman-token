<?php

namespace SaToken\Log;

/**
 * Sa-Token 日志输出接口
 *
 * @author click33
 * @since 1.33.0
 */
interface SaLog
{
    public function trace(string $str, array $args = []): void;

    public function debug(string $str, array $args = []): void;

    public function info(string $str, array $args = []): void;

    public function warn(string $str, array $args = []): void;

    public function error(string $str, array $args = []): void;

    public function fatal(string $str, array $args = []): void;
}
