<?php
declare(strict_types=1);

final class ExtractorService
{
    private array $env = [];

    public function __construct(private string $promptPath)
    {
        $envPath = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . '.env';
        if (is_file($envPath)) {
            foreach (file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
                $line = trim($line);
                if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) continue;
                [$key, $value] = explode('=', $line, 2);
                $this->env[trim($key)] = trim($value, " \t\n\r\0\x0B\"'");
            }
        }
    }

    public function extract(string $sourceText): array
    {
        if (!is_file($this->promptPath)) {
            throw new RuntimeException('No existe prompts/extractor_v1.md.');
        }
        $prompt = trim(file_get_contents($this->promptPath));
        $payload = $prompt . "\n\nFUENTE:\n" . $sourceText . "\n\nResponde exclusivamente con JSON válido.";

        $response = $this->requestGemini($payload);
        if ($response === null) {
            $response = $this->requestGroq($payload);
        }
        if ($response === null) {
            throw new RuntimeException('No hay API disponible. Configura GEMINI_API_KEY o GROQ_API_KEY en .env.');
        }

        $decoded = $this->decodeJson($response);
        if (!$this->validSchema($decoded)) {
            // VR-1: un solo reintento obligatorio.
            $response = $this->requestGemini($payload . "\nEl JSON anterior no cumplió el esquema. Corrígelo y devuelve solo el esquema exacto.");
            if ($response === null) $response = $this->requestGroq($payload);
            $decoded = $response === null ? null : $this->decodeJson($response);
        }
        if (!$this->validSchema($decoded)) {
            throw new InvalidArgumentException('VR-1: la respuesta no cumplió el esquema después de un reintento.');
        }
        return $decoded;
    }

    private function decodeJson(?string $text): ?array
    {
        if ($text === null) return null;
        $text = trim($text);
        if (str_starts_with($text, '```')) {
            $text = preg_replace('/^```(?:json)?\s*/i', '', $text);
            $text = preg_replace('/\s*```$/', '', $text);
        }
        $decoded = json_decode(trim((string)$text), true);
        return is_array($decoded) ? $decoded : null;
    }

    private function validSchema(?array $json): bool
    {
        if ($json === null || !array_key_exists('afirmaciones', $json) || !array_key_exists('instrucciones_detectadas', $json)) return false;
        if (!is_array($json['afirmaciones']) || !is_array($json['instrucciones_detectadas'])) return false;
        foreach ($json['afirmaciones'] as $item) {
            $keys = ['sujeto_tipo','sujeto','atributo','valor','texto_literal','idioma','traduccion_es','es_inferencia','es_vacante'];
            foreach ($keys as $key) if (!array_key_exists($key, $item)) return false;
            if (!in_array($item['sujeto_tipo'], ['organizacion','cargo','persona'], true)) return false;
            if (!in_array($item['atributo'], ['titulo','familia','nivel','sede','funcion','vinculo','canal','experiencia'], true)) return false;
            if (!in_array($item['idioma'], ['es','en'], true)) return false;
            if (!is_bool($item['es_inferencia']) || !is_bool($item['es_vacante'])) return false;
        }
        return true;
    }

    private function requestGemini(string $prompt): ?string
    {
        $key = $this->env['GEMINI_API_KEY'] ?? getenv('GEMINI_API_KEY') ?: '';
        if ($key === '' || !function_exists('curl_init')) return null;
        $url = 'https://generativelanguage.googleapis.com/v1beta/models/gemini-2.0-flash:generateContent?key=' . urlencode($key);
        $payload = json_encode(['contents' => [['parts' => [['text' => $prompt]]]], 'generationConfig' => ['responseMimeType' => 'application/json']], JSON_UNESCAPED_UNICODE);
        $ch = curl_init($url);
        curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => $payload, CURLOPT_HTTPHEADER => ['Content-Type: application/json'], CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 60]);
        $body = curl_exec($ch);
        $http = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($http < 200 || $http >= 300 || !is_string($body)) return null;
        $json = json_decode($body, true);
        return $json['candidates'][0]['content']['parts'][0]['text'] ?? null;
    }

    private function requestGroq(string $prompt): ?string
    {
        $key = $this->env['GROQ_API_KEY'] ?? getenv('GROQ_API_KEY') ?: '';
        if ($key === '' || !function_exists('curl_init')) return null;
        $payload = json_encode(['model'=>'llama-3.3-70b-versatile','messages'=>[['role'=>'system','content'=>'Devuelve únicamente JSON que siga el esquema solicitado.'],['role'=>'user','content'=>$prompt]],'temperature'=>0,'response_format'=>['type'=>'json_object']], JSON_UNESCAPED_UNICODE);
        $ch = curl_init('https://api.groq.com/openai/v1/chat/completions');
        curl_setopt_array($ch, [CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>$payload,CURLOPT_HTTPHEADER=>['Content-Type: application/json','Authorization: Bearer '.$key],CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>60]);
        $body = curl_exec($ch);
        $http = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($http < 200 || $http >= 300 || !is_string($body)) return null;
        $json = json_decode($body, true);
        return $json['choices'][0]['message']['content'] ?? null;
    }
}
