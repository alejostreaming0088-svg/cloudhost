<?php
declare(strict_types=1);

final class DomainService
{
    public function validate(string $domain): string
    {
        $domain = strtolower(trim($domain));
        $domain = rtrim($domain,'.');
        if (strlen($domain) > 253 || !preg_match('/^(?=.{1,253}$)(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,63}$/', $domain)) {
            throw new InvalidArgumentException('Dominio inválido.');
        }
        foreach (explode('.', $domain) as $label) {
            if (strlen($label) > 63) throw new InvalidArgumentException('Una parte del dominio es demasiado larga.');
        }
        return $domain;
    }

    public function writeNginxConfig(string $domain, string $siteDirectory): void
    {
        $domain = $this->validate($domain);
        if (!preg_match('/^[a-z0-9_-]+$/', basename($siteDirectory))) {
            throw new InvalidArgumentException('Directorio de sitio inválido.');
        }
        $safeName = preg_replace('/[^a-z0-9.-]/', '-', $domain);
        $configDir = '/etc/nginx/forja.d';
        if (!is_dir($configDir)) mkdir($configDir,0750,true);
        $root = '/var/www/html/clientes/' . basename($siteDirectory);
        $config = "server {\n"
            . "    listen 80;\n"
            . "    server_name {$domain};\n"
            . "    root {$root};\n"
            . "    index index.php index.html;\n"
            . "    location / { try_files \$uri \$uri/ /index.php?\$query_string; }\n"
            . "    location ~ \\.(php)$ { include fastcgi_params; fastcgi_param SCRIPT_FILENAME \$document_root\$fastcgi_script_name; fastcgi_pass php:9000; }\n"
            . "    location /.well-known/acme-challenge/ { root /var/www/certbot; }\n"
            . "}\n";
        $certDir = '/etc/letsencrypt/live/' . $domain;
        if (is_file($certDir . '/fullchain.pem') && is_file($certDir . '/privkey.pem')) {
            $config .= "\nserver {\n"
                . "    listen 443 ssl;\n"
                . "    server_name {$domain};\n"
                . "    ssl_certificate {$certDir}/fullchain.pem;\n"
                . "    ssl_certificate_key {$certDir}/privkey.pem;\n"
                . "    root {$root};\n"
                . "    index index.php index.html;\n"
                . "    location / { try_files \$uri \$uri/ /index.php?\$query_string; }\n"
                . "    location ~ \\.(php)$ { include fastcgi_params; fastcgi_param SCRIPT_FILENAME \$document_root\$fastcgi_script_name; fastcgi_pass php:9000; }\n"
                . "}\n";
        }
        file_put_contents($configDir . '/' . $safeName . '.conf', $config, LOCK_EX);
    }

    public function removeNginxConfig(string $domain): void
    {
        $domain = $this->validate($domain);
        $safeName = preg_replace('/[^a-z0-9.-]/', '-', $domain);
        $file = '/etc/nginx/forja.d/' . $safeName . '.conf';
        if (is_file($file)) unlink($file);
    }
}
