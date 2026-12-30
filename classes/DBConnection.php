<?php
require_once dirname(__DIR__) . '/includes/D1Client.php';

class DBConnection
{
    /** @var D1Client */
    public $conn;

    public function __construct()
    {
        if (!isset($this->conn)) {
            $this->conn = new D1Client();
        }
    }

    public function __destruct()
    {
        $this->conn = null;
    }
}
