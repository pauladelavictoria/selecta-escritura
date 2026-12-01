<?php
// Recibe los formularios de la web y los manda por email a info@ con el correo de Hostinger (mail()).
// Hostinger solo envía si el remitente es un buzón que existe en el dominio, por eso sale de info@
// y la respuesta va al visitante con Reply-To.
$to = 'info@selectaescritura.com';
$subjects = [
  'contacto' => fn() => 'Contacto desde la web',
  'inscripcion' => fn() => 'Inscripción: ' . (($_POST['curso'] ?? '') ?: 'taller'),
];
$hidden = ['form-name', 'bot-field'];

function reply($status, $text) {
  http_response_code($status);
  exit($text);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') reply(405, 'Method Not Allowed');

// Honeypot relleno: es un bot. Se responde bien para no darle pistas.
if (!empty($_POST['bot-field'])) reply(200, 'OK');

$subject = $subjects[$_POST['form-name'] ?? ''] ?? null;
// FILTER_VALIDATE_EMAIL rechaza saltos de línea: nadie puede colar cabeceras por el Reply-To.
$email = filter_var($_POST['email'] ?? '', FILTER_VALIDATE_EMAIL);
if (!$subject || !$email) reply(400, 'Bad Request');

$lines = [];
foreach ($_POST as $key => $value) {
  if (!in_array($key, $hidden, true) && is_string($value) && $value !== '') $lines[] = "$key: $value";
}

$headers = [
  'From' => "Web Selecta Escritura <$to>",
  'Reply-To' => $email,
  'Content-Type' => 'text/plain; charset=UTF-8',
];
// El asunto lleva tildes y el nombre del curso: sin saltos de línea y codificado en UTF-8.
$encodedSubject = '=?UTF-8?B?' . base64_encode(str_replace(["\r", "\n"], ' ', $subject())) . '?=';

if (!mail($to, $encodedSubject, implode("\n\n", $lines), $headers, "-f$to")) {
  error_log('enviar.php: mail() ha fallado');
  reply(502, 'Bad Gateway');
}
reply(200, 'OK');
