<?php
declare(strict_types=1);

final class DatabaseProvisioningService
{
    public function __construct(private PDO $root, private int $ownerId)
    {
    }

    private function validateName(string $name): void
    {
        if (!preg_match('/^[a-z][a-z0-9_]{2,63}$/', $name)) {
            throw new InvalidArgumentException('Nombre inválido: usa 3-64 caracteres ASCII, comenzando con letra.');
        }
    }

    private function quoteIdentifier(string $identifier): string
    {
        $this->validateName($identifier);
        return '`' . str_replace('`','``',$identifier) . '`';
    }

    public function createDatabase(string $name): string
    {
        $this->validateName($name);
        $this->root->exec('CREATE DATABASE ' . $this->quoteIdentifier($name) . ' CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
        return $name;
    }

    public function createUser(string $userName, string $password, string $databaseName): void
    {
        $this->validateName($userName);
        $this->validateName($databaseName);
        $db = $this->quoteIdentifier($databaseName);
        $quotedUser = $this->root->quote($userName);
        $quotedHost = $this->root->quote('%');
        $quotedPassword = $this->root->quote($password);
        $this->root->exec("CREATE USER $quotedUser@$quotedHost IDENTIFIED BY $quotedPassword");
        $this->root->exec("GRANT SELECT,INSERT,UPDATE,DELETE,CREATE,ALTER,DROP,INDEX,CREATE TEMPORARY TABLES,LOCK TABLES ON $db.* TO $quotedUser@$quotedHost");
        $this->root->exec('FLUSH PRIVILEGES');
    }

    public function changePassword(string $userName, string $password): void
    {
        $this->validateName($userName);
        $quotedUser = $this->root->quote($userName);
        $quotedHost = $this->root->quote('%');
        $quotedPassword = $this->root->quote($password);
        $this->root->exec("ALTER USER $quotedUser@$quotedHost IDENTIFIED BY $quotedPassword");
        $this->root->exec('FLUSH PRIVILEGES');
    }

    public function dropDatabase(string $name, string $userName): void
    {
        $this->validateName($name);
        $this->validateName($userName);
        $user = $this->root->quote($userName);
        $host = $this->root->quote('%');
        $this->root->exec("DROP DATABASE IF EXISTS " . $this->quoteIdentifier($name));
        $this->root->exec("DROP USER IF EXISTS $user@$host");
        $this->root->exec('FLUSH PRIVILEGES');
    }
}
