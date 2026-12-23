<?php
// Tests of the real page, served by PHP's own web server. Loaded by run.php.
$socket = stream_socket_server('tcp://127.0.0.1:0');
$address = stream_socket_get_name($socket, false);
fclose($socket);

$log = tempnam(sys_get_temp_dir(), 'inv');
$server = proc_open(
    [PHP_BINARY, '-d', 'display_errors=1', '-d', 'error_reporting=-1', '-S', $address, '-t', dirname(__DIR__) . '/public'],
    [['pipe', 'r'], ['file', $log, 'w'], ['file', $log, 'w']],
    $pipes
);
register_shutdown_function(function () use ($server, $log) {
    proc_terminate($server);
    proc_close($server);
    @unlink($log);
});

// Returns [status, headers, body]. Posts when $fields is given.
function request(string $path, ?array $fields = null): array
{
    global $address;
    $options = ['ignore_errors' => true, 'timeout' => 10];
    if ($fields !== null) {
        $options += ['method' => 'POST', 'header' => 'Content-Type: application/x-www-form-urlencoded', 'content' => http_build_query($fields)];
    }
    $stream = @fopen("http://$address$path", 'r', false, stream_context_create(['http' => $options]));
    if (!$stream) {
        return [0, '', ''];
    }
    $headers = stream_get_meta_data($stream)['wrapper_data'];
    return [(int) explode(' ', $headers[0])[1], implode("\n", $headers), stream_get_contents($stream)];
}

function total(string $body): ?string
{
    return preg_match('/<p class="total">([^<]*)</', $body, $match) ? $match[1] : null;
}

function has_php_errors(string $body): bool
{
    return (bool) preg_match('/<b>(Warning|Notice|Deprecated|Fatal error)/', $body);
}

for ($try = 0; $try < 50 && request('/')[0] === 0; $try++) {
    usleep(100000);
}

[$status, $headers, $body] = request('/');
check('page loads', 200, $status);
check('page has no PHP errors', false, has_php_errors($body));
check('the logo is never sent', 1, preg_match('/<input class="plain" type="file" id="logo"(?![^>]* name=)/', $body));
check('page starts without a result', null, total($body));
foreach (['Content-Security-Policy', 'X-Content-Type-Options', 'Referrer-Policy', 'Cache-Control: no-store'] as $header) {
    check("header $header", true, str_contains($headers, $header));
}
check('PHP version is not shown', false, str_contains($headers, 'X-Powered-By'));

$item = fn (string $quantity, string $price, string $description = ''): array => compact('description', 'quantity', 'price');

// [name, fields, total]
$posts = [
    ['no discount', ['items' => [$item('2', '500')]], '$1,000.00'],
    ['fixed percentage', ['discount' => '15', 'items' => [$item('1', '200')]], '$170.00'],
    ['custom percentage with GST', ['discount' => 'custom', 'percent' => '12.5', 'items' => [$item('1', '200')], 'gst' => '1'], '$192.50'],
    ['one item', ['discount' => 'custom', 'percent' => '30%', 'items' => [$item('5', '1,033.69')]], '$3,617.91'],
    ['two items with GST', ['discount' => 'custom', 'percent' => '50', 'items' => [$item('2', '500'), $item('1', '40')], 'gst' => '1'], '$572.00'],
    ['short numbers', ['discount' => '20', 'items' => [$item('1', '1.2k'), $item('1', '1 250')]], '$1,960.00'],
    ['add keeps the result', ['discount' => '20', 'items' => [$item('1', '10')], 'change' => 'add'], '$8.00'],
    ['remove an item', ['discount' => '20', 'items' => [$item('1', '10'), $item('1', '90')], 'change' => 'remove-1'], '$8.00'],
];
foreach ($posts as [$name, $fields, $total]) {
    [$status, , $body] = request('/', $fields);
    check("$name status", 200, $status);
    check("$name total", $total, total($body));
    check("$name has no PHP errors", false, has_php_errors($body));
}

// [name, fields, message]
$mistakes = [
    ['nothing sent', [], 'Item 1: Enter a price.'],
    ['no percentage', ['discount' => 'custom', 'items' => [$item('1', '10')]], 'Enter a discount from 0 to 100'],
    ['unknown discount', ['discount' => 'x', 'items' => [$item('1', '10')]], 'Choose one of the listed discounts.'],
    ['zero quantity', ['items' => [$item('0', '10')]], 'Item 1: Enter a quantity above zero'],
    ['quantity only', ['items' => [$item('1', '10'), $item('5', '')]], 'Item 2: Enter a price'],
    ['too many items', ['items' => array_fill(0, 51, $item('1', '1'))], 'Only the first 50 items were kept'],
    ['lists instead of text', ['discount' => ['custom'], 'items' => 'x', 'number' => ['1']], 'Choose one of the listed discounts.'],
    ['impossible date', ['items' => [$item('1', '10')], 'date' => '2026-02-30'], 'Enter a real date'],
];
foreach ($mistakes as [$name, $fields, $message]) {
    [$status, , $body] = request('/', $fields);
    check("$name status", 422, $status);
    check("$name message", true, str_contains($body, $message));
    check("$name has no result", null, total($body));
    check("$name has no PHP errors", false, has_php_errors($body));
}
check('removed class rules are refused', 422, request('/', ['discount' => 'class', 'type' => 'R', 'items' => [$item('1', '10')]])[0]);
$body = request('/', ['items' => [$item('0', '')], 'change' => 'add'])[2];
check('adding an item marks nothing as wrong', false, str_contains($body, 'aria-invalid'));
check('adding an item adds a row', 2, substr_count($body, 'class="item"'));

$html = '"></textarea><script>alert(1)</script>';
$body = request('/', ['discount' => '10', 'percent' => $html, 'items' => [$item('1', '10', $html), $item('1', '10')], 'number' => $html, 'seller' => $html, 'customer' => $html])[2];
check('typed HTML is shown in the result', '$18.00', total($body));
check('typed HTML is escaped', false, str_contains($body, '<script>alert'));

// Files outside public/ must not be served. PHP's server answers unknown addresses with the page itself.
foreach (['/src/invoice.php', '/README.md', '/tests/run.php', '/.git/config', '/views/page.php', '/LICENSE'] as $path) {
    [$status, , $body] = request($path);
    check("$path stays private", true, $status === 404 || str_contains($body, '<h1>Invoice Total Calculator</h1>'));
}
foreach (['/main.css', '/app.js', '/logo.js', '/assets/sumanos-logo.webp'] as $path) {
    check("$path loads", 200, request($path)[0]);
}
