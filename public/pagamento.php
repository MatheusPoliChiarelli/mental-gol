<?php

ini_set('display_errors', 0);
error_reporting(0);


if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    header("Access-Control-Allow-Origin: *");
    header("Access-Control-Allow-Methods: POST, OPTIONS");
    header("Access-Control-Allow-Headers: Content-Type");
    http_response_code(200);
    exit();
}

header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");


$access_token = getenv('MP_ACCESS_TOKEN');

if (empty($access_token)) {
    http_response_code(500);
    error_log("MP_ACCESS_TOKEN não configurado no ambiente");
    echo json_encode(["message" => "Erro de configuração do servidor"]);
    exit();
}

$url_site = 'https://mentalgol.com.br';

$data = json_decode(file_get_contents("php://input"));

if (empty($data->precoBase) || !isset($data->jogosExtras)) {
    http_response_code(400);
    echo json_encode(["message" => "Dados incompletos"]);
    exit();
}

$precoBase   = (float) $data->precoBase;
$jogosExtras = (int)   $data->jogosExtras;
$nomePlano   = htmlspecialchars($data->nomePlano);


$total = round($precoBase + ($jogosExtras * 22.90), 2);

$preference_data = [
    "items" => [[
        "title"       => "Mental.Gol: " . $nomePlano,
        "quantity"    => 1,
        "currency_id" => "BRL",
        "unit_price"  => $total
    ]],
    "back_urls" => [
        "success" => $url_site . "/obrigado.html",
        "failure" => $url_site . "/dvd_highlights.html",
        "pending" => $url_site . "/dvd_highlights.html"
    ],
    "auto_return"        => "approved",
    "external_reference" => uniqid("mentalgol_")
];

$ch = curl_init("https://api.mercadopago.com/checkout/preferences");
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_CUSTOMREQUEST  => "POST",
    CURLOPT_POSTFIELDS     => json_encode($preference_data),
    CURLOPT_SSL_VERIFYPEER => true,
    CURLOPT_SSL_VERIFYHOST => 2,
    CURLOPT_HTTPHEADER     => [
        "Authorization: Bearer " . $access_token,
        "Content-Type: application/json"
    ]
]);

$response   = curl_exec($ch);
$curl_error = curl_error($ch);


if ($curl_error) {
    http_response_code(500);
    echo json_encode(["message" => "Erro cURL: " . $curl_error]);
    exit();
}

$mp = json_decode($response);

if (isset($mp->init_point)) {
    echo json_encode(["checkout_url" => $mp->init_point]);
} else {
    http_response_code(500);
    error_log("Erro MP: " . $response);
    echo json_encode([
        "message" => "Erro ao gerar preferência",
        "details" => $mp
    ]);
}
?>