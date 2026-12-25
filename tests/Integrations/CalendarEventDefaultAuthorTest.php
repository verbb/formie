<?php

it('uses the Default Event Author for new Calendar events without a mapped author', function() {
    $process = proc_open([PHP_BINARY, __DIR__ . '/../Support/StaticAnalysis/calendar-author-probe.php'], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
    $output = stream_get_contents($pipes[1]);
    $error = stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    expect(proc_close($process))->toBe(0, $output . $error);
    $lines = explode("\n", trim($output));

    expect(json_decode(end($lines), true, 512, JSON_THROW_ON_ERROR))->toBe([
        'selected' => 7,
        'idList' => 8,
        'mapped' => 9,
        'existing' => 3,
        'none' => null,
    ]);
});
