<?php

require_once __DIR__ . '/../config/connectDB.php';

try {
    $db = new connectDB();
    $con = $db->con;

    $rs = mysqli_query($con, "SHOW COLUMNS FROM userprofiles LIKE 'avt'");
    if ($rs && mysqli_num_rows($rs) > 0) {
        $ok = mysqli_query($con, "ALTER TABLE userprofiles DROP COLUMN avt");
        if (!$ok) {
            throw new RuntimeException('ALTER TABLE failed: ' . mysqli_error($con));
        }
        echo "OK: Dropped column userprofiles.avt\n";
        exit(0);
    }

    echo "OK: Column userprofiles.avt does not exist (nothing to do)\n";
    exit(0);
} catch (Throwable $e) {
    fwrite(STDERR, 'ERROR: ' . $e->getMessage() . "\n");
    exit(1);
}
