<?php
declare(strict_types=1);

final class SslService
{
    public function __construct(private DockerControlService $docker, private string $email)
    {
    }

    public function requestCertificate(string $domain, ?string $siteDirectory = null): void
    {
        $app = require dirname(__DIR__, 2) . '/config/app.php';
        $url = rtrim((string) $app['control_plane_url'], '/') . '/ssl/certificate';
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 300,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode(['domain'=>$domain,'email'=>$this->email]),
            CURLOPT_HTTPHEADER => [
                'Authorization: Bearer ' . $app['control_plane_token'],
                'Content-Type: application/json',
            ],
        ]);
        $response = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        if ($response === false || $code >= 400) throw new RuntimeException('No se pudo emitir el certificado SSL.');
        curl_close($ch);
        if ($siteDirectory !== null) {
            require_once dirname(__DIR__) . '/Services/DomainService.php';
            (new DomainService())->writeNginxConfig($domain, $siteDirectory);
        }
        $this->docker->reloadNginx();
    }
}
