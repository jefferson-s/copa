<?php
// Certifique-se de definir no config.php: define('API_FOOTBALL_DATA_KEY', 'SUA_CHAVE_AQUI');
require_once 'config.php';

function getMatches() {
    // Busca jogos da Copa do Mundo (Competição WC)
    $url = "https://api.football-data.org/v4/competitions/WC/matches";
    
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'X-Auth-Token: ' . API_FOOTBALL_DATA_KEY,
        'Content-Type: application/json'
    ]);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($httpCode === 200 && $response) {
        $apiData = json_decode($response, true);
        
        if (isset($apiData['matches'])) {
            $formattedMatches = [];
            foreach ($apiData['matches'] as $match) {
                // Formatação de Data e Status
                $date = new DateTime($match['utcDate'], new DateTimeZone('UTC'));
                $date->setTimezone(new DateTimeZone('America/Sao_Paulo'));
                
                $status = $match['status'];
                $displayTime = "";

                if ($status === 'IN_PLAY' || $status === 'PAUSED') {
                    $displayTime = "AO VIVO";
                } elseif ($status === 'TIMED') {
                    $displayTime = $date->format('d/m H:i');
                } elseif ($status === 'FINISHED') {
                    $displayTime = "FINALIZADO";
                } else {
                    $displayTime = "AGENDADO";
                }

                $formattedMatches[] = [
                    'id' => $match['id'],
                    'home' => $match['homeTeam']['name'],
                    'homeFlag' => $match['homeTeam']['crest'], 
                    'away' => $match['awayTeam']['name'],
                    'awayFlag' => $match['awayTeam']['crest'],
                    'score' => ($match['score']['fullTime']['home'] ?? '0') . " - " . ($match['score']['fullTime']['away'] ?? '0'),
                    'status' => $displayTime
                ];
            }
            return $formattedMatches;
        }
    }
    return [];
}

$matches = getMatches();
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Copa do Mundo - Resultados</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-900 text-white min-h-screen p-4 md:p-8">
    <h1 class="text-4xl font-bold text-center mb-10 text-emerald-400">Copa do Mundo</h1>
    
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 max-w-6xl mx-auto">
        <?php if (empty($matches)): ?>
            <p class="text-center col-span-full text-slate-500">Nenhum jogo encontrado no momento.</p>
        <?php else: ?>
            <?php foreach ($matches as $match): ?>
                <div class="bg-slate-800 p-6 rounded-2xl border border-slate-700 flex flex-col items-center shadow-lg hover:border-emerald-500 transition-colors">
                    <span class="text-[11px] font-bold text-blue-400 mb-4 bg-blue-400/10 px-3 py-1 rounded-full uppercase tracking-wider">
                        <?= htmlspecialchars($match['status']) ?>
                    </span>
                    
                    <div class="flex items-center justify-between w-full gap-4">
                        <div class="flex flex-col items-center flex-1 w-0">
                            <img src="<?= htmlspecialchars($match['homeFlag']) ?>" class="w-12 h-12 object-contain mb-3 bg-white p-1 rounded-full border-2 border-slate-600">
                            <span class="text-sm font-bold text-center truncate w-full"><?= htmlspecialchars($match['home']) ?></span>
                        </div>

                        <div class="bg-black px-5 py-2 rounded-xl font-black text-2xl border border-slate-700 shrink-0 shadow-inner">
                            <?= htmlspecialchars($match['score']) ?>
                        </div>

                        <div class="flex flex-col items-center flex-1 w-0">
                            <img src="<?= htmlspecialchars($match['awayFlag']) ?>" class="w-12 h-12 object-contain mb-3 bg-white p-1 rounded-full border-2 border-slate-600">
                            <span class="text-sm font-bold text-center truncate w-full"><?= htmlspecialchars($match['away']) ?></span>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</body>
</html>