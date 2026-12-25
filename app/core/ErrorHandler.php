<?php
/**
 * Кастомный обработчик ошибок и исключений.
 * Логирует в logs/error.log (создаёт папку при необходимости).
 * Пользователю НИКОГДА не показывает stack trace.
 */
class ErrorHandler
{
    private static bool $inLogging = false;
    private static string $logFile = '';

    public static function init(): void
    {
        self::$logFile = dirname(__DIR__, 2)
            . DIRECTORY_SEPARATOR . 'logs'
            . DIRECTORY_SEPARATOR . 'error.log';

        $logDir = dirname(self::$logFile);
        if (!is_dir($logDir)) {
            @mkdir($logDir, 0777, true);
        }

        ini_set('display_errors', '0');
        ini_set('log_errors', '0');
        error_reporting(E_ALL);

        set_error_handler([self::class, 'handleError']);
        set_exception_handler([self::class, 'handleException']);
        register_shutdown_function([self::class, 'handleShutdown']);
    }

    public static function handleError(int $errno, string $errstr, string $errfile, int $errline): bool
    {
        if (!(error_reporting() & $errno)) {
            return false;
        }

        $map = [
            E_ERROR             => 'FATAL',
            E_WARNING           => 'WARNING',
            E_PARSE             => 'PARSE',
            E_NOTICE            => 'NOTICE',
            E_CORE_ERROR        => 'CORE_ERROR',
            E_CORE_WARNING      => 'CORE_WARNING',
            E_COMPILE_ERROR     => 'COMPILE_ERROR',
            E_COMPILE_WARNING   => 'COMPILE_WARNING',
            E_USER_ERROR        => 'USER_ERROR',
            E_USER_WARNING      => 'USER_WARNING',
            E_USER_NOTICE       => 'USER_NOTICE',
            E_RECOVERABLE_ERROR => 'RECOVERABLE_ERROR',
            E_DEPRECATED        => 'DEPRECATED',
            E_USER_DEPRECATED   => 'USER_DEPRECATED',
        ];

        self::write(
            $map[$errno] ?? ('E_' . $errno),
            $errstr,
            $errfile,
            $errline,
            debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS)
        );

        return true;
    }

    public static function handleException(Throwable $e): void
    {
        self::write(
            'EXCEPTION ' . get_class($e),
            $e->getMessage(),
            $e->getFile(),
            $e->getLine(),
            $e->getTrace(),
            'Code: ' . $e->getCode()
        );

        if (!headers_sent()) {
            http_response_code(500);

            $isApi = str_starts_with($_SERVER['REQUEST_URI'] ?? '/', '/api/');

            if ($isApi) {
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(['error' => 'Internal Server Error'], JSON_UNESCAPED_UNICODE);
            } else {
                header('Content-Type: text/html; charset=utf-8');
                echo '<!DOCTYPE html><html lang="ru"><head><meta charset="utf-8">'
                   . '<title>500 — Внутренняя ошибка</title></head><body>'
                   . '<h1>Внутренняя ошибка сервера</h1>'
                   . '<p>Попробуйте повторить запрос позже.</p>'
                   . '<p><a href="/">На главную</a></p>'
                   . '</body></html>';
            }
        }
    }

    public static function handleShutdown(): void
    {
        $last = error_get_last();
        if ($last === null) {
            return;
        }

        $fatal = [
            E_ERROR, E_PARSE, E_CORE_ERROR,
            E_CORE_WARNING, E_COMPILE_ERROR, E_COMPILE_WARNING,
        ];

        if (!in_array($last['type'], $fatal, true)) {
            return;
        }

        self::write(
            'FATAL',
            $last['message'],
            $last['file'] ?? 'unknown',
            $last['line'] ?? 0,
            []
        );

        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        if (!headers_sent()) {
            http_response_code(500);
            header('Content-Type: text/html; charset=utf-8');
        }

        echo '<!DOCTYPE html><html lang="ru"><head><meta charset="utf-8">'
           . '<title>500 — Внутренняя ошибка</title></head><body>'
           . '<h1>Внутренняя ошибка сервера</h1>'
           . '<p>Попробуйте повторить запрос позже.</p>'
           . '</body></html>';
    }

    public static function log(string $message, string $level = 'INFO'): void
    {
        self::write($level, $message, '', 0, [], '', true);
    }

    private static function write(
        string $level,
        string $message,
        string $file = '',
        int $line = 0,
        array $trace = [],
        string $extra = '',
        bool $caller = false
    ): void {
        if (self::$inLogging) {
            return;
        }
        self::$inLogging = true;

        try {
            if (self::$logFile === '') {
                self::$logFile = dirname(__DIR__, 2)
                    . DIRECTORY_SEPARATOR . 'logs'
                    . DIRECTORY_SEPARATOR . 'error.log';
            }

            $logDir = dirname(self::$logFile);
            if (!is_dir($logDir)) {
                @mkdir($logDir, 0777, true);
            }

            $date = date('Y-m-d H:i:s');
            $uri  = $_SERVER['REQUEST_URI']    ?? '';
            $meth = $_SERVER['REQUEST_METHOD'] ?? '';
            $ip   = $_SERVER['REMOTE_ADDR']    ?? '';

            $out  = str_repeat('=', 80) . "\n";
            $out .= "[$date] $level: $message\n";

            if ($meth !== '' || $uri !== '') {
                $out .= "Request: $meth $uri (IP: $ip)\n";
            }
            if ($file !== '') {
                $out .= "Location: $file:$line\n";
            }
            if ($extra !== '') {
                $out .= "Extra: $extra\n";
            }

            if ($caller) {
                $bt = debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 4);
                $frame = $bt[2] ?? null;
                if ($frame) {
                    $out .= sprintf(
                        "Called from: %s:%d (%s)\n",
                        $frame['file'] ?? 'unknown',
                        $frame['line'] ?? 0,
                        $frame['function'] ?? 'unknown'
                    );
                }
            }

            if (!empty($trace)) {
                $out .= "Trace:\n";
                $i = 0;
                foreach ($trace as $frame) {
                    $out .= sprintf(
                        "#%d %s(%d): %s%s%s\n",
                        $i++,
                        $frame['file'] ?? '[internal]',
                        $frame['line'] ?? 0,
                        $frame['class'] ?? '',
                        $frame['type']  ?? '',
                        $frame['function'] ?? 'unknown'
                    );
                    if ($i >= 30) {
                        $out .= "... (truncated at 30 frames)\n";
                        break;
                    }
                }
            }

            $out .= str_repeat('-', 80) . "\n\n";

            @file_put_contents(self::$logFile, $out, FILE_APPEND | LOCK_EX);
        } catch (Throwable $inner) {
            // Тихо
        } finally {
            self::$inLogging = false;
        }
    }
}
