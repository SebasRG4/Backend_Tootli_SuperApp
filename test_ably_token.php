<?php
require 'vendor/autoload.php';

// Usa tu API key completa (haz click en "Show" para ver la parte oculta)
$apiKey = '35SFLg.GHYIaoOCg66x4r8tMoomTGwJXelrdaXk4R-rh7BO_V35Hhgq6EYxbLpOn-iXtYaa3LplHzTxRKFqg7AGWPKvfhMAUsP-GDDuwADzFyGQ_SsMw0C9ofAfkNmM87xEXPYepaUykKkK_GA1N1cQt1Ss9_xCQYRLXQmZdSz04kQPH7tz1JqQbdxMsDvs7of92ZVyJ'; 
$ably = new Ably\AblyRest(['key' => $apiKey]);

$channelName = 'public:ubicacion-repartidor-2';

try {
    $ably->channel($channelName)->publish('ubicacion', json_encode([
        'driver_id' => 2,
        'lat' => 19.182506,
        'lng' => -99.58738,
        'timestamp' => date('c'),
    ]));
    echo "Mensaje publicado exitosamente en Ably\n";
} catch (Exception $e) {
    echo "Error publicando en Ably: " . $e->getMessage() . "\n";
}