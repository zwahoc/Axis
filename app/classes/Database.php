<?php
namespace App\Classes;

use PDO;
use PDOException;
use RuntimeException;

class Database
{
    private static ?PDO $instance = null;

    private static function connectionDsn(): string
    {
        $name = (string) getenv('DB_NAME');
        $socket = (string) getenv('DB_SOCKET');
        if ($name === '' || str_contains($name, ';') || str_contains($socket, ';')) {
            throw new RuntimeException('Invalid MySQL database name or socket.');
        }

        if ($socket !== '') {
            $address = "unix_socket=$socket";
        } else {
            $host = (string) getenv('DB_HOST');
            $port = filter_var(getenv('DB_PORT'), FILTER_VALIDATE_INT, [
                'options' => ['min_range' => 1, 'max_range' => 65535],
            ]);
            if ($host === '' || str_contains($host, ';') || $port === false) {
                throw new RuntimeException('Invalid MySQL host or port.');
            }
            $address = "host=$host;port=$port";
        }

        return "mysql:$address;dbname=$name;charset=utf8mb4";
    }

    /**
     * Get singleton PDO instance (Modern approach)
     * 
     * @return PDO
     */
    public static function getInstance(): PDO
    {
        if (self::$instance === null) {
            try {
                $username = (string) getenv('DB_USER');
                $password = (string) getenv('DB_PASS');
                if ($username === '' || $password === '') {
                    throw new RuntimeException('Missing MySQL credentials.');
                }
                $dsn = self::connectionDsn();
                $options = [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                ];

                self::$instance = new PDO($dsn, $username, $password, $options);
            } catch (PDOException) {
                error_log('MySQL connection failed. Check the database settings and server.');
                http_response_code(500);
                exit('Database connection failed. Please try again later.');
            } catch (RuntimeException $e) {
                error_log($e->getMessage());
                http_response_code(500);
                exit('Database configuration is incomplete or invalid.');
            }
        }

        return self::$instance;
    }

    /**
     * Legacy support: getConnection() method
     * Calls getInstance() for backward compatibility
     * 
     * @return PDO
     */
    public function getConnection(): PDO
    {
        return self::getInstance();
    }
}
?>