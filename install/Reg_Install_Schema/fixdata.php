<?php
// Clean up the data_ files
// process the current directory
$dir = new DirectoryIterator('.');
$fks = [];
global $fks;

// loop over each file
foreach ($dir as $entry) {
    if (!$entry->isFIle())
        continue;
    $fname = $entry->getFileName();
    // skip non data files
    if (!str_starts_with($fname, "data_"))
        continue;
    // skip the manufactured files data_zz*
    if (str_starts_with($fname, 'data_zz'))
        continue;

    // and lastly if its not SQL, its not ours to fix
    if (!str_ends_with($fname, '.sql'))
        continue;

    echo "$fname:\n";
    $localname = pathinfo($fname, PATHINFO_FILENAME);
    $lines = file($fname);
    clean_data($localname, $lines);
}

function clean_data($fname, $lines) : void {
    $newsql = [];
    foreach ($lines as $line) {
        if (str_starts_with($line, 'CREATE DATABASE')) // this already exists as it's own sql file
            continue;

        if (str_starts_with($line, 'USE `')) // We are already in the right database
            continue;

        // clear off trailing new lines
        $line = rtrim($line, "\r\n");

        if (str_contains($line, 'ALTER TABLE')) {
            $line = preg_replace('/^\/\*!\d+ (.*) *\*\/;$/', '$1;', $line);
            $line = str_replace('KEYS ;', 'KEYS;', $line);
            if (str_contains($fname, "data_controll")) {
                if (str_contains($line, "ENABLE"))
                    $newsql[] = "SET FOREIGN_KEY_CHECKS = 1;";
                else if (str_contains($line, 'DISABLE'))
                    $newsql[] = "SET FOREIGN_KEY_CHECKS = 0;";
            }
        } else if (str_starts_with($line, '/*!')) {
            // skip comment lines
            continue;
        } else if (str_starts_with($line, 'INSERT INTO ')) {
            $line = str_replace(" VALUES ", " VALUES\n", $line);
            $line = str_replace('),(', "),\n(", $line);
        }

        $newsql[] = $line;
    }
    rename($fname . '.sql', $fname . '.old');
    file_put_contents($fname . '.sql', implode("\n", $newsql) . "\n");
}
