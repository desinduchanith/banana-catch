<?php
class BananaApi
{
    private $url;
    private $timeout;
    private $caFile;

    public function __construct($url, $timeout = 8, $caFile = null)
    {
        $this->url = $url;
        $this->timeout = $timeout;
        $this->caFile = $caFile;
    }

    public function fetchPuzzle()
    {
        $ch = curl_init($this->url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => $this->timeout,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS      => 2,
            CURLOPT_PROTOCOLS      => CURLPROTO_HTTP | CURLPROTO_HTTPS,
        ]);
        if ($this->caFile && is_file($this->caFile)) {
            curl_setopt($ch, CURLOPT_CAINFO, $this->caFile);
        }
        $raw = curl_exec($ch);
        $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);

        if ($raw === false) {
            throw new RuntimeException('Banana API request failed: ' . $error);
        }

        $data = json_decode($raw, true);
        if ($status !== 200 || !is_array($data) || !isset($data['question'], $data['solution'])) {
            throw new RuntimeException('Banana API returned an invalid response');
        }

        $png = base64_decode((string)$data['question'], true);
        if ($png === false || strncmp($png, "\x89PNG", 4) !== 0) {
            throw new RuntimeException('Banana API did not return a PNG image (is base64=yes set?)');
        }

        return [
            'image'    => 'data:image/png;base64,' . base64_encode($png),
            'solution' => (int)$data['solution'],
        ];
    }
}
