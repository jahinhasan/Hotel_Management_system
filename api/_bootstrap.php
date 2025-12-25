<?php
// Force JSON + disable caching
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

// Do not print notices/warnings to output (they break JSON). Log them instead.
ini_set('display_errors', '0');
ini_set('log_errors', '1');

// Buffer output so accidental whitespace or warnings don't leak into JSON
ob_start();

// Turn any PHP warning/notice/error into an exception we can format as JSON
set_error_handler(function ($severity, $message, $file, $line) {
    if (!(error_reporting() & $severity)) return;
    throw new ErrorException($message, 0, $severity, $file, $line);
});

// If an uncaught exception happens, emit JSON instead of HTML
set_exception_handler(function ($e) {
    http_response_code(500);
    @ob_clean();
    echo json_encode([
        'success' => false,
        'error'   => get_class($e),
        'message' => $e->getMessage(),
        'file'    => basename($e->getFile()),
        'line'    => $e->getLine()
    ]);
    exit;
});

// Catch fatal errors at shutdown and format as JSON
register_shutdown_function(function () {
    $err = error_get_last();
    if ($err && in_array($err['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR])) {
        http_response_code(500);
        @ob_clean();
        echo json_encode([
            'success' => false,
            'error'   => 'FatalError',
            'message' => $err['message'],
            'file'    => basename($err['file'] ?? ''),
            'line'    => $err['line'] ?? 0
        ]);
    } else {
        // normal flush
        if (ob_get_level()) { @ob_end_flush(); }
    }
});

