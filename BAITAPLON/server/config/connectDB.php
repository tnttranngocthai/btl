<?php
    class connectDB{
        public $con;
        private static $shared_con = null;

        function __construct()
        {
            if (self::$shared_con !== null && mysqli_ping(self::$shared_con)) {
                $this->con = self::$shared_con;
                return;
            }

            $dbName = getenv('BAITAPLON_DB_NAME') ?: 'baitaplon';
            $dbUser = getenv('BAITAPLON_DB_USER') ?: 'root';
            $dbPass = getenv('BAITAPLON_DB_PASS');
            if ($dbPass === false) {
                $dbPass = '';
            }
            $dbHost = getenv('BAITAPLON_DB_HOST');
            $dbPort = (int)(getenv('BAITAPLON_DB_PORT') ?: 3306);
            $dbSocket = getenv('BAITAPLON_DB_SOCKET');

            $candidates = [];
            if ($dbHost !== false && $dbHost !== '') {
                $candidates[] = [$dbHost, $dbUser, $dbPass, $dbName, $dbPort, ($dbSocket !== false && $dbSocket !== '') ? $dbSocket : null];
            }
            if ($dbSocket !== false && $dbSocket !== '') {
                $candidates[] = ['localhost', $dbUser, $dbPass, $dbName, null, $dbSocket];
            }

            $xamppSocket = '/Applications/XAMPP/xamppfiles/var/mysql/mysql.sock';
            $candidates[] = ['localhost', $dbUser, $dbPass, $dbName, null, $xamppSocket];
            $candidates[] = ['localhost', $dbUser, $dbPass, $dbName, null, null];
            $candidates[] = ['127.0.0.1', $dbUser, $dbPass, $dbName, $dbPort, null];

            $lastError = 'Unknown database connection error.';
            foreach ($candidates as $candidate) {
                try {
                    mysqli_report(MYSQLI_REPORT_OFF);
                    $host = $candidate[0];
                    $user = $candidate[1];
                    $pass = $candidate[2];
                    $name = $candidate[3];
                    $port = $candidate[4];
                    $socket = $candidate[5];
                    $con = @mysqli_connect($host, $user, $pass, $name, $port, $socket);
                    if ($con) {
                        mysqli_query($con,"SET NAMES 'utf8mb4'");
                        self::$shared_con = $con;
                        $this->con = $con;
                        return;
                    }
                    $lastError = mysqli_connect_error();
                } catch (Throwable $e) {
                    $lastError = $e->getMessage();
                }
            }

            throw new RuntimeException('Database connection failed. ' . $lastError);
        }
    }
?>
