<?php

namespace App\Support;

use RuntimeException;

class ConcursoPdfSecurity
{
    public function scan(string $path): bool
    {
        $host = (string) config('services.clamav.host', '127.0.0.1');
        $port = (int) config('services.clamav.port', 3310);
        $socket = @stream_socket_client("tcp://{$host}:{$port}", $errorNumber, $errorMessage, 5);
        if ($socket === false) {
            throw new RuntimeException('Antivírus indisponível.');
        }

        $file = @fopen($path, 'rb');
        if ($file === false) {
            fclose($socket);
            throw new RuntimeException('Não foi possível ler o PDF.');
        }

        try {
            stream_set_timeout($socket, 30);
            $this->writeAll($socket, "zINSTREAM\0");
            while (! feof($file)) {
                $chunk = fread($file, 65536);
                if ($chunk === false) {
                    throw new RuntimeException('Falha ao ler o PDF.');
                }
                if ($chunk !== '') {
                    $this->writeAll($socket, pack('N', strlen($chunk)).$chunk);
                }
            }
            $this->writeAll($socket, pack('N', 0));

            $response = '';
            while (strlen($response) < 4096 && ! feof($socket)) {
                $part = fread($socket, 4096);
                if ($part === false || $part === '') {
                    break;
                }
                $response .= $part;
                if (str_contains($response, "\0")) {
                    break;
                }
            }
            if (stream_get_meta_data($socket)['timed_out']) {
                throw new RuntimeException('Antivírus sem resposta.');
            }

            $response = trim(explode("\0", $response, 2)[0]);
            if ($response === 'stream: OK') {
                return true;
            }
            if (preg_match('/^stream: .+ FOUND$/', $response) === 1) {
                return false;
            }

            throw new RuntimeException('Resposta inválida do antivírus.');
        } finally {
            fclose($file);
            fclose($socket);
        }
    }

    private function writeAll($socket, string $bytes): void
    {
        while ($bytes !== '') {
            $written = fwrite($socket, $bytes);
            if ($written === false || $written === 0) {
                throw new RuntimeException('Falha de comunicação com o antivírus.');
            }
            $bytes = substr($bytes, $written);
        }
    }
}
