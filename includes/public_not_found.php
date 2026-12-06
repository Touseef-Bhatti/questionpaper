<?php

/** Render a missing public resource without redirecting to unrelated content. */
function alh_public_not_found(string $message = 'The requested learning resource is unavailable.'): never
{
    http_response_code(404);
    header('Content-Type: text/html; charset=UTF-8');
    header('X-Robots-Tag: noindex, follow');
    $safeMessage = htmlspecialchars($message, ENT_QUOTES, 'UTF-8');
    echo '<!doctype html><html lang="en"><head><meta charset="UTF-8">'
        . '<meta name="viewport" content="width=device-width, initial-scale=1">'
        . '<meta name="robots" content="noindex, follow">'
        . '<title>Resource not found | Ahmad Learning Hub</title></head><body><main>'
        . '<h1>Resource not found</h1><p>' . $safeMessage . '</p>'
        . '<p><a href="/class-notes">Browse class notes</a> · '
        . '<a href="/class-9-10-11-12-test-series-for-board-exams">Browse test series</a> · '
        . '<a href="/">Home</a></p></main></body></html>';
    exit;
}
