<?php

namespace App\Services;

use Aws\S3\S3Client;
use Aws\Rds\RdsClient;
use Aws\Exception\AwsException;
use PDO;

class AWSUploadService 
{
    public static function upload($file, $key, $type, $id)
    {
        $access_key_id = "";
        $secret_key = "";

        $s3 = new S3Client([
            'version' => 'latest',
            'region' => 'eu-west-1',
            'credentials' => [
                'key' => $access_key_id,
                'secret' => $secret_key,
            ],
        ]);

        try {
            // Upload data.
            $result = $s3->putObject([
                'Bucket' => 'icc-sf',
                'Key' => $key,
                'Body' => $file,
                'ContentType' => $type,
            ]);
            // Print the URL to the object.
            \Log::info($result['ObjectURL']);
            self::dbConn($access_key_id, $secret_key, $id);
        } catch (AwsException $e) {
            \Log::error($e->getMessage());
        }
    }

    public static function dbConn($key, $secret, $id)
    {
        $endpoint = "";
        $username = "";
        $password = "";
        $dbname = "";
        $port = "";

        $rdsClient = new RdsClient([
            'version' => 'latest',
            'region' => 'eu-west-1a',
            'credentials' => [
                'key' => $key,
                'secret' => $secret,
            ],
        ]);

        $dsn = "mysql:host={$endpoint};port={$port};dbname={$dbname}";
        \Log::info("Connected to the RDS instance.");
        try {
            $pdo = new PDO($dsn, $username, $password);
             // SQL statement to update a record
            $stmt = $pdo->prepare('UPDATE file SET compressed = :compressed WHERE id = :id');

            $stmt->bindValue(':compressed', true);
            $stmt->bindValue(':id', $id);

            // Execute statement
            if ($stmt->execute()) {
                \Log::info("Record updated successfully");
            } else {
                \Log::info("Error updating record");
            }
        } catch (PDOException $e) {
            \Log::error("Connection failed: " . $e->getMessage());
            die();
        }
    }
}