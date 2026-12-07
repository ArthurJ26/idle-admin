<?php
// Copie para config.local.php e preencha. NUNCA versione config.local.php nem a chave JSON.
return [
    'project_id'           => 'SEU_PROJECT_ID',
    'database_url'         => 'https://SEU_PROJECT_ID-default-rtdb.firebaseio.com', // Realtime Database (presença)
    'web_api_key'          => 'COLE_AQUI_A_WEB_API_KEY', // Firebase Console > Configurações do projeto > Geral
    // Firebase Console > Configurações > Contas de serviço > Gerar nova chave privada
    'service_account_path' => __DIR__ . '/storage/service-account.json',
    // Opcional: caminho do bundle de certificados (cacert.pem). Detectado sozinho no XAMPP.
    // 'ca_bundle' => 'C:/xampp/apache/bin/curl-ca-bundle.crt',
    'session_name'         => 'idle_admin',
];
