<?php
declare(strict_types=1);

final class DockerControlService
{
    public function __construct(private array $config)
    {
    }

    private function request(string $method, string $path, array $payload = []): array
    {
        $url = rtrim($this->config['control_plane_url'], '/') . $path;
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 120,
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_HTTPHEADER => [
                'Authorization: Bearer ' . $this->config['control_plane_token'],
                'Content-Type: application/json',
            ],
        ]);
        if ($payload) curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
        $response = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        if ($response === false) throw new RuntimeException('Plano de control Docker no disponible.');
        curl_close($ch);
        $decoded = json_decode($response, true);
        if ($code >= 400) throw new RuntimeException((string) ($decoded['error'] ?? 'Operación Docker rechazada.'));
        return $decoded ?: [];
    }

    public function create(string $name, string $runtime, string $image, int $memoryMb, int $cpuPercent): array
    {
        return $this->request('POST', '/containers', [
            'name' => $name,
            'runtime' => $runtime,
            'image' => $image,
            'memory_mb' => $memoryMb,
            'cpu_percent' => $cpuPercent,
        ]);
    }

    public function action(string $name, string $action): array
    {
        if (!in_array($action,['start','stop','restart','remove'], true)) throw new InvalidArgumentException('Acción no válida.');
        return $this->request('POST', '/containers/action', ['name'=>$name,'action'=>$action]);
    }

    public function logs(string $name): string
    {
        $result = $this->request('GET', '/containers/' . rawurlencode($name) . '/logs');
        return (string) ($result['logs'] ?? '');
    }

    public function reloadNginx(): void
    {
        $this->request('POST','/nginx/reload');
    }
}
